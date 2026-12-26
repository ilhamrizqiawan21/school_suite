<?php

declare(strict_types=1);

use App\Http\Controllers\HealthCheckController;
use App\Models\User;
use App\Modules\Academic\Application\Services\AcademicQueryService;
use App\Modules\Academic\Application\Services\PrincipalDashboardService;
use App\Modules\Academic\Application\Services\SchoolReadinessService;
use App\Modules\Academic\Application\Services\StudentDashboardService;
use App\Modules\Academic\Application\Services\TeacherDashboardService;
use App\Modules\Academic\Infrastructure\Models\AttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\ClassGroup;
use App\Modules\Academic\Infrastructure\Models\Student;
use App\Modules\Academic\Infrastructure\Models\Subject;
use App\Modules\Academic\Infrastructure\Models\Teacher;
use App\Modules\Academic\Infrastructure\Models\TeacherAttendanceRecord;
use App\Modules\Academic\Infrastructure\Models\TeachingAssignment;
use App\Modules\Academic\Infrastructure\Models\Term;
use App\Modules\Administration\Infrastructure\Models\Announcement;
use App\Modules\Admissions\Application\Services\AdmissionQueueService;
use App\Modules\Assessment\Application\Services\ScoreService;
use App\Modules\Assessment\Application\Services\StudentExamService;
use App\Modules\Assessment\Infrastructure\Models\Exam;
use App\Modules\Assessment\Infrastructure\Models\ExamAttempt;
use App\Modules\Assessment\Infrastructure\Models\ExamQuestion;
use App\Modules\Assessment\Infrastructure\Models\Score;
use App\Modules\Core\Infrastructure\Models\LoginAttemptLog;
use App\Modules\Core\Interface\Http\Controllers\SchoolProfileController;
use App\Modules\Homeroom\Application\Services\HomeroomAttendanceService;
use App\Modules\Learning\Application\Services\StudentAssignmentService;
use App\Modules\Learning\Infrastructure\Models\AssignmentSubmission;
use App\Modules\Learning\Infrastructure\Models\LearningAssignment;
use App\Shared\Http\Controllers\PrivateFileController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [SchoolProfileController::class, 'home'])->name('public.home');

