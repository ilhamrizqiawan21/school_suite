<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Application\Services\PublicContentService;
use App\Modules\Core\Domain\PublicPageCatalog;
use App\Modules\Core\Domain\PublicSectionType;
use App\Modules\Core\Infrastructure\Models\PublicContentRevision;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\PublicSectionItem;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Interface\Http\Requests\PublishPublicContentRequest;
use App\Modules\Core\Interface\Http\Requests\SavePublicSectionItemRequest;
use App\Modules\Core\Interface\Http\Requests\StorePublicSectionRequest;
use App\Modules\Core\Interface\Http\Requests\UpdatePublicSectionRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageAdminController extends Controller
{
    public function __construct(
        private readonly PublicContentService $contentService,
    ) {}

    public function index(Request $request): Response
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = $this->resolveSchool($actor);

        $working = $this->contentService->workingSnapshot($school);
        $published = $this->contentService->publishedSnapshot($school);
        $publishedByKey = collect($published)->keyBy(static fn (array $s): string => $s['page'].'.'.$s['key']);

        $sectionsByPage = PublicSection::query()
            ->where('school_id', $school->id)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('page');

        $pages = array_map(function (array $page) use ($working, $publishedByKey, $sectionsByPage): array {
            $slug = $page['slug'];
            $pageWorking = array_values(array_filter($working, static fn (array $s): bool => $s['page'] === $slug));
            $hiddenCount = count(array_filter($pageWorking, static fn (array $s): bool => ! ($s['visible'] ?? true)));
            $changedCount = 0;

            foreach ($pageWorking as $section) {
                $pub = $publishedByKey->get($section['page'].'.'.$section['key']);
                if ($pub === null || json_encode($pub) !== json_encode($section)) {
                    $changedCount++;
                }
            }

            $dbSections = $sectionsByPage->get($slug, collect());
            $lastUpdated = $dbSections->max('updated_at');
            $hasCollection = collect($pageWorking)->contains(static fn (array $s): bool => $s['type'] === PublicSectionType::COLLECTION->value);

            return [
                ...$page,
                'section_count' => count($pageWorking),
                'hidden_count' => $hiddenCount,
                'changed_count' => $changedCount,
                'source_summary' => $hasCollection ? 'Data otomatis & manual' : ($slug === 'shell' ? 'Identitas sekolah' : 'Konten manual'),
                'updated_at' => $lastUpdated?->toIso8601String(),
            ];
        }, PublicPageCatalog::pages());

        return Inertia::render('Core/PublicContent/PagesIndex', [
            'pages' => $pages,
            'draftStatus' => $this->draftStatus($school, $actor, $working, $published),
        ]);
    }

    public function show(Request $request, string $page): Response
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = $this->resolveSchool($actor);
        $pageMeta = PublicPageCatalog::find($page);
        abort_if($pageMeta === null, 404);

        $working = $this->contentService->workingSnapshot($school);
        $published = $this->contentService->publishedSnapshot($school);
        $workingByUuid = collect($working)->keyBy('uuid');
        $publishedByUuid = collect($published)->keyBy('uuid');

        $sections = PublicSection::query()
            ->where('school_id', $school->id)
            ->where('page', $page)
            ->where('key', '!=', 'seo')
            ->with('items')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (PublicSection $section) use ($workingByUuid, $publishedByUuid): array {
                $pub = $publishedByUuid->get($section->uuid);
                $work = $workingByUuid->get($section->uuid);
                $isDirty = $pub === null || json_encode($pub) !== json_encode($work);

                return [
                    'id' => $section->id,
                    'uuid' => $section->uuid,
                    'page' => $section->page,
                    'key' => $section->key,
                    'type' => $section->type,
                    'source_category' => PublicPageCatalog::sourceCategory($section->type, $section->key),
                    'visible' => $section->visible,
                    'visible_from' => $section->visible_from?->format('Y-m-d\TH:i'),
                    'visible_until' => $section->visible_until?->format('Y-m-d\TH:i'),
                    'sort_order' => $section->sort_order,
                    'eyebrow' => $section->eyebrow,
                    'title' => $section->title,
                    'subtitle' => $section->subtitle,
                    'body' => $section->body,
                    'cta_label' => $section->cta_label,
                    'cta_url' => $section->cta_url,
                    'media_path' => $section->media_path,
                    'media_url' => $this->mediaUrl($section->media_path),
                    'media_alt' => $section->media_alt,
                    'options' => $section->options ?? [],
                    'is_dirty' => $isDirty,
                    'items' => $section->items->map(fn (PublicSectionItem $item): array => [
                        'id' => $item->id,
                        'uuid' => $item->uuid,
                        'sort_order' => $item->sort_order,
                        'visible' => $item->visible,
                        'visible_from' => $item->visible_from?->format('Y-m-d\TH:i'),
                        'visible_until' => $item->visible_until?->format('Y-m-d\TH:i'),
                        'title' => $item->title,
                        'subtitle' => $item->subtitle,
                        'body' => $item->body,
                        'badge' => $item->badge,
                        'icon' => $item->icon,
                        'image_path' => $item->image_path,
                        'image_url' => $this->mediaUrl($item->image_path),
                        'image_alt' => $item->image_alt,
                        'link_url' => $item->link_url,
                        'link_label' => $item->link_label,
                        'meta' => $item->meta ?? [],
                    ])->values()->all(),
                ];
            })->values()->all();

        $seoModel = PublicSection::query()
            ->where('school_id', $school->id)
            ->where('page', $page)
            ->where('key', 'seo')
            ->first();

        $seoSection = $seoModel ? [
            'id' => $seoModel->id,
            'title' => $seoModel->title ?? '',
            'subtitle' => $seoModel->subtitle ?? '',
            'media_path' => $seoModel->media_path,
            'media_url' => $this->mediaUrl($seoModel->media_path),
            'media_alt' => $seoModel->media_alt ?? '',
        ] : null;

        $typeCatalog = array_map(static fn (PublicSectionType $t): array => [
            'value' => $t->value,
            'label' => match ($t) {
                PublicSectionType::HERO => 'Hero Banner',
                PublicSectionType::TEXT => 'Teks & Media',
                PublicSectionType::CARDS => 'Kartu Koleksi',
                PublicSectionType::LIST => 'Daftar / Ticker',
                PublicSectionType::NOTICE => 'Pengumuman Terjadwal',
                PublicSectionType::COLLECTION => 'Data Otomatis (Domain)',
                PublicSectionType::SEO => 'SEO Halaman',
                PublicSectionType::CONFIG => 'Konfigurasi Section',
            },
            'fields' => $t->fields(),
            'allows_items' => $t->allowsItems(),
            'allows_schedule' => $t->allowsSchedule(),
        ], array_values(array_filter(PublicSectionType::cases(), static fn (PublicSectionType $t): bool => $t !== PublicSectionType::SEO)));

        return Inertia::render('Core/PublicContent/PageEditor', [
            'pageMeta' => $pageMeta,
            'sections' => $sections,
            'seoSection' => $seoSection,
            'typeCatalog' => $typeCatalog,
            'schoolName' => $school->name,
            'draftStatus' => $this->draftStatus($school, $actor, $working, $published),
        ]);
    }

    public function storeSection(StorePublicSectionRequest $request, string $page): RedirectResponse
    {
        abort_if(PublicPageCatalog::find($page) === null, 404);
        $actor = $request->user();
        $school = $this->resolveSchool($actor);
        $validated = $request->validated();

        $attributes = collect($validated)->except(['key', 'type', 'media'])->all();
        if ($request->hasFile('media')) {
            $attributes['media_path'] = $request->file('media')->store("public-content/{$school->id}", 'public');
        }
        $attributes['sort_order'] = PublicSection::query()->where('school_id', $school->id)->where('page', $page)->count();

        $this->contentService->saveSection($school, $actor, $page, $validated['key'], $validated['type'], $attributes);

        return back()->with('message', 'Section berhasil ditambahkan ke draft.');
    }

    public function updateSection(UpdatePublicSectionRequest $request, string $page, PublicSection $section): RedirectResponse
    {
        $actor = $request->user();
        $school = $this->resolveSchool($actor);
        abort_if((int) $section->school_id !== (int) $school->id || $section->page !== $page, 404);

        $validated = $request->validated();
        $attributes = collect($validated)->except(['type', 'media', 'remove_media'])->all();

        if ($request->boolean('remove_media')) {
            $attributes['media_path'] = null;
        }
        if ($request->hasFile('media')) {
            $attributes['media_path'] = $request->file('media')->store("public-content/{$school->id}", 'public');
        }

        $this->contentService->saveSection(
            $school,
            $actor,
            $page,
            $section->key,
            $validated['type'] ?? $section->type,
            $attributes,
        );

        return back()->with('message', 'Section disimpan ke draft.');
    }

    public function destroySection(Request $request, string $page, PublicSection $section): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = $this->resolveSchool($actor);
        abort_if((int) $section->school_id !== (int) $school->id || $section->page !== $page, 404);

        $this->contentService->deleteSection($school, $actor, $section);

        return back()->with('message', 'Section dihapus dari draft.');
    }

    public function reorderSections(Request $request, string $page): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = $this->resolveSchool($actor);

        $validated = $request->validate([
            'uuids' => ['required', 'array'],
            'uuids.*' => [
                'required',
                'uuid',
                Rule::exists('public_sections', 'uuid')
                    ->where(static fn ($q) => $q->where('school_id', $school->id)->where('page', $page)->whereNull('deleted_at')),
            ],
        ]);

        $this->contentService->reorderSections($school, $actor, $page, $validated['uuids']);

        return back()->with('message', 'Urutan section diperbarui di draft.');
    }

    public function storeItem(SavePublicSectionItemRequest $request, string $page, PublicSection $section): RedirectResponse
    {
        $actor = $request->user();
        $school = $this->resolveSchool($actor);
        abort_if((int) $section->school_id !== (int) $school->id || $section->page !== $page, 404);

        $validated = $request->validated();
        $attributes = collect($validated)->except(['image', 'remove_image'])->all();
        if ($request->hasFile('image')) {
            $attributes['image_path'] = $request->file('image')->store("public-content/{$school->id}", 'public');
        }
        $attributes['sort_order'] = $section->items()->count();

        $this->contentService->saveItem($school, $actor, $section, $attributes);

        return back()->with('message', 'Item ditambahkan ke draft.');
    }

    public function updateItem(SavePublicSectionItemRequest $request, string $page, PublicSection $section, PublicSectionItem $item): RedirectResponse
    {
        $actor = $request->user();
        $school = $this->resolveSchool($actor);
        abort_if((int) $section->school_id !== (int) $school->id || $section->page !== $page || (int) $item->section_id !== (int) $section->id, 404);

        $validated = $request->validated();
        $attributes = collect($validated)->except(['image', 'remove_image'])->all();
        if ($request->boolean('remove_image')) {
            $attributes['image_path'] = null;
        }
        if ($request->hasFile('image')) {
            $attributes['image_path'] = $request->file('image')->store("public-content/{$school->id}", 'public');
        }

        $this->contentService->saveItem($school, $actor, $section, $attributes, $item);

        return back()->with('message', 'Item diperbarui di draft.');
    }

    public function destroyItem(Request $request, string $page, PublicSection $section, PublicSectionItem $item): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = $this->resolveSchool($actor);
        abort_if((int) $section->school_id !== (int) $school->id || $section->page !== $page || (int) $item->section_id !== (int) $section->id, 404);

        $this->contentService->deleteItem($school, $actor, $item);

        return back()->with('message', 'Item dihapus dari draft.');
    }

    public function reorderItems(Request $request, string $page, PublicSection $section): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = $this->resolveSchool($actor);
        abort_if((int) $section->school_id !== (int) $school->id || $section->page !== $page, 404);

        $validated = $request->validate([
            'uuids' => ['required', 'array'],
            'uuids.*' => [
                'required',
                'uuid',
                Rule::exists('public_section_items', 'uuid')
                    ->where(static fn ($q) => $q->where('section_id', $section->id)->whereNull('deleted_at')),
            ],
        ]);

        $this->contentService->reorderItems($school, $actor, $section, $validated['uuids']);

        return back()->with('message', 'Urutan item diperbarui di draft.');
    }

    public function publish(PublishPublicContentRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $school = $this->resolveSchool($actor);
        $validated = $request->validated();

        $revision = $this->contentService->publish(
            $school,
            $actor,
            (int) $validated['expected_revision'],
            $validated['note'] ?? null,
        );

        return back()->with('message', "Revisi #{$revision->revision_no} berhasil diterbitkan ke situs publik.");
    }

    public function schedule(PublishPublicContentRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $school = $this->resolveSchool($actor);
        $validated = $request->validated();
        $request->validate(['publish_at' => ['required', 'date']]);

        $revision = $this->contentService->schedule(
            $school,
            $actor,
            (int) $validated['expected_revision'],
            CarbonImmutable::parse((string) $validated['publish_at']),
            $validated['note'] ?? null,
        );

        return back()->with('message', "Revisi #{$revision->revision_no} dijadwalkan untuk terbit.");
    }

    public function unschedule(Request $request): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.publish');
        $school = $this->resolveSchool($actor);
        $validated = $request->validate(['expected_revision' => ['required', 'integer', 'min:0']]);

        $this->contentService->unschedule($school, $actor, (int) $validated['expected_revision']);

        return back()->with('message', 'Jadwal terbit dibatalkan.');
    }

    public function unpublish(Request $request): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.publish');
        $school = $this->resolveSchool($actor);
        $validated = $request->validate(['expected_revision' => ['required', 'integer', 'min:0']]);

        $this->contentService->unpublish($school, $actor, (int) $validated['expected_revision']);

        return back()->with('message', 'Konten terbit ditarik dari tampilan publik.');
    }

    public function restore(Request $request, int $revisionNo): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = $this->resolveSchool($actor);
        $validated = $request->validate(['expected_revision' => ['required', 'integer', 'min:0']]);

        $this->contentService->restore($school, $actor, (int) $validated['expected_revision'], $revisionNo);

        return back()->with('message', "Revisi #{$revisionNo} dipulihkan ke draft. Tinjau pratinjau lalu terbitkan agar tayang.");
    }

    public function history(Request $request): Response
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = $this->resolveSchool($actor);

        $revisions = PublicContentRevision::query()
            ->where('school_id', $school->id)
            ->orderByDesc('revision_no')
            ->limit(PublicContentService::RETENTION)
            ->get();

        $userIds = $revisions->pluck('created_by')->merge($revisions->pluck('published_by'))->filter()->unique()->values();
        $userNames = User::query()->whereIn('id', $userIds)->pluck('name', 'id');

        $working = $this->contentService->workingSnapshot($school);
        $published = $this->contentService->publishedSnapshot($school);

        return Inertia::render('Core/PublicContent/History', [
            'revisions' => $revisions->map(static fn (PublicContentRevision $rev): array => [
                'id' => $rev->id,
                'revision_no' => $rev->revision_no,
                'status' => $rev->status,
                'note' => $rev->note,
                'restored_from_revision_no' => $rev->restored_from_revision_no,
                'created_by_name' => $userNames[$rev->created_by] ?? 'Sistem',
                'published_by_name' => $rev->published_by ? ($userNames[$rev->published_by] ?? 'Sistem') : null,
                'created_at' => $rev->created_at?->toIso8601String(),
                'published_at' => $rev->published_at?->toIso8601String(),
                'publish_at' => $rev->publish_at?->toIso8601String(),
                'section_count' => is_array($rev->snapshot) ? count($rev->snapshot) : 0,
            ])->values()->all(),
            'draftStatus' => $this->draftStatus($school, $actor, $working, $published),
        ]);
    }

    /** @return array<string, mixed> */
    private function draftStatus(School $school, User $actor, array $working, array $published): array
    {
        $publishedByKey = collect($published)->keyBy(static fn (array $s): string => $s['page'].'.'.$s['key']);
        $changedCount = 0;
        foreach ($working as $section) {
            $pub = $publishedByKey->get($section['page'].'.'.$section['key']);
            if ($pub === null || json_encode($pub) !== json_encode($section)) {
                $changedCount++;
            }
        }
        $workingKeys = collect($working)->map(static fn (array $s): string => $s['page'].'.'.$s['key'])->all();
        foreach ($published as $pubSection) {
            if (! in_array($pubSection['page'].'.'.$pubSection['key'], $workingKeys, true)) {
                $changedCount++;
            }
        }

        $activeRevision = PublicContentRevision::query()
            ->where('school_id', $school->id)
            ->where('status', 'published')
            ->orderByDesc('revision_no')
            ->first();

        $scheduledRevision = PublicContentRevision::query()
            ->where('school_id', $school->id)
            ->where('status', 'scheduled')
            ->orderByDesc('revision_no')
            ->first();

        return [
            'current_revision' => $this->contentService->currentRevisionNo($school),
            'draft_changes_count' => $changedCount,
            'active_revision' => $activeRevision ? [
                'revision_no' => $activeRevision->revision_no,
                'published_at' => $activeRevision->published_at?->toIso8601String(),
            ] : null,
            'scheduled_revision' => $scheduledRevision ? [
                'revision_no' => $scheduledRevision->revision_no,
                'publish_at' => $scheduledRevision->publish_at?->toIso8601String(),
                'note' => $scheduledRevision->note,
            ] : null,
            'can_publish' => Gate::forUser($actor)->allows('public-content.publish'),
            'can_edit' => Gate::forUser($actor)->allows('public-content.edit'),
        ];
    }

    private function resolveSchool(User $actor): School
    {
        return School::query()->findOrFail($actor->school_id);
    }

    private function mediaUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
