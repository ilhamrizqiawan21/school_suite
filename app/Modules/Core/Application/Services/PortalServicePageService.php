<?php

declare(strict_types=1);

namespace App\Modules\Core\Application\Services;

use App\Modules\Core\Domain\ServiceWorkflowMap;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Interface\Http\Requests\Rules\SafePublicUrl;
use Carbon\CarbonImmutable;

/** Data halaman layanan untuk tema publik `portal`: daftar layanan, lacak berkas, dan verifikasi. */
class PortalServicePageService
{
    public const CLOSED_MESSAGE = 'Sedang ditutup untuk pengajuan baru.';

    /**
     * Dikelompokkan menurut siapa yang datang. Kunci layanan sama dengan usePublicServicesCatalog.ts
     * supaya pengaturan buka/tutup dari panel berlaku di semua tema.
     *
     * @var array<string, array<string, array{0: string, 1: string, 2: string, 3: string}>>
     */
    private const CATALOG = [
        'Siswa dan orang tua' => [
            'izin-siswa' => ['Ajukan izin siswa', 'Sakit, keperluan keluarga, atau dispensasi kegiatan.', '/layanan/izin-siswa', 'absen wali absensi'],
            'ppdb' => ['Daftar sebagai siswa baru', 'Jalur, jadwal, syarat, dan status seleksi.', '/ppdb', 'ppdb spmb pendaftaran penerimaan'],
            'mutasi-siswa' => ['Pindah sekolah', 'Mutasi masuk dan keluar, beserta unggahan syaratnya.', '/layanan/mutasi', 'mutasi rekomendasi'],
            'kelulusan-skl' => ['Cek kelulusan', 'Hasil kelulusan sesuai jadwal dan surat keterangan lulus.', '/layanan/kelulusan', 'skl lulus pengumuman'],
        ],
        'Alumni dan ijazah' => [
            'legalisir' => ['Legalisir ijazah', 'Termasuk surat kuasa bila pengambilannya diwakilkan.', '/layanan/legalisir', 'skl kuasa sptjm fotokopi'],
            'verifikasi-alumni' => ['Periksa keaslian dokumen', 'Untuk instansi atau kampus yang menerima surat dan ijazah.', '/verifikasi', 'verifikasi ijazah skl legalisir alumni status siswa'],
            'tracer-alumni' => ['Perbarui data alumni', 'Kuliah, pekerjaan, dan kartu alumni.', '/layanan/tracer-alumni', 'tracer ekta karier kuliah direktori'],
        ],
        'Surat dan kunjungan' => [
            'ptsp' => ['Minta surat keterangan', 'Surat aktif, rekomendasi, dan urusan administrasi lain.', '/layanan/ptsp', 'ptsp tata usaha administrasi permohonan'],
            'surat-eksternal' => ['Kirim surat dinas', 'Untuk instansi, dengan tanda terima dari tata usaha.', '/layanan/surat-dinas', 'instansi surat masuk eksternal agenda'],
            'buku-tamu' => ['Isi buku tamu', 'Diisi saat Anda tiba di sekolah.', '/layanan/buku-tamu', 'tamu kunjungan bertemu pegawai'],
        ],
        'Pengaduan' => [
            'siap-lapor' => ['Lapor atau mengadu', 'Boleh dengan nama sendiri atau tanpa nama.', '/layanan/lapor', 'aduan pengaduan perundungan bullying satgas anonim'],
            'transparansi-lapor' => ['Penanganan aduan', 'Rekap aduan yang masuk dan yang sudah ditangani.', '/lapor/transparansi', 'transparansi statistik satgas'],
        ],
        'Buku, formulir, dan kegiatan' => [
            'perpustakaan' => ['Perpustakaan', 'Cari koleksi, usulkan buku, dan urus bebas pustaka.', '/perpustakaan', 'buku ebook pustaka katalog'],
            'pusat-unduh' => ['Unduh formulir', 'Formulir, kalender akademik, dan tata tertib.', '/pusat-unduh', 'download dokumen sop brosur kalender'],
            'proposal-mandiri' => ['Proposal kegiatan', 'Pengajuan proposal, rencana biaya, dan laporan kegiatan.', '/layanan/proposal', 'lpj rab osis organisasi'],
            'zona-integritas' => ['Standar pelayanan', 'Maklumat pelayanan dan survei kepuasan.', '/zona-integritas', 'zona integritas ikm survei maklumat'],
        ],
    ];

