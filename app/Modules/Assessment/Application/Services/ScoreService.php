<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Application\Services;

use App\Models\User;
use App\Modules\Assessment\Domain\Services\GradeCalculationEngine;
use App\Modules\Assessment\Infrastructure\Models\AssessmentComponent;
use App\Modules\Assessment\Infrastructure\Models\RemedialRecord;
use App\Modules\Assessment\Infrastructure\Models\Score;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ScoreService
{
    public function __construct(
        protected GradeCalculationEngine $calculationEngine,
        protected AuditLogger $auditLogger,
        protected AssessmentAccessService $access
    ) {}

    /**
     * Menyimpan input nilai massal siswa untuk suatu komponen penilaian.
     *
     * @param  list<array{
     *     enrollment_id: int,
     *     raw_score: float|int|null,
     *     remedial_score?: float|int|null,
     *     notes?: ?string
     * }>  $entries
     * @return array{saved_count: int, remedial_count: int}
     */
    public function saveBatchScores(
        int $schoolId,
        int $componentId,
        array $entries,
        User $actor
    ): array {
        abort_unless($actor->is_active && (int) $actor->school_id === $schoolId, 403);

        return DB::transaction(function () use ($schoolId, $componentId, $entries, $actor) {
            $component = AssessmentComponent::with('scheme')->lockForUpdate()->findOrFail($componentId);
            $enrollmentIds = array_unique(array_map(fn ($entry) => (int) $entry['enrollment_id'], $entries));
            $enrollments = DB::table('enrollments')
                ->join('students', 'students.id', '=', 'enrollments.student_id')
                ->whereIn('enrollments.id', $enrollmentIds)
                ->where('students.school_id', $schoolId)
                ->where('enrollments.status', 'active')
                ->get(['enrollments.id', 'enrollments.term_id', 'enrollments.class_group_id']);
            abort_unless($enrollments->count() === count($enrollmentIds), 403);
            foreach ($enrollments as $enrollment) {
                abort_unless($this->access->canInputComponent($actor, $component, (int) $enrollment->term_id, (int) $enrollment->class_group_id), 403);
            }

            $savedCount = 0;
            $remedialCount = 0;

            foreach ($entries as $entry) {
                $enrollmentId = (int) $entry['enrollment_id'];
                $rawScore = isset($entry['raw_score']) && $entry['raw_score'] !== '' && $entry['raw_score'] !== null
                    ? (float) $entry['raw_score']
                    : null;
                $remedialScore = isset($entry['remedial_score']) && $entry['remedial_score'] !== '' && $entry['remedial_score'] !== null
                    ? (float) $entry['remedial_score']
                    : null;
                $notes = $entry['notes'] ?? null;

                if ($rawScore !== null && ($rawScore < 0.0 || $rawScore > $component->max_score)) {
                    throw new InvalidArgumentException("Nilai [{$rawScore}] berada di luar rentang valid (0 - {$component->max_score}).");
                }

                // Hitung skor akhir komponen
                $finalScore = null;
                if ($rawScore !== null) {
                    if ($remedialScore !== null && $rawScore < $component->passing_grade) {
                        $finalScore = $this->calculationEngine->calculateRemedialScore(
                            $rawScore,
                            $remedialScore,
                            $component->passing_grade
                        );
                    } else {
                        $finalScore = $rawScore;
                    }
                }

                $score = Score::updateOrCreate(
                    [
                        'enrollment_id' => $enrollmentId,
                        'assessment_component_id' => $component->id,
                    ],
                    [
                        'school_id' => $schoolId,
                        'raw_score' => $rawScore,
                        'remedial_score' => $remedialScore,
                        'final_score' => $finalScore,
                        'notes' => $notes,
                        'recorded_by_user_id' => $actor->id,
                    ]
                );

                // Jika ada remedial yang dicatat, rekam ke riwayat remedial
                if ($remedialScore !== null && $rawScore !== null && $rawScore < $component->passing_grade) {
                    RemedialRecord::create([
                        'score_id' => $score->id,
                        'initial_score' => $rawScore,
                        'remedial_score' => $remedialScore,
                        'passing_grade' => $component->passing_grade,
                        'adjusted_score' => $finalScore ?? $remedialScore,
                        'conducted_at' => now()->toDateString(),
                        'notes' => $notes,
                        'recorded_by_user_id' => $actor->id,
                    ]);
                    $remedialCount++;
                }

                $savedCount++;
            }

            $this->auditLogger->log(
                eventType: 'assessment.scores.saved_batch',
                targetType: 'assessment_component',
                targetId: (string) $component->id,
                newValues: [
                    'saved_count' => $savedCount,
                    'remedial_count' => $remedialCount,
                ],
                oldValues: null,
                actor: $actor,
                schoolId: $schoolId
            );

            return [
                'saved_count' => $savedCount,
                'remedial_count' => $remedialCount,
            ];
        });
    }

    /**
     * Komponen milik penugasan yang sudah mulai dinilai, tetapi belum lengkap untuk semua siswa.
     *
     * @param  array<int, list<int>>  $enrollmentIdsByAssignment
     * @return list<array{component_id: int, component_name: string, teaching_assignment_id: int, missing: int}>
     */
    public function incompleteComponents(int $schoolId, array $enrollmentIdsByAssignment): array
    {
        $enrollmentIdsByAssignment = array_filter($enrollmentIdsByAssignment);
        if ($enrollmentIdsByAssignment === []) {
            return [];
        }

        return AssessmentComponent::query()
            ->join('assessment_schemes', 'assessment_schemes.id', '=', 'assessment_components.scheme_id')
            ->join('scores', 'scores.assessment_component_id', '=', 'assessment_components.id')
            ->where('assessment_schemes.school_id', $schoolId)
            ->where('assessment_schemes.is_active', true)
            ->whereNotNull('scores.final_score')
            ->where(function ($query) use ($enrollmentIdsByAssignment): void {
                foreach ($enrollmentIdsByAssignment as $assignmentId => $enrollmentIds) {
                    $query->orWhere(fn ($scope) => $scope
                        ->where('assessment_components.teaching_assignment_id', $assignmentId)
                        ->whereIn('scores.enrollment_id', $enrollmentIds));
                }
            })
            ->groupBy('assessment_components.id', 'assessment_components.name', 'assessment_components.teaching_assignment_id')
            ->orderBy('assessment_components.id')
            ->toBase()
            ->selectRaw('assessment_components.id, assessment_components.name, assessment_components.teaching_assignment_id, COUNT(scores.id) as filled')
            ->get()
            ->map(fn (object $row): array => [
                'component_id' => (int) $row->id,
                'component_name' => (string) $row->name,
                'teaching_assignment_id' => (int) $row->teaching_assignment_id,
                'missing' => count($enrollmentIdsByAssignment[(int) $row->teaching_assignment_id]) - (int) $row->filled,
            ])
            ->filter(fn (array $item): bool => $item['missing'] > 0)
            ->values()->all();
    }
}
