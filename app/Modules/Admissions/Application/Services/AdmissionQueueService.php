<?php

declare(strict_types=1);

namespace App\Modules\Admissions\Application\Services;

use App\Modules\Admissions\Infrastructure\Models\AdmissionApplicant;
use App\Modules\Admissions\Infrastructure\Models\AdmissionPeriod;

class AdmissionQueueService
{
    private const WAITING = [
        'registered' => 'berkas baru',
        'needs_revision' => 'menunggu perbaikan',
        'selection_review' => 'dalam seleksi',
    ];

    /**
     * Pendaftar yang menunggu tindak lanjut pada periode terbaru, periode yang dibuka lebih dulu di halaman SPMB.
     *
     * @return ?array{key: string, count: int, detail: string, url: string}
     */
    public function waitingApplicants(int $schoolId): ?array
    {
        $periodId = AdmissionPeriod::where('school_id', $schoolId)->latest()->value('id');
        if ($periodId === null) {
            return null;
        }

        $counts = AdmissionApplicant::where('school_id', $schoolId)->where('period_id', $periodId)
            ->whereIn('status', array_keys(self::WAITING))
            ->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return $counts->isEmpty() ? null : [
            'key' => 'admissions',
            'count' => (int) $counts->sum(),
            'detail' => collect(self::WAITING)->filter(fn (string $label, string $status): bool => $counts->has($status))
                ->map(fn (string $label, string $status): string => "{$counts[$status]} {$label}")->implode(', '),
            'url' => '/spmb/pendaftar',
        ];
    }
}
