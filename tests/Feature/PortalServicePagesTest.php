<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Infrastructure\Models\AcademicYear;
use App\Modules\Academic\Infrastructure\Models\GraduationBatch;
use App\Modules\Academic\Infrastructure\Models\GraduationRecord;
use App\Modules\Academic\Infrastructure\Models\Student;
use App\Modules\Administration\Application\Services\LegalizationService;
use App\Modules\Administration\Infrastructure\Models\PtspRequest;
use App\Modules\Administration\Infrastructure\Models\PtspService;
use App\Modules\Core\Infrastructure\Models\AuditEvent;
use App\Modules\Core\Infrastructure\Models\PublicServiceCatalogEntry;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\Models\ServiceTicket;
use App\Modules\Homeroom\Infrastructure\Models\ComplaintReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Halaman pengajuan layanan pada tema `portal`. */
class PortalServicePagesTest extends TestCase
{
    use RefreshDatabase;

    private const VUE_PAGES = [
        '/layanan/lapor' => 'Complaint',
        '/layanan/buku-tamu' => 'Guestbook',
        '/layanan/surat-dinas' => 'ExternalLetter',
        '/layanan/legalisir' => 'Legalization',
        '/layanan/surat-kuasa' => 'PowerOfAttorney',
        '/layanan/mutasi' => 'Mutation',
        '/layanan/ptsp' => 'Ptsp',
    ];

    private const BLADE_PAGES = ['/lapor/transparansi', '/layanan/kelulusan', '/layanan/ptsp/akun'];

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        config(['public_portal.theme' => 'portal']);
        Storage::fake('local');

