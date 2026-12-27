<?php

declare(strict_types=1);

namespace App\Modules\Core\Application\Services;

use App\Modules\Core\Infrastructure\Models\PublicContentRevision;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\PublicContent\LegacyBlockMap;
use App\Modules\Core\Infrastructure\PublicContent\LegacyDefaultClaims;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Mengganti salinan teks bawaan lama yang tersimpan di database dengan bawaan netral.
 * Hanya nilai yang sama persis dengan bawaan lama yang disentuh; revisi tidak pernah diubah.
 *
 * @phpstan-type Change array{target: 'section'|'settings', uuid: ?string, path: list<string>, label: string, old: mixed, new: mixed}
 */
class LegacyClaimNeutralizer
{
    private const BACKUP_DIRECTORY = 'public-content-neutralize';

    private const CLAIM_PATTERN = '/\bWBK\b|\bWBBM\b|Adiwiyata|Sekolah Riset|Madrasah Unggul|Negeri unggulan|Tradisi Juara|terakreditasi|Bebas Pungli|100% ?(Bebas|Anonim)|24 Jam|1[-–]2 Hari Kerja|Pelayanan Bersih/iu';

    public function __construct(
        private readonly SchoolScopeService $schoolScope,
        private readonly AuditLogger $audit,
    ) {}

    /** @return list<Change> */
    public function plan(School $school, bool $includePrayerTimes = true): array
    {
        $settings = is_array($school->settings) ? $school->settings : [];
        $changes = [];
        foreach (LegacyDefaultClaims::blocksFor((string) $school->name, $school->accreditation) as $blockId => $oldFields) {
            $newBlock = School::defaultPublicContentBlocks($school)[$blockId] ?? [];
            $changes = [
                ...$changes,
                ...$this->sectionChanges($school, $blockId, $oldFields, $newBlock),
                ...$this->settingsChanges($settings, $blockId, $oldFields, $newBlock),
            ];
        }
        if ($includePrayerTimes && $this->hasInventedPrayerTimes($settings)) {
            $changes[] = $this->change('settings', null, ['prayer_times'], 'jadwal salat', $settings['prayer_times'], null);
        }

        return $changes;
    }

    /** @return array{changes: list<Change>, backup: ?string} */
    public function apply(School $school, bool $includePrayerTimes = true): array
    {
        return DB::transaction(function () use ($school, $includePrayerTimes): array {
            $this->schoolScope->lockSchool((int) $school->id);
            $fresh = School::query()->findOrFail($school->id);
            $changes = $this->plan($fresh, $includePrayerTimes);
            if ($changes === []) {
                return ['changes' => [], 'backup' => null];
            }

            $backup = sprintf('%s/%d-%s.json', self::BACKUP_DIRECTORY, $fresh->id, now()->format('Ymd-His-u'));
            $payload = json_encode(['school_id' => (int) $fresh->id, 'changes' => $changes], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (! Storage::disk('local')->put($backup, $payload)) {
                throw new RuntimeException('Berkas cadangan gagal ditulis; tidak ada data yang diubah.');
            }
            foreach ($changes as $change) {
                $this->write($fresh, $change, $change['new']);
            }
            $this->log($fresh, 'core.public_content.claims_neutralized', count($changes), $backup);

            return ['changes' => $changes, 'backup' => $backup];
        });
    }

    /** @return array{school_id: int, restored: list<string>, skipped: list<string>} */
    public function restore(string $backup): array
    {
        $raw = Storage::disk('local')->get($backup);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($data) || ! is_int($data['school_id'] ?? null) || ! is_array($data['changes'] ?? null)) {
            throw new RuntimeException('Berkas cadangan tidak ditemukan atau rusak: '.$backup);
        }

        return DB::transaction(function () use ($data, $backup): array {
            $this->schoolScope->lockSchool($data['school_id']);
            $school = School::query()->findOrFail($data['school_id']);
            $restored = [];
            $skipped = [];
            foreach ($data['changes'] as $change) {
                if ($this->read($school, $change) !== $change['new']) {
                    $skipped[] = $change['label'];

                    continue;
                }
                $this->write($school, $change, $change['old']);
                $restored[] = $change['label'];
            }
            $this->log($school, 'core.public_content.claims_restored', count($restored), $backup);

            return ['school_id' => (int) $school->id, 'restored' => $restored, 'skipped' => $skipped];
        });
    }

    /**
     * Teks bermuatan klaim yang tidak akan diganti otomatis dan perlu ditinjau orang.
     *
     * @param  list<Change>  $changes
     * @return list<string>
     */
    public function leftovers(School $school, array $changes): array
    {
        $planned = array_column($changes, 'label');
        $found = [];
        foreach (PublicSection::query()->where('school_id', $school->id)->with('items')->get() as $section) {
            $label = "{$section->page}.{$section->key}";
            $found = [...$found, ...$this->claims($section->only(['eyebrow', 'title', 'subtitle', 'body', 'cta_label', 'options']), $label)];
            foreach ($section->items as $index => $item) {
                $found = [...$found, ...$this->claims($item->only(['title', 'subtitle', 'body', 'badge', 'link_label', 'meta']), "{$label}.item-".($index + 1))];
            }
        }
        foreach (['draft', 'published'] as $state) {
            $found = [...$found, ...$this->claims((array) data_get($school->settings, "public_content.{$state}", []), "settings.{$state}")];
        }

        return array_values(array_diff($found, $planned));
    }

