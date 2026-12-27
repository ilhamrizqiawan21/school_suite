<?php

declare(strict_types=1);

namespace App\Modules\Core\Application\Services;

use App\Modules\Admissions\Application\Services\CandidatePortalService;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Interface\Http\Requests\Rules\SafePublicUrl;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** Data kerangka dan beranda untuk tema publik `portal`. Data yang kosong dibiarkan kosong. */
class PortalThemeService
{
    private const DEFAULT_PRIMARY = '#3157a4';

    private const MIN_TEXT_CONTRAST = 4.5;

    private const DATE_FORMAT = 'dddd, D MMMM YYYY';

    /** @var list<array{label: string, href: string, match: list<string>}> */
    private const MENU = [
        ['label' => 'Beranda', 'href' => '/', 'match' => ['/']],
        ['label' => 'Profil', 'href' => '/profil-sekolah', 'match' => ['profil-sekolah', 'struktur-organisasi', 'direktori-gtk']],
        ['label' => 'Akademik', 'href' => '/akademik-fasilitas', 'match' => ['akademik-fasilitas', 'kesiswaan-prestasi', 'prestasi']],
        ['label' => 'Kabar', 'href' => '/berita', 'match' => ['berita', 'galeri']],
        ['label' => 'Layanan', 'href' => '/e-layanan', 'match' => ['e-layanan', 'layanan', 'lacak', 'lapor', 'verifikasi']],
        ['label' => 'SPMB', 'href' => '/ppdb', 'match' => ['ppdb']],
        ['label' => 'Kontak', 'href' => '/kontak', 'match' => ['kontak']],
    ];

    /** @var array<string, array<string, string>> */
    private const FOOTER = [
        'Layanan' => ['Izin siswa' => '/layanan/izin-siswa', 'Lacak berkas' => '/lacak', 'Verifikasi dokumen' => '/verifikasi', 'Semua layanan' => '/e-layanan'],
        'Sekolah' => ['Guru dan tenaga kependidikan' => '/direktori-gtk', 'Kesiswaan' => '/kesiswaan-prestasi', 'Galeri' => '/galeri', 'Alumni' => '/alumni'],
        'Informasi' => ['Unduhan' => '/pusat-unduh', 'Perpustakaan' => '/perpustakaan', 'Zona Integritas' => '/zona-integritas'],
    ];

    /** @var list<array{code: ?string, label: string, description: string, href: string}> */
    private const TASKS = [
        ['code' => 'izin-siswa', 'label' => 'Ajukan izin siswa', 'description' => 'Sakit, keperluan keluarga, atau dispensasi', 'href' => '/layanan/izin-siswa'],
        ['code' => null, 'label' => 'Lacak berkas', 'description' => 'Pantau pengajuan yang sudah dikirim', 'href' => '/lacak'],
        ['code' => 'legalisir', 'label' => 'Legalisir ijazah', 'description' => 'Untuk alumni, termasuk yang di luar kota', 'href' => '/layanan/legalisir'],
        ['code' => 'siap-lapor', 'label' => 'Lapor atau mengadu', 'description' => 'Sampaikan masalah ke sekolah', 'href' => '/layanan/lapor'],
    ];

    public function __construct(
        private readonly SchoolScopeService $schoolScope,
        private readonly PublicPortalService $portalService,
        private readonly CandidatePortalService $candidatePortal,
    ) {}

