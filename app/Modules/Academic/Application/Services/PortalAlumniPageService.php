<?php

declare(strict_types=1);

namespace App\Modules\Academic\Application\Services;

use App\Modules\Core\Application\Services\PortalPageService;
use App\Modules\Core\Application\Services\PublicPortalService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman alumni pada tema publik `portal`: direktori per angkatan dan pembaruan data. */
class PortalAlumniPageService
{
    private const PER_PAGE = 60;

    private const STORIES_SHOWN = 3;

    private const STATUS_LABELS = [
        'studying' => 'Kuliah',
        'working' => 'Bekerja',
        'civil_servant' => 'ASN, TNI, atau Polri',
        'freelance' => 'Pekerja lepas',
        'entrepreneur' => 'Wirausaha',
        'training' => 'Kursus atau pelatihan',
        'homemaker' => 'Mengurus rumah tangga',
        'job_seeking' => 'Mencari kerja',
        'retired' => 'Pensiun',
        'other' => 'Lainnya',
    ];

    public function __construct(
        private readonly PortalPageService $pages,
        private readonly AlumniService $alumni,
        private readonly PublicPortalService $publicPortal,
    ) {}

    public function enabled(): bool
    {
        return $this->pages->enabled();
    }

    /** Tanpa pencarian, halaman menampilkan satu angkatan: yang dipilih atau yang terbaru. */
    public function directory(Request $request): Response
    {
        $school = $this->pages->primarySchool();
        $search = self::query($request, 'q');
        $chosen = (int) self::query($request, 'angkatan');
        $years = $this->alumni->publicYears((int) $school->id);
        $year = in_array($chosen, $years, true) ? $chosen : null;
        if ($year === null && $search === '') {
            $year = $years[0] ?? null;
        }
        $result = $this->alumni->publicHomeDirectory((int) $school->id, [
            'search' => $search, 'graduation_year' => $year, 'per_page' => self::PER_PAGE,
        ]);
        $opportunities = $this->publicPortal->alumniOpportunities((int) $school->id);
        $people = array_map(self::person(...), $result['data']);
        $pageUrl = static fn (int $page): string => route('academic.alumni.public.portal', array_filter(['q' => $search, 'angkatan' => $year, 'page' => $page]));

        return $this->pages->render($request, $school, 'alumni', [
            'search' => $search,
            'year' => $year,
            'decades' => collect($years)->groupBy(static fn (int $value): int => intdiv($value, 10) * 10)->all(),
            'total' => $result['total'],
            'classes' => collect($people)->groupBy('year')->all(),
            'stories' => collect($people)->whereNotNull('story')->unique('story')->take(self::STORIES_SHOWN)->values()->all(),
            'currentPage' => $result['current_page'],
            'lastPage' => $result['last_page'],
            'previousUrl' => $result['current_page'] > 1 ? $pageUrl($result['current_page'] - 1) : null,
            'nextUrl' => $result['current_page'] < $result['last_page'] ? $pageUrl($result['current_page'] + 1) : null,
            'opportunities' => array_filter([
                'Lowongan' => $opportunities['careers'],
                'Beasiswa' => $opportunities['scholarships'],
            ]),
        ]);
    }

    /** @return array<string, mixed> Prop tambahan formulir data alumni. Kosong pada tema lain. */
    public function tracerProps(Request $request): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return [
            'tabs' => $this->pages->tabs($request, 'alumni'),
            'closed' => $this->pages->closedMessage($this->pages->primarySchool(), 'tracer-alumni'),
            'activities' => self::STATUS_LABELS,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{name: string, year: int, class: ?string, activity: ?string, email: ?string, phone: ?string, story: ?string}
     */
    private static function person(array $row): array
    {
        // Kegiatan hanya ditampilkan bila pemilik data mengizinkannya.
        $activity = $row['shares_career'] ? implode(', ', array_filter([
            self::STATUS_LABELS[$row['current_status']] ?? null,
            $row['position_or_program'],
            $row['institution_or_company'],
        ])) : '';

        return [
            'name' => $row['full_name'],
            'year' => $row['graduation_year'],
            'class' => $row['major_or_class'],
            'activity' => $activity ?: null,
            'email' => $row['contact_email'],
            'phone' => $row['contact_phone'],
            'story' => filled($row['testimonial']) ? $row['testimonial'] : null,
        ];
    }

    private static function query(Request $request, string $key): string
    {
        $value = $request->query($key, '');

        return is_string($value) ? mb_substr(trim($value), 0, 150) : '';
    }
}
