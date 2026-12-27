<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\ExternalApplicantAuthService;
use App\Modules\Core\Application\Services\PortalPageService;
use App\Modules\Core\Application\Services\PortalServicePageService;
use App\Modules\Core\Application\Services\SchoolScopeService;
use App\Modules\Core\Application\Services\ServiceTicketService;
use App\Modules\Core\Application\Services\UnifiedTrackingService;
use App\Modules\Core\Infrastructure\Models\School;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class UnifiedTrackingController extends Controller
{
    public function __construct(
        private readonly UnifiedTrackingService $tracking,
        private readonly ExternalApplicantAuthService $applicantAuth,
        private readonly SchoolScopeService $schoolScope,
        private readonly PortalPageService $portalPages,
        private readonly PortalServicePageService $portalServices,
        private readonly ServiceTicketService $ticketService,
    ) {}

    public function index(Request $request): Response|HttpResponse
    {
        $school = School::query()->firstOrFail();
        $code = trim((string) $request->query('code', ''));
        $category = (string) $request->query('category', 'all');
        $secret = trim((string) $request->query('secret', ''));

        $result = null;
        if ($code !== '') {
            $applicant = $this->applicantAuth->currentFromSession($request, (int) $school->id);
            $result = $this->tracking->track(
                schoolId: (int) $school->id,
                ticketCode: $code,
                category: $category,
                verificationSecret: $secret !== '' ? $secret : null,
                viewer: $request->user(),
                externalApplicantId: $applicant ? (int) $applicant['id'] : null,
            );
        }

        if ($this->portalPages->enabled()) {
            return $this->portalPages->render($request, $school, 'tracking', $this->portalServices->tracking($school, $code, $result, $secret !== ''));
        }

        $snapshot = $this->schoolScope->getPrimaryPublicSnapshot();

        return Inertia::render('Public/Tracking/Index', [
            'school' => $this->schoolPayload($school, $snapshot),
            'categories' => collect(UnifiedTrackingService::TRACKING_CATEGORIES)
                ->map(static fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
            'filters' => [
                'code' => $code,
                'category' => array_key_exists($category, UnifiedTrackingService::TRACKING_CATEGORIES) ? $category : 'all',
            ],
            'result' => $result,
            'contentBlocks' => $snapshot['content_blocks'] ?? [],
        ]);
    }

    public function lookup(Request $request): Response|HttpResponse
    {
        $school = School::query()->firstOrFail();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'category' => ['nullable', 'string', 'max:40'],
            'verification_secret' => ['nullable', 'string', 'max:80'],
        ]);

        $category = (string) ($validated['category'] ?? 'all');
        $applicant = $this->applicantAuth->currentFromSession($request, (int) $school->id);

        $result = $this->tracking->track(
            schoolId: (int) $school->id,
            ticketCode: $validated['code'],
            category: $category,
            verificationSecret: $validated['verification_secret'] ?? null,
            viewer: $request->user(),
            externalApplicantId: $applicant ? (int) $applicant['id'] : null,
        );
        $this->rememberVerifiedReceipt($request, (int) $school->id, $result, trim((string) ($validated['verification_secret'] ?? '')));

        if ($this->portalPages->enabled()) {
            return $this->portalPages->render($request, $school, 'tracking', $this->portalServices->tracking($school, $validated['code'], $result, trim((string) ($validated['verification_secret'] ?? '')) !== ''));
        }

        $snapshot = $this->schoolScope->getPrimaryPublicSnapshot();

        return Inertia::render('Public/Tracking/Index', [
            'school' => $this->schoolPayload($school, $snapshot),
            'categories' => collect(UnifiedTrackingService::TRACKING_CATEGORIES)
                ->map(static fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
            'filters' => [
                'code' => strtoupper(trim($validated['code'])),
                'category' => array_key_exists($category, UnifiedTrackingService::TRACKING_CATEGORIES) ? $category : 'all',
            ],
            'result' => $result,
            'contentBlocks' => $snapshot['content_blocks'] ?? [],
        ]);
    }

    /**
     * PIN yang cocok juga membuka tanda terima dan halaman perbaikannya, sama seperti menulis PIN di sana.
     *
     * @param  array<string, mixed>  $result
     */
    private function rememberVerifiedReceipt(Request $request, int $schoolId, array $result, string $secret): void
    {
        if ($secret === '' || ! ($result['authorized'] ?? false)) {
            return;
        }

        $code = (string) $result['ticket']['ticket_code'];
        $keys = match ($result['ticket']['service_type']) {
            'ptsp' => ["ptsp_receipt_access.{$code}" => true, "ptsp_verified_secret.{$code}" => $secret],
            'surat_eksternal' => ["external_letter_receipts.{$code}" => true],
            default => [],
        };

        if ($keys !== [] && $this->ticketService->verifyTicketSecret($schoolId, $code, $secret)) {
            $request->session()->put($keys);
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function schoolPayload(School $school, array $snapshot): array
    {
        return [
            'name' => $school->name,
            'logo_url' => $school->publicBrandingUrl('logo'),
            'theme' => $snapshot['theme'] ?? $school->publicTheme(),
        ];
    }
}
