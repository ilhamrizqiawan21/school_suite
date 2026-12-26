<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Application\Services;

use App\Modules\Assessment\Infrastructure\Models\Exam;
use App\Modules\Assessment\Infrastructure\Models\ExamAttempt;

class StudentExamService
{
    /**
     * Ujian terbit yang belum ditutup dan belum dikumpulkan siswa.
     *
     * @param  list<int>  $teachingAssignmentIds
     * @return list<array<string, mixed>>
     */
    public function pendingExams(int $schoolId, array $teachingAssignmentIds, int $enrollmentId): array
    {
        $exams = Exam::where('school_id', $schoolId)->whereIn('teaching_assignment_id', $teachingAssignmentIds)
            ->where('status', 'published')->where('ends_at', '>=', now())->orderBy('starts_at')->get();
        $attempts = ExamAttempt::where('enrollment_id', $enrollmentId)->whereIn('exam_id', $exams->pluck('id'))->get()->keyBy('exam_id');

        return $exams->map(function (Exam $exam) use ($attempts): ?array {
            $attempt = $attempts->get($exam->id);
            if ($attempt && (! in_array($attempt->status, ['in_progress', 'locked'], true) || $attempt->expires_at->isPast())) {
                return null;
            }
            $isUpcoming = $exam->starts_at->isFuture();

            return [
                'key' => "exam-{$exam->id}",
                'state' => match (true) {
                    $attempt !== null => 'exam_running',
                    $isUpcoming => 'exam_upcoming',
                    default => 'exam_open',
                },
                'title' => $exam->title,
                'teaching_assignment_id' => $exam->teaching_assignment_id,
                'deadline' => ($isUpcoming ? $exam->starts_at : ($attempt?->expires_at ?? $exam->ends_at))->toIso8601String(),
                'url' => $attempt ? "/ujian/attempt/{$attempt->id}" : '/ujian',
            ];
        })->filter()->values()->all();
    }
}
