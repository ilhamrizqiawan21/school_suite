<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Application\Services\AcademicQueryService;
use App\Modules\Core\Application\Services\PortalPageService;
use App\Modules\Core\Application\Services\PortalThemeService;
use App\Modules\Core\Application\Services\PublicPortalService;
use App\Modules\Core\Application\Services\SchoolOrganizationTreeService;
use App\Modules\Core\Application\Services\SchoolScopeService;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\Models\SchoolGalleryAlbum;
use App\Modules\Core\Infrastructure\Models\SchoolNews;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class SchoolProfileController extends Controller
{
    private const HOME_NEWS_LIMIT = 3;

    /** Tema portal: satu kabar utama dan tiga kabar lain. */
    private const PORTAL_HOME_NEWS_LIMIT = 4;

    public function __construct(
        private readonly SchoolOrganizationTreeService $organizationTree,
        private readonly PublicPortalService $portalService,
        private readonly SchoolScopeService $schoolScope,
        private readonly AcademicQueryService $academicQuery,
        private readonly PortalThemeService $portalTheme,
        private readonly PortalPageService $portalPages,
    ) {}

    public function index(Request $request): Response|HttpResponse
    {
        $school = School::query()->orderBy('id')->firstOrFail();

        if ($this->portalPages->enabled()) {
            return $this->portalPages->render($request, $school, 'profile', $this->portalPages->profile($school));
        }

        if ($this->schoolScope->usesMadrasahPublicTheme((string) $school->npsn)) {
            if ($request->header('X-Inertia')) {
                return Inertia::location($request->fullUrl());
            }

            $shell = $this->portalService->madrasahShellData($school);

            return $this->portalService->applyPreviewResponseHeaders(
                response()->view('public.madrasah.profile', $shell),
                (bool) ($shell['isDraftPreview'] ?? false),
            );
        }

        $isDraftPreview = $this->portalService->isDraftPreviewRequested($request, $school);
        $registry = $school->publicContentRegistry();

        return Inertia::render('Public/School/Profile', [
            ...$this->publicData($school),
            'contentBlocks' => $this->schoolScope->publicContentForRequest($school, $isDraftPreview),
            'isDraftPreview' => $isDraftPreview,
        ]);
    }

    public function home(Request $request): Response|HttpResponse
    {
        $school = School::query()->orderBy('id')->firstOrFail();

        $npsn = (string) $school->npsn;

        if ($this->schoolScope->usesPortalPublicTheme()) {
            if ($request->header('X-Inertia')) {
                return Inertia::location(route('public.home'));
            }

            $data = $this->publicData($school, self::PORTAL_HOME_NEWS_LIMIT);
            $home = $this->portalTheme->homeData($school, $data['news']);
            $this->portalService->recordAnonymousVisit((int) $school->id);

            return $this->portalService->applyPreviewResponseHeaders(
                response()->view('public.portal.home', $home),
                $home['isDraftPreview'],
            );
        }

        if ($this->schoolScope->usesMadrasahPublicTheme($npsn)) {
            if ($request->header('X-Inertia')) {
                return Inertia::location(route('public.home'));
            }

            $data = $this->publicData($school);
            $shell = $this->portalService->madrasahShellData($school, true);

            return $this->portalService->applyPreviewResponseHeaders(
                response()->view('public.madrasah.home', [
                    ...$shell,
                    'profile' => [...($data['school'] ?? []), ...($shell['profile'] ?? [])],
                    'news' => $data['news'] ?? [],
                    'gallery' => $data['gallery'] ?? [],
                    'achievements' => $this->portalService->publishedAchievements((int) $school->id, 4),
                    'activeTeacherCount' => $this->academicQuery->countPublicDirectoryTeachers((int) $school->id),
                ]),
                (bool) ($shell['isDraftPreview'] ?? false),
            );
        }

        $data = $this->publicData($school);
        $isDraftPreview = $this->portalService->isDraftPreviewRequested($request, $school);
        $registry = $school->publicContentRegistry();

        return Inertia::render('Public/School/Home', [
            'school' => $data['school'],
            'news' => $data['news'],
            'gallery' => $data['gallery'],
            'contentBlocks' => $this->schoolScope->publicContentForRequest($school, $isDraftPreview),
            'isDraftPreview' => $isDraftPreview,
            'visitStats' => $this->portalService->recordAnonymousVisit((int) $school->id),
            'prayerSchedule' => $this->portalService->prayerTimesForSchool($school),
            'shortcuts' => [
                ['key' => 'ppdb', 'label' => 'PPDB Online', 'description' => 'Pendaftaran peserta didik baru', 'href' => '/ppdb'],
                ['key' => 'ptsp', 'label' => 'PTSP Online', 'description' => 'Layanan persuratan & administrasi', 'href' => '/layanan/ptsp'],
                ['key' => 'siap_lapor', 'label' => 'Siap Lapor', 'description' => 'Kanal pengaduan aman & terpantau', 'href' => '/e-layanan?q=Aduan'],
                ['key' => 'lacak', 'label' => 'Lacak Berkas', 'description' => 'Pantau progres tiket layanan', 'href' => '/lacak'],
            ],
            'socialLinks' => data_get($school->settings, 'social_links', []),
        ]);
    }

    public function programs(): Response
    {
        $data = $this->publicData();

        return Inertia::render('Public/School/Programs', [
            'school' => $data['school'],
            'news' => $data['news'],
            'gallery' => $data['gallery'],
            'contentBlocks' => $data['contentBlocks'],
        ]);
    }

    public function studentLife(): Response
    {
        $data = $this->publicData();

        return Inertia::render('Public/School/StudentLife', [
            'school' => $data['school'],
            'news' => $data['news'],
            'gallery' => $data['gallery'],
            'contentBlocks' => $data['contentBlocks'],
        ]);
    }

    public function contact(Request $request): Response|HttpResponse
    {
        $school = School::query()->firstOrFail();

        if ($this->portalPages->enabled()) {
            return $this->portalPages->render($request, $school, 'contact', ['contact' => $this->portalTheme->contact($school)]);
        }

        return Inertia::render('Public/School/Contact', [
            'school' => $this->publicData()['school'],
            'serviceHours' => data_get($school->settings, 'service_hours'),
            'mapUrl' => data_get($school->settings, 'map_url'),
        ]);
    }

    /** @return array<string, mixed> */
    private function publicData(?School $school = null, int $newsLimit = self::HOME_NEWS_LIMIT): array
    {
        $school ??= School::query()->firstOrFail();
        $news = SchoolNews::query()
            ->with('photos')
            ->where('school_id', $school->id)
            ->where('status', 'published')
            ->where('is_archived', false)
            ->whereNotIn('category', ['karir-alumni', 'beasiswa-alumni'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->limit($newsLimit)
            ->get()
            ->map(fn (SchoolNews $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'slug' => $item->slug,
                'excerpt' => $item->excerpt,
                'published_at' => $item->published_at?->toIso8601String(),
                'photos' => $item->photos->map(fn ($photo): array => [
                    'id' => $photo->id,
                    'name' => $photo->original_name,
                    'caption' => $photo->caption,
                    'url' => route('core.news.photo', [$item->slug, $photo->id]),
                ])->values()->all(),
            ])
            ->values();
        $gallery = SchoolGalleryAlbum::query()
            ->with('photos')
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->filter(fn (SchoolGalleryAlbum $album): bool => $album->photos->isNotEmpty())
            ->map(fn (SchoolGalleryAlbum $album): array => [
                'id' => $album->id,
                'title' => $album->title,
                'caption' => $album->caption,
                'url' => route('core.gallery.photo', [$album->photos->first()->id]),
            ])
            ->values();
        $organization = array_map(function (array $member): array {
            $photoPath = $member['photo_path'] ?? null;
            unset($member['photo_path']);
            $member['photo_url'] = $photoPath ? route('core.organization.photo', [$member['id']]) : null;

            return $member;
        }, $this->organizationTree->rowsForSchool((int) $school->id, true));

        return [
            'school' => [
                ...$school->only([
                    'name', 'legal_name', 'level', 'school_status', 'accreditation',
                    'address', 'phone', 'email', 'principal_name', 'website',
                    'about', 'principal_message', 'vision', 'mission',
                ]),
                'logo_url' => $school->publicBrandingUrl('logo'),
                'theme' => $school->publicTheme(),
            ],
            'news' => $news->all(),
            'gallery' => $gallery->all(),
            'organization' => $organization,
            'contentBlocks' => $this->schoolScope->publicContentForRequest($school),
        ];
    }
}
