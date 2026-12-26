<?php

declare(strict_types=1);

namespace App\Modules\Academic\Application\Services;

use App\Modules\Academic\Infrastructure\Models\Enrollment;
use App\Modules\Academic\Infrastructure\Models\LessonSession;
use App\Modules\Academic\Infrastructure\Models\Schedule;
use App\Modules\Academic\Infrastructure\Models\Term;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TeacherDashboardService
{
    private const DAY_NAMES = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function __construct(private readonly ScheduleService $scheduleService) {}

    /**
     * Agenda Senin sampai Minggu: pertemuan yang sudah tercatat, lalu jadwal terbit yang belum dibuka.
     *
     * @return list<array{date: string, is_today: bool, lessons: list<array<string, mixed>>}>
     */
    public function week(int $schoolId, ?Term $term, ?int $teacherId, CarbonImmutable $today): array
    {
        $days = collect(range(0, 6))->map(fn (int $offset): CarbonImmutable => $today->startOfWeek(CarbonImmutable::MONDAY)->addDays($offset));
        $sessions = collect();
        $schedules = collect();
        $totals = collect();

        if ($term && $teacherId) {
            $sessions = $this->sessions($schoolId, $term->id, $teacherId)
                ->whereDate('date', '>=', $days->first()->toDateString())
                ->whereDate('date', '<=', $days->last()->toDateString())
                ->with(['classGroup:id,name', 'subject:id,name', 'schedule:id,room'])
                ->withCount('attendanceRecords')
                ->get();
            $schedules = $this->publishedSchedules($schoolId, $term->id, $teacherId)
                ->with(['classGroup:id,name', 'subject:id,name'])
                ->get();
            $totals = $this->studentTotals($term->id, $sessions->pluck('class_group_id'));
        }

        return $days->map(function (CarbonImmutable $day) use ($today, $term, $sessions, $schedules, $totals): array {
            $date = $day->toDateString();
            $held = $sessions->filter(fn (LessonSession $session): bool => $session->date->toDateString() === $date);
            $planned = $this->isWithinTerm($term, $date)
                ? $schedules->where('day_of_week', $day->dayOfWeekIso)->reject(fn (Schedule $schedule): bool => $this->hasSession($held, $schedule))
                : collect();

            $lessons = $held->where('status', '!=', 'cancelled')
                ->map(fn (LessonSession $session): array => [
                    ...$this->lesson($session),
                    'room' => $session->schedule?->room,
                    'session_id' => $session->id,
                    'meeting_number' => $session->meeting_number,
                    'recorded' => (int) $session->attendance_records_count,
                    'total' => (int) $totals->get($session->class_group_id, 0),
                    'url' => $this->attendanceUrl($session),
                ])->toBase()
                ->concat($planned->map(fn (Schedule $schedule): array => [
                    ...$this->lesson($schedule),
                    'room' => $schedule->room,
                    'session_id' => null,
                    'meeting_number' => null,
                    'recorded' => 0,
                    'total' => 0,
                    'url' => "/akademik/jurnal?date={$date}",
                ]))
                ->sortBy('start_time')->values()->all();

            return ['date' => $date, 'is_today' => $date === $today->toDateString(), 'lessons' => $lessons];
        })->all();
    }

    /**
     * Pekerjaan akademik yang belum selesai. Nilai null berarti tidak ada yang perlu ditampilkan.
     *
     * @return array{attendance: ?array<string, mixed>, journals: ?array<string, mixed>, conflicts: ?array<string, mixed>}
     */
    public function unfinishedWork(int $schoolId, ?Term $term, ?int $teacherId, CarbonImmutable $today): array
    {
        if (! $term || ! $teacherId) {
            return ['attendance' => null, 'journals' => null, 'conflicts' => null];
        }

        return [
            'attendance' => $this->missingAttendance($schoolId, $term->id, $teacherId, $today),
            'journals' => $this->missingJournals($schoolId, $term->id, $teacherId, $today),
            'conflicts' => $this->ownConflicts($schoolId, $term->id, $teacherId),
        ];
    }

    /** @return ?array{state: string, date: string} */
    public function termNotice(?Term $term, CarbonImmutable $today): ?array
    {
        if (! $term || $this->isWithinTerm($term, $today->toDateString())) {
            return null;
        }

        return $term->end_date->toDateString() < $today->toDateString()
            ? ['state' => 'ended', 'date' => $term->end_date->toDateString()]
            : ['state' => 'upcoming', 'date' => $term->start_date->toDateString()];
    }

    /**
     * @param  Collection<int, int>  $classGroupIds
     * @return array<int, list<int>> Id pendaftaran aktif per rombel.
     */
    public function activeEnrollmentIds(int $termId, Collection $classGroupIds): array
    {
        return Enrollment::where('term_id', $termId)->where('status', 'active')
            ->whereIn('class_group_id', $classGroupIds->unique())
            ->toBase()->get(['id', 'class_group_id'])
            ->groupBy('class_group_id')
            ->map(fn (Collection $rows): array => $rows->pluck('id')->map(fn ($id): int => (int) $id)->all())
            ->all();
    }

    /** @return ?array<string, mixed> */
    private function missingAttendance(int $schoolId, int $termId, int $teacherId, CarbonImmutable $today): ?array
    {
        // Pertemuan lama yang terisi sebagian tidak ditagih: siswa bisa masuk rombel setelahnya.
        $sessions = $this->sessions($schoolId, $termId, $teacherId)
            ->where('status', '!=', 'cancelled')
            ->whereDate('date', '<=', $today->toDateString())
            ->where(fn (Builder $query) => $query->whereDoesntHave('attendanceRecords')->orWhereDate('date', $today->toDateString()))
            ->with(['classGroup:id,name', 'subject:id,name'])
            ->withCount('attendanceRecords')
            ->orderByDesc('date')->orderBy('start_time')
            ->get();
        $totals = $this->studentTotals($termId, $sessions->pluck('class_group_id'));
        $missing = fn (LessonSession $session): int => max(0, (int) $totals->get($session->class_group_id, 0) - (int) $session->attendance_records_count);
        $open = $sessions->filter(fn (LessonSession $session): bool => $missing($session) > 0)->values();

        if ($open->isEmpty()) {
            return null;
        }

        $first = $open->first();
        $when = $first->date->toDateString() === $today->toDateString() ? 'hari ini' : $first->date->locale('id')->translatedFormat('j M');
        $label = "{$first->subject?->name} {$first->classGroup?->name}, {$when}";

        return [
            'key' => 'attendance',
            'count' => (int) $open->sum($missing),
            'detail' => $open->count() > 1 ? "{$label}, dan ".($open->count() - 1).' pertemuan lain' : $label,
            'url' => $this->attendanceUrl($first),
        ];
    }

    /** @return ?array<string, mixed> */
    private function missingJournals(int $schoolId, int $termId, int $teacherId, CarbonImmutable $today): ?array
    {
        $pending = $this->sessions($schoolId, $termId, $teacherId)
            ->where('status', '!=', 'cancelled')
            ->whereDate('date', '<=', $today->toDateString())
            ->whereDoesntHave('journal')
            ->toBase()->selectRaw('COUNT(*) as total, MIN(date) as oldest')->first();

        if (! $pending || (int) $pending->total === 0) {
            return null;
        }

        return [
            'key' => 'journals',
            'count' => (int) $pending->total,
            'detail' => 'Paling lama '.CarbonImmutable::parse($pending->oldest)->locale('id')->translatedFormat('j M Y'),
            'url' => '/akademik/jurnal?journal_status=pending',
        ];
    }

    /** @return ?array<string, mixed> */
    private function ownConflicts(int $schoolId, int $termId, int $teacherId): ?array
    {
        $ownIds = $this->publishedSchedules($schoolId, $termId, $teacherId)->pluck('id')->all();
        if ($ownIds === []) {
            return null;
        }

        $conflicts = array_values(array_filter(
            $this->scheduleService->conflictsForTerm($termId),
            fn (array $conflict): bool => array_intersect(array_column($conflict['sessions'], 'id'), $ownIds) !== []
        ));
        if ($conflicts === []) {
            return null;
        }

        [$first, $second] = $conflicts[0]['sessions'];
        $label = self::DAY_NAMES[$conflicts[0]['day_of_week']].", {$first['subject_name']} {$first['class_name']} dan {$second['subject_name']} {$second['class_name']}";

        return ['key' => 'conflicts', 'count' => count($conflicts), 'detail' => $label, 'url' => '/akademik/jadwal'];
    }

    /** @return Builder<LessonSession> */
    private function sessions(int $schoolId, int $termId, int $teacherId): Builder
    {
        return LessonSession::query()->where('school_id', $schoolId)->where('term_id', $termId)->where('teacher_id', $teacherId);
    }

    /** @return Builder<Schedule> */
    private function publishedSchedules(int $schoolId, int $termId, int $teacherId): Builder
    {
        return Schedule::query()->where('school_id', $schoolId)->where('term_id', $termId)
            ->where('teacher_id', $teacherId)->where('status', 'published');
    }

    /**
     * Jumlah siswa per rombel, dengan cakupan yang sama seperti halaman Presensi.
     *
     * @param  Collection<int, int>  $classGroupIds
     * @return Collection<int, int>
     */
    private function studentTotals(int $termId, Collection $classGroupIds): Collection
    {
        if ($classGroupIds->isEmpty()) {
            return collect();
        }

        return Enrollment::where('term_id', $termId)->whereIn('class_group_id', $classGroupIds->unique())
            ->toBase()->selectRaw('class_group_id, COUNT(*) as total')->groupBy('class_group_id')
            ->pluck('total', 'class_group_id');
    }

    /** @param Collection<int, LessonSession> $sessions */
    private function hasSession(Collection $sessions, Schedule $schedule): bool
    {
        return $sessions->contains(fn (LessonSession $session): bool => $session->schedule_id === $schedule->id
            || ($session->schedule_id === null
                && $session->class_group_id === $schedule->class_group_id
                && $session->subject_id === $schedule->subject_id
                && $this->clock($session->start_time) === $this->clock($schedule->start_time)));
    }

    private function isWithinTerm(?Term $term, string $date): bool
    {
        return $term !== null && $term->start_date->toDateString() <= $date && $term->end_date->toDateString() >= $date;
    }

    /** @return array<string, mixed> */
    private function lesson(LessonSession|Schedule $slot): array
    {
        return [
            'key' => ($slot instanceof LessonSession ? 'session-' : 'schedule-').$slot->id,
            'class_name' => $slot->classGroup?->name,
            'subject_name' => $slot->subject?->name,
            'start_time' => $this->clock($slot->start_time),
            'end_time' => $this->clock($slot->end_time),
        ];
    }

    private function clock(?string $time): string
    {
        return substr((string) $time, 0, 5);
    }

    private function attendanceUrl(LessonSession $session): string
    {
        return '/akademik/presensi?'.http_build_query([
            'class_group_id' => $session->class_group_id,
            'subject_id' => $session->subject_id,
            'month' => $session->date->format('Y-m'),
            'session_id' => $session->id,
        ]);
    }
}