    public const STATUS_LABELS = [
        ServiceWorkflowMap::STATUS_SUBMITTED => 'Diterima',
        ServiceWorkflowMap::STATUS_IN_REVIEW => 'Sedang diperiksa',
        ServiceWorkflowMap::STATUS_NEEDS_REVISION => 'Perlu diperbaiki',
        ServiceWorkflowMap::STATUS_APPROVED => 'Disetujui',
        ServiceWorkflowMap::STATUS_REJECTED => 'Ditolak',
        ServiceWorkflowMap::STATUS_COMPLETED => 'Selesai',
        ServiceWorkflowMap::STATUS_CANCELLED => 'Dibatalkan',
        ServiceWorkflowMap::STATUS_EXPIRED => 'Kedaluwarsa',
    ];

    /** Kunci sama dengan ComplaintReportService::CATEGORIES; labelnya dipendekkan untuk pelapor. */
    private const COMPLAINT_LABELS = [
        'perundungan' => 'Perundungan atau kekerasan',
        'keselamatan' => 'Keamanan di sekolah',
        'staf' => 'Sikap guru atau staf',
        'akademik' => 'Pelajaran dan nilai',
        'fasilitas' => 'Gedung dan fasilitas',
        'lainnya' => 'Hal lain',
    ];

    private const URGENCY_LABELS = ['ordinary' => 'Biasa', 'important' => 'Penting', 'urgent' => 'Segera', 'confidential' => 'Rahasia'];

    private const SERVICE_LABELS = [
        'ptsp' => 'Surat dan administrasi',
        'izin' => 'Izin siswa',
        'legalisir' => 'Legalisir ijazah',
        'mutasi' => 'Mutasi siswa',
        'surat_eksternal' => 'Surat dinas',
        'aduan' => 'Pengaduan',
        'proposal' => 'Proposal kegiatan',
    ];

    public function __construct(private readonly PublicPortalService $portalService) {}

