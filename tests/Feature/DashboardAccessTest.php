<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Infrastructure\Models\AcademicYear;
use App\Modules\Academic\Infrastructure\Models\AttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\ClassGroup;
use App\Modules\Academic\Infrastructure\Models\Enrollment;
use App\Modules\Academic\Infrastructure\Models\LessonSession;
use App\Modules\Academic\Infrastructure\Models\Schedule;
use App\Modules\Academic\Infrastructure\Models\Student;
use App\Modules\Academic\Infrastructure\Models\Subject;
use App\Modules\Academic\Infrastructure\Models\Teacher;
use App\Modules\Academic\Infrastructure\Models\TeacherAttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\TeachingAssignment;
use App\Modules\Academic\Infrastructure\Models\Term;
use App\Modules\Administration\Infrastructure\Models\Announcement;
use App\Modules\Assessment\Infrastructure\Models\AssessmentComponent;
use App\Modules\Assessment\Infrastructure\Models\AssessmentScheme;
use App\Modules\Assessment\Infrastructure\Models\ExamQuestion;
use App\Modules\Assessment\Infrastructure\Models\Score;
use App\Modules\Core\Domain\RoleEnum;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Learning\Infrastructure\Models\AssignmentSubmission;
use App\Modules\Learning\Infrastructure\Models\LearningAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Role $adminRole;

    private Role $operatorRole;

    private Role $principalRole;

    private Role $homeroomRole;

    private Role $teacherRole;

    private Role $studentRole;

    private Term $activeTerm;

    private AcademicYear $academicYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name' => 'SMA Negeri 1 Uji',
            'npsn' => '88889999',
            'level' => 'SMA',
        ]);

        $this->adminRole = Role::create([
            'name' => RoleEnum::ADMIN->value,
            'label' => 'Administrator',
            'is_system' => true,
        ]);

        $this->operatorRole = Role::create([
            'name' => RoleEnum::OPERATOR->value,
            'label' => 'Operator',
            'is_system' => true,
        ]);

        $this->principalRole = Role::create([
            'name' => RoleEnum::PRINCIPAL->value,
            'label' => 'Kepala Sekolah',
            'is_system' => true,
        ]);

        $this->homeroomRole = Role::create([
            'name' => RoleEnum::HOMEROOM->value,
            'label' => 'Wali Kelas',
            'is_system' => true,
        ]);

        $this->teacherRole = Role::create([
            'name' => RoleEnum::TEACHER->value,
            'label' => 'Guru Pengajar',
            'is_system' => true,
        ]);

        $this->studentRole = Role::create([
            'name' => RoleEnum::STUDENT->value,
            'label' => 'Siswa',
            'is_system' => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'school_id' => $this->school->id,
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->activeTerm = Term::create([
            'academic_year_id' => $this->academicYear->id,
            'name' => 'Ganjil',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
    }

    public function test_guest_sees_the_public_school_profile_at_application_root(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/School/Home')
                ->where('school.name', $this->school->name));
    }

    public function test_authenticated_user_also_sees_the_public_school_profile_at_application_root(): void
    {
        $user = User::create([
            'school_id' => $this->school->id,
            'role_id' => $this->adminRole->id,
            'name' => 'Admin Public Home',
            'username' => 'admin.public.home',
            'email' => 'admin.public.home@school.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/School/Home')
                ->where('school.name', $this->school->name));
    }

    public function test_internal_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_administrator_accesses_dashboard_with_admin_metrics(): void
    {
        $admin = User::create([
            'school_id' => $this->school->id,
            'role_id' => $this->adminRole->id,
            'name' => 'Budi Administrator',
            'username' => 'admin.budi',
            'email' => 'admin@school.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        Student::create([
            'school_id' => $this->school->id,
            'name' => 'Siswa Sintetis 1',
            'nis' => '1001',
            'nisn' => '0011223344',
            'status' => 'active',
        ]);

        Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $admin->id,
            'name' => 'Guru Sintetis 1',
            'nip' => '198501012010011001',
            'is_active' => true,
        ]);

        Announcement::create([
            'school_id' => $this->school->id,
            'author_id' => $admin->id,
            'title' => 'Pengumuman Uji',
            'body' => 'Isi pengumuman uji.',
            'category' => 'academic',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->academicYear->update(['name' => '2030/2031']);
        $this->activeTerm->update(['name' => 'Genap']);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('activePeriod.academic_year', '2030/2031')
                ->where('activePeriod.term', 'Genap')
                ->where('activePeriod.label', '2030/2031 — Semester Genap')
                ->where('activePeriod.is_active', true)
                ->has('stats')
                ->where('stats.modules_ready', 9)
                ->where('stats.role_metrics.students', 1)
                ->where('stats.role_metrics.active_users', 1)
                ->where('stats.role_metrics.recent_announcements', 1)
                ->where('stats.role_metrics.teachers', 1)
            );
    }

    public function test_teacher_accesses_dashboard_with_teacher_metrics(): void
    {
        $this->travelTo(Carbon::parse('2026-10-27 08:00:00', 'Asia/Jakarta'));
        $teacherUser = User::create([
            'school_id' => $this->school->id,
            'role_id' => $this->teacherRole->id,
            'name' => 'Dewi Guru',
            'username' => 'guru.dewi',
            'email' => 'dewi@school.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $teacherUser->id,
            'name' => 'Dewi Guru',
            'nip' => '198901012015012002',
            'is_active' => true,
        ]);

        $class = ClassGroup::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'name' => 'X-A',
            'grade_level' => 10,
        ]);

        $subject = Subject::create([
            'school_id' => $this->school->id,
            'name' => 'Matematika',
            'code' => 'MTK',
        ]);

        TeachingAssignment::create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'class_group_id' => $class->id,
            'term_id' => $this->activeTerm->id,
        ]);

        $schedule = Schedule::create([
            'school_id' => $this->school->id, 'teacher_id' => $teacher->id, 'term_id' => $this->activeTerm->id,
            'class_group_id' => $class->id, 'subject_id' => $subject->id, 'day_of_week' => 2,
            'start_time' => '08:00', 'end_time' => '09:00', 'room' => 'Ruang 1', 'status' => 'published',
        ]);
        Schedule::create([...$schedule->only($schedule->getFillable()), 'status' => 'draft']);
        $otherTeacher = Teacher::create(['school_id' => $this->school->id, 'name' => 'Guru lain', 'is_active' => true]);
        Schedule::create([...$schedule->only($schedule->getFillable()), 'teacher_id' => $otherTeacher->id]);
        $otherSubject = Subject::create(['school_id' => $this->school->id, 'name' => 'IPA', 'code' => 'IPA']);
        $ownAssignment = TeachingAssignment::create(['teacher_id' => $teacher->id, 'subject_id' => $otherSubject->id, 'class_group_id' => $class->id, 'term_id' => $this->activeTerm->id]);
        $foreignAssignment = TeachingAssignment::create(['teacher_id' => $otherTeacher->id, 'subject_id' => $otherSubject->id, 'class_group_id' => $class->id, 'term_id' => $this->activeTerm->id]);
        $student = Student::create(['school_id' => $this->school->id, 'name' => 'Siswa uji', 'nis' => 'TEACHER-001', 'status' => 'active']);
        $enrollment = Enrollment::create(['student_id' => $student->id, 'class_group_id' => $class->id, 'term_id' => $this->activeTerm->id, 'status' => 'active']);
        foreach ([$ownAssignment, $foreignAssignment] as $assignment) {
            $task = LearningAssignment::create(['school_id' => $this->school->id, 'teaching_assignment_id' => $assignment->id, 'created_by' => $teacherUser->id, 'title' => 'Tugas uji', 'instructions' => 'Kerjakan', 'max_score' => 100]);
            AssignmentSubmission::create(['learning_assignment_id' => $task->id, 'enrollment_id' => $enrollment->id, 'status' => 'submitted', 'review_status' => 'pending', 'submitted_at' => now()]);
        }
        LessonSession::create([
            'school_id' => $this->school->id, 'teacher_id' => $teacher->id, 'term_id' => $this->activeTerm->id,
            'class_group_id' => $class->id, 'subject_id' => $subject->id, 'date' => '2026-10-26',
            'start_time' => '08:00', 'end_time' => '09:00', 'meeting_number' => 1, 'status' => 'scheduled',
        ]);

        ExamQuestion::create([
            'school_id' => $this->school->id,
            'owner_id' => $teacherUser->id,
            'prompt' => 'Berapa hasil dari 1 + 1?',
            'type' => 'single_choice',
            'points' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($teacherUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('stats')
                ->where('stats.role_metrics.teaching_assignments', 2)
                ->where('stats.role_metrics.active_questions', 1)
                ->where('stats.role_metrics.classes_count', 1)
                ->where('stats.teacher_overview.teacher_id', $teacher->id)
                ->where('stats.teacher_overview.attendance_status', null)
                ->where('stats.teacher_overview.today_total', 1)
                ->where('stats.teacher_overview.today_schedule.0.subject_name', 'Matematika')
                ->where('stats.teacher_overview.pending_journals', 1)
                ->where('stats.teacher_overview.pending_reviews', 1)
            );

        $this->actingAs($teacherUser)->post('/akademik/absensi-guru', [
            'date' => '2026-10-27',
            'records' => [['teacher_id' => $teacher->id, 'status' => 'present', 'notes' => '']],
        ])->assertRedirect();
        $this->assertSame('present', TeacherAttendanceRecord::query()
            ->where('teacher_id', $teacher->id)
            ->whereDate('date', '2026-10-27')
            ->value('status'));
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('stats.teacher_overview.attendance_status', 'present')
        );
    }

    public function test_student_accesses_dashboard_with_student_metrics(): void
    {
        $studentUser = User::create([
            'school_id' => $this->school->id,
            'role_id' => $this->studentRole->id,
            'name' => 'Ahmad Siswa',
            'username' => 'siswa.ahmad',
            'email' => 'ahmad@school.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $studentUser->id,
            'name' => 'Ahmad Siswa',
            'nis' => '2001',
            'nisn' => '0099887766',
            'status' => 'active',
        ]);

        $class = ClassGroup::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'name' => 'X-B',
            'grade_level' => 10,
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'class_group_id' => $class->id,
            'term_id' => $this->activeTerm->id,
            'status' => 'active',
        ]);

        $this->actingAs($studentUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('stats')
                ->where('stats.role_metrics.active_enrollments', 1)
            );
    }

    public function test_operator_accesses_dashboard_with_operator_metrics(): void
    {
        $operator = User::create([
            'school_id' => $this->school->id,
            'role_id' => $this->operatorRole->id,
            'name' => 'Citra Operator',
            'username' => 'operator.citra',
            'email' => 'operator@school.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        Student::create([
            'school_id' => $this->school->id,
            'name' => 'Siswa Operator 1',
            'nis' => '1002',
            'nisn' => '0011223345',
            'status' => 'active',
        ]);

        ClassGroup::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'name' => 'X-C',
            'grade_level' => 10,
        ]);

        $this->actingAs($operator)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('stats')
                ->where('stats.role_metrics.students', 1)
                ->where('stats.role_metrics.active_classes', 1)
                ->where('stats.role_metrics.active_users', 1)
            );
    }

    public function test_principal_accesses_dashboard_with_principal_metrics(): void
    {
        $principal = User::create([
            'school_id' => $this->school->id,
            'role_id' => $this->principalRole->id,
            'name' => 'Hendra Kepsek',
            'username' => 'kepsek.hendra',
            'email' => 'kepsek@school.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        Student::create([
            'school_id' => $this->school->id,
            'name' => 'Siswa Kepsek 1',
            'nis' => '1003',
            'nisn' => '0011223346',
            'status' => 'active',
        ]);

        Announcement::create([
            'school_id' => $this->school->id,
            'author_id' => $principal->id,
            'title' => 'Pengumuman Kepsek',
            'body' => 'Isi arahan kepala sekolah.',
            'category' => 'academic',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->actingAs($principal)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('stats')
                ->where('stats.role_metrics.students', 1)
                ->where('stats.role_metrics.recent_announcements', 1)
            );
    }

    public function test_homeroom_accesses_dashboard_with_homeroom_metrics(): void
    {
        $homeroomUser = User::create([
            'school_id' => $this->school->id,
            'role_id' => $this->homeroomRole->id,
            'name' => 'Rahmat Wali Kelas',
            'username' => 'wali.rahmat',
            'email' => 'rahmat@school.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $homeroomUser->id,
            'name' => 'Rahmat Wali Kelas',
            'nip' => '198701012012011003',
            'is_active' => true,
        ]);

        $class = ClassGroup::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'name' => 'XI-A',
            'grade_level' => 11,
        ]);

        $subject = Subject::create([
            'school_id' => $this->school->id,
            'name' => 'Fisika',
            'code' => 'FIS',
        ]);

        TeachingAssignment::create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'class_group_id' => $class->id,
            'term_id' => $this->activeTerm->id,
        ]);

        ExamQuestion::create([
            'school_id' => $this->school->id,
            'owner_id' => $homeroomUser->id,
            'prompt' => 'Apa rumus kecepatan?',
            'type' => 'essay',
            'points' => 20,
            'is_active' => true,
        ]);

        $this->actingAs($homeroomUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('stats')
                ->where('stats.role_metrics.teaching_assignments', 1)
                ->where('stats.role_metrics.active_questions', 1)
            );
    }

    /** @return array{user: User, teacher: Teacher, class: ClassGroup, subject: Subject, assignment: TeachingAssignment, enrollments: Collection<int, Enrollment>} */
    private function createTeachingWeek(Role $role): array
    {
        $this->travelTo(Carbon::parse('2026-10-27 08:00:00', 'Asia/Jakarta'));
        $user = User::create(['school_id' => $this->school->id, 'role_id' => $role->id, 'name' => 'Budi Guru', 'username' => 'guru.budi',
            'email' => 'budi@school.test', 'password' => 'secret123', 'is_active' => true]);
        $teacher = Teacher::create(['school_id' => $this->school->id, 'user_id' => $user->id, 'name' => 'Budi Guru', 'is_active' => true]);
        $class = ClassGroup::create(['school_id' => $this->school->id, 'academic_year_id' => $this->academicYear->id, 'name' => 'X-A',
            'grade_level' => 10, 'homeroom_teacher_id' => $teacher->id]);
        $subject = Subject::create(['school_id' => $this->school->id, 'name' => 'Matematika', 'code' => 'MTK']);
        $assignment = TeachingAssignment::create(['teacher_id' => $teacher->id, 'subject_id' => $subject->id, 'class_group_id' => $class->id, 'term_id' => $this->activeTerm->id]);
        $enrollments = collect([1, 2, 3])->map(function (int $number) use ($class): Enrollment {
            $student = Student::create(['school_id' => $this->school->id, 'name' => "Siswa {$number}", 'nis' => "PEKAN-{$number}", 'status' => 'active']);

            return Enrollment::create(['student_id' => $student->id, 'class_group_id' => $class->id, 'term_id' => $this->activeTerm->id, 'roll_number' => $number, 'status' => 'active']);
        });

        return compact('user', 'teacher', 'class', 'subject', 'assignment', 'enrollments');
    }

    /** @param array<string, mixed> $context */
    private function createLesson(array $context, string $date, ?Schedule $schedule = null): LessonSession
    {
        return LessonSession::create(['school_id' => $this->school->id, 'schedule_id' => $schedule?->id, 'teacher_id' => $context['teacher']->id, 'term_id' => $this->activeTerm->id,
            'class_group_id' => $context['class']->id, 'subject_id' => $context['subject']->id, 'date' => $date,
            'start_time' => '08:00', 'end_time' => '09:00', 'meeting_number' => 4, 'status' => 'scheduled']);
    }

    /** @param array<string, mixed> $context */
    private function createWeeklySchedule(array $context, int $day, array $overrides = []): Schedule
    {
        return Schedule::create([...['school_id' => $this->school->id, 'teacher_id' => $context['teacher']->id, 'term_id' => $this->activeTerm->id,
            'class_group_id' => $context['class']->id, 'subject_id' => $context['subject']->id, 'day_of_week' => $day,
            'start_time' => '08:00', 'end_time' => '09:00', 'room' => 'Ruang 1', 'status' => 'published'], ...$overrides]);
    }

    private function recordPresence(LessonSession $session, Enrollment $enrollment): void
    {
        AttendanceRecord::create(['school_id' => $this->school->id, 'enrollment_id' => $enrollment->id, 'lesson_session_id' => $session->id,
            'date' => $session->date, 'type' => 'session', 'status' => 'present']);
    }

    public function test_homeroom_dashboard_shows_the_teaching_week_with_attendance_progress(): void
    {
        $context = $this->createTeachingWeek($this->homeroomRole);
        $today = $this->createWeeklySchedule($context, 2);
        $this->createWeeklySchedule($context, 4);
        $session = $this->createLesson($context, '2026-10-27', $today);
        $this->recordPresence($session, $context['enrollments'][0]);

        $this->actingAs($context['user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->has('stats.teacher_overview.week', 7)
            ->where('stats.teacher_overview.week.0.date', '2026-10-26')
            ->where('stats.teacher_overview.week.1.is_today', true)
            ->has('stats.teacher_overview.week.1.lessons', 1)
            ->where('stats.teacher_overview.week.1.lessons.0.session_id', $session->id)
            ->where('stats.teacher_overview.week.1.lessons.0.recorded', 1)
            ->where('stats.teacher_overview.week.1.lessons.0.total', 3)
            ->has('stats.teacher_overview.week.3.lessons', 1)
            ->where('stats.teacher_overview.week.3.lessons.0.session_id', null)
            ->where('stats.teacher_overview.term_notice', null)
            ->where('stats.teacher_overview.can_record_attendance', false)
            ->where('stats.homeroom_overview.class_name', 'X-A')
            ->has('stats.homeroom_overview.students', 3));
    }

    public function test_teacher_dashboard_lists_only_own_unfinished_work_in_order_of_urgency(): void
    {
        $context = $this->createTeachingWeek($this->teacherRole);
        $session = $this->createLesson($context, '2026-10-27');
        $this->recordPresence($session, $context['enrollments'][0]);
        $scheme = AssessmentScheme::create(['school_id' => $this->school->id, 'name' => 'Skema', 'code' => 'SKM', 'is_active' => true]);
        $otherTeacher = Teacher::create(['school_id' => $this->school->id, 'name' => 'Guru lain', 'is_active' => true]);
        $otherSubject = Subject::create(['school_id' => $this->school->id, 'name' => 'IPA', 'code' => 'IPA']);
        $foreign = TeachingAssignment::create(['teacher_id' => $otherTeacher->id, 'subject_id' => $otherSubject->id, 'class_group_id' => $context['class']->id, 'term_id' => $this->activeTerm->id]);
        $components = collect([['Tugas 1', $context['assignment']->id], ['Belum dimulai', $context['assignment']->id], ['Milik guru lain', $foreign->id]])
            ->map(fn (array $item): AssessmentComponent => AssessmentComponent::create(['scheme_id' => $scheme->id, 'teaching_assignment_id' => $item[1],
                'name' => $item[0], 'code' => $item[0], 'weight_percentage' => 10]));
        foreach ([$components[0], $components[2]] as $component) {
            Score::create(['school_id' => $this->school->id, 'enrollment_id' => $context['enrollments'][0]->id, 'assessment_component_id' => $component->id,
                'raw_score' => 80, 'final_score' => 80, 'recorded_by_user_id' => $context['user']->id]);
        }

        $this->actingAs($context['user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->has('stats.teacher_overview.todos', 3)
            ->where('stats.teacher_overview.todos.0.key', 'attendance')
            ->where('stats.teacher_overview.todos.0.count', 2)
            ->where('stats.teacher_overview.todos.1.key', 'journals')
            ->where('stats.teacher_overview.todos.2.key', 'scores')
            ->where('stats.teacher_overview.todos.2.count', 2)
            ->where('stats.teacher_overview.can_record_attendance', true)
            ->missing('stats.homeroom_overview'));
    }

    public function test_past_meetings_need_attendance_only_when_nothing_was_recorded(): void
    {
        $context = $this->createTeachingWeek($this->teacherRole);
        $this->recordPresence($this->createLesson($context, '2026-10-20'), $context['enrollments'][0]);
        $this->createLesson($context, '2026-10-21');
        $this->createLesson($context, '2026-10-28');

        $this->actingAs($context['user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('stats.teacher_overview.todos.0.key', 'attendance')
            ->where('stats.teacher_overview.todos.0.count', 3));
    }

    public function test_teacher_dashboard_reports_own_schedule_clash_but_not_those_of_others(): void
    {
        $context = $this->createTeachingWeek($this->teacherRole);
        $otherTeacher = Teacher::create(['school_id' => $this->school->id, 'name' => 'Guru lain', 'is_active' => true]);
        $otherClass = ClassGroup::create(['school_id' => $this->school->id, 'academic_year_id' => $this->academicYear->id, 'name' => 'X-B', 'grade_level' => 10]);
        $this->createWeeklySchedule($context, 5);
        $this->createWeeklySchedule($context, 5, ['class_group_id' => $otherClass->id, 'teacher_id' => $otherTeacher->id]);
        $this->createWeeklySchedule($context, 6, ['teacher_id' => $otherTeacher->id]);
        $this->createWeeklySchedule($context, 6, ['teacher_id' => $otherTeacher->id, 'class_group_id' => $otherClass->id]);

        $this->actingAs($context['user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->has('stats.teacher_overview.todos', 1)
            ->where('stats.teacher_overview.todos.0.key', 'conflicts')
            ->where('stats.teacher_overview.todos.0.count', 1));
    }

    public function test_teacher_dashboard_explains_an_ended_term_and_keeps_recorded_meetings(): void
    {
        $context = $this->createTeachingWeek($this->teacherRole);
        $this->activeTerm->update(['end_date' => '2026-10-20']);
        $this->createWeeklySchedule($context, 4);
        $session = $this->createLesson($context, '2026-10-27');

        $this->actingAs($context['user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('stats.teacher_overview.term_notice', ['state' => 'ended', 'date' => '2026-10-20'])
            ->where('stats.teacher_overview.week.1.lessons.0.session_id', $session->id)
            ->has('stats.teacher_overview.week.3.lessons', 0));
    }
}
