<?php

declare(strict_types=1);

namespace App\Modules\Admissions\Application\Services;

use App\Modules\Admissions\Infrastructure\Models\AdmissionApplicant;
use App\Modules\Admissions\Infrastructure\Models\AdmissionDocumentRequirement;
use App\Modules\Admissions\Infrastructure\Models\AdmissionPeriod;
use App\Modules\Admissions\Infrastructure\Models\AdmissionTrack;
use App\Modules\Core\Application\Services\ExternalApplicantAuthService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Isi halaman SPMB tema `portal`: jadwal dan syarat, formulir, dan status pendaftaran. */
class PublicAdmissionPageService
{
    public const SESSION_ACCESS = 'ppdb_candidate_access';

    /** Status periode => [nama tahap, kolom mulai, kolom selesai]. Urutannya adalah urutan tahap. */
    private const STAGES = [
        'registration_open' => ['Pendaftaran', 'registration_start', 'registration_end'],
        'verification' => ['Pemeriksaan berkas', 'verification_start', 'verification_end'],
        'selection' => ['Seleksi', 'selection_start', 'selection_end'],
        'announcement' => ['Pengumuman', 'announcement_at', null],
        're_registration' => ['Daftar ulang', 're_registration_start', 're_registration_end'],
    ];

    public function __construct(
        private readonly CandidatePortalService $candidates,
        private readonly ExternalApplicantAuthService $externalAuth,
    ) {}

    /** @return list<array<string, mixed>> */
    public function periods(int $schoolId): array
    {
        return array_values($this->publicPeriods($schoolId)->get()->map(function (AdmissionPeriod $period) use ($schoolId): array {
            $tracks = $period->tracks->map(static fn (AdmissionTrack $track): array => [
                'name' => $track->name,
                'quota' => (int) $track->quota,
                'requirements' => $track->requirements->map(static fn (AdmissionDocumentRequirement $requirement): string => $requirement->is_required ? $requirement->label : $requirement->label.' (bila ada)')->all(),
            ])->all();
            $requirements = array_column($tracks, 'requirements');

            return [
                'name' => $period->name,
                ...$this->headline($schoolId, $period),
                'open' => $this->candidates->isRegistrationOpen($schoolId, $period),
                'stages' => $this->stages($period),
                'tracks' => $tracks,
                // Syarat yang sama untuk semua jalur cukup ditulis sekali.
                'shared_requirements' => count(array_unique($requirements, SORT_REGULAR)) === 1 ? $requirements[0] : null,
            ];
        })->all());
    }

    /** @return list<array<string, mixed>> Jalur yang bisa dipilih sekarang, dari semua periode yang sedang dibuka. */
    public function openTracks(int $schoolId): array
    {
        $periods = $this->publicPeriods($schoolId)->get()
            ->filter(fn (AdmissionPeriod $period): bool => $this->candidates->isRegistrationOpen($schoolId, $period));

        return array_values($periods->flatMap(static fn (AdmissionPeriod $period) => $period->tracks->map(static fn (AdmissionTrack $track): array => [
            'id' => (int) $track->id,
            'period_id' => (int) $period->id,
            'name' => $track->name,
            'period_name' => $periods->count() > 1 ? $period->name : null,
            'documents' => $track->requirements->map(static fn (AdmissionDocumentRequirement $requirement): array => [
                'key' => (string) $requirement->id,
                'label' => $requirement->label,
                'required' => (bool) $requirement->is_required,
            ])->all(),
        ]))->all());
    }

