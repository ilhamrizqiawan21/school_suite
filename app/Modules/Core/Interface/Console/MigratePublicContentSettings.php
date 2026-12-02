<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Console;

use App\Modules\Core\Domain\PublicSectionType;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\PublicServiceCatalogEntry;
use App\Modules\Core\Infrastructure\Models\PublicVideo;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\PublicContent\LegacyBlockMap;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigratePublicContentSettings extends Command
{
    protected $signature = 'public-content:migrate-settings {--school= : ID sekolah} {--dry-run : Hanya laporan, tidak menulis}';

    protected $description = 'Pindahkan konten publik dari schools.settings (JSON) ke tabel public_* (ADR-0012). Idempoten.';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $schools = School::query()->when($this->option('school'), fn ($q, $id) => $q->whereKey($id))->get();
        foreach ($schools as $school) {
            $report = $dry ? $this->plan($school) : DB::transaction(fn () => $this->migrate($school));
            $this->line(sprintf('Sekolah #%d %s%s', $school->id, $school->name, $dry ? ' (dry-run)' : ''));
            $this->line(sprintf('  section: %d · item: %d · video: %d · katalog layanan: %d', $report['sections'], $report['items'], $report['videos'], $report['catalog']));
            $this->line(sprintf('  microcopy tidak dipetakan (copy.*): %d blok, %d field berubah', $report['microcopy_blocks'], $report['microcopy_fields']));
            foreach ($report['unmapped'] as $id) {
                $this->warn('  tidak dipetakan: '.$id);
            }
        }

        return self::SUCCESS;
    }

    /** @return array<string, mixed> */
    private function plan(School $school): array
    {
        return $this->collect($school, false);
    }

    /** @return array<string, mixed> */
    private function migrate(School $school): array
    {
        return $this->collect($school, true);
    }

    /** @return array<string, mixed> */
    private function collect(School $school, bool $write): array
    {
        $registry = $school->publicContentRegistry();
        $settings = is_array($school->settings) ? $school->settings : [];
        $report = ['sections' => 0, 'items' => 0, 'videos' => 0, 'catalog' => 0, 'microcopy_blocks' => 0, 'microcopy_fields' => 0, 'unmapped' => []];
        $order = 0;
        foreach ($registry['draft'] as $blockId => $block) {
            if (LegacyBlockMap::isMicrocopy($blockId)) {
                $changed = count(array_diff_key($block, ['id' => 1]));
                if (isset($registry['published'][$blockId]) && $registry['published'][$blockId] !== (School::defaultPublicContentBlocks($school)[$blockId] ?? null)) {
                    $report['microcopy_blocks']++;
                    $report['microcopy_fields'] += $changed;
                }

                continue;
            }
            if (LegacyBlockMap::isSkipped($blockId)) {
                continue;
            }
            $target = LegacyBlockMap::target($blockId);
            if ($target === null) {
                $report['unmapped'][] = $blockId;

                continue;
            }
            $split = LegacyBlockMap::split($block, $target['type']);
            $report['sections']++;
            $report['items'] += count($split['items']);
            if ($write) {
                $section = PublicSection::query()->updateOrCreate(
                    ['school_id' => $school->id, 'page' => $target['page'], 'key' => $target['key']],
                    [...$split['columns'], 'type' => $target['type']->value, 'visible' => (bool) ($block['visible'] ?? true), 'sort_order' => $order, 'options' => $split['options'] ?: null],
                );
                $section->items()->forceDelete();
                foreach ($split['items'] as $i => $item) {
                    $section->items()->create([...$item, 'sort_order' => $i]);
                }
            }
            $order++;
        }

        $rawDraft = is_array(data_get($settings, 'public_content.draft')) ? data_get($settings, 'public_content.draft') : [];
        $rawPublished = is_array(data_get($settings, 'public_content.published')) ? data_get($settings, 'public_content.published') : [];
        foreach (array_unique([...array_keys($rawDraft), ...array_keys($rawPublished)]) as $rawBlockId) {
            if (! is_string($rawBlockId) || isset($registry['draft'][$rawBlockId])) {
                continue;
            }
            if (! LegacyBlockMap::isMicrocopy($rawBlockId) && ! LegacyBlockMap::isSkipped($rawBlockId) && LegacyBlockMap::target($rawBlockId) === null) {
                $report['unmapped'][] = $rawBlockId;
            }
        }

        if (is_array($settings['integrity_zone'] ?? null)) {
            $report['sections']++;
            if ($write) {
                PublicSection::query()->updateOrCreate(['school_id' => $school->id, 'page' => 'integrity', 'key' => 'config'],
                    ['type' => PublicSectionType::CONFIG->value, 'sort_order' => 0, 'body' => (string) ($settings['integrity_zone']['declaration'] ?? ''), 'options' => $settings['integrity_zone']]);
            }
        }

        foreach (is_array($settings['public_videos'] ?? null) ? $settings['public_videos'] : [] as $i => $video) {
            if (! is_array($video)) {
                continue;
            }
            $report['videos']++;
            if ($write) {
                $youtube = preg_match('~(?:youtu\.be/|v=|embed/)([\w-]{11})~', (string) ($video['src'] ?? ''), $m) ? $m[1] : null;
                PublicVideo::query()->updateOrCreate(
                    ['school_id' => $school->id, 'title' => (string) ($video['title'] ?? 'Video')],
                    ['youtube_id' => $youtube, 'description' => $video['description'] ?? null, 'is_featured' => (bool) ($video['is_featured'] ?? false),
                        'sort_order' => (int) ($video['sort_order'] ?? $i), 'visible' => (bool) ($video['is_published'] ?? true),
                        'meta' => array_diff_key($video, array_flip(['title', 'description', 'is_featured', 'sort_order', 'is_published']))],
                );
            }
        }

        $n = 0;
        foreach (is_array($settings['service_catalog'] ?? null) ? $settings['service_catalog'] : [] as $code => $cfg) {
            if (! is_string($code) || ! is_array($cfg)) {
                continue;
            }
            $report['catalog']++;
            if ($write) {
                PublicServiceCatalogEntry::query()->updateOrCreate(['school_id' => $school->id, 'code' => $code],
                    ['available' => (bool) ($cfg['available'] ?? true), 'maintenance_message' => $cfg['maintenance_message'] ?? null,
                        'label_override' => $cfg['badge'] ?? null, 'sort_order' => $n]);
            }
            $n++;
        }

        return $report;
    }
}
