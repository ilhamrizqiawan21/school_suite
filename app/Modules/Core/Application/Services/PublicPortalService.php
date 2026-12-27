<?php

declare(strict_types=1);

namespace App\Modules\Core\Application\Services;

use App\Models\User;
use App\Modules\Academic\Application\Services\AcademicQueryService;
use App\Modules\Admissions\Application\Services\CandidatePortalService;
use App\Modules\Core\Infrastructure\Models\PublicDownload;
use App\Modules\Core\Infrastructure\Models\PublicIkmSurvey;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\PublicServiceCatalogEntry;
use App\Modules\Core\Infrastructure\Models\PublicVideo;
use App\Modules\Core\Infrastructure\Models\PublicVisitStat;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\Models\SchoolNews;
use App\Modules\Core\Interface\Http\Requests\Rules\SafePublicUrl;
use App\Shared\Audit\AuditLogger;
use App\Shared\Files\PrivateStorageService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Public portal domain services: downloads, IKM/Zona Integritas,
 * prayer schedule with local fallback, and anonymous visit counters (M4-PUB-05..07).
 */
class PublicPortalService
{
    public const DOWNLOAD_CATEGORIES = [
        'formulir' => 'Formulir',
        'kalender' => 'Kalender Akademik',
        'tata_tertib' => 'Tata Tertib',
        'brosur' => 'Brosur',
        'sop' => 'SOP Layanan',
        'dokumen_resmi' => 'Dokumen Resmi',
    ];

    /** @return list<array<string, mixed>> */
    public function publishedAchievements(int $schoolId, int $limit = 24): array
    {
        return SchoolNews::query()
            ->with('photos')
            ->where('school_id', $schoolId)
            ->where('status', 'published')
            ->where('is_archived', false)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereIn('category', ['prestasi', 'agenda'])
            ->latest('published_at')
            ->limit($limit)
            ->get(['id', 'title', 'slug', 'category', 'excerpt', 'published_at'])
            ->map(static fn (SchoolNews $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'slug' => $item->slug,
                'category' => $item->category,
                'excerpt' => $item->excerpt,
                'published_at' => $item->published_at?->toIso8601String(),
                'photo_url' => $item->photos->first()
                    ? route('core.news.photo', [$item->slug, $item->photos->first()->id])
                    : null,
            ])
            ->values()
            ->all();
    }

    /** @return array{careers: array, scholarships: array} */
    public function alumniOpportunities(int $schoolId): array
    {
        $rows = SchoolNews::query()->where('school_id', $schoolId)->where('status', 'published')
            ->where('is_archived', false)->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereIn('category', ['karir-alumni', 'beasiswa-alumni'])->orderByDesc('published_at')->limit(40)->get();
        $project = static fn ($news): array => ['id' => $news->id, 'title' => $news->title, 'excerpt' => $news->excerpt,
            'url' => route('core.news.public.show', ['slug' => $news->slug])];

        return ['careers' => $rows->where('category', 'karir-alumni')->map($project)->values()->all(),
            'scholarships' => $rows->where('category', 'beasiswa-alumni')->map($project)->values()->all()];
    }

    public function __construct(
        private readonly SchoolScopeService $schoolScope,
        private readonly PrivateStorageService $storage,
        private readonly AuditLogger $auditLogger,
        private readonly PublicContentService $contentService,
        private readonly AcademicQueryService $academicQuery,
        private readonly CandidatePortalService $candidatePortal,
    ) {}

    /**
     * Build shared header/footer/modal data for the Madrasah public Blade theme.
     *
     * @return array<string, mixed>
     */
    public function primaryMadrasahShellData(): array
    {
        $school = School::query()->orderBy('id')->first();

        return $school !== null ? $this->madrasahShellData($school, false) : [
            'safeUrl' => static fn (?string $url, string $fallback = '#'): string => SafePublicUrl::forApplication($url, $fallback),
        ];
    }

