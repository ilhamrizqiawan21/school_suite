<?php

declare(strict_types=1);

namespace App\Modules\Academic\Application\Services;

use App\Modules\Academic\Infrastructure\Models\ClassGroup;
use App\Modules\Academic\Infrastructure\Models\Enrollment;
use App\Modules\Academic\Infrastructure\Models\Student;
use App\Modules\Academic\Infrastructure\Models\Teacher;
use App\Modules\Academic\Infrastructure\Models\TeacherAttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\TeachingAssignment;
use App\Modules\Academic\Infrastructure\Models\Term;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class SchoolReadinessService
{
    private const NAMES_SHOWN = 4;

    /**
     * Kelengkapan tiap rombel pada semester aktif.
     *
     * @return list<array{id: int, name: string, capacity: int, homeroom_name: ?string, students: int, accounts: int, subjects: int, scheduled: int}>
     */
    public function classes(int $schoolId, ?Term $term): array
    {
        if (! $term) {
            return [];
        }

        $classes = ClassGroup::where('school_id', $schoolId)->where('academic_year_id', $term->academic_year_id)
            ->with('homeroomTeacher:id,name')->orderBy('grade_level')->orderBy('name')
            ->get(['id', 'name', 'capacity', 'homeroom_teacher_id']);
        $students = Enrollment::query()->join('students', 'students.id', '=', 'enrollments.student_id')
            ->where('enrollments.term_id', $term->id)->where('enrollments.status', 'active')
            ->where('students.school_id', $schoolId)->where('students.status', 'active')
            ->toBase()->selectRaw('enrollments.class_group_id, COUNT(*) as total, COUNT(students.user_id) as accounts')
            ->groupBy('enrollments.class_group_id')->get()->keyBy('class_group_id');
        $subjects = $this->subjectCoverage($schoolId, $term);

        return $classes->map(fn (ClassGroup $class): array => [
            'id' => $class->id,
            'name' => $class->name,
            'capacity' => (int) $class->capacity,
            'homeroom_name' => $class->homeroomTeacher?->name,
            'students' => (int) ($students->get($class->id)?->total ?? 0),
            'accounts' => (int) ($students->get($class->id)?->accounts ?? 0),
            'subjects' => (int) ($subjects->get($class->id)?->subjects ?? 0),
            'scheduled' => (int) ($subjects->get($class->id)?->scheduled ?? 0),
        ])->values()->all();
    }

    /**
     * Mapel yang ditugaskan dan yang sudah punya jadwal terbit, per rombel.
     *
     * @return Collection<int, object{class_group_id: int, subjects: int, scheduled: int}>
     */
    public function subjectCoverage(int $schoolId, Term $term): Collection
    {
        return TeachingAssignment::query()
            ->join('class_groups', 'class_groups.id', '=', 'teaching_assignments.class_group_id')
            ->leftJoin('schedules', fn ($join) => $join
                ->on('schedules.class_group_id', '=', 'teaching_assignments.class_group_id')
                ->on('schedules.subject_id', '=', 'teaching_assignments.subject_id')
                ->on('schedules.term_id', '=', 'teaching_assignments.term_id')
                ->where('schedules.status', 'published'))
            ->where('teaching_assignments.term_id', $term->id)->where('class_groups.school_id', $schoolId)
            ->toBase()->selectRaw('teaching_assignments.class_group_id, COUNT(DISTINCT teaching_assignments.subject_id) as subjects, COUNT(DISTINCT schedules.subject_id) as scheduled')
            ->groupBy('teaching_assignments.class_group_id')->get()->keyBy('class_group_id');
    }

    /** @return ?array{key: string, count: int, detail: string, url: string} */
    public function unassignedStudents(int $schoolId, ?Term $term): ?array
    {
        if (! $term) {
            return null;
        }

        // Cakupan yang sama dengan tab "Tanpa rombel" di Data siswa.
        $query = Student::where('school_id', $schoolId)->where('status', 'active')
            ->whereDoesntHave('enrollments', fn ($enrollments) => $enrollments->where('term_id', $term->id));
        $count = (clone $query)->count();

        return $count === 0 ? null : [
            'key' => 'unassigned',
            'count' => $count,
            'detail' => $this->nameList($query->orderBy('name')->limit(self::NAMES_SHOWN)->pluck('name'), $count, 'siswa'),
            'url' => '/akademik/siswa?status=unassigned',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $classes  Hasil classes().
     * @return ?array{key: string, count: int, detail: string, url: string}
     */
    public function classesWithoutHomeroom(array $classes): ?array
    {
        $missing = collect($classes)->whereNull('homeroom_name');

        return $missing->isEmpty() ? null : [
            'key' => 'homeroom',
            'count' => $missing->count(),
            'detail' => $this->nameList($missing->pluck('name')->take(self::NAMES_SHOWN), $missing->count(), 'rombel'),
            'url' => '/akademik/kelas',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $classes  Hasil classes().
     * @return ?array{key: string, count: int, detail: string, url: string}
     */
    public function unscheduledSubjects(array $classes): ?array
    {
        $missing = collect($classes)->filter(fn (array $class): bool => $class['subjects'] > $class['scheduled'])
            ->sortByDesc(fn (array $class): int => $class['subjects'] - $class['scheduled'])->values();

        return $missing->isEmpty() ? null : [
            'key' => 'schedules',
            'count' => (int) $missing->sum(fn (array $class): int => $class['subjects'] - $class['scheduled']),
            'detail' => $this->nameList($missing->pluck('name')->take(self::NAMES_SHOWN), $missing->count(), 'rombel'),
            'url' => '/akademik/jadwal?class_group_id='.$missing->first()['id'],
        ];
    }

    /** @return ?array{key: string, count: int, detail: string, url: string} */
    public function unrecordedTeachers(int $schoolId, ?Term $term, CarbonImmutable $today): ?array
    {
        $date = $today->toDateString();
        // Di luar semester dan pada hari Minggu tidak ada absensi yang ditagih.
        if (! $term || $today->isSunday() || $date < $term->start_date->toDateString() || $date > $term->end_date->toDateString()) {
            return null;
        }

        $teachers = Teacher::where('school_id', $schoolId)->where('is_active', true)->pluck('id');
        $recorded = TeacherAttendanceRecord::where('school_id', $schoolId)->whereDate('date', $date)
            ->whereIn('teacher_id', $teachers)->distinct()->count('teacher_id');
        $count = $teachers->count() - $recorded;

        return $count <= 0 ? null : [
            'key' => 'teacher_attendance',
            'count' => $count,
            'detail' => "dari {$teachers->count()} guru aktif",
            'url' => '/akademik/absensi-guru',
        ];
    }

    /** @param Collection<int, string> $names */
    private function nameList(Collection $names, int $total, string $unit): string
    {
        $rest = $total - $names->count();

        return $names->implode(', ').($rest > 0 ? ", dan {$rest} {$unit} lain" : '');
    }
}