    /** @return array{groups: array<string, list<array{label: string, description: string, href: string, closed: bool}>>, search: string, total: int} */
    public function catalog(School $school, string $search): array
    {
        $overrides = $this->portalService->serviceCatalogOverrides($school);
        $words = preg_split('/\s+/u', mb_strtolower(trim($search)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $groups = [];

        foreach (self::CATALOG as $group => $services) {
            foreach ($services as $code => [$label, $description, $href, $keywords]) {
                $haystack = mb_strtolower($group.' '.$label.' '.$description.' '.$keywords);
                foreach ($words as $word) {
                    if (! str_contains($haystack, $word)) {
                        continue 2;
                    }
                }
                $closed = ($overrides[$code]['available'] ?? true) === false;
                $groups[$group][] = [
                    'label' => $label,
                    'description' => $closed ? (string) ($overrides[$code]['maintenance_message'] ?? self::CLOSED_MESSAGE) : $description,
                    'href' => SafePublicUrl::forApplication($href),
                    'closed' => $closed,
                ];
            }
        }

        return [
            'groups' => $groups,
            'search' => trim($search),
            'total' => array_sum(array_map('count', $groups)),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $result  Hasil UnifiedTrackingService::track()
     * @return array<string, mixed>
     */
    public function tracking(School $school, string $code, ?array $result, bool $secretGiven): array
    {
        $ticket = ($result['authorized'] ?? false) === true ? ($result['ticket'] ?? null) : null;

        return [
            'code' => mb_strtoupper(trim($code)),
            'problem' => match (true) {
                $result === null, $ticket !== null => null,
                ! ($result['found'] ?? false) => 'Nomor itu tidak ditemukan. Salin nomor pengajuan persis seperti di tanda terima, termasuk huruf dan tanda hubungnya.',
                $secretGiven => 'PIN tidak cocok dengan nomor pengajuan ini. PIN tertulis di tanda terima, di bawah nomor pengajuan.',
                default => 'Isi juga PIN dari tanda terima untuk membuka rinciannya.',
            },
            'ticket' => $ticket === null ? null : [
                'code' => $ticket['ticket_code'],
                'service' => $ticket['meta']['service_name'] ?? self::SERVICE_LABELS[$ticket['service_type']] ?? $ticket['service_label'],
                'agenda' => $ticket['meta']['agenda_number'] ?? null,
                'status' => self::statusLabel((string) $ticket['public_status']),
                // Ringkasan awal dari tiap modul memuat istilah dan kode internal.
                'summary' => $ticket['public_status'] === ServiceWorkflowMap::STATUS_SUBMITTED
                    ? 'Sudah masuk dan menunggu diperiksa.'
                    : (trim((string) $ticket['public_summary']) ?: null),
                'receipt_url' => $ticket['actions']['receipt_url'] ?? null,
                'revision_url' => $ticket['actions']['revision_url'] ?? null,
                'documents' => array_map(static fn (array $document): array => [
                    'name' => $document['original_name'],
                    'number' => $document['document_number'],
                ], $ticket['documents']),
                'timeline' => array_map(static fn (array $step): array => [
                    'status' => self::statusLabel((string) $step['public_status']),
                    'at' => self::localTime($school, $step['created_at'] ?? null),
                ], $ticket['timeline']),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $document
     * @param  array<string, mixed>|null  $student
     * @return array<string, mixed>
     */
    public function verification(string $code, ?array $document, ?array $student): array
    {
        return [
            'code' => trim($code),
            'documentResult' => $document === null ? null : [
                'title' => match ($document['status']) {
                    'valid' => 'Dokumen ini asli',
                    'revoked' => 'Dokumen ini sudah dicabut',
                    'expired' => 'Masa berlaku dokumen ini sudah habis',
                    default => 'Dokumen tidak ditemukan',
                },
                'text' => match ($document['status']) {
                    'valid' => 'Tercatat sebagai dokumen resmi sekolah. Cocokkan isinya dengan lembar yang Anda pegang.',
                    'revoked' => 'Sekolah menyatakan dokumen ini tidak berlaku lagi.',
                    'expired' => 'Minta pemiliknya mengajukan dokumen baru.',
                    default => 'Periksa lagi kodenya. Bila sudah benar, tanyakan ke tata usaha sebelum menerima dokumen itu.',
                },
                'ok' => $document['status'] === 'valid',
                'rows' => self::documentRows($document['document'] ?? []),
            ],
            'studentResult' => $student === null ? null : [
                'title' => $student['found'] ? $student['student_name'] : 'Data siswa tidak ditemukan',
                'text' => $student['found'] ? null : 'NISN dan nama harus sama dengan data sekolah. Periksa ejaannya, lalu coba lagi.',
                'ok' => (bool) $student['found'],
                'rows' => $student['found'] ? self::filledRows([
                    'Status' => $student['status_label'],
                    'Kelas terakhir' => $student['class_or_level'],
                    'Tahun ajaran' => $student['academic_year'],
                ]) : [],
            ],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    public static function complaintCategories(): array
    {
        return array_map(
            static fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys(self::COMPLAINT_LABELS),
            self::COMPLAINT_LABELS,
        );
    }

    /**
     * @param  array<string, mixed>  $summary  Hasil ComplaintReportService::publicTransparencySummary()
     * @return array<string, mixed>
     */
    public function complaintSummary(array $summary): array
    {
        return [
            'totals' => $summary['totals'],
            'categories' => array_values(array_map(static fn (array $row): array => [
                'label' => self::COMPLAINT_LABELS[$row['category']] ?? $row['label'],
                'total' => $row['total'],
                'resolved' => $row['resolved'],
            ], array_filter($summary['by_category'], static fn (array $row): bool => $row['total'] > 0))),
            'stories' => array_map(static fn (array $row): array => [
                'category' => self::COMPLAINT_LABELS[$row['category']] ?? $row['category_label'],
                'summary' => $row['summary'],
                'closed_at' => self::date($row['resolved_at']),
            ], $summary['published_summaries']),
        ];
    }

    /**
     * @param  array{released: bool, release_at: ?string, title: ?string}  $schedule
     * @param  array<string, mixed>|null  $result  Hasil GraduationService::checkPortalResult()
     * @return array<string, mixed>
     */
    public function graduation(School $school, array $schedule, ?array $result): array
    {
        $record = ($result['released'] ?? false) ? ($result['record'] ?? null) : null;

        return [
            'title' => $schedule['title'],
            'open' => $schedule['released'],
            'releaseAt' => self::localTime($school, $schedule['release_at']),
            'problem' => match (true) {
                $result === null, $record !== null => null,
                ($result['found'] ?? false) => 'Hasil untuk siswa ini belum dibuka.',
                default => 'NISN dan PIN tidak cocok. Periksa lagi, atau tanyakan kepada wali kelas.',
            },
            'record' => $record === null ? null : [
                'id' => $record['id'],
                'name' => $record['student_name'],
                'passed' => $record['decision'] === 'graduated',
                'batch' => $record['batch_title'],
                'has_letter' => $record['has_skl_pdf'],
                'rows' => self::filledRows([
                    'NISN' => $record['nisn'],
                    'Nomor surat keterangan lulus' => $record['skl_number'],
                    'Nilai rata-rata' => $record['average_score'] === null ? null : number_format($record['average_score'], 2, ',', '.'),
                ]),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $receipt  Hasil CorrespondenceService::findExternalReceiptByTicketCode()
     * @return array<string, mixed>
     */
    public function letterReceipt(array $receipt, ?string $secret): array
    {
        $record = $receipt['record'];

        return [
            'ticketCode' => $receipt['ticket']['ticket_code'],
            'status' => self::statusLabel((string) $receipt['ticket']['public_status']),
            'secret' => $secret,
            'rows' => self::filledRows([
                'Nomor agenda' => $record['agenda_number'],
                'Diterima' => self::date($record['received_at']),
                'Dari' => $record['agency_name'],
                'Nomor surat' => $record['letter_number'],
                'Tanggal surat' => self::date($record['letter_date']),
                'Sifat' => self::URGENCY_LABELS[$record['urgency']] ?? null,
                'Perihal' => $record['subject'],
                'Penghubung' => implode(', ', array_filter([$record['contact_person'], $record['contact_position']])),
                'Diteruskan ke' => $record['disposition'],
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $request  Hasil PtspWorkflowService::findByTicketCode()['serialized']
     * @return array<string, mixed>
     */
    public function ptspReceipt(School $school, array $request, ?string $secret): array
    {
        $status = (string) $request['status'];

        return [
            'ticketCode' => $request['ticket_code'],
            'service' => $request['service_snapshot']['name'] ?? 'Permohonan surat',
            'status' => self::statusLabel($status),
            'secret' => $secret,
            'note' => match ($status) {
                ServiceWorkflowMap::STATUS_NEEDS_REVISION => $request['revision_note'],
                ServiceWorkflowMap::STATUS_REJECTED => $request['rejection_reason'],
                default => null,
            },
            'canRevise' => $status === ServiceWorkflowMap::STATUS_NEEDS_REVISION,
            'canCancel' => in_array($status, [ServiceWorkflowMap::STATUS_SUBMITTED, ServiceWorkflowMap::STATUS_NEEDS_REVISION], true),
            'rows' => self::filledRows([
                'Pemohon' => $request['applicant_name'],
                'Instansi' => $request['applicant_organization'],
                'Keperluan' => $request['purpose'],
                'Dikirim' => self::localTime($school, $request['submitted_at']),
                'Perkiraan selesai' => $request['service_snapshot']['estimated_duration'] ?? null,
                'Diambil oleh' => $request['physical_pickup_name'],
                'Waktu pengambilan' => self::localTime($school, $request['physical_pickup_at']),
            ]),
            'results' => self::ptspDocuments($request['documents'], true),
            'attachments' => self::ptspDocuments($request['documents'], false),
            'timeline' => array_map(static fn (array $step): array => [
                'status' => self::statusLabel((string) $step['public_status']),
                'at' => self::localTime($school, $step['created_at'] ?? null),
            ], $request['transitions']),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     * @return list<array{id: int, name: string, number: ?string}>
     */
    private static function ptspDocuments(array $documents, bool $issued): array
    {
        return array_values(array_map(
            static fn (array $document): array => ['id' => (int) $document['id'], 'name' => $document['original_name'], 'number' => $document['document_number'] ?? null],
            array_filter($documents, static fn (array $document): bool => ($document['document_kind'] !== 'attachment') === $issued),
        ));
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? 'Diproses';
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, string>
     */
    private static function documentRows(array $document): array
    {
        return self::filledRows([
            'Jenis' => $document['document_kind_label'] ?? null,
            'Nomor' => $document['document_number'] ?? null,
            'Atas nama' => $document['holder_name'] ?? null,
            'Terbit' => self::date($document['issued_at'] ?? null),
            'Penanda tangan' => implode(', ', array_filter([$document['signatory_name'] ?? null, $document['signatory_title'] ?? null])),
            'Berlaku sampai' => self::date($document['expires_at'] ?? null),
            'Dicabut' => self::date($document['revoked_at'] ?? null),
            'Alasan' => $document['revocation_reason'] ?? null,
        ]);
    }

    /**
     * @param  array<string, string|null>  $rows
     * @return array<string, string>
     */
    private static function filledRows(array $rows): array
    {
        return array_filter($rows, static fn (?string $value): bool => $value !== null && trim($value) !== '' && $value !== '-');
    }

    private static function date(?string $value): ?string
    {
        return $value === null ? null : CarbonImmutable::parse($value)->locale('id')->isoFormat('D MMMM YYYY');
    }

    private static function localTime(School $school, ?string $value): ?string
    {
        return $value === null ? null : CarbonImmutable::parse($value)
            ->setTimezone($school->timezone ?: config('app.timezone'))
            ->locale('id')
            ->isoFormat('D MMMM YYYY, HH.mm');
    }
}
