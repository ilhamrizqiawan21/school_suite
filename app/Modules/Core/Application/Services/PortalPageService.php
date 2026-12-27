<?php

declare(strict_types=1);

namespace App\Modules\Core\Application\Services;

use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\Models\SchoolNews;
use App\Modules\Core\Interface\Http\Requests\Rules\SafePublicUrl;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Halaman dalam untuk tema publik `portal`. Data yang kosong dibiarkan kosong. */
class PortalPageService
{
    public const NEWS_PER_PAGE = 20;

    /** Lowongan dan beasiswa punya tempat sendiri di halaman alumni. */
    public const ALUMNI_CATEGORIES = ['karir-alumni', 'beasiswa-alumni'];

    /** Jabatan pengganti dari AcademicQueryService ketika guru belum punya mata pelajaran. */
    private const UNKNOWN_POSITION = 'Guru Mata Pelajaran';

    private const SECTIONS = [
        'profil' => ['Tentang sekolah' => '/profil-sekolah', 'Struktur organisasi' => '/struktur-organisasi', 'Guru dan staf' => '/direktori-gtk'],
        'kabar' => ['Berita' => '/berita', 'Galeri' => '/galeri'],
        'layanan' => ['Semua layanan' => '/e-layanan', 'Izin siswa' => '/layanan/izin-siswa', 'Lacak berkas' => '/lacak', 'Verifikasi' => '/verifikasi'],
        'spmb' => ['Jadwal dan syarat' => '/ppdb', 'Isi formulir' => '/ppdb/daftar', 'Cek status' => '/ppdb/status'],
        'perpustakaan' => ['Cari buku' => '/perpustakaan', 'Pinjaman dan bebas pustaka' => '/perpustakaan/pinjaman', 'Usulkan buku' => '/perpustakaan/usulan', 'Buku tamu' => '/perpustakaan/kunjungan'],
        'alumni' => ['Direktori' => '/alumni', 'Perbarui data' => '/layanan/tracer-alumni', 'Legalisir ijazah' => '/layanan/legalisir'],
    ];

    public function __construct(
        private readonly SchoolScopeService $schoolScope,
        private readonly PortalThemeService $theme,
        private readonly PublicPortalService $portalService,
    ) {}

    public function enabled(): bool
    {
        return $this->schoolScope->usesPortalPublicTheme();
    }

    /** @param array<string, mixed> $data */
    public function render(Request $request, School $school, string $view, array $data): Response
    {
        // Kunjungan Inertia dari halaman Vue harus memuat dokumen Blade secara utuh.
        // Pesan sekali tampil (PIN, tanda terima) harus bertahan sampai dokumen itu dimuat.
        if ($request->header('X-Inertia')) {
            if ($request->hasSession()) {
                $request->session()->reflash();
            }

            return Inertia::location($request->fullUrl());
        }

        $isDraftPreview = $this->portalService->isDraftPreviewRequested($request, $school);

        return $this->portalService->applyPreviewResponseHeaders(
            response()->view('public.portal.'.$view, [
                ...$this->theme->shellData($school),
                'isDraftPreview' => $isDraftPreview,
                'sections' => array_map(static fn (array $links): array => self::links($request, $links), self::SECTIONS),
                ...$data,
            ]),
            $isDraftPreview,
        );
    }

    /** @param array<string, mixed> $data */
    public function renderPrimary(Request $request, string $view, array $data): Response
    {
        return $this->render($request, $this->primarySchool(), $view, $data);
    }