    /** @return array<string, mixed> */
    public function shellData(School $school): array
    {
        $name = trim((string) $school->name) ?: 'Sekolah';
        $signedIn = request()->user() !== null;

        return [
            'pt' => [
                'name' => $name,
                'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
                'logo' => $school->publicBrandingUrl('logo'),
                'favicon' => $school->publicBrandingUrl('favicon') ?? $school->publicBrandingUrl('logo'),
                'address' => self::text($school->address),
                'primary' => self::readablePrimary((string) ($school->publicTheme()['primary'] ?? self::DEFAULT_PRIMARY)),
                'year' => $this->schoolScope->localNow((int) $school->id)->year,
                'menu' => array_map(static fn (array $item): array => [
                    ...$item,
                    'href' => SafePublicUrl::forApplication($item['href']),
                ], self::MENU),
                'footer' => array_map(
                    static fn (array $links): array => array_map(static fn (string $href): string => SafePublicUrl::forApplication($href), $links),
                    self::FOOTER,
                ),
                'home' => SafePublicUrl::forApplication('/'),
                'account' => $signedIn
                    ? ['label' => 'Dasbor', 'href' => SafePublicUrl::forApplication('/dashboard')]
                    : ['label' => 'Masuk', 'href' => SafePublicUrl::forApplication('/login')],
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $news
     * @return array<string, mixed>
     */
    public function homeData(School $school, array $news): array
    {
        $content = $this->portalService->contentContext($school);
        $timezone = $this->schoolScope->getTimezone((int) $school->id);
        $admissions = $this->admissions((int) $school->id);

        return [
            ...$this->shellData($school),
            'isDraftPreview' => $content['isDraftPreview'],
            'seo' => $content['seoCurrent'] ?: ($content['contentBlocks']['seo.current'] ?? []),
            'facts' => $this->facts($school),
            'places' => $this->places(count($news), $admissions['summary'] ?? null),
            'admissions' => $admissions,
            'notice' => $this->notice($content, $this->schoolScope->localNow((int) $school->id)->toDateString()),
            'tasks' => $this->tasks($school),
            'news' => array_map(static fn (array $item): array => [
                'title' => $item['title'],
                'excerpt' => self::text($item['excerpt'] ?? null),
                'url' => route('core.news.public.show', ['slug' => $item['slug']]),
                'date' => CarbonImmutable::parse($item['published_at'])->setTimezone($timezone)->locale('id'),
            ], $news),
            'welcome' => $this->welcome($school),
            'contact' => $this->contact($school),
        ];
    }

    /** Menggelapkan warna sekolah sampai teks putih di atasnya, dan warna itu di atas putih, terbaca. */
    public static function readablePrimary(string $hex): string
    {
        $colour = preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1 ? strtolower($hex) : self::DEFAULT_PRIMARY;

        while (self::contrastWithWhite($colour) < self::MIN_TEXT_CONTRAST) {
            $colour = '#'.implode('', array_map(
                static fn (string $channel): string => str_pad(dechex((int) floor(hexdec($channel) * 0.95)), 2, '0', STR_PAD_LEFT),
                str_split(substr($colour, 1), 2),
            ));
        }

        return $colour;
    }

    public static function contrastWithWhite(string $hex): float
    {
        [$red, $green, $blue] = array_map(static function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 1.05 / (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue + 0.05);
    }

    private function facts(School $school): ?string
    {
        $status = self::text($school->school_status);
        $accreditation = self::text($school->accreditation);
        $parts = array_filter([
            $status === null ? null : self::kind($school).' '.mb_strtolower($status),
            $accreditation === null ? null : (stripos($accreditation, 'akreditasi') !== false ? $accreditation : 'terakreditasi '.$accreditation),
        ]);

        return $parts === [] ? null : Str::ucfirst(implode(', ', $parts));
    }

    /**
     * Tempat pada peta beranda. Kuncinya menentukan letak label di public-portal.css.
     *
     * @return list<array{key: string, label: string, description: string, href: string}>
     */
    private function places(int $newsCount, ?string $admissionSummary): array
    {
        $places = [
            ['tata-usaha', 'Tata usaha', 'Izin, legalisir, lacak berkas', '/e-layanan'],
            ['gerbang', 'Gerbang', $admissionSummary ?? 'Info pendaftaran', '/ppdb'],
            ['mading', 'Mading', $newsCount > 0 ? $newsCount.' kabar terbaru' : 'Kabar sekolah', '/berita'],
            ['lapangan', 'Lapangan', 'Lihat kegiatan siswa', '/galeri'],
            ['perpustakaan', 'Perpustakaan', 'Cari dan pinjam buku', '/perpustakaan'],
            ['ruang-guru', 'Ruang guru', 'Kenali guru dan staf', '/direktori-gtk'],
        ];

        return array_map(static fn (array $place): array => [
            'key' => $place[0],
            'label' => $place[1],
            'description' => $place[2],
            'href' => SafePublicUrl::forApplication($place[3]),
        ], $places);
    }

    /** @return ?array{summary: ?string, title: string, text: string, label: string, href: string} */
    private function admissions(int $schoolId): ?array
    {
        $period = $this->candidatePortal->publicPeriodSummary($schoolId);
        $name = self::text($period['title'] ?? null);
        if ($name === null) {
            return null;
        }

        $date = static fn (string $value, string $format = self::DATE_FORMAT): string => CarbonImmutable::parse($value)->locale('id')->isoFormat($format);
        $name = rtrim($name, '.');
        $href = SafePublicUrl::forApplication('/ppdb');

        if ($period['status'] === 'open') {
            return [
                'summary' => 'Pendaftaran dibuka',
                'title' => 'Pendaftaran siswa baru dibuka',
                'text' => $name.'.'.($period['registration_end'] ? ' Terakhir '.$date($period['registration_end']).'.' : ''),
                'label' => 'Lihat syarat dan daftar',
                'href' => $href,
            ];
        }

        if ($period['status'] === 'upcoming') {
            return [
                'summary' => 'Dibuka '.$date($period['registration_start'], 'D MMMM'),
                'title' => 'Pendaftaran siswa baru dibuka mulai '.$date($period['registration_start']),
                'text' => $name.'.',
                'label' => 'Lihat informasi pendaftaran',
                'href' => $href,
            ];
        }

        return [
            'summary' => null,
            'title' => 'Pendaftaran sudah ditutup',
            'text' => $name.'. Pendaftar dapat memantau tahap berikutnya di sini.',
            'label' => 'Cek status pendaftaran',
            'href' => $href,
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return ?array{title: string, message: string, url: string, link_label: string}
     */
    private function notice(array $content, string $today): ?array
    {
        if ($content['usesPublicTables']) {
            // Jadwal tayang bagian tabel sudah disaring oleh PublicContentService.
            $section = $content['tableSections']['home']['notice'] ?? null;
            $notice = $section === null ? null : [
                'title' => $section['title'] ?? '', 'message' => $section['body'] ?? '',
                'url' => $section['cta_url'] ?? '', 'link_label' => $section['cta_label'] ?? '',
            ];
        } else {
            $block = $content['contentBlocks']['home.notice'] ?? [];
            $starts = (string) ($block['starts_at'] ?? '');
            $ends = (string) ($block['ends_at'] ?? '');
            $active = ($block['visible'] ?? false) !== false && ($starts === '' || $today >= $starts) && ($ends === '' || $today <= $ends);
            $notice = ! $active ? null : [
                'title' => $block['title'] ?? '', 'message' => $block['message'] ?? '',
                'url' => $block['link_url'] ?? '', 'link_label' => $block['link_label'] ?? '',
            ];
        }

        if ($notice === null || trim($notice['title'].$notice['message']) === '') {
            return null;
        }

        return [...$notice, 'url' => SafePublicUrl::forApplication((string) $notice['url'], '')];
    }

    /** @return list<array{label: string, description: string, href: string}> */
    private function tasks(School $school): array
    {
        $overrides = $this->portalService->serviceCatalogOverrides($school);

        return array_map(static fn (array $task): array => [
            'label' => $task['label'],
            'description' => $task['code'] !== null && ($overrides[$task['code']]['available'] ?? true) === false
                ? 'Sedang ditutup untuk pengajuan baru'
                : $task['description'],
            'href' => SafePublicUrl::forApplication($task['href']),
        ], self::TASKS);
    }

    /** @return ?array{message: string, name: ?string, role: string} */
    private function welcome(School $school): ?array
    {
        $message = self::text($school->principal_message);
        if ($message === null) {
            return null;
        }

        return [
            'message' => $message,
            'name' => self::text($school->principal_name),
            'role' => 'Kepala '.mb_strtolower(self::kind($school)),
        ];
    }

    /** @return array<string, string> */
    private function contact(School $school): array
    {
        $phone = self::text($school->phone);
        $setting = static fn (string $key): ?string => self::text(data_get($school->settings, $key));
        $url = static fn (?string $value): ?string => $value === null ? null : (SafePublicUrl::forApplication($value, '') ?: null);

        return array_filter([
            'address' => self::text($school->address),
            'map_url' => $url($setting('map_url')),
            'phone' => $phone,
            'phone_url' => $phone === null ? null : 'tel:'.preg_replace('/[^0-9+]/', '', $phone),
            'whatsapp_url' => $url($setting('whatsapp_url')),
            'email' => self::text($school->email),
            'service_hours' => $setting('service_hours'),
            'holiday_notice' => $setting('holiday_notice'),
        ], static fn (?string $value): bool => $value !== null);
    }

    private static function kind(School $school): string
    {
        return in_array(strtoupper((string) $school->level), ['MI', 'MTS', 'MA', 'MAK'], true) ? 'Madrasah' : 'Sekolah';
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
