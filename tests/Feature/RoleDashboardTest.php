<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Infrastructure\Models\AcademicYear;
use App\Modules\Academic\Infrastructure\Models\AttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\ClassGroup;
use App\Modules\Academic\Infrastructure\Models\Enrollment;
use App\Modules\Academic\Infrastructure\Models\Schedule;
use App\Modules\Academic\Infrastructure\Models\Student;
use App\Modules\Academic\Infrastructure\Models\Subject;
use App\Modules\Academic\Infrastructure\Models\Teacher;
use App\Modules\Academic\Infrastructure\Models\TeacherAttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\TeachingAssignment;
use App\Modules\Academic\Infrastructure\Models\Term;
use App\Modules\Admissions\Infrastructure\Models\AdmissionPeriod;
use App\Modules\Assessment\Infrastructure\Models\Exam;
use App\Modules\Assessment\Infrastructure\Models\ExamAttempt;
use App\Modules\Core\Domain\RoleEnum;
use App\Modules\Core\Infrastructure\Models\LoginAttemptLog;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Learning\Infrastructure\Models\AssignmentSubmission;
use App\Modules\Learning\Infrastructure\Models\LearningAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Selasa 27 Oktober 2026 pukul 08.00, di dalam semester aktif. */
class RoleDashboardTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private School $otherSchool;

    private Term $term;

    private Teacher $teacher;

    private ClassGroup $fullClass;

    private ClassGroup $emptyClass;

    /** @var array<string, TeachingAssignment> */
    private array $assignments = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-27 08:00:00', 'Asia/Jakarta'));

        $this->school = School::create(['name' => 'SMP Uji', 'npsn' => '88880001', 'level' => 'SMP']);
        $this->otherSchool = School::create(['name' => 'SMP Lain', 'npsn' => '88880002', 'level' => 'SMP']);
        $year = AcademicYear::create(['school_id' => $this->school->id, 'name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true]);
        $this->term = Term::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'start_date' => '2026-07-01', 'end_date' => '2026-12-20', 'is_active' => true]);
        $this->teacher = Teacher::create(['school_id' => $this->school->id, 'name' => 'Guru A', 'is_active' => true]);
        $this->fullClass = $this->createClass('VII-A', ['capacity' => 1, 'homeroom_teacher_id' => $this->teacher->id]);
        $this->emptyClass = $this->createClass('VII-B', ['capacity' => 32]);

        foreach (['IPA', 'MTK'] as $code) {
            $subject = Subject::create(['school_id' => $this->school->id, 'name' => $code, 'code' => $code]);
            $this->assignments[$code] = TeachingAssignment::create(['teacher_id' => $this->teacher->id, 'subject_id' => $subject->id, 'class_group_id' => $this->fullClass->id, 'term_id' => $this->term->id]);
        }
    }

    public function test_admin_overview_lists_only_unfinished_setup_with_real_counts(): void
    {
        $this->createSchedule('IPA', 2, '08:00', '09:00');
        $this->createSchedule('MTK', 3, '08:00', '09:00', ['status' => 'draft']);
        $this->createStudent('Fajar Hidayat', null);
        $this->createStudent('Siswa Lulus', null, ['status' => 'graduated']);
        $this->createStudent('Siswa Sekolah Lain', null, ['school_id' => $this->otherSchool->id]);
        $this->createApplicants(['registered', 'needs_revision', 'accepted']);

        $this->actingAs($this->createUser(RoleEnum::ADMIN))->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.admin_overview.term_notice', null)
            ->where('stats.admin_overview.todos.0', ['key' => 'unassigned', 'count' => 1, 'detail' => 'Fajar Hidayat', 'url' => '/akademik/siswa?status=unassigned'])
            ->where('stats.admin_overview.todos.1', ['key' => 'homeroom', 'count' => 1, 'detail' => 'VII-B', 'url' => '/akademik/kelas'])
            ->where('stats.admin_overview.todos.2', ['key' => 'schedules', 'count' => 1, 'detail' => 'VII-A', 'url' => "/akademik/jadwal?class_group_id={$this->fullClass->id}"])
            ->where('stats.admin_overview.todos.3', ['key' => 'admissions', 'count' => 2, 'detail' => '1 berkas baru, 1 menunggu perbaikan', 'url' => '/spmb/pendaftar'])
            ->has('stats.admin_overview.todos', 4)
        );
    }

    public function test_admin_overview_is_empty_when_everything_is_ready_and_flags_an_ended_term(): void
    {
        $this->emptyClass->delete();
        $this->createSchedule('IPA', 2, '08:00', '09:00');
        $this->createSchedule('MTK', 3, '08:00', '09:00');
        $this->travelTo(Carbon::parse('2026-12-26 08:00:00', 'Asia/Jakarta'));

        $this->actingAs($this->createUser(RoleEnum::ADMIN))->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.admin_overview.todos', [])
            ->where('stats.admin_overview.term_notice', ['state' => 'ended', 'date' => '2026-12-20'])
        );
        $this->actingAs($this->createUser(RoleEnum::PRINCIPAL, 'kepsek_akhir'))->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.principal_overview.term_notice.state', 'ended')
        );
    }

    public function test_admin_sees_failed_logins_of_the_last_day_and_never_those_of_another_school(): void
    {
        $admin = $this->createUser(RoleEnum::ADMIN);
        foreach ([
            [$this->school->id, 'failed', now()->subHour()],
            [null, 'failed', now()->subHours(2)],
            [$this->school->id, 'success', now()->subHour()],
            [$this->school->id, 'failed', now()->subDays(2)],
            [$this->otherSchool->id, 'failed', now()->subHour()],
        ] as [$schoolId, $status, $createdAt]) {
            LoginAttemptLog::create(['school_id' => $schoolId, 'user_id' => $schoolId === $this->school->id ? $admin->id : null, 'identity_hash' => str_repeat('a', 64),
                'status' => $status, 'reason' => $status === 'failed' ? 'invalid_credentials' : null, 'ip_address' => '10.0.0.1', 'created_at' => $createdAt]);
        }

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.admin_overview.logins.failed', 2)
            ->where('stats.admin_overview.logins.succeeded', 1)
            ->has('stats.admin_overview.logins.items', 2)
            ->where('stats.admin_overview.logins.items.0.user_name', $admin->name)
            ->where('stats.admin_overview.logins.items.1.user_name', null)
        );
    }

    public function test_operator_overview_shows_readiness_per_class(): void
    {
        $this->createSchedule('IPA', 2, '08:00', '09:00');
        $this->createSchedule('IPA', 4, '08:00', '09:00');
        $account = $this->createUser(RoleEnum::STUDENT, 'siswa.a');
        $this->createStudent('Siswa A', $this->fullClass, ['user_id' => $account->id]);
        $this->createStudent('Siswa B', $this->fullClass);
        $this->createStudent('Siswa Keluar', $this->fullClass, ['status' => 'transferred']);
        $second = Teacher::create(['school_id' => $this->school->id, 'name' => 'Guru B', 'is_active' => true]);
        TeacherAttendanceRecord::create(['school_id' => $this->school->id, 'teacher_id' => $second->id, 'date' => '2026-10-27', 'status' => 'present']);

        $this->actingAs($this->createUser(RoleEnum::OPERATOR))->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->missing('stats.admin_overview')
            ->where('stats.operator_overview.classes.0', [
                'id' => $this->fullClass->id, 'name' => 'VII-A', 'capacity' => 1, 'homeroom_name' => 'Guru A',
                'students' => 2, 'accounts' => 1, 'subjects' => 2, 'scheduled' => 1,
            ])
            ->where('stats.operator_overview.classes.1.homeroom_name', null)
            ->where('stats.operator_overview.classes.1.subjects', 0)
            ->has('stats.operator_overview.classes', 2)
            ->where('stats.operator_overview.todos', [['key' => 'teacher_attendance', 'count' => 1, 'detail' => 'dari 2 guru aktif', 'url' => '/akademik/absensi-guru']])
        );
    }

    public function test_operator_is_not_asked_for_teacher_attendance_on_sunday_or_after_the_term(): void
    {
        $operator = $this->createUser(RoleEnum::OPERATOR);
        foreach (['2026-10-25 08:00:00', '2026-12-26 08:00:00'] as $moment) {
            $this->travelTo(Carbon::parse($moment, 'Asia/Jakarta'));
            $this->actingAs($operator)->get('/dashboard')->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('stats.operator_overview.todos', []));
        }
    }

    public function test_principal_overview_compares_classes_from_the_lowest_attendance_and_counts_schedules(): void
    {
        $this->createSchedule('IPA', 2, '08:00', '09:00');
        $third = $this->createClass('VII-C');
        $low = $this->createStudent('Siswa Rendah', $this->emptyClass);
        $high = $this->createStudent('Siswa Tinggi', $this->fullClass);
        foreach ([[$low, '2026-10-20', 'absent'], [$low, '2026-10-21', 'present'], [$high, '2026-10-20', 'present']] as [$enrollment, $date, $status]) {
            AttendanceRecord::create(['school_id' => $this->school->id, 'enrollment_id' => $enrollment->id, 'date' => $date, 'type' => 'daily', 'status' => $status]);
        }

        $this->actingAs($this->createUser(RoleEnum::PRINCIPAL))->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.principal_overview.attendance_threshold', 90)
            ->where('stats.principal_overview.attendance_by_class', [
                ['id' => $this->emptyClass->id, 'name' => 'VII-B', 'present' => 1, 'total' => 2, 'rate' => 50],
                ['id' => $this->fullClass->id, 'name' => 'VII-A', 'present' => 1, 'total' => 1, 'rate' => 100],
                ['id' => $third->id, 'name' => 'VII-C', 'present' => 0, 'total' => 0, 'rate' => null],
            ])
            ->where('stats.principal_overview.activity.operator', ['subjects_total' => 2, 'subjects_scheduled' => 1])
        );
    }

    public function test_student_sees_the_next_lessons_and_skips_the_ones_already_over(): void
    {
        [$user] = $this->createStudentAccount();
        $this->createSchedule('IPA', 2, '06:30', '07:30');
        $this->createSchedule('MTK', 2, '09:00', '10:00', ['room' => 'Ruang 1']);
        $this->createSchedule('IPA', 3, '08:00', '09:00', ['status' => 'draft']);
        $this->createSchedule('IPA', 4, '10:00', '11:00');

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.student_overview.class_name', 'VII-A')
            ->has('stats.student_overview.days', 2)
            ->where('stats.student_overview.days.0.date', '2026-10-27')
            ->where('stats.student_overview.days.0.is_today', true)
            ->has('stats.student_overview.days.0.lessons', 1)
            ->where('stats.student_overview.days.0.lessons.0.subject_name', 'MTK')
            ->where('stats.student_overview.days.0.lessons.0.teacher_name', 'Guru A')
            ->where('stats.student_overview.days.0.lessons.0.room', 'Ruang 1')
            ->where('stats.student_overview.days.1.date', '2026-10-29')
        );

        $this->travelTo(Carbon::parse('2026-12-26 08:00:00', 'Asia/Jakarta'));
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.student_overview.days', [])
            ->where('stats.student_overview.term_notice.state', 'ended')
        );
    }

    public function test_student_work_contains_only_what_can_still_be_done(): void
    {
        [$user, $enrollment] = $this->createStudentAccount();
        $open = $this->createTask('Tugas terbuka', ['due_at' => now()->addDays(3)]);
        $late = $this->createTask('Tugas terlambat', ['due_at' => now()->subDay(), 'allow_late' => true]);
        $this->createTask('Tugas tertutup', ['due_at' => now()->subDay(), 'allow_late' => false]);
        $revision = $this->createTask('Tugas revisi', ['due_at' => now()->addDays(2), 'revision_limit' => 1]);
        $exhausted = $this->createTask('Revisi habis', ['revision_limit' => 1]);
        $waiting = $this->createTask('Sudah dikirim');
        $this->createTask('Belum terbit', ['published_at' => null]);
        $this->createTask('Terbit besok', ['published_at' => now()->addDay()]);
        $submission = ['enrollment_id' => $enrollment->id, 'status' => 'submitted', 'submitted_at' => now()];
        AssignmentSubmission::create([...$submission, 'learning_assignment_id' => $revision->id, 'review_status' => 'needs_revision', 'revision_count' => 0]);
        AssignmentSubmission::create([...$submission, 'learning_assignment_id' => $exhausted->id, 'review_status' => 'needs_revision', 'revision_count' => 1]);
        AssignmentSubmission::create([...$submission, 'learning_assignment_id' => $waiting->id, 'review_status' => 'pending']);

        $live = $this->createExam('Kuis dibuka', now()->subHour(), now()->addDay());
        $running = $this->createExam('Kuis berjalan', now()->subHour(), now()->addHours(5));
        $this->createExam('Kuis nanti', now()->addDays(4), now()->addDays(5));
        $this->createExam('Kuis lewat', now()->subDays(2), now()->subDay());
        $this->createExam('Kuis rancangan', now()->subHour(), now()->addDay(), 'draft');
        $done = $this->createExam('Kuis selesai', now()->subHour(), now()->addDay());
        $attempt = $this->createAttempt($running, $enrollment, 'in_progress');
        $this->createAttempt($done, $enrollment, 'submitted');
        $expired = $this->createExam('Kuis habis waktu', now()->subHours(3), now()->addDay());
        $this->createAttempt($expired, $enrollment, 'in_progress')->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.student_overview.work', fn ($work) => collect($work)->map(fn ($item) => [$item['title'], $item['state'], $item['url']])->all() === [
                ['Kuis berjalan', 'exam_running', "/ujian/attempt/{$attempt->id}"],
                ['Tugas terlambat', 'assignment_late', "/siswa/tugas/{$late->id}"],
                [$live->title, 'exam_open', '/ujian'],
                ['Tugas revisi', 'assignment_revision', "/siswa/tugas/{$revision->id}"],
                ['Tugas terbuka', 'assignment_open', "/siswa/tugas/{$open->id}"],
                ['Kuis nanti', 'exam_upcoming', '/ujian'],
            ])
            ->where('stats.student_overview.awaiting_review', 1)
        );
    }

    public function test_student_attendance_lists_the_latest_records_in_date_order(): void
    {
        [$user, $enrollment] = $this->createStudentAccount();
        foreach (range(1, 12) as $day) {
            AttendanceRecord::create(['school_id' => $this->school->id, 'enrollment_id' => $enrollment->id, 'date' => sprintf('2026-10-%02d', $day), 'type' => 'daily', 'status' => $day === 12 ? 'sick' : 'present']);
        }

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.student_overview.attendance.present', 11)
            ->where('stats.student_overview.attendance.total', 12)
            ->has('stats.student_overview.attendance.recent', 10)
            ->where('stats.student_overview.attendance.recent.0.date', '2026-10-03')
            ->where('stats.student_overview.attendance.recent.9', ['date' => '2026-10-12', 'status' => 'sick'])
        );
    }

    public function test_dashboards_still_open_without_an_active_term_or_a_class(): void
    {
        $student = $this->createUser(RoleEnum::STUDENT, 'siswa.lepas');
        $this->actingAs($student)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('stats.student_overview.class_name', null)
            ->where('stats.student_overview.days', [])
            ->where('stats.student_overview.work', []));

        $this->term->update(['is_active' => false]);
        foreach ([RoleEnum::ADMIN, RoleEnum::OPERATOR, RoleEnum::PRINCIPAL] as $role) {
            $this->actingAs($this->createUser($role))->get('/dashboard')->assertOk();
        }
    }

    private function createUser(RoleEnum $role, ?string $username = null): User
    {
        $record = Role::firstOrCreate(['name' => $role->value], ['label' => $role->value, 'is_system' => true]);
        $username ??= 'akun.'.$role->value;

        return User::create(['school_id' => $this->school->id, 'role_id' => $record->id, 'name' => 'Akun '.$username, 'username' => $username,
            'email' => $username.'@school.test', 'password' => 'secret123', 'is_active' => true]);
    }

    /** @param array<string, mixed> $overrides */
    private function createClass(string $name, array $overrides = []): ClassGroup
    {
        return ClassGroup::create(['school_id' => $this->school->id, 'academic_year_id' => $this->term->academic_year_id, 'name' => $name, 'grade_level' => 7, ...$overrides]);
    }

    /** @param array<string, mixed> $overrides */
    private function createStudent(string $name, ?ClassGroup $class, array $overrides = []): ?Enrollment
    {
        $student = Student::create(['school_id' => $this->school->id, 'name' => $name, 'nis' => 'RD-'.(Student::count() + 1), 'status' => 'active', ...$overrides]);

        return $class ? Enrollment::create(['student_id' => $student->id, 'class_group_id' => $class->id, 'term_id' => $this->term->id, 'status' => 'active']) : null;
    }

    /** @return array{User, Enrollment} */
    private function createStudentAccount(): array
    {
        $user = $this->createUser(RoleEnum::STUDENT);

        return [$user, $this->createStudent('Siswa A', $this->fullClass, ['user_id' => $user->id])];
    }

    /** @param array<string, mixed> $overrides */
    private function createSchedule(string $code, int $day, string $start, string $end, array $overrides = []): void
    {
        Schedule::create(['school_id' => $this->school->id, 'term_id' => $this->term->id, 'class_group_id' => $this->fullClass->id, 'subject_id' => $this->assignments[$code]->subject_id,
            'teacher_id' => $this->teacher->id, 'day_of_week' => $day, 'start_time' => $start, 'end_time' => $end, 'status' => 'published', ...$overrides]);
    }

    /** @param array<string, mixed> $overrides */
    private function createTask(string $title, array $overrides = []): LearningAssignment
    {
        return LearningAssignment::create(['school_id' => $this->school->id, 'teaching_assignment_id' => $this->assignments['IPA']->id, 'created_by' => $this->author()->id,
            'title' => $title, 'instructions' => 'Kerjakan', 'max_score' => 100, 'published_at' => now()->subDays(5), ...$overrides]);
    }

    private function createExam(string $title, Carbon $start, Carbon $end, string $status = 'published'): Exam
    {
        return Exam::create(['school_id' => $this->school->id, 'teaching_assignment_id' => $this->assignments['IPA']->id, 'created_by' => $this->author()->id,
            'title' => $title, 'starts_at' => $start, 'ends_at' => $end, 'duration_minutes' => 60, 'status' => $status]);
    }

    private function createAttempt(Exam $exam, Enrollment $enrollment, string $status): ExamAttempt
    {
        return ExamAttempt::create(['exam_id' => $exam->id, 'enrollment_id' => $enrollment->id, 'status' => $status,
            'started_at' => now(), 'expires_at' => now()->addHour(), 'question_order' => []]);
    }

    private function author(): User
    {
        return User::where('username', 'penulis')->first() ?? $this->createUser(RoleEnum::TEACHER, 'penulis');
    }

    /** @param list<string> $statuses */
    private function createApplicants(array $statuses): void
    {
        $period = AdmissionPeriod::create(['school_id' => $this->school->id, 'name' => 'SPMB 2027', 'academic_year' => '2027/2028', 'level' => 'SMP', 'status' => 'registration_open',
            'registration_start' => '2026-10-01', 'registration_end' => '2026-11-30']);
        $track = $period->tracks()->create(['name' => 'Zonasi', 'code' => 'ZON', 'quota' => 10]);
        foreach ($statuses as $index => $status) {
            DB::table('admission_applicants')->insert(['school_id' => $this->school->id, 'period_id' => $period->id, 'track_id' => $track->id,
                'registration_no' => "REG-{$index}", 'name' => "Calon {$index}", 'gender' => 'L', 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
