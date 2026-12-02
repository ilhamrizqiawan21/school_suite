<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\PublicContentService;
use App\Modules\Core\Domain\PublicPageCatalog;
use App\Modules\Core\Infrastructure\Models\PublicServiceCatalogEntry;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Interface\Http\Requests\UpdatePublicServiceCatalogRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PublicServiceCatalogAdminController extends Controller
{
    public function __construct(
        private readonly PublicContentService $contentService,
    ) {}

    public function index(Request $request): Response
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = School::query()->findOrFail($actor->school_id);

        $existing = $this->contentService->serviceCatalogFor($school, false)->keyBy('code');
        $defaults = PublicPageCatalog::defaultServices();

        $entries = [];
        $order = 0;
        foreach ($defaults as $code => $defaultLabel) {
            $row = $existing->get($code);
            $entries[] = [
                'id' => $row?->id,
                'code' => $code,
                'default_label' => $defaultLabel,
                'label_override' => $row?->label_override ?? '',
                'available' => $row ? $row->available : true,
                'maintenance_message' => $row?->maintenance_message ?? '',
                'visible' => $row ? $row->visible : true,
                'sort_order' => $row ? $row->sort_order : $order,
            ];
            $order++;
        }

        foreach ($existing as $code => $row) {
            if (! array_key_exists($code, $defaults)) {
                $entries[] = [
                    'id' => $row->id,
                    'code' => $code,
                    'default_label' => $code,
                    'label_override' => $row->label_override ?? '',
                    'available' => $row->available,
                    'maintenance_message' => $row->maintenance_message ?? '',
                    'visible' => $row->visible,
                    'sort_order' => $row->sort_order,
                ];
            }
        }

        usort($entries, static fn (array $a, array $b): int => $a['sort_order'] <=> $b['sort_order']);

        return Inertia::render('Core/PublicContent/ServiceCatalog', [
            'entries' => $entries,
            'canEdit' => Gate::forUser($actor)->allows('public-content.edit'),
        ]);
    }

    public function upsert(UpdatePublicServiceCatalogRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $school = School::query()->findOrFail($actor->school_id);
        $validated = $request->validated();

        $this->contentService->upsertServiceCatalog($school, $actor, $validated['code'], [
            'available' => (bool) $validated['available'],
            'maintenance_message' => $validated['maintenance_message'] ?? null,
            'label_override' => $validated['label_override'] ?? null,
            'visible' => (bool) ($validated['visible'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return back()->with('message', 'Katalog layanan disimpan dan langsung berlaku.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = School::query()->findOrFail($actor->school_id);

        $validated = $request->validate([
            'codes' => ['required', 'array'],
            'codes.*' => ['required', 'string', 'max:60'],
        ]);

        $this->contentService->reorderServiceCatalog($school, $actor, $validated['codes']);

        return back()->with('message', 'Urutan katalog layanan diperbarui.');
    }

    public function destroy(Request $request, PublicServiceCatalogEntry $entry): RedirectResponse
    {
        $actor = $request->user();
        Gate::forUser($actor)->authorize('public-content.edit');
        $school = School::query()->findOrFail($actor->school_id);
        abort_if((int) $entry->school_id !== (int) $school->id, 404);

        $this->contentService->deleteServiceCatalog($school, $actor, $entry);

        return back()->with('message', 'Pengaturan khusus layanan dikembalikan ke bawaan.');
    }
}
