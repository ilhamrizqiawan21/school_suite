<?php

declare(strict_types=1);

namespace App\Modules\Core\Application\Services;

use App\Models\User;
use App\Modules\Core\Domain\PublicSectionType;
use App\Modules\Core\Infrastructure\Models\PublicContentRevision;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\PublicSectionItem;
use App\Modules\Core\Infrastructure\Models\PublicServiceCatalogEntry;
use App\Modules\Core\Infrastructure\Models\PublicVideo;
use App\Modules\Core\Infrastructure\Models\School;
use App\Shared\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Draft/terbit konten publik tingkat situs (ADR-0012 + Addendum 1).
 * Tabel kerja = draft; snapshot revisi berstatus published = yang dilihat publik.
 * Video dan Katalog E-Layanan berlaku langsung (A1.1) tanpa snapshot.
 */
class PublicContentService
{
    public const RETENTION = 15;

    public function __construct(
        private readonly SchoolScopeService $schoolScope,
        private readonly AuditLogger $audit,
    ) {}

    /** @return list<array<string, mixed>> */
    public function sectionsFor(School $school, string $page, bool $draft = false): array
    {
        $all = $draft ? $this->workingSnapshot($school) : $this->publishedSnapshot($school);

        return array_values(array_filter($all, static fn (array $s): bool => $s['page'] === $page));
    }

    /**
     * Kembalikan section aktif (visible = true dan dalam rentang visible_from/visible_until)
     * terindeks per [page][key] untuk renderer Blade (ADR A4.4, A4.5).
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public function visibleSectionsByPage(School $school, bool $draft = false, ?CarbonImmutable $at = null): array
    {
        $now = $at ?? CarbonImmutable::now();
        $all = $draft ? $this->workingSnapshot($school) : $this->publishedSnapshot($school);
        $grouped = [];

        foreach ($all as $section) {
            if (! ($section['visible'] ?? true)) {
                continue;
            }
            if (($section['type'] ?? '') === PublicSectionType::NOTICE->value && ! $this->isWithinSchedule($section['visible_from'] ?? null, $section['visible_until'] ?? null, $now)) {
                continue;
            }

            $isCards = ($section['type'] ?? '') === PublicSectionType::CARDS->value;
            $items = [];
            foreach ($section['items'] ?? [] as $item) {
                if (! is_array($item) || ! ($item['visible'] ?? true)) {
                    continue;
                }
                if ($isCards && ! $this->isWithinSchedule($item['visible_from'] ?? null, $item['visible_until'] ?? null, $now)) {
                    continue;
                }
                $items[] = $item;
            }

            usort($items, static fn (array $a, array $b): int => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));
            $section['items'] = $items;

            $page = (string) ($section['page'] ?? '');
            $key = (string) ($section['key'] ?? '');
            if ($page !== '' && $key !== '') {
                $grouped[$page][$key] = $section;
            }
        }

        return $grouped;
    }

    private function isWithinSchedule(?string $from, ?string $until, CarbonImmutable $now): bool
    {
        if (is_string($from) && $from !== '' && $now->lt(CarbonImmutable::parse($from))) {
            return false;
        }
        if (is_string($until) && $until !== '' && $now->gt(CarbonImmutable::parse($until))) {
            return false;
        }

        return true;
    }

    /** @return list<array<string, mixed>>|null null bila belum ada revisi terbit */
    public function publishedSnapshotOrNull(School $school): ?array
    {
        $cached = Cache::remember($this->cacheKey($school), 3600, function () use ($school): array {
            $revision = PublicContentRevision::query()->where('school_id', $school->id)
                ->where('status', 'published')->orderByDesc('revision_no')->first();

            return ['snapshot' => $revision?->snapshot];
        });

        return is_array($cached) ? ($cached['snapshot'] ?? null) : null;
    }

