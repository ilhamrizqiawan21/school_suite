<?php

declare(strict_types=1);

namespace App\Modules\Library\Interface\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Library\Application\Services\LibraryService;
use App\Modules\Library\Application\Services\PortalLibraryPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman perpustakaan yang hanya ada pada tema `portal`. */
class PortalLibraryController extends Controller
{
    public function __construct(
        private readonly PortalLibraryPageService $pages,
        private readonly LibraryService $library,
    ) {}

    public function show(Request $request, int $collection): Response
    {
        return $this->pages->enabled() ? $this->pages->book($request, $collection) : redirect()->route('library.portal');
    }

    public function loans(Request $request): Response
    {
        return $this->pages->enabled() ? $this->pages->loans($request) : redirect()->route('library.portal');
    }

    public function proposals(Request $request): Response
    {
        return $this->pages->enabled() ? $this->pages->proposals($request) : redirect()->route('library.portal');
    }

    public function visits(Request $request): Response
    {
        return $this->pages->enabled() ? $this->pages->visits($request) : redirect()->route('library.portal');
    }

    public function reserve(Request $request, int $collection): RedirectResponse
    {
        $this->library->reserveCollection($request->user(), $collection);

        return redirect()->route('library.book', $collection)->with('message', 'Buku sudah dipesan.');
    }
}