    /** @return list<string> */
    public function revisionsWithClaims(School $school): array
    {
        $latest = PublicContentRevision::query()->where('school_id', $school->id)->where('status', 'published')->orderByDesc('revision_no')->first();
        $scheduled = PublicContentRevision::query()->where('school_id', $school->id)->where('status', 'scheduled')->get();
        $labels = [];
        foreach ([$latest, ...$scheduled] as $revision) {
            if ($revision !== null && $this->claims((array) $revision->snapshot, '') !== []) {
                $labels[] = "revisi {$revision->revision_no} ({$revision->status})";
            }
        }
        if ($this->claims((array) data_get($school->settings, 'public_content.scheduled', []), '') !== []) {
            $labels[] = 'jadwal terbit format lama (settings)';
        }

        return $labels;
    }

    /**
     * @param  array<string, string>  $oldFields
     * @param  array<string, mixed>  $newBlock
     * @return list<Change>
     */
    private function sectionChanges(School $school, string $blockId, array $oldFields, array $newBlock): array
    {
        $target = LegacyBlockMap::target($blockId);
        $section = $target === null ? null : PublicSection::query()->where('school_id', $school->id)
            ->where('page', $target['page'])->where('key', $target['key'])->first();
        if ($section === null) {
            return [];
        }

        $old = LegacyBlockMap::split(array_replace($newBlock, $oldFields), $target['type']);
        $new = LegacyBlockMap::split($newBlock, $target['type']);
        $changes = [];
        foreach ($old['columns'] as $column => $value) {
            $replacement = $new['columns'][$column] ?? null;
            if ($value !== $replacement && $section->getAttribute($column) === $value) {
                $changes[] = $this->change('section', $section->uuid, [$column], "{$blockId}.{$column}", $value, $replacement);
            }
        }
        foreach ($old['options'] as $option => $value) {
            $replacement = $new['options'][$option] ?? null;
            if ($value !== $replacement && ($section->options[$option] ?? null) === $value) {
                $changes[] = $this->change('section', $section->uuid, ['options', (string) $option], "{$blockId}.options.{$option}", $value, $replacement);
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, string>  $oldFields
     * @param  array<string, mixed>  $newBlock
     * @return list<Change>
     */
    private function settingsChanges(array $settings, string $blockId, array $oldFields, array $newBlock): array
    {
        $changes = [];
        foreach (['draft', 'published'] as $state) {
            $stored = $settings['public_content'][$state][$blockId] ?? null;
            foreach (is_array($stored) ? $oldFields : [] as $field => $value) {
                if (($stored[$field] ?? null) === $value) {
                    $changes[] = $this->change('settings', null, ['public_content', $state, $blockId, $field],
                        "settings.{$state}.{$blockId}.{$field}", $value, $newBlock[$field] ?? null);
                }
            }
        }

        return $changes;
    }

    /** @param array<string, mixed> $settings */
    private function hasInventedPrayerTimes(array $settings): bool
    {
        $slots = $settings['prayer_times'] ?? null;

        return is_array($slots) && count($slots) === count(LegacyDefaultClaims::PRAYER_TIMES)
            && Arr::pluck($slots, 'time', 'name') == LegacyDefaultClaims::PRAYER_TIMES;
    }

    /**
     * @param  'section'|'settings'  $target
     * @param  list<string>  $path
     * @return Change
     */
    private function change(string $target, ?string $uuid, array $path, string $label, mixed $old, mixed $new): array
    {
        return ['target' => $target, 'uuid' => $uuid, 'path' => $path, 'label' => $label, 'old' => $old, 'new' => $new];
    }

    /** @param Change $change */
    private function read(School $school, array $change): mixed
    {
        $value = $change['target'] === 'settings' ? $school->settings : $this->section($school, $change)?->toArray();
        foreach ($change['path'] as $key) {
            $value = is_array($value) ? ($value[$key] ?? null) : null;
        }

        return $value;
    }

    /** @param Change $change */
    private function write(School $school, array $change, mixed $value): void
    {
        if ($change['target'] === 'settings') {
            $school->update(['settings' => $this->with((array) $school->settings, $change['path'], $value)]);

            return;
        }

        $section = $this->section($school, $change) ?? throw new RuntimeException('Bagian tidak ditemukan: '.$change['label']);
        $column = $change['path'][0];
        $section->update([$column => count($change['path']) === 1
            ? $value
            : ($this->with((array) $section->getAttribute($column), array_slice($change['path'], 1), $value) ?: null)]);
    }

    /** @param Change $change */
    private function section(School $school, array $change): ?PublicSection
    {
        return PublicSection::query()->where('school_id', $school->id)->where('uuid', $change['uuid'])->first();
    }

    /**
     * Salinan array dengan nilai pada jalur diganti; null berarti kunci dihapus.
     * Kunci blok memuat titik, jadi data_set/Arr::set tidak dapat dipakai.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $path
     * @return array<string, mixed>
     */
    private function with(array $data, array $path, mixed $value): array
    {
        $key = $path[0];
        if (count($path) > 1) {
            return [...$data, $key => $this->with((array) ($data[$key] ?? []), array_slice($path, 1), $value)];
        }
        if ($value === null) {
            return array_diff_key($data, [$key => true]);
        }

        return [...$data, $key => $value];
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @return list<string>
     */
    private function claims(array $data, string $label): array
    {
        $found = [];
        foreach ($data as $key => $value) {
            $path = $label === '' ? (string) $key : "{$label}.{$key}";
            if (is_array($value)) {
                $found = [...$found, ...$this->claims($value, $path)];
            } elseif (is_string($value) && preg_match(self::CLAIM_PATTERN, $value) === 1) {
                $found[] = $path;
            }
        }

        return $found;
    }

    private function log(School $school, string $event, int $count, string $backup): void
    {
        $this->audit->log(
            eventType: $event,
            targetType: 'School',
            targetId: (string) $school->id,
            newValues: ['fields' => $count, 'backup' => $backup],
            schoolId: (int) $school->id,
        );
    }
}