    /** @return list<array<string, mixed>> */
    public function publishedSnapshot(School $school): array
    {
        return $this->publishedSnapshotOrNull($school) ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function workingSnapshot(School $school): array
    {
        return PublicSection::query()->where('school_id', $school->id)->with('items')
            ->orderBy('page')->orderBy('sort_order')->orderBy('id')->get()
            ->map(static function (PublicSection $s): array {
                $isNotice = $s->type === PublicSectionType::NOTICE->value;
                $isCards = $s->type === PublicSectionType::CARDS->value;

                return [
                    'uuid' => $s->uuid,
                    ...$s->only(['page', 'key', 'type', 'visible', 'sort_order', 'eyebrow', 'title', 'subtitle', 'body', 'cta_label', 'cta_url', 'media_path', 'media_alt', 'options']),
                    'visible_from' => $isNotice ? $s->visible_from?->toIso8601String() : null,
                    'visible_until' => $isNotice ? $s->visible_until?->toIso8601String() : null,
                    'items' => $s->items->map(static fn (PublicSectionItem $i): array => [
                        'uuid' => $i->uuid,
                        ...$i->only(['sort_order', 'visible', 'title', 'subtitle', 'body', 'badge', 'icon', 'image_path', 'image_alt', 'link_url', 'link_label', 'meta']),
                        'visible_from' => $isCards ? $i->visible_from?->toIso8601String() : null,
                        'visible_until' => $isCards ? $i->visible_until?->toIso8601String() : null,
                    ])->all(),
                ];
            })->all();
    }

    public function currentRevisionNo(School $school): int
    {
        return (int) PublicContentRevision::query()->where('school_id', $school->id)->max('revision_no');
    }

    /**
     * Validasi jenis section dan saring atribut sesuai katalog ADR A3.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function saveSection(School $school, User $actor, string $page, string $key, string $type, array $attributes): PublicSection
    {
        Gate::forUser($actor)->authorize('public-content.edit');
        $typeEnum = $this->resolveType($type);
        $filtered = $typeEnum->filterSectionAttributes($attributes);

        $payload = [
            'type' => $typeEnum->value,
            ...$filtered,
            'updated_by' => $actor->id,
        ];
        if (array_key_exists('visible', $attributes)) {
            $payload['visible'] = (bool) $attributes['visible'];
        }
        if (array_key_exists('sort_order', $attributes)) {
            $payload['sort_order'] = (int) $attributes['sort_order'];
        }
        if (! $typeEnum->allowsSchedule()) {
            $payload['visible_from'] = null;
            $payload['visible_until'] = null;
        }

        $existing = PublicSection::withTrashed()
            ->where('school_id', $school->id)
            ->where('page', $page)
            ->where('key', $key)
            ->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update($payload);

            return $existing->fresh();
        }

        return PublicSection::query()->create([
            'school_id' => $school->id,
            'page' => $page,
            'key' => $key,
            ...$payload,
        ]);
    }

    public function deleteSection(School $school, User $actor, PublicSection $section): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');
        if ((int) $section->school_id !== (int) $school->id) {
            throw ValidationException::withMessages(['section' => 'Section tidak ditemukan pada sekolah ini.']);
        }

        DB::transaction(static function () use ($section, $actor): void {
            $section->items()->update(['updated_by' => $actor->id]);
            $section->items()->delete();
            $section->update(['updated_by' => $actor->id]);
            $section->delete();
        });
    }

    /** @param list<string> $orderedUuids */
    public function reorderSections(School $school, User $actor, string $page, array $orderedUuids): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');

        DB::transaction(static function () use ($school, $actor, $page, $orderedUuids): void {
            foreach (array_values($orderedUuids) as $index => $uuid) {
                PublicSection::query()
                    ->where('school_id', $school->id)
                    ->where('page', $page)
                    ->where('uuid', $uuid)
                    ->update(['sort_order' => $index, 'updated_by' => $actor->id]);
            }
        });
    }

