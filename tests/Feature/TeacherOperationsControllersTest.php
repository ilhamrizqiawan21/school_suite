<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Infrastructure\Models\AcademicYear;
use App\Modules\Academic\Infrastructure\Models\ClassGroup;
use App\Modules\Academic\Infrastructure\Models\Schedule;
use App\Modules\Academic\Infrastructure\Models\Subject;
use App\Modules\Academic\Infrastructure\Models\Teacher;
use App\Modules\Academic\Infrastructure\Models\TeacherAttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\TeacherLeaveRequest;
use App\Modules\Academic\Infrastructure\Models\TeacherSubstituteAssignment;
use App\Modules\Academic\Infrastructure\Models\Term;
use App\Modules\Core\Infrastructure\Models\AuditEvent;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Core\Infrastructure\Models\School;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TeacherOperationsControllersTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private User $teacherUser;

    private User $homeroomUser;

    private Teacher $teacher;

    private Teacher $homeroomTeacher;

    private Term $term;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        Carbon::setTestNow('2026-10-27 10:00:00');
        if (! Route::has('academic.teacher-attendance.index')) {
            require base_path('app/Modules/Academic/Interface/Routes/teacher_operations.php');
        }

        $this->school = School::create(['npsn' => '12345678', 'name' => 'SMP Teladan', 'status' => 'active']);
        $adminRole = Role::create(['name' => 'admin', 'label' => 'Administrator', 'is_system' => true]);
        $teacherRole = Role::create(['name' => 'teacher', 'label' => 'Guru', 'is_system' => true]);
        $homeroomRole = Role::create(['name' => 'homeroom', 'label' => 'Wali Kelas', 'is_system' => true]);
        $this->admin = $this->makeUser($adminRole, 'admin');
        $this->teacherUser = $this->makeUser($teacherRole, 'teacher');
        $this->homeroomUser = $this->makeUser($homeroomRole, 'homeroom');

        $this->teacher = $this->makeTeacher($this->teacherUser, 'Guru Satu');
        $this->homeroomTeacher = $this->makeTeacher($this->homeroomUser, 'Guru Dua');

        $year = AcademicYear::create([
            'school_id' => $this->school->id,
            'name' => '2026/2027',
            'start_date' => '2026-07-15',
            'end_date' => '2027-06-25',
            'is_active' => true,
        ]);
        $this->term = Term::create([
            'academic_year_id' => $year->id,
            'name' => 'Semester Ganjil',
            'semester_type' => 'odd',
            'start_date' => '2026-07-15',
            'end_date' => '2026-12-20',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_homeroom_attendance_and_recap_are_self_scoped_and_cannot_edit_another_teacher(): void
    {
        TeacherAttendanceRecord::create(['school_id' => $this->school->id, 'teacher_id' => $this->teacher->id, 'date' => '2026-10-26', 'status' => 'absent']);
        TeacherAttendanceRecord::create(['school_id' => $this->school->id, 'teacher_id' => $this->homeroomTeacher->id, 'date' => '2026-10-26', 'status' => 'sick']);

        $this->actingAs($this->homeroomUser)->get('/akademik/absensi-guru?date=2026-10-26')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Academic/TeacherOperations/Attendance')
                ->has('rows', 1)
                ->where('rows.0.teacher_id', $this->homeroomTeacher->id)
            );
        $this->actingAs($this->homeroomUser)->get('/akademik/absensi-guru/rekap?month=2026-10')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('rows', 1)->where('rows.0.teacher_id', $this->homeroomTeacher->id));
        $this->actingAs($this->homeroomUser)->get('/akademik/absensi-guru/rekap/pdf?month=2026-10')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseHas('audit_events', [
            'school_id' => $this->school->id,
            'actor_id' => $this->homeroomUser->id,
            'event_type' => 'academic.teacher_attendance_recap.exported',
            'target_id' => '2026-10',
        ]);

        $this->actingAs($this->homeroomUser)->post('/akademik/absensi-guru', [
            'date' => '2026-10-26',
            'records' => [['teacher_id' => $this->teacher->id, 'status' => 'present']],
        ])->assertForbidden();
    }

    public function test_leave_requests_enforce_inclusive_sixty_day_limit_and_approval_records_teacher_attendance(): void
    {
        $this->actingAs($this->teacherUser)->get('/akademik/izin-guru?status=all')->assertOk();
        TeacherAttendanceRecord::create([
            'school_id' => $this->school->id,
            'teacher_id' => $this->teacher->id,
            'date' => '2026-10-28',
            'status' => 'present',
        ]);
        $this->actingAs($this->teacherUser)->post('/akademik/izin-guru', [
            'type' => 'sick',
            'start_date' => '2026-10-27',
            'end_date' => '2026-12-25',
            'reason' => 'Pengobatan dan pemulihan',
        ])->assertRedirect();
        $leave = TeacherLeaveRequest::firstOrFail();

        $this->actingAs($this->admin)->patch('/akademik/izin-guru/'.$leave->id.'/keputusan', [
            'decision' => 'approve',
            'note' => 'Disetujui',
        ])->assertRedirect();
        $this->assertDatabaseHas('teacher_leave_requests', ['id' => $leave->id, 'status' => 'approved']);

        // The approved sickness is added to the separate teacher table; Sundays are skipped.
        $this->assertTrue(TeacherAttendanceRecord::query()->where('teacher_id', $this->teacher->id)->whereDate('date', '2026-10-27')->where('status', 'sick')->exists());
        $this->assertTrue(TeacherAttendanceRecord::query()->where('teacher_id', $this->teacher->id)->whereDate('date', '2026-10-28')->where('status', 'present')->exists());
        $this->assertTrue(TeacherAttendanceRecord::query()->where('teacher_id', $this->teacher->id)->whereDate('date', '2026-10-29')->where('status', 'sick')->exists());
        $this->assertFalse(TeacherAttendanceRecord::query()->where('teacher_id', $this->teacher->id)->whereDate('date', '2026-11-01')->exists());
        $this->assertDatabaseHas('audit_events', [
            'school_id' => $this->school->id,
            'actor_id' => $this->admin->id,
            'event_type' => 'academic.teacher_leave.reviewed',
            'target_id' => (string) $leave->id,
        ]);

        $otherTeacher = $this->makeTeacher(null, 'Guru Tiga');
        $response = $this->actingAs($this->teacherUser)->from('/akademik/izin-guru')->post('/akademik/izin-guru', [
            'type' => 'leave',
            'start_date' => '2026-10-27',
            'end_date' => '2026-12-26',
            'reason' => 'Permintaan terlalu panjang',
        ]);
        $response->assertRedirect();
        $this->assertSame(1, TeacherLeaveRequest::count(), 'An invalid 61-calendar-day request must not be stored.');
        $this->assertDatabaseMissing('teacher_leave_requests', ['teacher_id' => $otherTeacher->id]);
    }

    public function test_substitute_candidates_exclude_teachers_with_overlapping_published_schedule(): void
    {
        $substituteUser = $this->makeUser(Role::where('name', 'teacher')->firstOrFail(), 'substitute');
        $substitute = $this->makeTeacher($substituteUser, 'Guru Pengganti');
        $class = ClassGroup::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->term->academic_year_id,
            'grade_level' => 7,
            'name' => 'VII-A',
            'capacity' => 32,
        ]);
        $subject = Subject::create(['school_id' => $this->school->id, 'code' => 'MTK', 'name' => 'Matematika']);
        $absentSlot = $this->makeSchedule($this->teacher, $class, $subject, '08:00:00', '09:00:00');
        $this->makeSchedule($substitute, $class, $subject, '08:30:00', '09:30:00');
        $attendance = TeacherAttendanceRecord::create([
            'school_id' => $this->school->id,
            'teacher_id' => $this->teacher->id,
            'date' => '2026-10-26',
            'status' => 'absent',
        ]);

        $this->actingAs($this->admin)->get('/akademik/absensi-guru/'.$attendance->id.'/pengganti')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Academic/TeacherOperations/Substitutes')
                ->has('slots', 1)
                ->where('slots.0.id', $absentSlot->id)
                ->has('slots.0.candidates', 1)
                ->where('slots.0.candidates.0.id', $this->homeroomTeacher->id)
            );

        $response = $this->actingAs($this->admin)->from('/akademik/absensi-guru/'.$attendance->id.'/pengganti')->post('/akademik/absensi-guru/'.$attendance->id.'/pengganti', [
            'schedule_id' => $absentSlot->id,
            'substitute_teacher_id' => $substitute->id,
        ]);
        $response->assertRedirect();
        $this->assertSame(0, TeacherSubstituteAssignment::count(), 'A teacher with an overlapping schedule must not be assigned.');
    }

    public function test_leave_queue_prioritizes_pending_and_lists_only_affected_published_sessions(): void
    {
        $class = ClassGroup::create(['school_id' => $this->school->id, 'academic_year_id' => $this->term->academic_year_id, 'grade_level' => 7, 'name' => 'VII-A', 'capacity' => 32]);
        $subject = Subject::create(['school_id' => $this->school->id, 'code' => 'MTK', 'name' => 'Matematika']);
        $this->makeSchedule($this->teacher, $class, $subject, '08:00:00', '09:00:00');
        $this->makeSchedule($this->teacher, $class, $subject, '09:00:00', '10:00:00')->update(['status' => 'draft']);
        $this->makeSchedule($this->homeroomTeacher, $class, $subject, '10:00:00', '11:00:00');
        $pending = TeacherLeaveRequest::create(['school_id' => $this->school->id, 'teacher_id' => $this->teacher->id, 'type' => 'permission', 'start_date' => '2026-10-26', 'end_date' => '2026-10-26', 'reason' => 'Keperluan keluarga', 'status' => 'pending']);
        TeacherLeaveRequest::create(['school_id' => $this->school->id, 'teacher_id' => $this->teacher->id, 'type' => 'permission', 'start_date' => '2026-10-27', 'end_date' => '2026-10-27', 'reason' => 'Keperluan keluarga', 'status' => 'approved']);

        $this->actingAs($this->admin)->get('/akademik/izin-guru')->assertInertia(fn ($page) => $page
            ->where('leaves.data.0.id', $pending->id)
            ->has('leaves.data.0.affected_schedules', 1)
            ->where('leaves.data.0.affected_schedules.0.date', '2026-10-26')
            ->where('leaves.data.0.affected_schedules.0.subject', 'Matematika')
            ->where('leaves.data.0.affected_schedules.0.class_name', 'VII-A')
            ->has('leaves.data.1.affected_schedules', 0));
    }

    public function test_admin_cannot_review_a_leave_request_from_another_school(): void
    {
        $otherSchool = School::create(['npsn' => '87654321', 'name' => 'SMP Lain', 'status' => 'active']);
        $foreignTeacher = Teacher::create([
            'school_id' => $otherSchool->id,
            'name' => 'Guru Luar',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $foreignLeave = TeacherLeaveRequest::create([
            'school_id' => $otherSchool->id,
            'teacher_id' => $foreignTeacher->id,
            'type' => 'permission',
            'start_date' => '2026-10-27',
            'end_date' => '2026-10-27',
            'reason' => 'Di luar sekolah admin',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->patch('/akademik/izin-guru/'.$foreignLeave->id.'/keputusan', [
            'decision' => 'approve',
        ])->assertNotFound();
        $this->assertDatabaseHas('teacher_leave_requests', ['id' => $foreignLeave->id, 'status' => 'pending']);
    }

    private function makeUser(Role $role, string $username): User
    {
        return User::create([
            'school_id' => $this->school->id,
            'role_id' => $role->id,
            'name' => ucfirst($username),
            'username' => $username,
            'email' => $username.'@school.test',
            'password' => bcrypt('TestPass123!'),
            'is_active' => true,
        ]);
    }

    private function makeTeacher(?User $user, string $name): Teacher
    {
        return Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user?->id,
            'nip' => 'NIP-'.$name,
            'name' => $name,
            'gender' => 'L',
            'is_active' => true,
        ]);
    }

    private function makeSchedule(Teacher $teacher, ClassGroup $class, Subject $subject, string $start, string $end): Schedule
    {
        return Schedule::create([
            'school_id' => $this->school->id,
            'term_id' => $this->term->id,
            'class_group_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'start_time' => $start,
            'end_time' => $end,
            'status' => 'published',
        ]);
    }

    public function test_admin_saves_bulk_teacher_attendance_with_individual_notes_and_audits(): void
    {
        $this->actingAs($this->admin)->post('/akademik/absensi-guru', ['date' => '2026-10-26', 'records' => [
            ['teacher_id' => $this->teacher->id, 'status' => 'sick', 'notes' => 'Keterangan pertama'],
            ['teacher_id' => $this->homeroomTeacher->id, 'status' => 'sick', 'notes' => 'Keterangan kedua'],
        ]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teacher_attendance_records', ['teacher_id' => $this->teacher->id, 'status' => 'sick', 'notes' => 'Keterangan pertama']);
        $this->assertDatabaseHas('teacher_attendance_records', ['teacher_id' => $this->homeroomTeacher->id, 'status' => 'sick', 'notes' => 'Keterangan kedua']);
        $this->assertSame(2, AuditEvent::where('event_type', 'academic.teacher_attendance.recorded')->count());
        $this->actingAs($this->homeroomUser)->post('/akademik/absensi-guru', ['date' => '2026-10-26', 'records' => [
            ['teacher_id' => $this->homeroomTeacher->id, 'status' => 'present'],
            ['teacher_id' => $this->teacher->id, 'status' => 'present'],
        ]])->assertForbidden();
        $this->assertSame(2, TeacherAttendanceRecord::where('status', 'sick')->count());
    }

    public function test_bulk_teacher_attendance_rejects_foreign_teacher_without_partial_save(): void
    {
        $other = School::create(['npsn' => '87654309', 'name' => 'Sekolah Lain', 'status' => 'active']);
        $foreign = Teacher::create(['school_id' => $other->id, 'name' => 'Guru Lain', 'gender' => 'L']);
        $this->actingAs($this->admin)->post('/akademik/absensi-guru', ['date' => '2026-10-26', 'records' => [
            ['teacher_id' => $this->teacher->id, 'status' => 'present'],
            ['teacher_id' => $foreign->id, 'status' => 'present'],
        ]])->assertSessionHasErrors('records');
        $this->assertDatabaseCount('teacher_attendance_records', 0);
    }

    public function test_teacher_attendance_distinguishes_unrecorded_rows_and_exposes_own_record_metadata(): void
    {
        TeacherAttendanceRecord::create(['school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'date' => '2026-10-26', 'status' => 'sick', 'notes' => 'Catatan lama', 'recorded_by_user_id' => $this->admin->id]);
        $this->actingAs($this->admin)->get('/akademik/absensi-guru?date=2026-10-26')->assertInertia(fn ($page) => $page
            ->where('today', '2026-10-27')->has('rows', 2)
            ->where('summary.present', 0)->where('rows.0.status', null)
            ->where('rows.0.record_id', null)->where('rows.0.recorded_by', null)->where('rows.0.updated_at', null)
            ->where('rows.1.recorded_by', $this->admin->name)->where('rows.1.status', 'sick'));
        $this->actingAs($this->teacherUser)->get('/akademik/absensi-guru?date=2026-10-26')->assertInertia(fn ($page) => $page
            ->has('rows', 1)->where('rows.0.teacher_id', $this->teacher->id)->where('rows.0.recorded_by', $this->admin->name));
        $this->actingAs($this->admin)->post('/akademik/absensi-guru', ['date' => '2026-10-26', 'records' => [
            ['teacher_id' => $this->homeroomTeacher->id, 'status' => 'present', 'notes' => 'Baru'],
        ]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teacher_attendance_records', ['teacher_id' => $this->teacher->id, 'status' => 'sick', 'notes' => 'Catatan lama']);
        $this->assertDatabaseHas('teacher_attendance_records', ['teacher_id' => $this->homeroomTeacher->id, 'status' => 'present', 'notes' => 'Baru']);
        $this->assertSame(1, AuditEvent::where('event_type', 'academic.teacher_attendance.recorded')->count());
    }

    public function test_teacher_leave_filters_overlap_month_and_summary_remains_scoped(): void
    {
        TeacherLeaveRequest::create(['school_id' => $this->school->id, 'teacher_id' => $this->teacher->id, 'type' => 'leave', 'start_date' => '2026-10-30', 'end_date' => '2026-11-03', 'reason' => 'Contoh lintas bulan', 'status' => 'approved']);
        TeacherLeaveRequest::create(['school_id' => $this->school->id, 'teacher_id' => $this->homeroomTeacher->id, 'type' => 'sick', 'start_date' => '2026-10-27', 'end_date' => '2026-10-27', 'reason' => 'Contoh sakit', 'status' => 'pending']);
        $this->actingAs($this->admin)->get('/akademik/izin-guru?month=2026-11&type=leave&search=lintas&status=approved')->assertInertia(fn ($page) => $page
            ->has('leaves.data', 1)->where('leaves.data.0.duration_days', 5)->where('summary.all', 2)->where('summary.pending', 1)->where('filters.month', '2026-11')->where('today', '2026-10-27')->where('min_start_date', '2026-10-20'));
        $this->actingAs($this->teacherUser)->get('/akademik/izin-guru')->assertInertia(fn ($page) => $page->has('leaves.data', 1)->where('summary.all', 1)->where('summary.pending', 0)->where('can_apply', true)->where('can_review', false));
        $this->get('/akademik/izin-guru?type=invalid')->assertSessionHasErrors('type');
        $this->get('/akademik/izin-guru?month=not-a-month')->assertSessionHasErrors('month');
    }

    public function test_teacher_can_apply_future_leave_and_only_pending_requests_can_be_reviewed_or_cancelled(): void
    {
        $this->actingAs($this->teacherUser)->post('/akademik/izin-guru', ['type' => 'duty', 'start_date' => '2026-11-02', 'end_date' => '2026-11-03', 'reason' => 'Contoh dinas mendatang'])->assertSessionHasNoErrors();
        $leave = TeacherLeaveRequest::firstOrFail();
        $this->actingAs($this->homeroomUser)->delete('/akademik/izin-guru/'.$leave->id)->assertNotFound();
        $this->actingAs($this->teacherUser)->patch('/akademik/izin-guru/'.$leave->id.'/keputusan', ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($this->admin)->patch('/akademik/izin-guru/'.$leave->id.'/keputusan', ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->patch('/akademik/izin-guru/'.$leave->id.'/keputusan', ['decision' => 'reject'])->assertSessionHasErrors('status');
        $this->actingAs($this->teacherUser)->delete('/akademik/izin-guru/'.$leave->id)->assertSessionHasErrors('status');
        $this->assertSame('approved', $leave->fresh()->status);
    }
}
