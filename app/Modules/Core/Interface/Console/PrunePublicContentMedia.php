<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Console;

use App\Modules\Core\Infrastructure\Models\PublicContentRevision;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\PublicSectionItem;
use App\Modules\Core\Infrastructure\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Bersihkan berkas media di disk publik (public-content/{school_id}/...) yang tidak dirujuk
 * oleh tabel kerja (draft) maupun snapshot revisi mana pun (ADR-0012 A6).
 */
class PrunePublicContentMedia extends Command
{
    protected $signature = 'public-content:prune-media
        {--school= : ID sekolah}
        {--min-age=24 : Umur minimum berkas (jam) sebelum dianggap yatim}
        {--force : Hapus berkas yatim secara permanen}';

    protected $description = 'Laporkan atau hapus berkas media konten publik yang tidak dirujuk draft maupun snapshot.';

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $minAgeHours = max(0, (int) $this->option('min-age'));
        $cutoff = CarbonImmutable::now()->subHours($minAgeHours);
        $disk = Storage::disk('public');
        $schools = School::query()->when($this->option('school'), fn ($q, $id) => $q->whereKey($id))->get();

        foreach ($schools as $school) {
            $directory = 'public-content/'.$school->id;
            $files = $disk->exists($directory) ? $disk->allFiles($directory) : [];
            $referenced = $this->referencedPaths($school);

            $orphans = array_values(array_filter(
                $files,
                static function (string $file) use ($referenced, $disk, $minAgeHours, $cutoff): bool {
                    if (in_array($file, $referenced, true)) {
                        return false;
                    }
                    if ($minAgeHours > 0) {
                        $modifiedAt = CarbonImmutable::createFromTimestamp($disk->lastModified($file));
                        if ($modifiedAt->isAfter($cutoff)) {
                            return false;
                        }
                    }

                    return true;
                },
            ));

            $this->line(sprintf(
                'Sekolah #%d %s%s: %d berkas yatim dari %d total (min-age %d jam)',
                $school->id,
                $school->name,
                $force ? '' : ' (dry-run)',
                count($orphans),
                count($files),
                $minAgeHours,
            ));

            foreach ($orphans as $orphan) {
                $this->line('  - '.$orphan);
            }

            if ($force && $orphans !== []) {
                $disk->delete($orphans);
                $this->info(sprintf('  %d berkas yatim dihapus.', count($orphans)));
            }
        }

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function referencedPaths(School $school): array
    {
        $paths = [];

        foreach (PublicSection::query()->where('school_id', $school->id)->pluck('media_path') as $path) {
            if (is_string($path) && $path !== '') {
                $paths[] = ltrim($path, '/');
            }
        }

        $itemPaths = PublicSectionItem::query()
            ->whereHas('section', static fn ($q) => $q->where('school_id', $school->id))
            ->pluck('image_path');

        foreach ($itemPaths as $path) {
            if (is_string($path) && $path !== '') {
                $paths[] = ltrim($path, '/');
            }
        }

        foreach (PublicContentRevision::query()->where('school_id', $school->id)->get() as $revision) {
            if (! is_array($revision->snapshot)) {
                continue;
            }
            foreach ($revision->snapshot as $section) {
                if (! is_array($section)) {
                    continue;
                }
                if (is_string($section['media_path'] ?? null) && $section['media_path'] !== '') {
                    $paths[] = ltrim($section['media_path'], '/');
                }
                foreach ($section['items'] ?? [] as $item) {
                    if (is_array($item) && is_string($item['image_path'] ?? null) && $item['image_path'] !== '') {
                        $paths[] = ltrim($item['image_path'], '/');
                    }
                }
            }
        }

        return array_values(array_unique($paths));
    }
}
