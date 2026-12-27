<?php

declare(strict_types=1);

namespace App\Modules\Library\Application\Services;

use App\Models\User;
use App\Modules\Academic\Application\Services\AcademicQueryService;
use App\Modules\Core\Application\Services\PortalPageService;
use App\Modules\Core\Application\Services\SchoolScopeService;
use App\Modules\Core\Domain\RoleEnum;
use App\Modules\Library\Infrastructure\Models\LibraryClearanceCertificate;
use App\Modules\Library\Infrastructure\Models\LibraryLoan;
use App\Modules\Library\Infrastructure\Models\LibraryProcurementRequest;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman perpustakaan pada tema publik `portal`. */
class PortalLibraryPageService
{
    private const PER_PAGE = 30;

    private const RETURNED_SHOWN = 10;

    private const DATE_FORMAT = 'D MMMM YYYY';

    /** Nomor kategori dari tautan lama `?kat=`. */
    private const LEGACY_CATEGORIES = ['1' => 'agama', '2' => 'buku_teks', '3' => 'referensi', '4' => 'fiksi', '6' => 'jurnal'];

    private const CATEGORY_LABELS = [
        'buku_teks' => 'Buku pelajaran',
        'referensi' => 'Referensi dan ensiklopedia',
        'fiksi' => 'Fiksi dan sastra',
        'jurnal' => 'Jurnal dan karya ilmiah',
        'agama' => 'Agama',
        'ebook' => 'E-book',
        'lainnya' => 'Lainnya',
    ];

    private const PROPOSAL_LABELS = [
        'submitted' => 'Menunggu keputusan',
        'approved' => 'Disetujui',
        'rejected' => 'Tidak disetujui',
        'acquired' => 'Sudah tersedia di perpustakaan',
    ];

    public function __construct(
        private readonly PortalPageService $pages,
        private readonly LibraryService $library,
        private readonly AcademicQueryService $academicQuery,
        private readonly SchoolScopeService $schoolScope,
    ) {}

    public function enabled(): bool
    {
        return $this->pages->enabled();
    }

    public function catalog(Request $request): Response
    {
        $schoolId = $this->schoolId();
        $viewer = $request->user();
        $categories = array_intersect_key(self::CATEGORY_LABELS, $this->library->catalogCategories($schoolId, $viewer));
        $category = self::query($request, 'kategori') ?: (self::LEGACY_CATEGORIES[self::query($request, 'kat')] ?? '');
        $filters = [
            'search' => self::query($request, 'q'),
            'category' => isset($categories[$category]) ? $category : '',
            'available' => $request->boolean('ada'),
        ];
        $page = $this->library->catalogPage($schoolId, $filters, $viewer, self::PER_PAGE);

        return $this->render($request, 'library', [
            'page' => $page,
            'filters' => $filters,
            'filtered' => $filters['search'] !== '' || $filters['category'] !== '' || $filters['available'],
            'categories' => $categories,
        ]);
    }

    public function book(Request $request, int $collectionId): Response
    {
        $schoolId = $this->schoolId();
        $viewer = $request->user();
        $book = $this->library->searchCatalog($schoolId, ['id' => $collectionId], $viewer)['items'][0] ?? null;
        abort_if($book === null || $collectionId < 1, 404);

        $students = $this->students($schoolId, $viewer);
        $loan = $students === [] ? null : LibraryLoan::query()
            ->where('school_id', $schoolId)
            ->where('collection_id', $collectionId)
            ->whereIn('student_id', array_column($students, 'student_id'))
            ->whereIn('status', ['reserved', 'borrowed', 'overdue'])
            ->latest('id')
            ->first();
        $printed = in_array($book['format'], ['physical', 'hybrid'], true);
        $isStudent = $viewer !== null && $viewer->hasRole(RoleEnum::STUDENT->value) && count($students) === 1;
        $this->rememberPageForLogin($request);

        return $this->render($request, 'library-book', [
            'book' => $book,
            'category' => self::CATEGORY_LABELS[$book['category']] ?? null,
            'printed' => $printed,
            'loan' => $loan === null ? null : $this->loanRow($schoolId, $loan),
            'canReserve' => $printed && $book['available_copies'] > 0 && $loan === null && $isStudent,
            'offerLogin' => $printed && $book['available_copies'] > 0 && $viewer === null,
            'closed' => $this->closed(),
        ]);
    }

