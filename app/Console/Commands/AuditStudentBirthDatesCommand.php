<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Core\Infrastructure\Models\AuditEvent;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class AuditStudentBirthDatesCommand extends Command
{
    protected $signature = 'school:audit-student-birth-dates {school : ID sekolah}';

    protected $description = 'Daftar ID siswa dengan penurunan tanggal lahir satu hari pada log audit';

    public function handle(): int
    {
        $school = filter_var($this->argument('school'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($school === false) {
            $this->error('ID sekolah harus berupa bilangan bulat positif.');

            return self::INVALID;
        }

        $count = 0;
        $redacted = 0;
        $events = AuditEvent::query()
            ->where('school_id', $school)
            ->where('target_type', 'student')
            ->where('event_type', 'academic.student.updated')
            ->lazyById();

        foreach ($events as $event) {
            if (in_array('[REDACTED]', [$event->old_values['birth_date'] ?? null, $event->new_values['birth_date'] ?? null], true)) {
                $redacted++;

                continue;
            }

            $before = $this->calendarDate($event->old_values['birth_date'] ?? null);
            $after = $this->calendarDate($event->new_values['birth_date'] ?? null);

            if ($before && $after && $before->subDay()->isSameDay($after)) {
                $this->line("Siswa {$event->target_id} · audit {$event->id}");
                $count++;
            }
        }

        $this->info("Jumlah peristiwa yang perlu diperiksa: {$count}");
        $this->info("Peristiwa dengan tanggal disamarkan: {$redacted}");

        return self::SUCCESS;
    }

    private function calendarDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}(?:T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z)?$/D', $value)) {
            return null;
        }

        $timezone = config('app.timezone');

        return CarbonImmutable::parse($value, $timezone)->setTimezone($timezone);
    }
}
