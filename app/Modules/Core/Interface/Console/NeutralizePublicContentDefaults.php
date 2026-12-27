<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Console;

use App\Modules\Core\Application\Services\LegacyClaimNeutralizer;
use App\Modules\Core\Infrastructure\Models\School;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

class NeutralizePublicContentDefaults extends Command
{
    private const PREVIEW_LENGTH = 70;

    protected $signature = 'public-content:neutralize-defaults
        {--school= : ID sekolah}
        {--keep-prayer-times : Jangan kosongkan jadwal salat yang sama dengan jam bawaan lama}
        {--force : Terapkan perubahan; tanpa opsi ini hanya laporan}
        {--restore= : Kembalikan nilai lama dari berkas cadangan}';

    protected $description = 'Laporkan atau ganti teks klaim bawaan lama yang masih tersimpan di konten publik.';

    public function handle(LegacyClaimNeutralizer $neutralizer): int
    {
        $backup = $this->option('restore');
        if (is_string($backup) && $backup !== '') {
            return $this->restore($neutralizer, $backup);
        }

        $schools = School::query()->when($this->option('school'), fn ($q, $id) => $q->whereKey($id))->get();
        if ($schools->isEmpty()) {
            $this->error('Sekolah tidak ditemukan.');

            return self::FAILURE;
        }
        foreach ($schools as $school) {
            $this->process($neutralizer, $school);
        }

        return self::SUCCESS;
    }

    private function process(LegacyClaimNeutralizer $neutralizer, School $school): void
    {
        $force = (bool) $this->option('force');
        $includePrayerTimes = ! $this->option('keep-prayer-times');
        $result = $force
            ? $neutralizer->apply($school, $includePrayerTimes)
            : ['changes' => $neutralizer->plan($school, $includePrayerTimes), 'backup' => null];

        $this->line(sprintf('Sekolah #%d %s%s: %d isian %s', $school->id, $school->name, $force ? '' : ' (hanya laporan)',
            count($result['changes']), $force ? 'diganti' : 'akan diganti'));
        foreach ($result['changes'] as $change) {
            $this->line(sprintf('  - %s: %s => %s', $change['label'], $this->preview($change['old']), $this->preview($change['new'])));
        }
        if ($result['backup'] !== null) {
            $this->info('  Cadangan: '.$result['backup']);
        }
        foreach ($neutralizer->leftovers($school->refresh(), $result['changes']) as $label) {
            $this->warn('  perlu ditinjau manual: '.$label);
        }
        foreach ($neutralizer->revisionsWithClaims($school) as $label) {
            $this->warn('  tidak diubah, tinjau lalu terbitkan ulang: '.$label);
        }
    }

    private function restore(LegacyClaimNeutralizer $neutralizer, string $backup): int
    {
        try {
            $result = $neutralizer->restore($backup);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
        $this->info(sprintf('Sekolah #%d: %d isian dikembalikan.', $result['school_id'], count($result['restored'])));
        foreach ($result['skipped'] as $label) {
            $this->warn('  dilewati karena sudah diubah: '.$label);
        }

        return self::SUCCESS;
    }

    private function preview(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '(kosong)';
        }

        return Str::limit(is_string($value) ? $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE), self::PREVIEW_LENGTH);
    }
}