        $this->school = School::query()->create([
            'name' => 'SMA Negeri 1 Tirtamaya',
            'npsn' => '30990001',
            'level' => 'SMA',
            'timezone' => 'Asia/Jakarta',
        ]);
    }

    public function test_service_forms_use_the_portal_pages(): void
    {
        foreach (self::VUE_PAGES as $path => $name) {
            $this->get($path)->assertOk()->assertInertia(fn ($page) => $page->component('Public/Services/Portal'.$name)->where('closed', null)->has('tabs')->has('statusLabels'));
        }

        foreach (self::BLADE_PAGES as $path) {
            $html = (string) $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $path);
            $this->get($path, ['X-Inertia' => 'true'])->assertStatus(409);
        }
    }

    public function test_other_themes_keep_their_service_pages(): void
    {
        config(['public_portal.theme' => null]);

        foreach (self::VUE_PAGES as $path => $name) {
            $this->get($path)->assertInertia(fn ($page) => $page->component('Public/Services/'.$name)->missing('closed')->missing('statusLabels'));
        }
        foreach (self::BLADE_PAGES as $path) {
            $this->get($path)->assertOk()->assertInertia();
        }
    }

    public function test_closed_service_replaces_the_form_with_the_schools_message(): void
    {
        $this->school->update(['settings' => ['service_catalog' => ['legalisir' => ['available' => false, 'maintenance_message' => 'Dibuka lagi 5 Januari.']]]]);

        $this->get('/layanan/legalisir')->assertInertia(fn ($page) => $page->where('closed', 'Dibuka lagi 5 Januari.'));
        $this->get('/layanan/mutasi')->assertInertia(fn ($page) => $page->where('closed', null));
        $this->get('/layanan/surat-kuasa')->assertInertia(fn ($page) => $page->where('closed', null));
    }

    public function test_service_closed_from_the_catalog_table_is_refused_by_the_server(): void
    {
        PublicServiceCatalogEntry::query()->create([
            'school_id' => $this->school->id, 'code' => 'siap-lapor', 'available' => false, 'visible' => true,
            'maintenance_message' => 'Dibuka lagi 5 Januari.', 'sort_order' => 1,
        ]);
        $report = ['category' => 'perundungan', 'is_anonymous' => true, 'title' => 'Diejek', 'description' => 'Di kantin.'];

        $this->postJson('/layanan/lapor', $report)->assertStatus(503)->assertJsonPath('message', 'Dibuka lagi 5 Januari.');
        $this->from('/layanan/lapor')->post('/layanan/lapor', $report)->assertRedirect('/layanan/lapor')->assertSessionHasErrors(['service' => 'Dibuka lagi 5 Januari.']);
        $this->assertDatabaseCount('complaint_reports', 0);
    }

    public function test_anonymous_report_leaves_no_trace_of_a_signed_in_reporter(): void
    {
        $role = Role::query()->create(['name' => 'teacher', 'label' => 'Guru', 'is_system' => true]);
        $reporter = User::query()->create(['school_id' => $this->school->id, 'role_id' => $role->id, 'name' => 'Guru Contoh', 'email' => 'guru@contoh.test', 'password' => 'rahasia1234', 'is_active' => true]);
        $report = ['category' => 'perundungan', 'title' => 'Diejek', 'description' => 'Di kantin.', 'evidence_files' => [UploadedFile::fake()->image('bukti.jpg')]];
        AuditEvent::query()->delete();

        $this->actingAs($reporter)->post('/layanan/lapor', [...$report, 'is_anonymous' => true])->assertSessionHasNoErrors();

        $events = AuditEvent::query()->get();
        $this->assertEqualsCanonicalizing(['service_ticket.issued', 'service_document.uploaded', 'homeroom.complaint.submitted'], $events->pluck('event_type')->all());
        foreach (['actor_id', 'ip_address', 'user_agent'] as $column) {
            $this->assertSame([null], $events->pluck($column)->unique()->values()->all(), $column);
        }
        $this->assertSame([$this->school->id], $events->pluck('school_id')->unique()->values()->all());

        $this->post('/layanan/lapor', [...$report, 'is_anonymous' => false, 'reporter_name' => 'Guru Contoh'])->assertSessionHasNoErrors();
        $this->assertSame($reporter->id, AuditEvent::query()->where('event_type', 'homeroom.complaint.submitted')->latest('id')->value('actor_id'));
    }

    public function test_anonymous_report_drops_the_identity_and_can_be_tracked(): void
    {
        $this->post('/layanan/lapor', [
            'category' => 'perundungan', 'is_anonymous' => true, 'title' => 'Adik kelas diejek', 'description' => 'Di kantin.',
            'reporter_name' => 'Nama Pelapor', 'reporter_contact' => '0811',
        ])->assertSessionHasNoErrors();

        $report = ComplaintReport::query()->firstOrFail();
        $this->assertNull($report->reporter_name);
        $this->assertNull($report->reporter_contact);

        $receipt = session('issued_complaint_receipt');
        $this->post('/lacak', ['code' => $receipt['ticket_code'], 'verification_secret' => $receipt['verification_secret']])
            ->assertSee('Sudah masuk dan menunggu diperiksa.')
            ->assertDontSee('Satgas');
    }

    public function test_graduation_result_opens_only_with_the_right_pin(): void
    {
        $this->graduate(now()->subDay());

        $this->followingRedirects()->post('/layanan/kelulusan', ['nisn' => '0026000001', 'pin' => '000'])
            ->assertSee('NISN dan PIN tidak cocok')->assertDontSee('Ahmad Fauzi');
        $this->followingRedirects()->post('/layanan/kelulusan', ['nisn' => '0026000001', 'pin' => '482913'])
            ->assertSee('Ahmad Fauzi')->assertSee('87,50');
    }

    public function test_graduation_result_stays_hidden_before_the_release_time(): void
    {
        $this->graduate(now()->addDays(3));

        $this->get('/layanan/kelulusan')->assertOk()->assertDontSee('Ahmad Fauzi');
        $this->followingRedirects()->post('/layanan/kelulusan', ['nisn' => '0026000001', 'pin' => '482913'])->assertDontSee('87,50');
    }

    public function test_ptsp_pin_survives_the_inertia_visit_to_the_receipt(): void
    {
        [$code, $receiptUrl, $pin] = $this->submitPtsp();

        // Peramban mengikuti pengalihan lewat Inertia dulu, baru memuat dokumennya.
        $this->get($receiptUrl, ['X-Inertia' => 'true'])->assertStatus(409);
        $this->get($receiptUrl)->assertOk()->assertSee($code)->assertSee($pin);
        $this->get($receiptUrl)->assertOk()->assertDontSee($pin);
    }

    public function test_ptsp_revision_reports_a_wrong_pin_and_tracking_unlocks_it(): void
    {
        [$code, $receiptUrl, $pin] = $this->submitPtsp();
        PtspRequest::query()->update(['status' => 'needs_revision', 'revision_note' => 'Foto buram.']);
        ServiceTicket::query()->where('ticket_code', $code)->update(['public_status' => 'needs_revision', 'internal_status' => 'needs_revision']);
        $revisionUrl = "/layanan/ptsp/{$code}/perbaiki";

        $this->flushSession();
        $this->get($receiptUrl)->assertForbidden();

        $this->withSession(["ptsp_receipt_access.{$code}" => true])->get($revisionUrl)
            ->assertInertia(fn ($page) => $page->component('Public/Services/PortalPtspRevision')->where('needsPin', true));
        $this->from($revisionUrl)->post($revisionUrl, ['purpose' => 'Beasiswa', 'verification_secret' => 'salah'])
            ->assertRedirect($revisionUrl)->assertSessionHasErrors(['verification_secret' => 'PIN tidak cocok dengan nomor pengajuan ini.']);
        $this->assertSame('needs_revision', PtspRequest::query()->value('status'));

        $this->flushSession();
        $this->post('/lacak', ['code' => $code, 'verification_secret' => 'salah'])->assertDontSee('Perbaiki pengajuan');
        $this->get($receiptUrl)->assertForbidden();
        $this->post('/lacak', ['code' => $code, 'verification_secret' => $pin])->assertSee('Perbaiki pengajuan');
        $this->get($receiptUrl)->assertOk();
        $this->get($revisionUrl)->assertInertia(fn ($page) => $page->where('needsPin', false));
        $this->post($revisionUrl, ['purpose' => 'Beasiswa daerah'])->assertSessionHasNoErrors();
        $this->assertNotSame('needs_revision', PtspRequest::query()->value('status'));
    }

    public function test_qr_on_a_power_of_attorney_leads_to_a_registered_document(): void
    {
        $qrUrl = null;
        $printedNumber = null;
        $this->app['view']->composer('administration.power-of-attorney', function ($view) use (&$qrUrl, &$printedNumber): void {
            $qrUrl = $view->getData()['verificationToken'];
            $printedNumber = $view->getData()['documentNumber'];
        });
        $issued = app(LegalizationService::class)->generateAuthorizationDocument((int) $this->school->id, 'power_of_attorney', [
            'grantor_name' => 'Alumni Contoh', 'grantor_nik' => '3174000000001234', 'grantor_phone' => '0812',
            'proxy_name' => 'Kakak Contoh', 'proxy_nik' => '3174000000005678', 'proxy_relation' => 'Kakak', 'purpose' => 'Mengambil legalisir',
        ], null);

        $this->assertSame($issued['verification_token'], $qrUrl);
        $this->assertSame($issued['document_number'], $printedNumber);
        $this->get('/verifikasi?code='.$issued['verification_token'])->assertOk()->assertSee('Dokumen ini asli');
        $this->get('/verifikasi?kode='.urlencode($issued['document_number']))->assertSee('Dokumen ini asli');
    }

    public function test_applicant_account_explains_errors_and_does_not_offer_a_code_that_is_never_sent(): void
    {
        $this->app->setLocale('id');
        $this->get('/layanan/ptsp/akun')->assertOk()->assertSee('Buat akun')->assertDontSee('kode pemulihan');

        $this->from('/layanan/ptsp/akun')->post('/layanan/ptsp/akun/daftar', [
            'applicant_type' => 'alumni', 'full_name' => 'Uji', 'phone' => '0812', 'email' => 'uji@contoh.test',
            'password' => 'rahasia1234', 'password_confirmation' => 'lain12345',
        ])->assertSessionHasErrors(['password' => 'Kedua kata sandi tidak sama.']);
    }

    public function test_too_many_requests_is_explained_in_indonesian(): void
    {
        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->post('/layanan/kelulusan', []);
        }

        $this->post('/layanan/kelulusan', [])->assertStatus(429)->assertSee('Tunggu satu menit, lalu coba lagi.')->assertDontSee('Too Many Requests');
    }

    /** @return array{string, string, string} nomor, alamat tanda terima, PIN */
    private function submitPtsp(): array
    {
        $service = PtspService::query()->create([
            'school_id' => $this->school->id, 'code' => 'SKA', 'name' => 'Surat keterangan aktif', 'category' => 'kesiswaan',
            'requirements' => [], 'required_documents' => [], 'delivery_mode' => 'both',
            'requires_verification_secret' => true, 'is_active' => true, 'is_published' => true,
        ]);
        $response = $this->post('/layanan/ptsp/ajukan', [
            'ptsp_service_id' => $service->id, 'applicant_type' => 'guardian', 'applicant_name' => 'Wali Contoh',
            'purpose' => 'Beasiswa', 'agreement_accepted' => true,
        ])->assertSessionHasNoErrors();

        return [(string) ServiceTicket::query()->value('ticket_code'), (string) $response->headers->get('Location'), (string) session('ptsp_issued_secret')];
    }

    private function graduate(mixed $releaseAt): void
    {
        $year = AcademicYear::query()->forceCreate(['school_id' => $this->school->id, 'name' => '2025/2026', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        $student = Student::query()->forceCreate(['school_id' => $this->school->id, 'name' => 'Ahmad Fauzi', 'nis' => '1001', 'nisn' => '0026000001', 'gender' => 'L']);
        $batch = GraduationBatch::query()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'title' => 'Kelulusan 2025/2026', 'skl_prefix' => 'SKL', 'release_at' => $releaseAt, 'is_published' => true]);
        GraduationRecord::query()->forceCreate(['school_id' => $this->school->id, 'batch_id' => $batch->id, 'student_id' => $student->id, 'decision' => 'graduated', 'skl_number' => 'SKL/2026/001', 'average_score' => 87.5, 'access_pin_hash' => Hash::make('482913')]);
    }
}