Route::get('/dashboard', function (
    PrincipalDashboardService $principalDashboard,
    TeacherDashboardService $teacherDashboard,
    HomeroomAttendanceService $homeroomAttendance,
    AcademicQueryService $academicQuery,
    ScoreService $scoreService,
    SchoolReadinessService $readiness,
    AdmissionQueueService $admissionQueue,
    StudentDashboardService $studentDashboard,
    StudentAssignmentService $studentAssignments,
    StudentExamService $studentExams,
) {
    $user = request()->user();
    $schoolId = (int) $user->school_id;

    $activeTerm = Term::query()
        ->where('is_active', true)
        ->whereHas('academicYear', fn ($query) => $query->where('school_id', $schoolId))
        ->with('academicYear')
        ->first();

    $schoolNow = now('Asia/Jakarta')->toImmutable();

    $stats = [
        'modules_ready' => 9,
        'active_period' => $activeTerm?->academicYear?->name
            ? $activeTerm->academicYear->name.' '.$activeTerm->name
            : 'Belum ada periode aktif',
        'framework_version' => app()->version(),
        'role_metrics' => [],
        'latest_announcements' => [],
        'latest_login_logs' => [],
    ];

    if ($user->hasRole(['admin', 'operator', 'principal'])) {
        $principalOverview = $user->hasRole('principal')
            ? $principalDashboard->overview($schoolId, $activeTerm, request()->query('period') === '30d' ? '30d' : 'term')
            : null;
        $stats['role_metrics'] = [
            'students' => Student::where('school_id', $schoolId)->where('status', 'active')->count(),
            'active_users' => User::where('school_id', $schoolId)->where('is_active', true)->count(),
            'recent_announcements' => Announcement::where('school_id', $schoolId)->where('published_at', '>=', now()->subDays(30))->count(),
            'active_exams' => $principalOverview['summary']['exams_live'] ?? Exam::where('school_id', $schoolId)->whereIn('status', ['published', 'results_published'])->count(),
            'teachers' => Teacher::where('school_id', $schoolId)->where('is_active', true)->count(),
            'active_classes' => ClassGroup::where('school_id', $schoolId)
                ->when($activeTerm, fn ($query) => $query->where('academic_year_id', $activeTerm->academic_year_id))
                ->count(),
            'active_subjects' => Subject::where('school_id', $schoolId)->where('is_active', true)->count(),
        ];
        $stats['latest_announcements'] = Announcement::with('author:id,name')
            ->where('school_id', $schoolId)
            ->whereNotNull('published_at')
            ->when($user->hasRole('principal'), fn ($query) => $query
                ->where('published_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now())))
            ->latest('published_at')
            ->limit(5)
            ->get(['id', 'author_id', 'title', 'published_at'])
            ->map(fn (Announcement $announcement) => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'author_name' => $announcement->author?->name,
                'published_at' => $announcement->published_at?->toIso8601String(),
            ])->values()->all();
        if ($user->hasRole('admin')) {
            $classes = $readiness->classes($schoolId, $activeTerm);
            $recentLogins = LoginAttemptLog::where(fn ($query) => $query->whereNull('school_id')->orWhere('school_id', $schoolId))
                ->where('created_at', '>=', now()->subDay());
            $stats['admin_overview'] = [
                'term_notice' => $teacherDashboard->termNotice($activeTerm, $schoolNow),
                // Urutan dari yang paling menghambat.
                'todos' => array_values(array_filter([
                    $readiness->unassignedStudents($schoolId, $activeTerm),
                    $readiness->classesWithoutHomeroom($classes),
                    $readiness->unscheduledSubjects($classes),
                    $admissionQueue->waitingApplicants($schoolId),
                ])),
                'logins' => [
                    'failed' => (clone $recentLogins)->where('status', 'failed')->count(),
                    'succeeded' => (clone $recentLogins)->where('status', 'success')->count(),
                    'items' => (clone $recentLogins)->where('status', 'failed')->with('user:id,name')->latest('created_at')->limit(5)
                        ->get(['id', 'user_id', 'reason', 'ip_address', 'created_at'])
                        ->map(fn (LoginAttemptLog $log) => [
                            'id' => $log->id,
                            'user_name' => $log->user?->name,
                            'reason' => $log->reason,
                            'ip_address' => $log->ip_address,
                            'created_at' => $log->created_at?->toIso8601String(),
                        ])->values()->all(),
                ],
            ];
        }
        if ($user->hasRole('operator')) {
            $stats['operator_overview'] = [
                'term_notice' => $teacherDashboard->termNotice($activeTerm, $schoolNow),
                'classes' => $readiness->classes($schoolId, $activeTerm),
                'todos' => array_values(array_filter([
                    $readiness->unrecordedTeachers($schoolId, $activeTerm, $schoolNow),
                    $readiness->unassignedStudents($schoolId, $activeTerm),
                ])),
            ];
        }
        if ($principalOverview !== null) {
            $stats['principal_overview'] = [...$principalOverview, 'term_notice' => $teacherDashboard->termNotice($activeTerm, $schoolNow)];
        }
    } elseif ($user->hasRole(['teacher', 'homeroom'])) {
        $today = $schoolNow->toDateString();
        $teacherId = Teacher::where('school_id', $schoolId)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->value('id');
        $assignments = $activeTerm && $teacherId
            ? TeachingAssignment::query()->where('term_id', $activeTerm->id)->where('teacher_id', $teacherId)
                ->with(['classGroup:id,name', 'subject:id,name'])->get()
            : collect();
        $stats['role_metrics'] = [
            'teaching_assignments' => $assignments->count(),
            'classes_count' => $assignments->pluck('class_group_id')->unique()->count(),
            'active_questions' => ExamQuestion::where('school_id', $schoolId)->where('owner_id', $user->id)->where('is_active', true)->count(),
        ];

        $canRecordAttendance = $user->hasRole('teacher') && $teacherId !== null;
        $teacherAttendance = $canRecordAttendance
            ? TeacherAttendanceRecord::query()->where('school_id', $schoolId)->where('teacher_id', $teacherId)->whereDate('date', $today)->first()
            : null;
        $week = $teacherDashboard->week($schoolId, $activeTerm, $teacherId, $schoolNow);
        $todayLessons = collect($week)->firstWhere('is_today', true)['lessons'];
        $work = $teacherDashboard->unfinishedWork($schoolId, $activeTerm, $teacherId, $schoolNow);

        $pendingReviews = $assignments->isEmpty() ? 0 : AssignmentSubmission::query()
            ->where('review_status', 'pending')->whereNotNull('submitted_at')
            ->whereHas('assignment', fn ($query) => $query->where('school_id', $schoolId)->whereIn('teaching_assignment_id', $assignments->pluck('id')))
            ->count();
        $reviews = $pendingReviews > 0
            ? ['key' => 'reviews', 'count' => $pendingReviews, 'detail' => 'Dari kelas dan mapel yang Anda ampu', 'url' => '/pembelajaran/tugas']
            : null;

        $scores = null;
        if ($assignments->isNotEmpty()) {
            $enrollmentIds = $teacherDashboard->activeEnrollmentIds($activeTerm->id, $assignments->pluck('class_group_id'));
            $incomplete = $scoreService->incompleteComponents($schoolId, $assignments
                ->mapWithKeys(fn (TeachingAssignment $item) => [$item->id => $enrollmentIds[$item->class_group_id] ?? []])->all());
            if ($incomplete !== []) {
                $assignment = $assignments->firstWhere('id', $incomplete[0]['teaching_assignment_id']);
                $label = "{$incomplete[0]['component_name']}, {$assignment->subject?->name} {$assignment->classGroup?->name}";
                $scores = [
                    'key' => 'scores',
                    'count' => array_sum(array_column($incomplete, 'missing')),
                    'detail' => count($incomplete) > 1 ? $label.', dan '.(count($incomplete) - 1).' komponen lain' : $label,
                    'url' => '/penilaian/skor?'.http_build_query([
                        'class_group_id' => $assignment->class_group_id,
                        'teaching_assignment_id' => $assignment->id,
                        'component_id' => $incomplete[0]['component_id'],
                    ]),
                ];
            }
        }

        $stats['teacher_overview'] = [
            'date' => $today,
            'teacher_id' => $teacherId,
            'has_teacher_profile' => $teacherId !== null,
            'has_active_term' => $activeTerm !== null,
            'term_notice' => $teacherDashboard->termNotice($activeTerm, $schoolNow),
            'can_record_attendance' => $canRecordAttendance,
            'attendance_status' => $teacherAttendance?->status,
            'attendance_recorded_at' => $teacherAttendance?->updated_at?->toIso8601String(),
            'week' => $week,
            'today_total' => count($todayLessons),
            'today_schedule' => $todayLessons,
            'pending_journals' => $work['journals']['count'] ?? 0,
            'pending_reviews' => $pendingReviews,
            // Urutan dari yang paling mendesak.
            'todos' => array_values(array_filter([$work['attendance'], $work['journals'], $reviews, $scores, $work['conflicts']])),
        ];

        $homeroomClass = $user->hasRole('homeroom') && $teacherId && $activeTerm
            ? $academicQuery->getHomeroomClassGroup($schoolId, $teacherId, $activeTerm->academic_year_id)
            : null;
        if ($homeroomClass) {
            $summary = $homeroomAttendance->getClassAttendanceSummary($activeTerm->id, $homeroomClass->id);
            $hasRecords = collect($summary['students'])->sum('total_recorded') > 0;
            $stats['homeroom_overview'] = [
                'class_name' => $homeroomClass->name,
                'attendance_percentage' => $hasRecords ? $summary['average_attendance_percentage'] : null,
                'students' => array_map(fn (array $student) => [
                    'id' => $student['enrollment_id'],
                    'roll_number' => $student['roll_number'],
                    'name' => $student['name'],
                    'needs_attention' => $student['needs_attention'],
                    'attention_reason' => $student['attention_reason'],
                ], $summary['students']),
            ];
        }
    } elseif ($user->hasRole('student')) {
        $student = Student::where('school_id', $schoolId)->where('user_id', $user->id)->first();
        $enrollments = $student?->enrollments()->whereHas('term', fn ($query) => $query->where('is_active', true))->get(['id', 'class_group_id']) ?? collect();
        $enrollmentIds = $enrollments->pluck('id');
        $classGroupIds = $enrollments->pluck('class_group_id')->unique()->values();
        $attendance = AttendanceRecord::query()
            ->where('school_id', $schoolId)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present")
            ->first();

        $learningAssignments = LearningAssignment::query()
            ->where('school_id', $schoolId)
            ->whereNotNull('published_at')
            ->whereHas('teachingAssignment', fn ($query) => $query
                ->where('term_id', $activeTerm?->id)
                ->whereIn('class_group_id', $classGroupIds))
            ->get(['id']);
        $submittedAssignments = $learningAssignments->isNotEmpty()
            ? AssignmentSubmission::query()
                ->whereIn('learning_assignment_id', $learningAssignments->pluck('id'))
                ->whereIn('enrollment_id', $enrollmentIds)
                ->whereIn('status', ['submitted', 'late', 'graded'])
                ->whereNotNull('submitted_at')
                ->distinct('learning_assignment_id')
                ->count('learning_assignment_id')
            : 0;

        $stats['role_metrics'] = [
            'active_enrollments' => $enrollmentIds->count(),
            'upcoming_exams' => ExamAttempt::whereIn('enrollment_id', $enrollmentIds)->whereHas('exam', fn ($query) => $query->where('starts_at', '>=', now())->whereIn('status', ['published', 'results_published']))->count(),
            'completed_exams' => ExamAttempt::whereIn('enrollment_id', $enrollmentIds)->whereIn('status', ['submitted', 'graded'])->count(),
            'recorded_scores' => Score::whereIn('enrollment_id', $enrollmentIds)->whereNotNull('final_score')->count(),
            'attendance_total' => (int) ($attendance?->total ?? 0),
            'attendance_present' => (int) ($attendance?->present ?? 0),
            'assignments_total' => $learningAssignments->count(),
            'assignments_submitted' => $submittedAssignments,
            'assignments_pending' => max(0, $learningAssignments->count() - $submittedAssignments),
        ];

        $enrollment = $activeTerm ? $academicQuery->getStudentEnrollmentForTerm((int) $user->id, $activeTerm->id) : null;
        $subjects = $enrollment ? $studentDashboard->subjectsByAssignment($enrollment) : [];
        $assignmentWork = $enrollment
            ? $studentAssignments->pendingWork($schoolId, array_keys($subjects), $enrollment->id)
            : ['open' => [], 'awaiting_review' => 0];
        $examWork = $enrollment ? $studentExams->pendingExams($schoolId, array_keys($subjects), $enrollment->id) : [];
        $workRank = ['exam_running' => 0, 'exam_upcoming' => 2];
        $stats['student_overview'] = [
            'class_name' => $enrollment?->classGroup?->name,
            'term_notice' => $teacherDashboard->termNotice($activeTerm, $schoolNow),
            'days' => $enrollment ? $studentDashboard->upcomingDays($activeTerm, $enrollment->class_group_id, $schoolNow) : [],
            // Ujian yang sedang dikerjakan, lalu menurut tenggat, lalu ujian yang belum dibuka.
            'work' => collect([...$examWork, ...$assignmentWork['open']])
                ->sortBy([
                    fn (array $a, array $b) => ($workRank[$a['state']] ?? 1) <=> ($workRank[$b['state']] ?? 1),
                    fn (array $a, array $b) => ($a['deadline'] ?? '9999') <=> ($b['deadline'] ?? '9999'),
                ])
                ->map(fn (array $item) => [
                    'key' => $item['key'],
                    'state' => $item['state'],
                    'title' => $item['title'],
                    'subject_name' => $subjects[$item['teaching_assignment_id']] ?? null,
                    'deadline' => $item['deadline'],
                    'url' => $item['url'],
                ])->values()->all(),
            'awaiting_review' => $assignmentWork['awaiting_review'],
            'attendance' => $enrollment ? $studentDashboard->attendance($enrollment) : ['present' => 0, 'total' => 0, 'recent' => []],
        ];

        $stats['latest_announcements'] = Announcement::with('author:id,name')
            ->where('school_id', $schoolId)
            ->whereNotNull('published_at')
            ->where(fn ($query) => $query->whereNull('audience_role')->orWhere('audience_role', 'student'))
            ->where(fn ($query) => $query->whereNull('class_group_id')->orWhereIn('class_group_id', $classGroupIds))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->latest('published_at')
            ->limit(5)
            ->get(['id', 'author_id', 'title', 'published_at'])
            ->map(fn (Announcement $announcement) => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'author_name' => $announcement->author?->name,
                'published_at' => $announcement->published_at?->toIso8601String(),
            ])->values()->all();
    } else {
        $roleMetrics = [];
        if ($user->hasRole('ptsp')) {
            $roleMetrics['ptsp_open'] = DB::table('service_tickets')
                ->where('school_id', $schoolId)
                ->where('service_type', 'ptsp')
                ->whereIn('public_status', ['submitted', 'in_review', 'needs_revision'])
                ->count();
            $roleMetrics['external_letters_open'] = DB::table('service_tickets')
                ->where('school_id', $schoolId)
                ->where('service_type', 'surat_eksternal')
                ->whereIn('public_status', ['submitted', 'in_review'])
                ->count();
        }
        if ($user->hasRole('receptionist')) {
            $roleMetrics['active_guests'] = DB::table('guestbook_visits')
                ->where('school_id', $schoolId)
                ->where('status', 'checked_in')
                ->count();
        }
        if ($user->hasRole(['picket', 'security_guard'])) {
            $roleMetrics['approved_permits_today'] = DB::table('attendance_dispensations')
                ->where('school_id', $schoolId)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', now()->toDateString())
                ->whereDate('end_date', '>=', now()->toDateString())
                ->count();
        }
        if ($user->hasRole('counselor')) {
            $roleMetrics['open_bk_cases'] = DB::table('student_incidents')
                ->where('school_id', $schoolId)
                ->whereIn('status', ['reported', 'investigating'])
                ->count();
        }
        if ($user->hasRole('librarian')) {
            $roleMetrics['library_collections'] = DB::table('library_collections')
                ->where('school_id', $schoolId)
                ->where('is_active', true)
                ->count();
            $roleMetrics['active_loans'] = DB::table('library_loans')
                ->where('school_id', $schoolId)
                ->where('status', 'borrowed')
                ->count();
            $roleMetrics['library_reservations'] = DB::table('library_loans')->where('school_id', $schoolId)->where('status', 'reserved')->count();
            $roleMetrics['pending_procurements'] = DB::table('library_procurement_requests')
                ->where('school_id', $schoolId)
                ->where('status', 'submitted')
                ->count();
        }
        if ($user->hasRole(['parent', 'alumni'])) {
            $roleMetrics['my_tickets'] = DB::table('service_tickets')
                ->where('school_id', $schoolId)
                ->where('applicant_user_id', $user->id)
                ->count();
        }
        if ($user->hasRole('task_force')) {
            $roleMetrics['assigned_complaints_open'] = DB::table('complaint_reports')->where('school_id', $schoolId)
                ->where(fn ($q) => $q->whereNull('assigned_to_user_id')->orWhere('assigned_to_user_id', $user->id))
                ->whereIn('status', ['submitted', 'in_review', 'needs_revision'])->count();
        }
        if ($user->hasRole('signatory')) {
            $roleMetrics['pending_official_decisions'] = DB::table('service_tickets')->where('school_id', $schoolId)
                ->whereIn('service_type', ['ptsp', 'mutasi', 'legalisir'])->where('public_status', 'in_review')->count();
        }
        if ($user->hasRole('committee')) {
            $assigned = DB::table('admission_committee_members')->where('school_id', $schoolId)->where('user_id', $user->id)->exists();
            $roleMetrics['committee_assignments'] = $assigned ? 1 : 0;
            if ($assigned) {
                $roleMetrics['admission_applicants_pending'] = DB::table('admission_applicants')->where('school_id', $schoolId)
                    ->whereIn('status', ['registered', 'needs_revision', 'selection_review'])->count();
            }
        }
        $stats['role_metrics'] = $roleMetrics;
    }

    return Inertia::render('Dashboard', [
        'stats' => $stats,
    ]);
})->middleware('auth')->name('dashboard');

// Observability & Health Check Subsystem (SS-F-009)
Route::middleware('throttle:health')->group(function (): void {
    Route::get('/up', HealthCheckController::class)->name('health.up');
    Route::get('/health', HealthCheckController::class)->name('health.index');
});

Route::get('/kepsek/dashboard', fn () => redirect('/dashboard'))
    ->middleware(['auth', 'role:principal'])
    ->name('principal.dashboard');

// Route Pengunduhan Berkas Privat dengan URL Bertanda Tangan (SS-F-008)
Route::get('/berkas-privat/unduh', [PrivateFileController::class, 'download'])
    ->name('private.file.download');
