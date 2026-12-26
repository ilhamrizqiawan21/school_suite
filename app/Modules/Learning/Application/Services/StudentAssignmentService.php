<?php

declare(strict_types=1);

namespace App\Modules\Learning\Application\Services;

use App\Modules\Learning\Infrastructure\Models\AssignmentSubmission;
use App\Modules\Learning\Infrastructure\Models\LearningAssignment;

class StudentAssignmentService
{
    /**
     * Tugas yang masih bisa dikirim siswa, dengan syarat yang sama seperti saat pengumpulan.
     *
     * @param  list<int>  $teachingAssignmentIds
     * @return array{open: list<array<string, mixed>>, awaiting_review: int}
     */
    public function pendingWork(int $schoolId, array $teachingAssignmentIds, int $enrollmentId): array
    {
        $assignments = LearningAssignment::where('school_id', $schoolId)
            ->whereIn('teaching_assignment_id', $teachingAssignmentIds)
            ->whereNotNull('published_at')->where('published_at', '<=', now())
            ->with(['submissions' => fn ($query) => $query->where('enrollment_id', $enrollmentId)])
            ->get();

        $open = $assignments
            ->map(fn (LearningAssignment $assignment): ?array => $this->openItem($assignment, $assignment->submissions->first()))
            ->filter()->values()->all();

        return [
            'open' => $open,
            'awaiting_review' => $assignments->filter(function (LearningAssignment $assignment): bool {
                $submission = $assignment->submissions->first();

                return $submission?->submitted_at !== null && $submission->review_status === 'pending' && $submission->status !== 'graded';
            })->count(),
        ];
    }

    /** @return ?array<string, mixed> */
    private function openItem(LearningAssignment $assignment, ?AssignmentSubmission $submission): ?array
    {
        $isLate = $assignment->due_at?->isPast() === true;
        if ($isLate && ! $assignment->allow_late) {
            return null;
        }
        if ($submission && ($submission->review_status !== 'needs_revision' || $submission->revision_count >= $assignment->revision_limit)) {
            return null;
        }

        return [
            'key' => "assignment-{$assignment->id}",
            'state' => match (true) {
                $submission !== null => 'assignment_revision',
                $isLate => 'assignment_late',
                default => 'assignment_open',
            },
            'title' => $assignment->title,
            'teaching_assignment_id' => $assignment->teaching_assignment_id,
            'deadline' => $assignment->due_at?->toIso8601String(),
            'url' => "/siswa/tugas/{$assignment->id}",
        ];
    }
}
