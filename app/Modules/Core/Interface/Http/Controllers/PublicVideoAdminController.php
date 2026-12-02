<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\PublicContentService;
use App\Modules\Core\Infrastructure\Models\PublicVideo;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Interface\Http\Requests\SavePublicVideoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PublicVideoAdminController extends Controller
{
    public function __construct(
        private readonly PublicContentService $contentService,
    ) {}

    public function index(Request $request): Response
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = School::query()->findOrFail($actor->school_id);

        $videos = $this->contentService->videosFor($school, false)->map(static fn (PublicVideo $v): array => [
            'id' => $v->id,
            'title' => $v->title,
            'youtube_id' => $v->youtube_id,
            'description' => $v->description,
            'is_featured' => $v->is_featured,
            'visible' => $v->visible,
            'sort_order' => $v->sort_order,
            'updated_at' => $v->updated_at?->toIso8601String(),
        ])->values()->all();

        return Inertia::render('Core/PublicContent/Videos', [
            'videos' => $videos,
            'canEdit' => Gate::forUser($actor)->allows('public-content.edit'),
        ]);
    }

    public function store(SavePublicVideoRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $school = School::query()->findOrFail($actor->school_id);
        $validated = $request->validated();

        $this->contentService->createVideo($school, $actor, [
            'title' => $validated['title'],
            'youtube_id' => $request->extractYoutubeId($validated['youtube_url']),
            'description' => $validated['description'] ?? null,
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'visible' => (bool) ($validated['visible'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? $this->contentService->videosFor($school, false)->count()),
        ]);

        return back()->with('message', 'Video disimpan dan langsung tampil di situs publik.');
    }

    public function update(SavePublicVideoRequest $request, PublicVideo $video): RedirectResponse
    {
        $actor = $request->user();
        $school = School::query()->findOrFail($actor->school_id);
        abort_if((int) $video->school_id !== (int) $school->id, 404);
        $validated = $request->validated();

        $this->contentService->updateVideo($school, $actor, $video, [
            'title' => $validated['title'],
            'youtube_id' => $request->extractYoutubeId($validated['youtube_url']),
            'description' => $validated['description'] ?? null,
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'visible' => (bool) ($validated['visible'] ?? true),
        ]);

        return back()->with('message', 'Video diperbarui dan langsung tayang.');
    }

    public function destroy(Request $request, PublicVideo $video): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = School::query()->findOrFail($actor->school_id);
        abort_if((int) $video->school_id !== (int) $school->id, 404);

        $this->contentService->deleteVideo($school, $actor, $video);

        return back()->with('message', 'Video dihapus dari situs publik.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = School::query()->findOrFail($actor->school_id);

        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer'],
        ]);

        $this->contentService->reorderVideos($school, $actor, $validated['ids']);

        return back()->with('message', 'Urutan video diperbarui.');
    }
}