    /** @param array<string, mixed> $attributes */
    public function saveItem(School $school, User $actor, PublicSection $section, array $attributes, ?PublicSectionItem $item = null): PublicSectionItem
    {
        Gate::forUser($actor)->authorize('public-content.edit');
        if ((int) $section->school_id !== (int) $school->id) {
            throw ValidationException::withMessages(['section' => 'Section tidak ditemukan pada sekolah ini.']);
        }
        $typeEnum = $this->resolveType((string) $section->type);
        if (! $typeEnum->allowsItems()) {
            throw ValidationException::withMessages(['section' => 'Jenis section ini tidak mendukung item.']);
        }

        $payload = [
            ...$typeEnum->filterItemAttributes($attributes),
            'updated_by' => $actor->id,
        ];
        if (array_key_exists('visible', $attributes)) {
            $payload['visible'] = (bool) $attributes['visible'];
        }
        if (array_key_exists('sort_order', $attributes)) {
            $payload['sort_order'] = (int) $attributes['sort_order'];
        }

        if ($item !== null) {
            if ((int) $item->section_id !== (int) $section->id) {
                throw ValidationException::withMessages(['item' => 'Item tidak milik section ini.']);
            }
            $item->update($payload);

            return $item->fresh();
        }

        return $section->items()->create($payload);
    }

    public function deleteItem(School $school, User $actor, PublicSectionItem $item): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');
        if ((int) $item->section()->withTrashed()->value('school_id') !== (int) $school->id) {
            throw ValidationException::withMessages(['item' => 'Item tidak ditemukan pada sekolah ini.']);
        }

