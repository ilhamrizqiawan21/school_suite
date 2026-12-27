<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Admissions\Infrastructure\Models\AdmissionApplicant;
use App\Modules\Admissions\Infrastructure\Models\AdmissionDocumentRequirement;
use App\Modules\Admissions\Infrastructure\Models\AdmissionPeriod;
use App\Modules\Admissions\Infrastructure\Models\AdmissionSelectionResult;
use App\Modules\Admissions\Infrastructure\Models\AdmissionTrack;
use App\Modules\Core\Infrastructure\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Halaman SPMB pada tema `portal`. */
class PortalAdmissionPagesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AdmissionPeriod $period;

    private AdmissionTrack $track;

    private AdmissionDocumentRequirement $requirement;

    protected function setUp(): void
    {
        parent::setUp();

        config(['public_portal.theme' => 'portal']);
        Storage::fake('local');
        $this->travelTo('2026-12-27 10:00:00');

        $this->school = School::query()->create(['name' => 'SMA Negeri 1 Tirtamaya', 'npsn' => '30990001', 'level' => 'SMA', 'timezone' => 'Asia/Jakarta']);
        $this->period = AdmissionPeriod::query()->create([
            'school_id' => $this->school->id, 'name' => 'SPMB 2027/2028', 'academic_year' => '2027/2028', 'status' => 'registration_open',
            'registration_start' => '2026-12-20', 'registration_end' => '2027-01-05', 'announcement_at' => '2027-01-13',
            're_registration_start' => '2027-01-14', 're_registration_end' => '2027-01-28',
        ]);
        $this->track = AdmissionTrack::query()->create(['period_id' => $this->period->id, 'code' => 'DOM', 'name' => 'Jalur domisili', 'quota' => 20, 'is_active' => true]);
        $this->requirement = AdmissionDocumentRequirement::query()->create(['track_id' => $this->track->id, 'code' => 'KK', 'label' => 'Kartu keluarga', 'is_required' => true, 'sort_order' => 1]);
    }

    public function test_overview_shows_the_schools_own_schedule_tracks_and_requirements(): void
    {
        $this->get('/ppdb')->assertOk()
            ->assertSeeInOrder(['Pendaftaran dibuka', 'Terakhir 5 Januari 2027.', 'Isi formulir', 'Jalur domisili', '20', 'Kartu keluarga'])
            ->assertSee('14 sampai 28 Januari 2027')
            ->assertSee('Tanggal belum ditetapkan');

        $this->travelTo('2027-01-06 10:00:00');
        $this->get('/ppdb')->assertSee('Pendaftaran sudah ditutup')->assertDontSee('class="pt-button" href="'.route('public.admissions.form'), false);
        $this->get('/ppdb/daftar')->assertInertia(fn ($page) => $page->component('Public/Admissions/PortalAdmissionForm')->where('tracks', []));
    }

    public function test_overview_without_a_period_and_with_a_closed_service(): void
    {
        $this->school->update(['settings' => ['service_catalog' => ['ppdb' => ['available' => false, 'maintenance_message' => 'Daftar langsung di sekolah.']]]]);
        $this->get('/ppdb')->assertSee('Daftar langsung di sekolah.')->assertDontSee('class="pt-button" href="'.route('public.admissions.form'), false);
        $this->get('/ppdb/daftar')->assertInertia(fn ($page) => $page->where('closed', 'Daftar langsung di sekolah.'));

        $this->period->update(['status' => 'draft']);
        $this->get('/ppdb')->assertOk()->assertSee('Belum ada jadwal pendaftaran');
    }

    public function test_other_themes_keep_the_single_admission_page(): void
    {
        config(['public_portal.theme' => null]);

        $this->get('/ppdb')->assertInertia(fn ($page) => $page->component('Public/Admissions/Index'));
        $this->get('/ppdb/daftar')->assertRedirect('/ppdb');
        $this->get('/ppdb/status')->assertRedirect('/ppdb');
    }

    public function test_candidate_registers_and_opens_the_status_again_with_the_pin(): void
    {
        [$applicant, $pin] = $this->register();
        $this->get('/ppdb/daftar')->assertInertia(fn ($page) => $page->where('issuedReceipt.registration_no', $applicant->registration_no));
        // Status dibaca dari basis data, jadi memuat ulang halaman tidak menghilangkannya.
        foreach ([1, 2] as $visit) {
            $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->has('applications', 1)->where('applications.0.status', 'registered'));
        }

        $this->post('/ppdb/status/selesai')->assertRedirect('/ppdb/status');
        $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->has('applications', 0));
        $this->get("/ppdb/bukti/{$applicant->id}/pdf")->assertForbidden();

        $this->from('/ppdb/status')->post('/ppdb/cek-hasil', ['registration_no' => $applicant->registration_no, 'pin' => '000000'])
            ->assertRedirect('/ppdb/status')->assertSessionHasErrors('pin');
        $this->post('/ppdb/cek-hasil', ['registration_no' => $applicant->registration_no, 'pin' => $pin])->assertRedirect('/ppdb/status')->assertSessionHasNoErrors();
        $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->has('applications', 1));
    }

    public function test_candidate_fixes_the_documents_the_committee_returned(): void
    {
        [$applicant] = $this->register();
        $applicant->update(['status' => 'needs_revision', 'revision_notes' => 'Foto kartu keluarga buram.']);
        $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->where('applications.0.revision_notes', 'Foto kartu keluarga buram.')->where('applications.0.details.parent_name', 'Hendra'));

        $this->from('/ppdb/status')->post("/ppdb/perbaiki/{$applicant->id}", ['name' => 'Nadia Putri', 'documents' => [$this->requirement->id => $this->pdf('kk-jelas.pdf')]])
            ->assertRedirect('/ppdb/status')->assertSessionHasNoErrors();
        $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->where('applications.0.status', 'registered')->where('applications.0.documents.0.original_name', 'kk-jelas.pdf'));
    }

    public function test_selection_result_stays_hidden_until_announced_and_remains_after_the_period_ends(): void
    {
        [$applicant] = $this->register();
        AdmissionSelectionResult::query()->create(['applicant_id' => $applicant->id, 'total_score' => 90, 'rank' => 3, 'decision' => 'accepted']);
        $applicant->update(['status' => 'accepted']);
        $this->period->update(['status' => 'announcement']);

        $this->get('/ppdb')->assertSee('Menunggu pengumuman')->assertSee('Hasil diumumkan 13 Januari 2027.');
        $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->where('applications.0.status', 'selection_review')->where('applications.0.selection_rank', null)->where('applications.0.selection_decision', null));

        $this->travelTo('2027-01-15 10:00:00');
        $this->period->update(['status' => 're_registration']);
        $this->get('/ppdb')->assertSee('Daftar ulang dibuka');
        $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->where('applications.0.status', 'accepted')->where('applications.0.can_re_register', true));
        $this->post("/ppdb/daftar-ulang/{$applicant->id}", ['notes' => ''])->assertSessionHasNoErrors();
        $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->where('applications.0.re_registration_submitted', true));

        $this->period->update(['status' => 'completed']);
        $this->get('/ppdb/status')->assertInertia(fn ($page) => $page->where('applications.0.status', 'accepted'));
    }

    /** @return array{AdmissionApplicant, string} */
    private function register(): array
    {
        $this->post('/ppdb/daftar', [
            'period_id' => $this->period->id, 'track_id' => $this->track->id, 'name' => 'Nadia Putri', 'gender' => 'P',
            'birth_date' => '2011-05-12', 'parent_name' => 'Hendra', 'parent_phone' => '0812', 'documents' => [$this->requirement->id => $this->pdf('kk.pdf')],
        ])->assertRedirect('/ppdb/daftar')->assertSessionHasNoErrors();

        return [AdmissionApplicant::query()->firstOrFail(), (string) session('issued_ppdb_receipt.verification_secret')];
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 32, 'application/pdf');
    }
}