    /**
     * Pendaftaran yang boleh dilihat sesi ini, dibaca ulang dari basis data supaya tahan muat ulang.
     *
     * @return list<array<string, mixed>>
     */
    public function applications(Request $request, int $schoolId): array
    {
        $ids = array_keys(array_filter((array) $request->session()->get(self::SESSION_ACCESS, [])));
        $account = $this->externalAuth->currentFromSession($request, $schoolId);
        if ($ids === [] && $account === null) {
            return [];
        }

        return array_values(AdmissionApplicant::query()
            ->with(['period', 'track.requirements', 'documents', 'selectionResult', 'reRegistration'])
            ->where('school_id', $schoolId)
            ->where(static function (Builder $query) use ($ids, $account): void {
                $query->whereIn('id', $ids);
                if ($account !== null) {
                    $query->orWhere('external_applicant_id', (int) $account['id']);
                }
            })
            ->latest('id')
            ->get()
            ->map(fn (AdmissionApplicant $applicant): array => [
                ...$this->candidates->serializeCandidateView($schoolId, $applicant),
                'announcement_date' => self::date($applicant->period?->announcement_at),
                're_registration_range' => self::range($applicant->period?->re_registration_start, $applicant->period?->re_registration_end),
                'details' => [
                    'previous_school' => (string) $applicant->previous_school,
                    'parent_name' => (string) $applicant->parent_name,
                    'parent_phone' => (string) $applicant->parent_phone,
                    'address' => (string) $applicant->address,
                ],
            ])->all());
    }

    /** @return Builder<AdmissionPeriod> */
    private function publicPeriods(int $schoolId): Builder
    {
        return AdmissionPeriod::query()
            ->where('school_id', $schoolId)
            ->whereIn('status', array_keys(self::STAGES))
            ->with(['tracks' => static fn ($query) => $query->where('is_active', true)->with('requirements')])
            ->orderByDesc('registration_start')
            ->orderByDesc('id');
    }

    /** @return array{headline: string, note: ?string} */
    private function headline(int $schoolId, AdmissionPeriod $period): array
    {
        if ($period->status === 'registration_open') {
            $state = $this->candidates->registrationState($schoolId, $period);
            $end = self::date($period->registration_end);

            return match ($state) {
                'open' => ['headline' => 'Pendaftaran dibuka', 'note' => $end === null ? null : 'Terakhir '.$end.'.'],
                'upcoming' => ['headline' => 'Dibuka '.self::date($period->registration_start), 'note' => 'Siapkan berkas sesuai jalur yang akan dipilih.'],
                default => ['headline' => 'Pendaftaran sudah ditutup', 'note' => 'Terakhir '.$end.'.'],
            };
        }

        $announced = $this->candidates->isAnnouncementReleased($schoolId, $period);
        $announcement = self::date($period->announcement_at);
        $waiting = $announcement === null ? null : 'Hasil diumumkan '.$announcement.'.';

        return match (true) {
            $period->status === 'verification' => ['headline' => 'Berkas sedang diperiksa', 'note' => $waiting],
            $period->status === 'selection' || ! $announced => ['headline' => 'Menunggu pengumuman', 'note' => $waiting],
            $this->candidates->isReRegistrationWindowOpen($schoolId, $period) && $period->status === 're_registration' => [
                'headline' => 'Daftar ulang dibuka',
                'note' => $period->re_registration_end === null ? null : 'Terakhir '.self::date($period->re_registration_end).'.',
            ],
            default => ['headline' => 'Hasil sudah diumumkan', 'note' => 'Lihat hasilnya dengan nomor pendaftaran dan PIN.'],
        };
    }

    /** @return list<array{label: string, dates: ?string, current: bool}> */
    private function stages(AdmissionPeriod $period): array
    {
        $stages = [];
        foreach (self::STAGES as $status => [$label, $start, $end]) {
            $stages[] = [
                'label' => $label,
                'dates' => self::range($period->{$start}, $end === null ? null : $period->{$end}),
                'current' => $period->status === $status,
            ];
        }

        return $stages;
    }

    private static function date(?CarbonInterface $date): ?string
    {
        return $date?->copy()->locale('id')->isoFormat('D MMMM YYYY');
    }

    private static function range(?CarbonInterface $start, ?CarbonInterface $end): ?string
    {
        if ($start === null || $end === null || $start->isSameDay($end)) {
            return self::date($start ?? $end);
        }

        $format = $start->year === $end->year ? ($start->month === $end->month ? 'D' : 'D MMMM') : 'D MMMM YYYY';

        return $start->copy()->locale('id')->isoFormat($format).' sampai '.self::date($end);
    }
}
