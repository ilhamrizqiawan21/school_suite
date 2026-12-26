<?php

declare(strict_types=1);

namespace App\Modules\Academic\Application\Services;

use App\Modules\Academic\Infrastructure\Models\AttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\Enrollment;
use App\Modules\Academic\Infrastructure\Models\Schedule;
use App\Modules\Academic\Infrastructure\Models\TeachingAssignment;
use App\Modules\Academic\Infrastructure\Models\Term;
use Carbon\CarbonImmutable;

class StudentDashboardService
{
    private const DAYS_AHEAD = 7;

    private const DAYS_SHOWN = 2;

    private const RECENT_RECORDS = 10;

    /**
     * Dua hari belajar terdekat. Pelajaran hari ini yang sudah usai tidak ikut.
     *
     * @return list<array{date: string, is_today: bool, lessons: list<array<string, mixed>>}>
     */
    public function upcomingDays(Term $term, int $classGroupId, CarbonImmutable $now): array
    {
        $schedules = Schedule::where('term_id', $term->id)->where('class_group_id', $classGroupId)->where('status', 'published')
            ->with(['subject:id,name', 'teacher:id,name'])->orderBy('start_time')->get();

        return collect(range(0, self::DAYS_AHEAD - 1))
            ->map(fn (int $offset): CarbonImmutable => $now->startOfDay()->addDays($offset))
            ->filter(fn (CarbonImmutable $day): bool => $day->toDateString() >= $term->start_date->toDateString()
                && $day->toDateString() <= $term->end_date->toDateString())
            ->map(fn (CarbonImmutable $day): array => [
                'date' => $day->toDateString(),
                'is_today' => $day->isSameDay($now),
                'lessons' => $schedules->where('day_of_week', $day->dayOfWeekIso)
                    ->reject(fn (Schedule $schedule): bool => $day->isSameDay($now) && $this->clock($schedule->end_time) <= $now->format('H:i'))
                    ->map(fn (Schedule $schedule): array => [
                        'id' => $schedule->id,
                        'subject_name' => $schedule->subject?->name,
                        'teacher_name' => $schedule->teacher?->name,
                        'start_time' => $this->clock($schedule->start_time),
                        'end_time' => $this->clock($schedule->end_time),
                        'room' => $schedule->room,
                    ])->values()->all(),
            ])
            ->filter(fn (array $day): bool => $day['lessons'] !== [])
            ->take(self::DAYS_SHOWN)->values()->all();
    }

    /** @return array{present: int, total: int, recent: list<array{date: string, status: string}>} */
    public function attendance(Enrollment $enrollment): array
    {
        $counts = AttendanceRecord::where('enrollment_id', $enrollment->id)->toBase()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present")->first();
        $recent = AttendanceRecord::where('enrollment_id', $enrollment->id)
            ->orderByDesc('date')->orderByDesc('id')->limit(self::RECENT_RECORDS)->get(['id', 'date', 'status']);

        return [
            'present' => (int) ($counts?->present ?? 0),
            'total' => (int) ($counts?->total ?? 0),
            'recent' => $recent->reverse()->map(fn (AttendanceRecord $record): array => [
                'date' => CarbonImmutable::parse($record->date)->toDateString(),
                'status' => (string) $record->status,
            ])->values()->all(),
        ];
    }

    /** @return array<int, ?string> Nama mapel per id penugasan di rombel siswa. */
    public function subjectsByAssignment(Enrollment $enrollment): array
    {
        return TeachingAssignment::where('term_id', $enrollment->term_id)->where('class_group_id', $enrollment->class_group_id)
            ->with('subject:id,name')->get()
            ->mapWithKeys(fn (TeachingAssignment $assignment): array => [$assignment->id => $assignment->subject?->name])->all();
    }

    private function clock(?string $time): string
    {
        return substr((string) $time, 0, 5);
    }
}