    public function madrasahShellData(School $school, bool $incrementVisit = false): array
    {
        $schoolId = (int) $school->id;

        $visits = $incrementVisit
            ? $this->recordAnonymousVisit($schoolId)
            : $this->visitStats($schoolId);

        $profile = [
            ...$school->only([
                'name', 'legal_name', 'npsn', 'level', 'school_status', 'accreditation',
                'address', 'phone', 'email', 'principal_name', 'website', 'timezone',
                'about', 'principal_message', 'vision', 'mission',
            ]),
            'logo_url' => $school->publicBrandingUrl('logo'),
            'favicon_url' => $school->publicBrandingUrl('favicon'),
            'service_hours' => data_get($school->settings, 'service_hours'),
            'holiday_notice' => data_get($school->settings, 'holiday_notice'),
            'emergency_contact' => data_get($school->settings, 'emergency_contact'),
            'map_url' => data_get($school->settings, 'map_url'),
            'whatsapp_url' => data_get($school->settings, 'whatsapp_url'),
            'social_links' => data_get($school->settings, 'social_links', []),
            'parent_agency' => data_get($school->settings, 'parent_agency'),
            'prayer_location' => data_get($school->settings, 'prayer_location') ?? data_get($school->settings, 'prayer_city'),
            'theme' => $school->publicTheme(),
        ];

        $content = $this->contentContext($school);

        return [
            'profile' => $profile,
            ...$content,
            'safeUrl' => static fn (?string $url, string $fallback = '#'): string => SafePublicUrl::forApplication($url, $fallback),
            'gtkCount' => $this->academicQuery->countPublicDirectoryTeachers($schoolId),
            'spmbSummary' => $this->candidatePortal->publicPeriodSummary($schoolId),
            'hideDemoFallbacks' => (bool) ($content['contentBlocks']['shell.options']['hide_demo_fallbacks'] ?? true),
            'visits' => $visits,
            'prayer' => $this->prayerTimesForSchool($school),
            'downloads' => $this->publishedDownloads($schoolId),
            'ikm' => $this->ikmSummary($schoolId),
            'integrityZone' => $this->integrityZoneConfig($school),
            'serviceCatalogOverrides' => $this->serviceCatalogOverrides($school),
        ];
    }

    /**
     * Konten yang diedit admin untuk permintaan ini: terbit, atau draf bila pratinjau diizinkan.
     *
     * @return array<string, mixed>
     */
    public function contentContext(School $school): array
    {
        $isDraftPreview = $this->isDraftPreviewRequested(request(), $school);
        $contentBlocks = $this->schoolScope->publicContentForRequest($school, $isDraftPreview);
        $sourceFlag = (string) config('public_content.source', 'tables');
        $hasPublishedRevision = $this->contentService->publishedSnapshotOrNull($school) !== null;
        $hasDraftTableRows = $isDraftPreview && PublicSection::query()->where('school_id', $school->id)->exists();
        $usesTables = $sourceFlag === 'tables' && ($hasPublishedRevision || $hasDraftTableRows);
        $tableSections = $usesTables ? $this->contentService->visibleSectionsByPage($school, $isDraftPreview) : [];

        return [
            'contentBlocks' => $contentBlocks,
            'usesPublicTables' => $usesTables,
            'tableSections' => $tableSections,
            'publicSection' => static fn (string $page, string $key): ?array => $tableSections[$page][$key] ?? null,
            'seoCurrent' => $usesTables ? $this->resolveSeoFromTable($tableSections, request()->path(), ['about' => $school->about]) : [],
            'isDraftPreview' => $isDraftPreview,
        ];
    }

    /**
     * Check whether private draft preview is requested and strictly authorize it (AP-04.08, AP-04.09).
     */
    public function isDraftPreviewRequested(?Request $request, School $school): bool
    {
        if ($request === null || ! $request->boolean('preview_draft')) {
            return false;
        }

        $user = $request->user();
        if ($user === null || (! Gate::forUser($user)->allows('public-content.edit') && ! Gate::forUser($user)->allows('update', $school))) {
            abort(403, 'Pratinjau draf hanya dapat diakses oleh pengelola sekolah yang berwenang.');
        }

        return true;
    }

    /**
     * @param  array<string, array<string, array<string, mixed>>>  $tableSections
     * @param  array<string, mixed>  $profile
     * @return array{title?: string, description?: string, image_url?: string}
     */
    private function resolveSeoFromTable(array $tableSections, string $path, array $profile): array
    {
        $trimmed = trim($path, '/');
        $slug = match (true) {
            $trimmed === '' => 'home',
            str_starts_with($trimmed, 'profil-sekolah') => 'profile',
            str_starts_with($trimmed, 'direktori-gtk') => 'teachers',
            str_starts_with($trimmed, 'berita') => 'news',
            $trimmed === 'galeri/video' => 'videos',
            str_starts_with($trimmed, 'galeri') => 'gallery',
            str_starts_with($trimmed, 'prestasi') => 'achievements',
            str_starts_with($trimmed, 'perpustakaan') => 'perpustakaan',
            str_starts_with($trimmed, 'pusat-unduh') => 'downloads',
            str_starts_with($trimmed, 'zona-integritas') => 'integrity',
            str_starts_with($trimmed, 'e-layanan') => 'services',
            default => '',
        };

        $seo = $slug !== '' ? ($tableSections[$slug]['seo'] ?? null) : null;
        if (! is_array($seo)) {
            return [];
        }

        return array_filter([
            'title' => is_string($seo['title'] ?? null) && $seo['title'] !== '' ? $seo['title'] : null,
            'description' => is_string($seo['subtitle'] ?? null) && $seo['subtitle'] !== '' ? $seo['subtitle'] : ($profile['about'] ?? null),
            'image_url' => is_string($seo['media_path'] ?? null) && $seo['media_path'] !== '' ? $seo['media_path'] : null,
        ], static fn ($v): bool => $v !== null);
    }