    public function loans(Request $request): Response
    {
        $schoolId = $this->schoolId();
        $students = $this->students($schoolId, $request->user());
        $ids = array_column($students, 'student_id');
        $loans = LibraryLoan::query()->with('collection:id,title')->where('school_id', $schoolId)
            ->whereIn('student_id', $ids)->orderBy('due_at')->orderBy('id')->get()->groupBy('student_id');
        $letters = LibraryClearanceCertificate::query()->where('school_id', $schoolId)->whereIn('student_id', $ids)
            ->where('status', 'cleared')->whereNotNull('clearance_document_id')->orderBy('id')->get()->keyBy('student_id');
        $this->rememberPageForLogin($request);

        return $this->render($request, 'library-loans', [
            'signedIn' => $request->user() !== null,
            'closed' => $this->closed(),
            'students' => array_map(function (array $student) use ($schoolId, $loans, $letters): array {
                $rows = $loans->get($student['student_id'], collect());
                $letter = $letters->get($student['student_id']);

                return [
                    'id' => (int) $student['student_id'],
                    'name' => $student['name'],
                    'active' => $rows->where('status', '!=', 'returned')->map(fn (LibraryLoan $loan): array => $this->loanRow($schoolId, $loan))->values()->all(),
                    'returned' => $rows->where('status', 'returned')->sortByDesc('returned_at')->take(self::RETURNED_SHOWN)
                        ->map(fn (LibraryLoan $loan): array => $this->loanRow($schoolId, $loan))->values()->all(),
                    // Aturan yang sama dengan LibraryService::checkOrIssueClearance: pesanan belum dihitung sebagai pinjaman.
                    'outstanding' => $rows->whereIn('status', ['borrowed', 'overdue', 'lost'])->count(),
                    'letter' => $letter === null ? null : [
                        'code' => $letter->clearance_code,
                        'date' => $this->date($schoolId, $letter->issued_at),
                        'url' => route('library.clearance.pdf', $letter->id),
                    ],
                ];
            }, $students),
        ]);
    }

    public function proposals(Request $request): Response
    {
        $schoolId = $this->schoolId();
        $viewer = $this->member($schoolId, $request->user());
        $this->rememberPageForLogin($request);

        return $this->render($request, 'library-proposals', [
            'signedIn' => $viewer !== null,
            'closed' => $this->closed(),
            'proposals' => $viewer === null ? [] : LibraryProcurementRequest::query()
                ->where('school_id', $schoolId)->where('requester_user_id', $viewer->id)->latest('id')->limit(20)->get()
                ->map(static fn (LibraryProcurementRequest $row): array => [
                    'title' => $row->title,
                    'author' => $row->author,
                    'status' => self::PROPOSAL_LABELS[$row->status] ?? null,
                    'note' => $row->decision_note,
                ])->all(),
        ]);
    }

    public function visits(Request $request): Response
    {
        $schoolId = $this->schoolId();
        $viewer = $this->member($schoolId, $request->user());

        return $this->render($request, 'library-visits', [
            'closed' => $this->closed(),
            'visitor' => [
                'name' => $viewer?->name,
                'role' => match (true) {
                    $viewer === null, $viewer->hasRole([RoleEnum::PARENT->value, RoleEnum::ALUMNI->value]) => null,
                    $viewer->hasRole(RoleEnum::STUDENT->value) => 'student',
                    default => 'teacher',
                },
            ],
        ]);
    }

    private function schoolId(): int
    {
        return (int) $this->pages->primarySchool()->id;
    }

    private function closed(): ?string
    {
        return $this->pages->closedMessage($this->pages->primarySchool(), 'perpustakaan');
    }

    /** @param array<string, mixed> $data */
    private function render(Request $request, string $view, array $data): Response
    {
        $response = $this->pages->renderPrimary($request, $view, ['message' => session('message'), ...$data]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /** @return array{code: string, title: string, book_url: string, status: string, note: string, late: bool} */
    private function loanRow(int $schoolId, LibraryLoan $loan): array
    {
        $due = $this->date($schoolId, $loan->due_at, false);
        $late = $loan->status === 'overdue'
            || ($loan->status === 'borrowed' && $loan->due_at !== null && $loan->due_at->toDateString() < $this->schoolScope->localNow($schoolId)->toDateString());

        return [
            'code' => $loan->loan_code,
            'title' => $loan->collection?->title ?? 'Buku yang sudah dihapus dari katalog',
            'book_url' => route('library.book', $loan->collection_id),
            'late' => $late,
            'status' => $loan->status,
            'note' => match (true) {
                $loan->status === 'reserved' => 'Dipesan. Ambil di perpustakaan dengan menunjukkan kode ini.',
                $loan->status === 'returned' => 'Dikembalikan '.$this->date($schoolId, $loan->returned_at, false),
                $loan->status === 'lost' => 'Dicatat hilang. Temui pustakawan.',
                $late => 'Terlambat. Seharusnya kembali '.$due,
                default => 'Kembalikan paling lambat '.$due,
            },
        ];
    }

    private function date(int $schoolId, ?CarbonInterface $date, bool $isMoment = true): ?string
    {
        // Kolom tanggal tanpa jam tidak boleh digeser zona waktu.
        $local = $isMoment ? $date?->copy()->setTimezone($this->schoolScope->getTimezone($schoolId)) : $date?->copy();

        return $local?->locale('id')->isoFormat(self::DATE_FORMAT);
    }

    private function member(int $schoolId, ?User $viewer): ?User
    {
        return $viewer !== null && $viewer->is_active && (int) $viewer->school_id === $schoolId ? $viewer : null;
    }

    /** @return list<array<string, mixed>> */
    private function students(int $schoolId, ?User $viewer): array
    {
        $member = $this->member($schoolId, $viewer);

        return $member === null ? [] : $this->academicQuery->getStudentsForUserScope($schoolId, $member);
    }

    /** Setelah masuk, pemakai kembali ke halaman ini. */
    private function rememberPageForLogin(Request $request): void
    {
        if ($request->user() === null) {
            redirect()->setIntendedUrl($request->fullUrl());
        }
    }

    private static function query(Request $request, string $key): string
    {
        $value = $request->query($key, '');

        return is_string($value) ? mb_substr(trim($value), 0, 150) : '';
    }
}