    /**
     * Prop tambahan untuk halaman layanan Vue. Kosong pada tema lain.
     *
     * @return array<string, mixed>
     */
    public function serviceProps(Request $request, ?string $serviceCode): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return [
            'tabs' => $this->tabs($request, 'layanan'),
            'closed' => $serviceCode === null ? null : $this->closedMessage($this->primarySchool(), $serviceCode),
            'statusLabels' => PortalServicePageService::STATUS_LABELS,
        ];
    }

    /** Nama komponen Vue: versi portal memakai awalan `Portal` di folder yang sama. */
    public function component(string $name): string
    {
        return 'Public/Services/'.($this->enabled() ? 'Portal' : '').$name;
    }

    public function closedMessage(School $school, string $serviceCode): ?string
    {
        return $this->portalService->closedServiceMessage($serviceCode, $school);
    }

    public function primarySchool(): School
    {
        return School::query()->findOrFail((int) $this->schoolScope->getPrimaryPublicSnapshot()['id']);
    }

    /** @return array<string, array{href: string, current: bool}> Tab untuk halaman Vue. */
    public function tabs(Request $request, string $section): array
    {
        return self::links($request, self::SECTIONS[$section]);
    }

    /** @return array<string, mixed> */
    public function profile(School $school): array
    {
        return [
            'about' => self::paragraphs($school->about),
            'vision' => self::text($school->vision),
            'mission' => self::missionPoints($school->mission),
            'welcome' => $this->theme->welcome($school),
            'identity' => array_filter([
                'Nama resmi' => self::text($school->legal_name),
                'NPSN' => self::text($school->npsn),
                'Jenjang' => self::text($school->level),
                'Status' => self::text($school->school_status),
                'Akreditasi' => self::text($school->accreditation),
                'Kepala '.mb_strtolower(PortalThemeService::kind($school)) => self::text($school->principal_name),
                'Alamat' => self::text($school->address),
            ]),
        ];
    }

    /**
     * Menyusun baris datar menjadi pohon. Bawahan dikelompokkan menurut bidang.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function organizationTree(array $rows): array
    {
        $ids = array_column($rows, 'id');
        $byParent = [];
        foreach ($rows as $row) {
            $parent = in_array($row['parent_id'], $ids, true) && $row['depth'] > 0 ? $row['parent_id'] : 0;
            $byParent[$parent][] = $row;
        }

        $build = static function (int $parent) use (&$build, $byParent): array {
            return array_map(static function (array $row) use ($build): array {
                $children = $build((int) $row['id']);

                return [
                    ...$row,
                    'groups' => collect($children)
                        ->groupBy(static fn (array $child): string => trim((string) $child['department']))
                        ->all(),
                ];
            }, $byParent[$parent] ?? []);
        };

        return $build(0);
    }

    /**
     * @param  list<array<string, mixed>>  $teachers
     * @return array{teachers: list<array{name: string, subject: ?string}>, total: int, search: string}
     */
    public function teachers(array $teachers, string $search): array
    {
        $rows = array_map(static fn (array $teacher): array => [
            'name' => $teacher['name'],
            'subject' => $teacher['position'] === self::UNKNOWN_POSITION ? null : $teacher['position'],
        ], $teachers);
        $needle = mb_strtolower($search);

        return [
            'teachers' => $needle === '' ? $rows : array_values(array_filter(
                $rows,
                static fn (array $row): bool => str_contains(mb_strtolower($row['name'].' '.$row['subject']), $needle),
            )),
            'total' => count($rows),
            'search' => $search,
        ];
    }

    /**
     * Berita utama hanya di halaman pertama dan hanya bila punya foto; sisanya dikelompokkan per bulan.
     *
     * @param  LengthAwarePaginator<int, SchoolNews>  $page
     * @return array<string, mixed>
     */
    public function newsList(School $school, LengthAwarePaginator $page): array
    {
        $items = $this->newsItems($school, collect($page->items()));
        $lead = $page->currentPage() === 1 && ($items->first()['photos'] ?? []) !== [] ? $items->first() : null;

        return [
            'page' => $page,
            'lead' => $lead,
            'months' => $items->skip($lead === null ? 0 : 1)
                ->groupBy(static fn (array $item): string => $item['date']->isoFormat('MMMM YYYY'))
                ->all(),
        ];
    }

    /**
     * @param  Collection<int, SchoolNews>  $others
     * @return array<string, mixed>
     */
    public function newsArticle(School $school, SchoolNews $news, Collection $others): array
    {
        return [
            'article' => [
                ...$this->newsItems($school, collect([$news]))->first(),
                'paragraphs' => self::paragraphs($news->body),
            ],
            'others' => $this->newsItems($school, $others)->all(),
        ];
    }

    /**
     * Video contoh bawaan lingkungan lokal tidak ditampilkan.
     *
     * @return list<array{title: string, description: ?string, url: string}>
     */
    public function videos(School $school): array
    {
        return collect($this->portalService->publicVideosForSchool($school, true))
            ->reject(static fn (array $video): bool => (bool) ($video['is_demo'] ?? false) || blank($video['youtube_id'] ?? null))
            ->map(static fn (array $video): array => [
                'title' => $video['title'],
                'description' => self::text($video['description']),
                'url' => 'https://www.youtube.com/watch?v='.rawurlencode((string) $video['youtube_id']),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, SchoolNews>  $news
     * @return Collection<int, array<string, mixed>>
     */
    private function newsItems(School $school, Collection $news): Collection
    {
        $timezone = $this->schoolScope->getTimezone((int) $school->id);

        return $news->values()->map(static function (SchoolNews $item) use ($timezone): array {
            $excerpt = self::text($item->excerpt);

            return [
                'title' => $item->title,
                // Ringkasan prestasi ditulis admin sebagai "Peringkat | Tingkat | Nama".
                'excerpt' => $excerpt === null ? null : (string) preg_replace('/\s*\|\s*/', ', ', $excerpt),
                'url' => route('core.news.public.show', ['slug' => $item->slug]),
                'date' => CarbonImmutable::parse($item->published_at)->setTimezone($timezone)->locale('id'),
                'photos' => $item->photos->map(static fn ($photo): array => [
                    'url' => route('core.news.photo', [$item->slug, $photo->id]),
                    'caption' => self::text($photo->caption),
                ])->values()->all(),
            ];
        });
    }

    /** @return list<string> */
    private static function paragraphs(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/u', (string) $value) ?: [])));
    }

    /** @return list<string> */
    private static function missionPoints(?string $value): array
    {
        return collect(preg_split('/\R/u', (string) $value) ?: [])
            ->map(static fn (string $line): string => trim((string) preg_replace('/^\s*(?:\d+[.)]|[-•*])\s+/u', '', $line)))
            ->filter()
            ->values()
            ->all();
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? Str::squish($value) : null;
    }

    /**
     * @param  array<string, string>  $links
     * @return array<string, array{href: string, current: bool}>
     */
    private static function links(Request $request, array $links): array
    {
        return array_map(static fn (string $href): array => [
            'href' => SafePublicUrl::forApplication($href),
            'current' => $request->is(ltrim($href, '/')),
        ], $links);
    }
}