    /**
     * Apply private no-store cache headers when rendering a draft preview response.
     */
    public function applyPreviewResponseHeaders(HttpResponse $response, bool $isDraftPreview): HttpResponse
    {
        if ($isDraftPreview) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    /**
     * Increment anonymous daily visit counter without storing any PII (M4-PUB-07).
     *
     * @return array{today: int, month: int, total: int}
     */
    public function recordAnonymousVisit(int $schoolId): array
    {
        $today = $this->schoolScope->localNow($schoolId)->toDateString();

        DB::transaction(function () use ($schoolId, $today): void {
            $stat = PublicVisitStat::query()
                ->where('school_id', $schoolId)
                ->whereDate('visit_date', $today)
                ->lockForUpdate()
                ->first();

            if ($stat === null) {
                PublicVisitStat::query()->create([
                    'school_id' => $schoolId,
                    'visit_date' => $today,
                    'hits' => 1,
                ]);

                return;
            }

            $stat->increment('hits');
        });

        return $this->visitStats($schoolId);
    }

    /**
     * @return array{today: int, month: int, total: int}
     */
    public function visitStats(int $schoolId): array
    {
        $now = $this->schoolScope->localNow($schoolId);
        $todayDate = $now->toDateString();
        $monthPrefix = $now->format('Y-m');

        $today = (int) PublicVisitStat::query()
            ->where('school_id', $schoolId)
            ->whereDate('visit_date', $todayDate)
            ->sum('hits');

        $month = (int) PublicVisitStat::query()
            ->where('school_id', $schoolId)
            ->whereBetween('visit_date', [$monthPrefix.'-01', $now->copy()->endOfMonth()->toDateString()])
            ->sum('hits');

        $total = (int) PublicVisitStat::query()
            ->where('school_id', $schoolId)
            ->sum('hits');

        return [
            'today' => $today,
            'month' => $month,
            'total' => $total,
        ];
    }

    /**
     * Return prayer schedule for school's timezone with deterministic local fallback (M4-PUB-07).
     *
     * @return array{
     *     timezone: string,
     *     date: string,
     *     location: string,
     *     source: string,
     *     is_fallback: bool,
     *     next_prayer: array{name: string, time: string},
     *     times: list<array{name: string, time: string}>
     * }
     */
    public function prayerTimesForSchool(School $school): array
    {
        $timezone = $this->schoolScope->getTimezone((int) $school->id);
        $localNow = $this->schoolScope->localNow((int) $school->id);
        $configured = data_get($school->settings, 'prayer_times');

        $times = is_array($configured) && $configured !== []
            ? $configured
            : [
                ['name' => 'Subuh', 'time' => '04:45'],
                ['name' => 'Dzuhur', 'time' => '12:10'],
                ['name' => 'Ashar', 'time' => '15:25'],
                ['name' => 'Maghrib', 'time' => '18:15'],
                ['name' => 'Isya', 'time' => '19:25'],
            ];

        $currentHm = $localNow->format('H:i');
        $nextPrayer = $times[0];
        foreach ($times as $slot) {
            if (($slot['time'] ?? '23:59') > $currentHm) {
                $nextPrayer = $slot;
                break;
            }
        }

        $configuredLocation = trim((string) (
            data_get($school->settings, 'prayer_location')
            ?: data_get($school->settings, 'prayer_city')
            ?: ''
        ));

        return [
            'timezone' => $timezone,
            'date' => $localNow->toDateString(),
            'has_location' => $configuredLocation !== '',
            'location' => (string) (
                $configuredLocation
                ?: data_get($school->settings, 'city')
                ?: data_get($school->settings, 'letterhead.city')
                ?: $school->address
                ?: 'Wilayah Sekolah'
            ),
            'source' => is_array($configured) && $configured !== [] ? 'school_settings' : 'local_fallback',
            'is_fallback' => ! (is_array($configured) && $configured !== []),
            'next_prayer' => [
                'name' => (string) $nextPrayer['name'],
                'time' => (string) $nextPrayer['time'],
            ],
            'times' => array_values(array_map(static fn (array $slot): array => [
                'name' => (string) ($slot['name'] ?? ''),
                'time' => (string) ($slot['time'] ?? ''),
            ], $times)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function publishedDownloads(int $schoolId, ?string $category = null): array
    {
        return PublicDownload::query()
            ->where('school_id', $schoolId)
            ->where('is_published', true)
            ->when($category !== null && $category !== '', function ($query) use ($category): void {
                $query->where('category', $category);
            })
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn (PublicDownload $item): bool => $this->storage->exists($item->file_path))
            ->map(static fn (PublicDownload $item): array => [
                'id' => $item->id,
                'category' => $item->category,
                'category_label' => self::DOWNLOAD_CATEGORIES[$item->category] ?? $item->category,
                'title' => $item->title,
                'description' => $item->description,
                'version' => $item->version,
                'original_name' => $item->original_name,
                'mime_type' => $item->mime_type,
                'size_bytes' => $item->size_bytes,
                'download_count' => $item->download_count,
                'download_url' => route('core.public.downloads.file', $item),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array{category: string, title: string, description?: ?string, version?: int, is_published?: bool}  $data
     */
    public function storeDownload(int $schoolId, UploadedFile $file, array $data, ?User $actor = null): PublicDownload
    {
        $stored = $this->storage->storeValidatedUpload(
            $file,
            sprintf('schools/%d/public_downloads', $schoolId),
            PrivateStorageService::DEFAULT_ALLOWED_MIMES,
            10_485_760,
        );

        $download = PublicDownload::query()->create([
            'school_id' => $schoolId,
            'category' => $data['category'],
            'title' => trim($data['title']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'version' => (int) ($data['version'] ?? 1),
            'file_path' => $stored['path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'size_bytes' => $stored['size_bytes'],
            'is_published' => (bool) ($data['is_published'] ?? true),
            'download_count' => 0,
            'uploaded_by' => $actor?->id,
        ]);

        $this->auditLogger->log(
            eventType: 'public_download.created',
            targetType: 'PublicDownload',
            targetId: (string) $download->id,
            newValues: [
                'category' => $download->category,
                'title' => $download->title,
                'is_published' => $download->is_published,
            ],
            actor: $actor,
            schoolId: $schoolId,
        );

        return $download;
    }

    /**
     * @return array{
     *     average_rating: float,
     *     total_responses: int,
     *     approved_feedback: list<array{id: int, respondent_name: string, respondent_role: string, service_name: string, rating: int, comment: ?string, created_at: ?string}>
     * }
     */
    public function ikmSummary(int $schoolId): array
    {
        $approvedQuery = PublicIkmSurvey::query()
            ->where('school_id', $schoolId)
            ->where('is_approved', true);

        $total = (int) (clone $approvedQuery)->count();
        $snapshotSum = (float) (clone $approvedQuery)->whereNotNull('instrument_snapshot->score')->sum('instrument_snapshot->score');
        $legacySum = (float) (clone $approvedQuery)->whereNull('instrument_snapshot->score')->sum('rating');
        $average = $total > 0 ? round(($snapshotSum + $legacySum) / $total, 2) : 0.0;

        $feedback = (clone $approvedQuery)
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(static fn (PublicIkmSurvey $item): array => [
                'id' => $item->id,
                'respondent_name' => $item->respondent_name ?: 'Responden',
                'respondent_role' => $item->respondent_role,
                'service_name' => $item->service_name,
                'rating' => $item->rating,
                'comment' => $item->comment,
                'created_at' => $item->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'average_rating' => $average,
            'total_responses' => $total,
            'approved_feedback' => $feedback,
        ];
    }

    public function submitIkmSurvey(int $schoolId, array $data, ?string $ipAddress = null): PublicIkmSurvey
    {
        return DB::transaction(function () use ($schoolId, $data, $ipAddress): PublicIkmSurvey {
            $school = School::query()->whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $requestKey = trim((string) ($data['submission_key'] ?? ''));
            $ipHash = $ipAddress ? hash('sha256', $schoolId.'|'.$ipAddress) : null;
            if ($requestKey !== '') {
                $existing = PublicIkmSurvey::query()->where('school_id', $schoolId)
                    ->where('submitted_ip_hash', $ipHash)->where('instrument_snapshot->request_key', $requestKey)->first();
                if ($existing !== null) {
                    return $existing;
                }
            }
            $config = $this->integrityZoneConfig($school);
            if (! $config['is_open']) {
                throw ValidationException::withMessages(['service' => 'Periode survei belum dibuka atau sudah ditutup.']);
            }
            $version = (string) ($data['instrument_version'] ?? '');
            $legacy = $version === '' && hash_equals($this->ikmInstrument(new School)['instrument_version'], $config['instrument_version']);
            if (! $legacy && ! hash_equals($config['instrument_version'], $version)) {
                throw ValidationException::withMessages(['instrument_version' => 'Instrumen survei berubah. Muat ulang halaman sebelum mengirim penilaian.']);
            }
            $answers = $data['answers'] ?? ($legacy ? ['overall' => $data['rating'] ?? null] : []);
            $ids = array_column($config['questions'], 'id');
            if (! is_array($answers) || array_diff(array_keys($answers), $ids) !== []) {
                throw ValidationException::withMessages(['answers' => 'Unsur penilaian tidak sesuai dengan instrumen survei.']);
            }
            $sum = 0;
            $weight = 0;
            foreach ($config['questions'] as $question) {
                $answer = $answers[$question['id']] ?? null;
                if (filter_var($answer, FILTER_VALIDATE_INT) === false || (int) $answer < 1 || (int) $answer > 5) {
                    throw ValidationException::withMessages(['answers.'.$question['id'] => 'Pilih penilaian 1–5 untuk setiap unsur.']);
                }
                $factor = $config['calculation_mode'] === 'simple_mean' ? 1 : $question['weight'];
                $sum += (int) $answer * $factor;
                $weight += $factor;
                $answers[$question['id']] = (int) $answer;
            }
            $score = round($sum / $weight, 2);
            $snapshot = ['version' => $config['instrument_version'], 'questions' => $config['questions'],
                'answer_labels' => $config['answer_labels'], 'period' => $config['period'],
                'calculation_mode' => $config['calculation_mode'], 'answers' => $answers, 'score' => $score, 'request_key' => $requestKey ?: null];

            return PublicIkmSurvey::query()->create([
                'school_id' => $schoolId,
                'respondent_name' => trim((string) ($data['respondent_name'] ?? '')) ?: null,
                'respondent_role' => $data['respondent_role'], 'service_name' => trim($data['service_name']),
                'rating' => (int) round($score), 'instrument_snapshot' => $snapshot,
                'comment' => trim((string) ($data['comment'] ?? '')) ?: null,
                'is_approved' => false,
                'submitted_ip_hash' => $ipAddress ? hash('sha256', $schoolId.'|'.$ipAddress) : null,
            ]);
        });
    }

    public function approveIkmSurvey(int $surveyId, int $schoolId, bool $approved, ?User $actor = null): PublicIkmSurvey
    {
        /** @var PublicIkmSurvey $survey */
        $survey = PublicIkmSurvey::query()
            ->where('school_id', $schoolId)
            ->whereKey($surveyId)
            ->firstOrFail();

        $survey->update(['is_approved' => $approved]);

        $this->auditLogger->log(
            eventType: 'public_ikm.moderated',
            targetType: 'PublicIkmSurvey',
            targetId: (string) $survey->id,
            newValues: ['is_approved' => $approved],
            actor: $actor,
            schoolId: $schoolId,
        );

        return $survey->refresh();
    }

    public function deleteIkmSurvey(int $surveyId, int $schoolId, ?User $actor = null): void
    {
        /** @var PublicIkmSurvey $survey */
        $survey = PublicIkmSurvey::query()
            ->where('school_id', $schoolId)
            ->whereKey($surveyId)
            ->firstOrFail();

        $oldValues = $survey->only(['respondent_name', 'respondent_role', 'service_name', 'rating', 'is_approved']);
        $survey->delete();

        $this->auditLogger->log(
            eventType: 'public_ikm.deleted',
            targetType: 'PublicIkmSurvey',
            targetId: (string) $surveyId,
            oldValues: $oldValues,
            actor: $actor,
            schoolId: $schoolId,
        );
    }

    /**
     * Update an existing public download metadata and optionally replace its stored file (AP-07.01, AP-07.02).
     *
     * @param  array{category: string, title: string, description?: ?string, version?: int, is_published?: bool}  $data
     */
    public function updateDownload(PublicDownload $download, array $data, ?UploadedFile $file = null, ?User $actor = null): PublicDownload
    {
        $oldValues = $download->only(['category', 'title', 'description', 'version', 'is_published', 'file_path']);
        $updates = [
            'category' => $data['category'],
            'title' => trim($data['title']),
            'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null,
            'version' => (int) ($data['version'] ?? $download->version ?? 1),
            'is_published' => (bool) ($data['is_published'] ?? $download->is_published),
        ];

        $oldPath = null;
        if ($file instanceof UploadedFile) {
            $stored = $this->storage->storeValidatedUpload(
                $file,
                sprintf('schools/%d/public_downloads', (int) $download->school_id),
                PrivateStorageService::DEFAULT_ALLOWED_MIMES,
                10_485_760,
            );
            $oldPath = $download->file_path;
            $updates['file_path'] = $stored['path'];
            $updates['original_name'] = $stored['original_name'];
            $updates['mime_type'] = $stored['mime_type'];
            $updates['size_bytes'] = $stored['size_bytes'];
        }

        $download->update($updates);
        if ($oldPath !== null && $oldPath !== $download->file_path) {
            $this->storage->delete($oldPath);
        }

        $this->auditLogger->log(
            eventType: 'public_download.updated',
            targetType: 'PublicDownload',
            targetId: (string) $download->id,
            newValues: $download->only(['category', 'title', 'version', 'is_published']),
            oldValues: $oldValues,
            actor: $actor,
            schoolId: (int) $download->school_id,
        );

        return $download->refresh();
    }

    public function deleteDownload(PublicDownload $download, ?User $actor = null): void
    {
        $oldValues = $download->only(['category', 'title', 'version', 'is_published', 'file_path']);
        $schoolId = (int) $download->school_id;
        $downloadId = (string) $download->id;
        $filePath = $download->file_path;

        $download->delete();
        if ($filePath) {
            $this->storage->delete($filePath);
        }

        $this->auditLogger->log(
            eventType: 'public_download.deleted',
            targetType: 'PublicDownload',
            targetId: $downloadId,
            oldValues: $oldValues,
            actor: $actor,
            schoolId: $schoolId,
        );
    }

    /**
     * Default video gallery items seeded idempotently when school has not customized videos yet (AP-06.06, PUB-11).
     *
     * @return list<array<string, mixed>>
     */
    public static function defaultPublicVideos(?School $school = null): array
    {
        $schoolName = $school?->name ?: 'Sekolah';

        return [
            [
                'id' => 'tur-kampus',
                'title' => 'Tur Kampus Madrasah & Lingkungan Belajar Terpadu',
                'category' => 'Profil',
                'category_label' => 'Profil Madrasah',
                'date' => '11 Oct 2026',
                'description' => 'Klip ilustrasi suasana kampus, sarana pembelajaran, laboratorium, dan ruang terbuka hijau '.$schoolName.'.',
                'poster' => '/madrasah-theme/images/videos/tur-kampus.webp',
                'src' => '/madrasah-theme/images/videos/tur-kampus.webm',
                'is_featured' => true,
                'is_published' => true,
                'is_demo' => true,
                'sort_order' => 1,
            ],
            [
                'id' => 'praktikum-sains',
                'title' => 'Praktikum Sains & Pembinaan Riset Ilmiah Siswa',
                'category' => 'Prestasi',
                'category_label' => 'Prestasi & Riset Sains',
                'date' => '06 Oct 2026',
                'description' => 'Kegiatan eksperimen laboratorium kimia dan fisika terapan oleh tim peneliti muda madrasah.',
                'poster' => '/madrasah-theme/images/videos/praktikum-sains.webp',
                'src' => '/madrasah-theme/images/videos/praktikum-sains.webm',
                'is_featured' => false,
                'is_published' => true,
                'is_demo' => true,
                'sort_order' => 2,
            ],
            [
                'id' => 'kegiatan-literasi',
                'title' => 'Kegiatan Literasi & Halaqah Keagamaan Santri',
                'category' => 'Keagamaan',
                'category_label' => 'Halaqah & Keagamaan',
                'date' => '28 Sep 2026',
                'description' => 'Pembiasaan tadarus pagi, kajian kitab, serta pojok literasi di E-Perpustakaan Digital.',
                'poster' => '/madrasah-theme/images/videos/kegiatan-literasi.webp',
                'src' => '/madrasah-theme/images/videos/kegiatan-literasi.webm',
                'is_featured' => false,
                'is_published' => true,
                'is_demo' => true,
                'sort_order' => 3,
            ],
            [
                'id' => 'karya-siswa',
                'title' => 'Pameran Karya Siswa & Inovasi Teknologi Terapan',
                'category' => 'Prestasi',
                'category_label' => 'Prestasi & Riset Sains',
                'date' => '19 Sep 2026',
                'description' => 'Gelar karya proyek kreatif, robotik, dan inovasi sains siswa lintas peminatan.',
                'poster' => '/madrasah-theme/images/videos/karya-siswa.webp',
                'src' => '/madrasah-theme/images/videos/karya-siswa.webm',
                'is_featured' => false,
                'is_published' => true,
                'is_demo' => true,
                'sort_order' => 4,
            ],
            [
                'id' => 'madrasah-hijau',
                'title' => 'Program Sekolah Hijau',
                'category' => 'Kegiatan',
                'category_label' => 'Kegiatan Santri & Siswa',
                'date' => '10 Sep 2026',
                'description' => 'Aksi pelestarian lingkungan, bank sampah organik, dan perawatan taman belajar asri.',
                'poster' => '/madrasah-theme/images/videos/madrasah-hijau.webp',
                'src' => '/madrasah-theme/images/videos/madrasah-hijau.webm',
                'is_featured' => false,
                'is_published' => true,
                'is_demo' => true,
                'sort_order' => 5,
            ],
            [
                'id' => 'orientasi-siswa',
                'title' => 'Orientasi Siswa Baru & Pengenalan Budaya Madrasah',
                'category' => 'Kegiatan',
                'category_label' => 'Kegiatan Santri & Siswa',
                'date' => '02 Sep 2026',
                'description' => 'Penyambutan peserta didik baru dan pengenalan lima nilai budaya kerja madrasah.',
                'poster' => '/madrasah-theme/images/videos/orientasi-siswa.webp',
                'src' => '/madrasah-theme/images/videos/orientasi-siswa.webm',
                'is_featured' => false,
                'is_published' => true,
                'is_demo' => true,
                'sort_order' => 6,
            ],
        ];
    }

    /**
     * Return managed video gallery items for a school (admin sees all; public sees published only).
     *
     * @return list<array<string, mixed>>
     */
    public function publicVideosForSchool(School $school, bool $publishedOnly = true): array
    {
        if (config('public_content.source', 'tables') === 'tables' && PublicVideo::query()->where('school_id', $school->id)->exists()) {
            return $this->contentService->videosFor($school, $publishedOnly)
                ->map(static fn (PublicVideo $v): array => [
                    'id' => (string) $v->id,
                    'title' => $v->title,
                    'category' => (string) ($v->meta['category'] ?? 'Kegiatan'),
                    'category_label' => (string) ($v->meta['category_label'] ?? 'Kegiatan'),
                    'date' => $v->published_at?->format('d M Y') ?? $v->created_at?->format('d M Y') ?? now()->format('d M Y'),
                    'description' => (string) ($v->description ?? ''),
                    'poster' => $v->youtube_id ? "https://i.ytimg.com/vi/{$v->youtube_id}/hqdefault.jpg" : '/madrasah-theme/images/videos/tur-kampus.webp',
                    'src' => $v->youtube_id ? "https://www.youtube.com/embed/{$v->youtube_id}" : '/madrasah-theme/images/videos/tur-kampus.webm',
                    'youtube_id' => $v->youtube_id,
                    'is_featured' => $v->is_featured,
                    'is_published' => $v->visible,
                    'is_demo' => false,
                    'sort_order' => $v->sort_order,
                ])
                ->values()
                ->all();
        }

        $settings = is_array($school->settings) ? $school->settings : [];
        $hasCustomVideos = array_key_exists('public_videos', $settings) && is_array($settings['public_videos']);
        $rawVideos = $hasCustomVideos
            ? $settings['public_videos']
            : (app()->environment(['local', 'testing']) ? self::defaultPublicVideos($school) : []);

        $categoryLabels = [
            'Profil' => 'Profil Madrasah',
            'Kegiatan' => 'Kegiatan Santri & Siswa',
            'Prestasi' => 'Prestasi & Riset Sains',
            'Keagamaan' => 'Halaqah & Keagamaan',
        ];

        $normalized = [];
        foreach ($rawVideos as $index => $item) {
            if (! is_array($item)) {
                continue;
            }
            $category = (string) ($item['category'] ?? 'Kegiatan');
            $normalized[] = [
                'id' => (string) ($item['id'] ?? ('video-'.($index + 1))),
                'title' => (string) ($item['title'] ?? 'Video Dokumentasi'),
                'category' => $category,
                'category_label' => (string) ($item['category_label'] ?? ($categoryLabels[$category] ?? $category)),
                'date' => (string) ($item['date'] ?? now()->format('d M Y')),
                'description' => (string) ($item['description'] ?? ''),
                'poster' => (string) ($item['poster'] ?? '/madrasah-theme/images/videos/tur-kampus.webp'),
                'src' => (string) ($item['src'] ?? '/madrasah-theme/images/videos/tur-kampus.webm'),
                'is_featured' => (bool) ($item['is_featured'] ?? false),
                'is_published' => (bool) ($item['is_published'] ?? true),
                'is_demo' => (bool) ($item['is_demo'] ?? ! $hasCustomVideos),
                'sort_order' => (int) ($item['sort_order'] ?? ($index + 1)),
            ];
        }

        usort($normalized, static fn (array $a, array $b): int => ($a['sort_order'] <=> $b['sort_order']));

        if ($publishedOnly) {
            $hideDemo = (bool) ($school->publicContentRegistry()['published']['shell.options']['hide_demo_fallbacks'] ?? false);
            $normalized = array_values(array_filter(
                $normalized,
                static fn (array $v): bool => $v['is_published'] && (! $hideDemo || ! $v['is_demo']),
            ));
        }

        return $normalized;
    }

    /**
     * Return Zona Integritas configuration (declaration, 6 areas, service options) with defaults (AP-07.03).
     *
     * @return array{
     *     declaration: string,
     *     sop_category: string,
     *     areas: list<string>,
     *     service_options: list<string>
     * }
     */
    public function integrityZoneConfig(School $school): array
    {
        $configured = data_get($school->settings, 'integrity_zone');
        $configured = is_array($configured) ? $configured : [];

        $defaultAreas = [
            'Manajemen Perubahan',
            'Penataan Tatalaksana',
            'Penataan Manajemen SDM',
            'Penguatan Akuntabilitas Kinerja',
            'Penguatan Pengawasan',
            'Peningkatan Kualitas Pelayanan Publik',
        ];

        $defaultServices = [
            'PTSP & Tata Usaha',
            'Legalisir Ijazah & SKL',
            'Mutasi & Perizinan Siswa',
            'Perpustakaan Digital',
            'SPMB / PPDB Online',
        ];

        $areas = isset($configured['areas']) && is_array($configured['areas'])
            ? array_values(array_filter(array_map(static fn ($item): string => trim((string) $item), $configured['areas'])))
            : [];

        $services = isset($configured['service_options']) && is_array($configured['service_options'])
            ? array_values(array_filter(array_map(static fn ($item): string => trim((string) $item), $configured['service_options'])))
            : [];

        return [
            'declaration' => isset($configured['declaration']) && trim((string) $configured['declaration']) !== ''
                ? trim((string) $configured['declaration'])
                : '',
            'sop_category' => isset($configured['sop_category']) && array_key_exists((string) $configured['sop_category'], self::DOWNLOAD_CATEGORIES)
                ? (string) $configured['sop_category']
                : 'sop',
            'areas' => $areas !== [] ? $areas : $defaultAreas,
            'service_options' => $services !== [] ? $services : $defaultServices,
            'config_revision' => hash('sha256', json_encode($configured, JSON_THROW_ON_ERROR)),
            ...$this->ikmInstrument($school),
        ];
    }

    public function ikmInstrument(School $school): array
    {
        $configured = data_get($school->settings, 'integrity_zone', []);
        $questions = $configured['questions'] ?? [['id' => 'overall', 'label' => 'Penilaian (1–5)', 'weight' => 1]];
        $questions = array_map(static fn (array $q): array => ['id' => (string) $q['id'],
            'label' => (string) $q['label'], 'weight' => (float) $q['weight']], $questions);
        $labels = $configured['answer_labels'] ?? [5 => '5 — Sangat Baik', 4 => '4 — Baik', 3 => '3 — Cukup', 2 => '2 — Kurang', 1 => '1 — Sangat Kurang'];
        ksort($labels);
        $period = $configured['period'] ?? ['id' => 'all_time', 'label' => 'Seluruh periode', 'starts_at' => null, 'ends_at' => null];
        $instrument = ['questions' => $questions, 'answer_labels' => $labels, 'period' => $period,
            'calculation_mode' => $configured['calculation_mode'] ?? 'weighted_mean'];
        $instrument['instrument_version'] = hash('sha256', json_encode($instrument, JSON_THROW_ON_ERROR));
        $instrument['is_open'] = (empty($period['starts_at']) || now()->greaterThanOrEqualTo(CarbonImmutable::parse($period['starts_at'])))
            && (empty($period['ends_at']) || now()->lessThanOrEqualTo(CarbonImmutable::parse($period['ends_at'])));

        return $instrument;
    }

    /** Pesan penutupan layanan, atau null bila layanan menerima pengajuan baru. */
    public function closedServiceMessage(string $code, ?School $school = null): ?string
    {
        $school ??= School::query()->orderBy('id')->first();
        $override = $school === null ? null : ($this->serviceCatalogOverrides($school)[$code] ?? null);

        return ($override['available'] ?? true) === false
            ? (string) ($override['maintenance_message'] ?? PortalServicePageService::CLOSED_MESSAGE)
            : null;
    }

    /**
     * Return admin-configured E-Layanan catalog overrides keyed by service ID (AP-08.02, AP-08.05).
     *
     * @return array<string, array{available: bool, badge: string, maintenance_message: ?string}>
     */
    public function serviceCatalogOverrides(School $school): array
    {
        if (config('public_content.source', 'tables') === 'tables' && PublicServiceCatalogEntry::query()->where('school_id', $school->id)->exists()) {
            $overrides = [];
            foreach ($this->contentService->serviceCatalogFor($school, false) as $entry) {
                $overrides[$entry->code] = [
                    'available' => $entry->available,
                    'badge' => $entry->label_override ?: ($entry->available ? 'Aktif' : 'Pemeliharaan'),
                    'maintenance_message' => $entry->maintenance_message ?: null,
                ];
            }

            return $overrides;
        }

        $raw = data_get($school->settings, 'service_catalog');
        if (! is_array($raw)) {
            return [];
        }

        $overrides = [];
        foreach ($raw as $serviceId => $config) {
            if (! is_string($serviceId) || ! is_array($config)) {
                continue;
            }
            $available = (bool) ($config['available'] ?? true);
            $overrides[$serviceId] = [
                'available' => $available,
                'badge' => isset($config['badge']) && trim((string) $config['badge']) !== ''
                    ? trim((string) $config['badge'])
                    : ($available ? 'Aktif' : 'Pemeliharaan'),
                'maintenance_message' => isset($config['maintenance_message']) && trim((string) $config['maintenance_message']) !== ''
                    ? trim((string) $config['maintenance_message'])
                    : null,
            ];
        }

        return $overrides;
    }
}