        $item->update(['updated_by' => $actor->id]);
        $item->delete();
    }

    /** @param list<string> $orderedUuids */
    public function reorderItems(School $school, User $actor, PublicSection $section, array $orderedUuids): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');
        if ((int) $section->school_id !== (int) $school->id) {
            throw ValidationException::withMessages(['section' => 'Section tidak ditemukan pada sekolah ini.']);
        }

        DB::transaction(static function () use ($section, $actor, $orderedUuids): void {
            foreach (array_values($orderedUuids) as $index => $uuid) {
                PublicSectionItem::query()
                    ->where('section_id', $section->id)
                    ->where('uuid', $uuid)
                    ->update(['sort_order' => $index, 'updated_by' => $actor->id]);
            }
        });
    }

    /** Terbitkan draft sekarang. */
    public function publish(School $school, User $actor, int $expectedRevision, ?string $note = null): PublicContentRevision
    {
        Gate::forUser($actor)->authorize('public-content.publish');

        return DB::transaction(function () use ($school, $actor, $expectedRevision, $note): PublicContentRevision {
            $this->schoolScope->lockSchool((int) $school->id);
            $this->assertRevision($school, $expectedRevision);
            $snapshot = $this->workingSnapshot($school);
            $this->validateWorkingForPublish($snapshot);
            $restoredFrom = Cache::pull($this->pendingRestoreCacheKey($school));

            return $this->insertRevision(
                $school,
                $actor,
                'published',
                null,
                $snapshot,
                'core.public_content.published',
                [],
                $note,
                is_int($restoredFrom) ? $restoredFrom : null,
            );
        });
    }

    public function schedule(School $school, User $actor, int $expectedRevision, CarbonImmutable $at, ?string $note = null): PublicContentRevision
    {
        Gate::forUser($actor)->authorize('public-content.publish');
        if (! $at->isFuture()) {
            throw ValidationException::withMessages(['publish_at' => 'Jadwal harus berada di masa depan.']);
        }

        return DB::transaction(function () use ($school, $actor, $expectedRevision, $at, $note): PublicContentRevision {
            $this->schoolScope->lockSchool((int) $school->id);
            $this->assertRevision($school, $expectedRevision);
            $snapshot = $this->workingSnapshot($school);
            $this->validateWorkingForPublish($snapshot);

            return $this->insertRevision($school, $actor, 'scheduled', $at, $snapshot, 'core.public_content.scheduled', [], $note);
        });
    }

    public function unschedule(School $school, User $actor, int $expectedRevision): int
    {
        Gate::forUser($actor)->authorize('public-content.publish');

        return DB::transaction(function () use ($school, $actor, $expectedRevision): int {
            $this->schoolScope->lockSchool((int) $school->id);
            $this->assertRevision($school, $expectedRevision);

            $count = PublicContentRevision::query()
                ->where('school_id', $school->id)
                ->where('status', 'scheduled')
                ->update(['status' => 'archived']);

            if ($count > 0) {
                $this->audit->log(
                    eventType: 'core.public_content.unscheduled',
                    targetType: 'School',
                    targetId: (string) $school->id,
                    newValues: ['cancelled_count' => $count],
                    actor: $actor,
                    schoolId: (int) $school->id,
                );
            }

            return $count;
        });
    }

    public function unpublish(School $school, User $actor, int $expectedRevision): int
    {
        Gate::forUser($actor)->authorize('public-content.publish');

        return DB::transaction(function () use ($school, $actor, $expectedRevision): int {
            $this->schoolScope->lockSchool((int) $school->id);
            $this->assertRevision($school, $expectedRevision);

            $count = PublicContentRevision::query()
                ->where('school_id', $school->id)
                ->where('status', 'published')
                ->update(['status' => 'archived']);

            Cache::forget($this->cacheKey($school));
            $this->audit->log(
                eventType: 'core.public_content.unpublished',
                targetType: 'School',
                targetId: (string) $school->id,
                newValues: ['unpublished_count' => $count],
                actor: $actor,
                schoolId: (int) $school->id,
            );

            return $count;
        });
    }

    /**
     * Salin snapshot revisi ke tabel kerja (draft) berdasarkan uuid (ADR A1.2, A4).
     * Tidak membuat revisi terbit dan tidak mengubah konten tayang.
     */
    public function restore(School $school, User $actor, int $expectedRevision, int $revisionNo): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');

        DB::transaction(function () use ($school, $actor, $expectedRevision, $revisionNo): void {
            $this->schoolScope->lockSchool((int) $school->id);
            $source = PublicContentRevision::query()->where('school_id', $school->id)->where('revision_no', $revisionNo)->first();
            if ($source === null) {
                throw ValidationException::withMessages(['revision_no' => 'Revisi tidak ditemukan.']);
            }
            $this->assertRevision($school, $expectedRevision);
            $this->replaceWorking($school, $source->snapshot, $actor);

            Cache::put($this->pendingRestoreCacheKey($school), $revisionNo, now()->addDays(7));
            $this->audit->log(
                eventType: 'core.public_content.restored_to_draft',
                targetType: 'School',
                targetId: (string) $school->id,
                newValues: ['restored_from_revision_no' => $revisionNo],
                actor: $actor,
                schoolId: (int) $school->id,
            );
        });
    }

    /** Terbitkan jadwal yang sudah jatuh tempo (dipanggil scheduler). */
    public function publishDue(School $school): int
    {
        return DB::transaction(function () use ($school): int {
            $this->schoolScope->lockSchool((int) $school->id);
            $due = PublicContentRevision::query()->where('school_id', $school->id)->where('status', 'scheduled')
                ->where('publish_at', '<=', now())->orderBy('revision_no')->get();
            foreach ($due as $revision) {
                $revision->update([
                    'status' => 'published',
                    'published_by' => $revision->created_by,
                    'published_at' => now(),
                ]);
            }
            if ($due->isNotEmpty()) {
                $this->prune($school);
                Cache::forget($this->cacheKey($school));
            }

            return $due->count();
        });
    }

    /** @param list<array<string, mixed>> $snapshot */
    public function replaceWorking(School $school, array $snapshot, ?User $actor = null): void
    {
        $existingSections = PublicSection::withTrashed()
            ->where('school_id', $school->id)
            ->get()
            ->keyBy('uuid');

        $snapshotSectionUuids = [];
        foreach ($snapshot as $row) {
            if (! empty($row['uuid'])) {
                $snapshotSectionUuids[] = (string) $row['uuid'];
            }
        }

        foreach ($existingSections as $uuid => $existing) {
            if (! in_array($uuid, $snapshotSectionUuids, true) && ! $existing->trashed()) {
                $existing->items()->delete();
                $existing->delete();
            }
        }

        foreach ($snapshot as $row) {
            $items = $row['items'] ?? [];
            $uuid = isset($row['uuid']) && is_string($row['uuid']) && $row['uuid'] !== '' ? $row['uuid'] : null;
            $attributes = collect($row)->except(['items', 'uuid'])->all();
            if ($actor !== null) {
                $attributes['updated_by'] = $actor->id;
            }

            $section = $uuid !== null ? $existingSections->get($uuid) : null;

            if ($section === null) {
                // Pastikan tidak bertabrakan dengan baris soft-deleted ber-uuid lain pada (school_id, page, key)
                $page = (string) ($attributes['page'] ?? '');
                $key = (string) ($attributes['key'] ?? '');
                PublicSection::onlyTrashed()
                    ->where('school_id', $school->id)
                    ->where('page', $page)
                    ->where('key', $key)
                    ->forceDelete();

                $section = PublicSection::query()->create([
                    'school_id' => $school->id,
                    ...($uuid !== null ? ['uuid' => $uuid] : []),
                    ...$attributes,
                ]);
            } else {
                if ($section->trashed()) {
                    $section->restore();
                }
                $section->update($attributes);
            }

            $this->syncSectionItems($section, is_array($items) ? $items : [], $actor);
        }
    }

    /** @return Collection<int, PublicVideo> */
    public function videosFor(School $school, bool $onlyVisible = true): Collection
    {
        if (! $onlyVisible) {
            return PublicVideo::query()->where('school_id', $school->id)
                ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')->get();
        }

        return Cache::remember($this->videosCacheKey($school), 3600, static fn (): Collection => PublicVideo::query()
            ->where('school_id', $school->id)
            ->where('visible', true)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get());
    }

    /** @param array<string, mixed> $attributes */
    public function createVideo(School $school, User $actor, array $attributes): PublicVideo
    {
        Gate::forUser($actor)->authorize('public-content.edit');

        return DB::transaction(function () use ($school, $actor, $attributes): PublicVideo {
            $isFeatured = (bool) ($attributes['is_featured'] ?? false);
            if ($isFeatured) {
                PublicVideo::query()->where('school_id', $school->id)->where('is_featured', true)->update(['is_featured' => false]);
            }

            $video = PublicVideo::query()->create([
                'school_id' => $school->id,
                'title' => (string) ($attributes['title'] ?? ''),
                'youtube_id' => $attributes['youtube_id'] ?? null,
                'description' => $attributes['description'] ?? null,
                'published_at' => $attributes['published_at'] ?? null,
                'is_featured' => $isFeatured,
                'sort_order' => (int) ($attributes['sort_order'] ?? 0),
                'visible' => (bool) ($attributes['visible'] ?? true),
                'meta' => $attributes['meta'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->forgetPublicCache($school);

            return $video;
        });
    }

    /** @param array<string, mixed> $attributes */
    public function updateVideo(School $school, User $actor, PublicVideo $video, array $attributes): PublicVideo
    {
        Gate::forUser($actor)->authorize('public-content.edit');
        if ((int) $video->school_id !== (int) $school->id) {
            throw ValidationException::withMessages(['video' => 'Video tidak ditemukan pada sekolah ini.']);
        }

        return DB::transaction(function () use ($school, $actor, $video, $attributes): PublicVideo {
            $isFeatured = array_key_exists('is_featured', $attributes) ? (bool) $attributes['is_featured'] : $video->is_featured;
            if ($isFeatured) {
                PublicVideo::query()->where('school_id', $school->id)->where('id', '!=', $video->id)
                    ->where('is_featured', true)->update(['is_featured' => false]);
            }

            $video->update([
                ...collect($attributes)->only(['title', 'youtube_id', 'description', 'published_at', 'is_featured', 'sort_order', 'visible', 'meta'])->all(),
                'updated_by' => $actor->id,
            ]);

            $this->forgetPublicCache($school);

            return $video->fresh();
        });
    }

    public function deleteVideo(School $school, User $actor, PublicVideo $video): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');
        if ((int) $video->school_id !== (int) $school->id) {
            throw ValidationException::withMessages(['video' => 'Video tidak ditemukan pada sekolah ini.']);
        }

        $video->update(['updated_by' => $actor->id]);
        $video->delete();
        $this->forgetPublicCache($school);
    }

    /** @param list<int> $orderedIds */
    public function reorderVideos(School $school, User $actor, array $orderedIds): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');

        DB::transaction(function () use ($school, $actor, $orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                PublicVideo::query()
                    ->where('school_id', $school->id)
                    ->whereKey($id)
                    ->update(['sort_order' => $index, 'updated_by' => $actor->id]);
            }
            $this->forgetPublicCache($school);
        });
    }

    /** @return Collection<int, PublicServiceCatalogEntry> */
    public function serviceCatalogFor(School $school, bool $onlyVisible = true): Collection
    {
        if (! $onlyVisible) {
            return PublicServiceCatalogEntry::query()->where('school_id', $school->id)
                ->orderBy('sort_order')->orderBy('id')->get();
        }

        return Cache::remember($this->catalogCacheKey($school), 3600, static fn (): Collection => PublicServiceCatalogEntry::query()
            ->where('school_id', $school->id)
            ->where('visible', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get());
    }

    /** @param array<string, mixed> $attributes */
    public function upsertServiceCatalog(School $school, User $actor, string $code, array $attributes): PublicServiceCatalogEntry
    {
        Gate::forUser($actor)->authorize('public-content.edit');

        $entry = PublicServiceCatalogEntry::query()->updateOrCreate(
            ['school_id' => $school->id, 'code' => $code],
            [
                ...collect($attributes)->only(['available', 'maintenance_message', 'sort_order', 'visible', 'label_override'])->all(),
                'updated_by' => $actor->id,
            ],
        );

        $this->forgetPublicCache($school);

        return $entry;
    }

    public function deleteServiceCatalog(School $school, User $actor, PublicServiceCatalogEntry $entry): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');
        if ((int) $entry->school_id !== (int) $school->id) {
            throw ValidationException::withMessages(['catalog' => 'Entri katalog tidak ditemukan pada sekolah ini.']);
        }

        $entry->delete();
        $this->forgetPublicCache($school);
    }

    /** @param list<string> $orderedCodes */
    public function reorderServiceCatalog(School $school, User $actor, array $orderedCodes): void
    {
        Gate::forUser($actor)->authorize('public-content.edit');

        DB::transaction(function () use ($school, $actor, $orderedCodes): void {
            foreach (array_values($orderedCodes) as $index => $code) {
                PublicServiceCatalogEntry::query()
                    ->where('school_id', $school->id)
                    ->where('code', $code)
                    ->update(['sort_order' => $index, 'updated_by' => $actor->id]);
            }
            $this->forgetPublicCache($school);
        });
    }

    public function forgetPublicCache(School $school): void
    {
        Cache::forget($this->cacheKey($school));
        Cache::forget($this->videosCacheKey($school));
        Cache::forget($this->catalogCacheKey($school));
    }

    /** @param list<array<string, mixed>> $items */
    private function syncSectionItems(PublicSection $section, array $items, ?User $actor): void
    {
        $existingItems = $section->items()->withTrashed()->get()->keyBy('uuid');
        $snapshotItemUuids = [];
        foreach ($items as $itemRow) {
            if (! empty($itemRow['uuid'])) {
                $snapshotItemUuids[] = (string) $itemRow['uuid'];
            }
        }

        foreach ($existingItems as $uuid => $existingItem) {
            if (! in_array($uuid, $snapshotItemUuids, true) && ! $existingItem->trashed()) {
                $existingItem->delete();
            }
        }

        foreach ($items as $itemRow) {
            $itemUuid = isset($itemRow['uuid']) && is_string($itemRow['uuid']) && $itemRow['uuid'] !== '' ? $itemRow['uuid'] : null;
            $itemAttributes = collect($itemRow)->except('uuid')->all();
            if ($actor !== null) {
                $itemAttributes['updated_by'] = $actor->id;
            }

            $existingItem = $itemUuid !== null ? $existingItems->get($itemUuid) : null;
            if ($existingItem === null) {
                $section->items()->create([
                    ...($itemUuid !== null ? ['uuid' => $itemUuid] : []),
                    ...$itemAttributes,
                ]);
            } else {
                if ($existingItem->trashed()) {
                    $existingItem->restore();
                }
                $existingItem->update($itemAttributes);
            }
        }
    }

    /**
     * Validasi field wajib per jenis section (ADR A3) saat terbit atau jadwalkan.
     * Draft boleh belum lengkap; hanya section yang visible yang wajib lengkap saat tayang.
     *
     * @param  list<array<string, mixed>>  $snapshot
     */
    private function validateWorkingForPublish(array $snapshot): void
    {
        foreach ($snapshot as $section) {
            if (! ($section['visible'] ?? true)) {
                continue;
            }
            $type = PublicSectionType::tryFrom((string) ($section['type'] ?? ''));
            if ($type === null) {
                continue;
            }
            foreach ($type->fields()['required'] as $field) {
                $value = $section[$field] ?? null;
                if (! is_string($value) || trim($value) === '') {
                    throw ValidationException::withMessages([
                        'sections' => sprintf(
                            'Section %s.%s (%s) wajib mengisi %s sebelum diterbitkan.',
                            (string) ($section['page'] ?? ''),
                            (string) ($section['key'] ?? ''),
                            $type->value,
                            $field,
                        ),
                    ]);
                }
            }
        }
    }

    private function resolveType(string $type): PublicSectionType
    {
        $resolved = PublicSectionType::tryFrom($type);
        if ($resolved === null) {
            throw ValidationException::withMessages(['type' => 'Jenis section tidak dikenal: '.$type]);
        }

        return $resolved;
    }

    private function insertRevision(
        School $school,
        User $actor,
        string $status,
        ?CarbonImmutable $at,
        array $snapshot,
        string $event,
        array $extra = [],
        ?string $note = null,
        ?int $restoredFromRevisionNo = null,
    ): PublicContentRevision {
        $revision = PublicContentRevision::query()->create([
            'school_id' => $school->id,
            'revision_no' => $this->nextRevisionNo($school),
            'status' => $status,
            'snapshot' => $snapshot,
            'note' => $note,
            'publish_at' => $at,
            'published_at' => $status === 'published' ? now() : null,
            'restored_from_revision_no' => $restoredFromRevisionNo,
            'created_by' => $actor->id,
            'published_by' => $status === 'published' ? $actor->id : null,
        ]);
        $this->prune($school);
        Cache::forget($this->cacheKey($school));
        $this->audit->log(
            eventType: $event,
            targetType: 'School',
            targetId: (string) $school->id,
            newValues: ['revision_no' => $revision->revision_no, ...$extra],
            actor: $actor,
            schoolId: (int) $school->id,
        );

        return $revision;
    }

    private function assertRevision(School $school, int $expected): void
    {
        if ($this->currentRevisionNo($school) !== $expected) {
            throw ValidationException::withMessages(['expected_revision' => 'Konten sudah diubah oleh pengguna lain. Muat ulang sebelum melanjutkan.']);
        }
    }

    /** Revisi terbaru selalu dipertahankan oleh prune(), jadi max+1 tidak pernah memakai ulang nomor. */
    private function nextRevisionNo(School $school): int
    {
        return $this->currentRevisionNo($school) + 1;
    }

    /** Pertahankan 15 revisi terakhir; nomor tertinggi tetap ada sehingga tidak ada pemakaian ulang. */
    private function prune(School $school): void
    {
        $keep = PublicContentRevision::query()->where('school_id', $school->id)
            ->orderByDesc('revision_no')->limit(self::RETENTION)->pluck('id');
        PublicContentRevision::query()->where('school_id', $school->id)->whereNotIn('id', $keep)->delete();
    }

    private function cacheKey(School $school): string
    {
        return 'public_content.published.'.$school->id;
    }

    private function videosCacheKey(School $school): string
    {
        return 'public_content.videos.'.$school->id;
    }

    private function catalogCacheKey(School $school): string
    {
        return 'public_content.service_catalog.'.$school->id;
    }

    private function pendingRestoreCacheKey(School $school): string
    {
        return 'public_content.pending_restore_from.'.$school->id;
    }
}
