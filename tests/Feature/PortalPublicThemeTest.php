<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Academic\Infrastructure\Models\Teacher;
use App\Modules\Admissions\Infrastructure\Models\AdmissionPeriod;
use App\Modules\Core\Application\Services\PortalPageService;
use App\Modules\Core\Application\Services\PortalServicePageService;
use App\Modules\Core\Application\Services\PortalThemeService;
use App\Modules\Core\Application\Services\SchoolScopeService;
use App\Modules\Core\Application\Services\ServiceTicketService;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\Models\SchoolNews;
use App\Modules\Core\Infrastructure\Models\SchoolOrganizationMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalPublicThemeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        config(['public_portal.theme' => 'portal']);

        $this->school = School::query()->create([
            'name' => 'SMA Negeri 1 Tirtamaya',
            'npsn' => '30990001',
            'level' => 'SMA',
            'timezone' => 'Asia/Jakarta',
        ]);
    }

    public function test_empty_school_hides_sections_instead_of_inventing_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('SMA Negeri 1 Tirtamaya')
            ->assertSee('Mau ke mana hari ini?')
            ->assertSee('Ajukan izin siswa')
            ->assertSee('Info pendaftaran')
            ->assertDontSee('id="h-mading"', false)
            ->assertDontSee('id="h-gerbang"', false)
            ->assertDontSee('id="h-kontak"', false)
            ->assertDontSee('Di ruang kepala')
            ->assertDontSee('terakreditasi')
            ->assertDontSee('Agenda pekan ini')
            ->assertDontSee('Belum tersedia');
    }

    public function test_home_shows_school_data_that_exists(): void
    {
        $this->school->update([
            'school_status' => 'Negeri',
            'accreditation' => 'A',
            'address' => 'Jalan Melati 12, Tirtamaya',
            'phone' => '(021) 555-0142',
            'email' => 'tu@sekolah.example',
            'principal_name' => 'Ratna Wulandari, M.Pd.',
            'principal_message' => 'Bila ada yang keliru, kabari kami.',
            'settings' => ['service_hours' => 'Senin–Jumat 07.30–15.00', 'map_url' => 'https://maps.example.test/sekolah'],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Sekolah negeri, terakreditasi A')
            ->assertSee('Jalan Melati 12, Tirtamaya')
            ->assertSee('href="tel:0215550142"', false)
            ->assertSee('Senin–Jumat 07.30–15.00')
            ->assertSee('https://maps.example.test/sekolah')
            ->assertSee('Bila ada yang keliru, kabari kami.')
            ->assertSee('Di ruang kepala sekolah')
            ->assertSee('Ratna Wulandari, M.Pd., kepala sekolah');

        $this->school->update(['level' => 'MA']);

        $this->get('/')->assertSee('Madrasah negeri')->assertSee('Di ruang kepala madrasah')->assertDontSee('kepala sekolah');
    }

    public function test_map_places_lead_to_real_pages(): void
    {
        $this->news('Kabar pertama', 'published', now()->subDay());

        $response = $this->get('/')->assertOk()->assertSee('1 kabar terbaru');

        foreach (['tata-usaha' => '/e-layanan', 'gerbang' => '/ppdb', 'mading' => '/berita', 'lapangan' => '/galeri', 'perpustakaan' => '/perpustakaan', 'ruang-guru' => '/direktori-gtk'] as $key => $path) {
            $this->assertMatchesRegularExpression('~pt-place-'.$key.'"><a href="[^"]*'.$path.'"~', (string) $response->getContent());
            $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
        }
    }

    public function test_open_admissions_become_the_main_action(): void
    {
        $this->admissionPeriod('registration_open', now()->subDay()->toDateString(), '2030-06-19');
        $this->travelTo('2030-06-08 09:00:00');

        $this->get('/')
            ->assertSee('Pendaftaran siswa baru dibuka')
            ->assertSee('Rabu, 19 Juni 2030')
            ->assertSee('Lihat syarat dan daftar')
            ->assertSee('Pendaftaran dibuka');
    }

    public function test_upcoming_and_closed_admissions(): void
    {
        $this->travelTo('2030-06-01 09:00:00');
        $period = $this->admissionPeriod('registration_open', '2030-06-08', '2030-06-19');

        $this->get('/')->assertSee('Pendaftaran siswa baru dibuka mulai Sabtu, 8 Juni 2030')->assertSee('Dibuka 8 Juni');

        $period->update(['status' => 'closed', 'registration_start' => '2030-05-01', 'registration_end' => '2030-05-20']);

        $this->get('/')
            ->assertDontSee('Pendaftaran siswa baru')
            ->assertSee('Pendaftaran sudah ditutup')
            ->assertSee('Cek status pendaftaran');
    }

    public function test_only_published_news_is_listed(): void
    {
        $this->news('Kabar yang terbit', 'published', now()->subDay());
        $this->news('Kabar terjadwal', 'published', now()->addDay());
        $this->news('Kabar draf', 'draft', null);

        $this->get('/')
            ->assertSee('Kabar yang terbit')
            ->assertDontSee('Kabar terjadwal')
            ->assertDontSee('Kabar draf');
    }

    public function test_closed_service_is_marked(): void
    {
        $this->school->update(['settings' => ['service_catalog' => ['legalisir' => ['available' => false]]]]);

        $this->get('/')->assertSee('Sedang ditutup untuk pengajuan baru');
    }

    public function test_inertia_public_pages_use_the_portal_shell(): void
    {
        $this->get('/pusat-unduh')
            ->assertOk()
            ->assertSee('data-portal-shell="portal"', false)
            ->assertSee('data-pt-header', false)
            ->assertSee('data-pt-footer', false)
            ->assertDontSee('data-madrasah-navigation', false);

        $this->get('/login')->assertOk()->assertDontSee('data-pt-header', false);
    }

    public function test_inertia_visit_to_home_reloads_the_document(): void
    {
        $this->get('/', ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', route('public.home'));
    }

    public function test_explicit_theme_wins_over_the_local_npsn_rule(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');
        $this->school->update(['npsn' => '20109988']);
        $scope = app(SchoolScopeService::class);

        $this->assertSame('portal', $scope->primaryPublicTheme());

        config(['public_portal.theme' => null]);
        $this->assertSame('madrasah', $scope->primaryPublicTheme());
    }

    public function test_light_school_colour_is_darkened_until_text_is_readable(): void
    {
        $this->assertSame('#3157a4', PortalThemeService::readablePrimary('#3157a4'));

        $adjusted = PortalThemeService::readablePrimary('#fbc128');
        $this->assertNotSame('#fbc128', $adjusted);
        $this->assertGreaterThanOrEqual(4.5, PortalThemeService::contrastWithWhite($adjusted));
    }

    public function test_empty_school_pages_do_not_invent_content(): void
    {
        $this->get('/profil-sekolah')
            ->assertOk()
            ->assertSee('Sekolah belum menulis profilnya.')
            ->assertSee('30990001')
            ->assertDontSee('id="h-visi"', false)
            ->assertDontSee('id="h-misi"', false)
            ->assertDontSee('id="h-sambutan"', false);
        $this->get('/struktur-organisasi')->assertOk()->assertSee('Struktur organisasi belum diterbitkan.');
        $this->get('/direktori-gtk')->assertOk()->assertSee('Daftar guru dan staf belum diterbitkan.');
        $this->get('/berita')->assertOk()->assertSee('Belum ada kabar yang diterbitkan.');
        $this->get('/galeri')->assertOk()->assertSee('Belum ada foto yang diterbitkan.')->assertDontSee('id="video"', false);
        $this->get('/galeri/video')->assertRedirect(route('core.gallery.public.index').'#video');
    }

    public function test_profile_shows_vision_and_numbered_mission(): void
    {
        $this->school->update([
            'about' => "Paragraf satu.\n\nParagraf dua.",
            'vision' => 'Belajar dengan gembira.',
            'mission' => "1. Membaca setiap pagi\n- Merawat kebun <b>sekolah</b>\n",
        ]);

        $this->get('/profil-sekolah')
            ->assertSee('<p>Paragraf satu.</p>', false)
            ->assertSee('<p>Paragraf dua.</p>', false)
            ->assertSee('Belajar dengan gembira.')
            ->assertSee('<li>Membaca setiap pagi</li>', false)
            ->assertSee('<li>Merawat kebun &lt;b&gt;sekolah&lt;/b&gt;</li>', false);
    }

    public function test_organization_groups_reports_under_their_superior(): void
    {
        $member = fn (string $name, ?int $parent, bool $published = true): int => (int) SchoolOrganizationMember::query()->forceCreate([
            'school_id' => $this->school->id, 'name' => $name, 'position' => 'Jabatan '.$name,
            'department' => $parent === null ? null : 'Kurikulum', 'parent_id' => $parent, 'sort_order' => 0, 'is_published' => $published,
        ])->id;
        $head = $member('Ratna', null);
        $deputy = $member('Bagas', $head);
        $member('Citra', $deputy);
        $hidden = $member('Tersembunyi', $head, false);
        $member('Dimas', $hidden);

        $this->get('/struktur-organisasi')
            ->assertOk()
            ->assertSeeInOrder(['<h2>Ratna</h2>', '<h3>Kurikulum</h3>', '<b>Bagas</b>', 'pt-org-sub', '<b>Citra</b>', '<h2>Dimas</h2>'], false)
            ->assertDontSee('Tersembunyi');
    }

    public function test_teacher_directory_is_searchable_and_hides_the_placeholder_subject(): void
    {
        foreach (['Agus Setiawan', 'Dewi Lestari'] as $name) {
            Teacher::query()->forceCreate(['school_id' => $this->school->id, 'name' => $name, 'is_active' => true]);
        }

        $this->get('/direktori-gtk')->assertSee('2 orang')->assertSee('Agus Setiawan')->assertDontSee('Guru Mata Pelajaran');
        $this->get('/direktori-gtk?q=dewi')->assertSee('1 dari 2 orang')->assertSee('Dewi Lestari')->assertDontSee('Agus Setiawan');
        $this->get('/direktori-gtk?q=%3Cb%3E')->assertSee('Tidak ada yang cocok dengan “&lt;b&gt;”', false);
    }

    public function test_news_list_and_article_leave_alumni_openings_to_the_alumni_page(): void
    {
        $this->news('Kabar pertama', 'published', now()->subDays(2));
        $this->news('Kabar kedua', 'published', now()->subDay());
        $this->news('Lowongan staf', 'published', now()->subHour(), 'karir-alumni');
        $this->news('Kabar draf', 'draft', null);

        $this->get('/berita')->assertOk()->assertSeeInOrder(['Kabar kedua', 'Kabar pertama'])->assertDontSee('Lowongan staf')->assertDontSee('Kabar draf');
        $this->get('/berita/kabar-pertama')->assertOk()->assertSee('Isi.')->assertSee('Kabar lain')->assertSee('Kabar kedua')->assertDontSee('Lowongan staf');
        $this->get('/berita/lowongan-staf')->assertOk();
        $this->get('/berita/kabar-draf')->assertNotFound();
    }

    public function test_news_is_paginated(): void
    {
        foreach (range(1, PortalPageService::NEWS_PER_PAGE + 1) as $number) {
            $this->news('Kabar nomor '.$number.'.', 'published', now()->subDays($number));
        }

        $this->get('/berita')->assertSee('Halaman 1 dari 2')->assertSee('Lebih lama')->assertDontSee('Kabar nomor 21.');
        $this->get('/berita?page=2')->assertSee('Kabar nomor 21.')->assertSee('Lebih baru');
    }

    public function test_inertia_visits_to_portal_pages_reload_the_document(): void
    {
        foreach (['/profil-sekolah', '/struktur-organisasi', '/direktori-gtk', '/berita', '/galeri'] as $path) {
            $this->get($path, ['X-Inertia' => 'true'])->assertStatus(409)->assertHeader('X-Inertia-Location', url($path));
        }
    }

    public function test_other_themes_keep_their_vue_pages(): void
    {
        config(['public_portal.theme' => null]);

        $this->get('/profil-sekolah')->assertInertia(fn ($page) => $page->component('Public/School/Profile'));
        $this->get('/struktur-organisasi')->assertInertia(fn ($page) => $page->component('Public/Organization/Index'));
        $this->get('/berita')->assertInertia(fn ($page) => $page->component('Public/News/Index'));
    }

    private function admissionPeriod(string $status, string $start, string $end): AdmissionPeriod
    {
        return AdmissionPeriod::query()->forceCreate([
            'school_id' => $this->school->id,
            'name' => 'SPMB 2030/2031',
            'academic_year' => '2030/2031',
            'status' => $status,
            'registration_start' => $start,
            'registration_end' => $end,
        ]);
    }

    private function news(string $title, string $status, mixed $publishedAt, string $category = 'berita'): void
    {
        SchoolNews::query()->forceCreate([
            'school_id' => $this->school->id,
            'title' => $title,
            'slug' => str($title)->slug()->toString(),
            'excerpt' => 'Ringkasan.',
            'body' => 'Isi.',
            'category' => $category,
            'status' => $status,
            'published_at' => $publishedAt,
        ]);
    }

    public function test_service_pages_render_for_a_school_without_data(): void
    {
        foreach (['/e-layanan' => 'Ajukan izin siswa', '/lacak' => 'Nomor pengajuan', '/verifikasi' => 'Periksa dokumen', '/kontak' => 'belum diterbitkan'] as $path => $text) {
            $html = (string) $this->get($path)->assertOk()->assertSee($text)->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $path);
            $this->get($path, ['X-Inertia' => 'true'])->assertStatus(409);
        }
    }

    public function test_service_list_is_searchable_and_marks_closed_services(): void
    {
        $this->school->update(['settings' => ['service_catalog' => ['legalisir' => ['available' => false, 'maintenance_message' => 'Dibuka lagi bulan depan.']]]]);

        $this->get('/e-layanan?q=ijazah')->assertOk()
            ->assertSee('Dibuka lagi bulan depan.')
            ->assertSee('Periksa keaslian dokumen')
            ->assertDontSee('Isi buku tamu');
        $this->get('/e-layanan?q=zzz')->assertSee('Tidak ada layanan yang cocok');
    }

    public function test_service_catalogue_matches_the_other_themes(): void
    {
        preg_match_all("/ id: '([a-z-]+)'.*?href: '([^']+)'/s", (string) file_get_contents(resource_path('js/composables/usePublicServicesCatalog.ts')), $matches);
        $expected = array_combine($matches[1], $matches[2]);
        unset($expected['lacak']); // Punya tab sendiri di tema portal.
        $groups = (new \ReflectionClassConstant(PortalServicePageService::class, 'CATALOG'))->getValue();
        $actual = array_map(static fn (array $service): string => $service[2], array_merge(...array_values($groups)));
        ksort($expected);
        ksort($actual);

        $this->assertSame($expected, $actual);
    }

    public function test_tracking_needs_the_ticket_pin(): void
    {
        $code = app(ServiceTicketService::class)->issueTicket((int) $this->school->id, [
            'service_type' => 'ptsp',
            'verification_secret' => '482913',
            'applicant_snapshot' => ['service_name' => 'Surat keterangan aktif', 'applicant_name' => 'Rahasia Pemohon'],
        ])->ticket_code;

        $this->post('/lacak', ['code' => 'TIDAK-ADA'])->assertOk()->assertSee('tidak ditemukan');
        $this->post('/lacak', ['code' => $code])->assertSee('Isi juga PIN')->assertDontSee('Surat keterangan aktif');
        $this->post('/lacak', ['code' => $code, 'verification_secret' => 'salah'])->assertSee('PIN tidak cocok')->assertDontSee('Surat keterangan aktif');
        $this->post('/lacak', ['code' => $code, 'verification_secret' => '482913'])
            ->assertSee('Surat keterangan aktif')->assertSee('Perjalanan berkas')->assertSee('Diterima')->assertSee('Lihat tanda terima')
            ->assertDontSee('Rahasia Pemohon');
        $this->from('/lacak')->post('/lacak', [])->assertRedirect('/lacak')->assertSessionHasErrors('code');
    }

    public function test_verification_explains_the_result(): void
    {
        $this->post('/verifikasi', ['mode' => 'document', 'code' => 'ABC'])->assertOk()->assertSee('Dokumen tidak ditemukan');
        $this->get('/verifikasi?kode=ABC')->assertSee('Dokumen tidak ditemukan');
        $this->post('/verifikasi', ['mode' => 'student', 'nisn' => '1', 'name' => 'Budi'])->assertSee('Data siswa tidak ditemukan');

        $page = app(PortalServicePageService::class)->verification('X', ['found' => true, 'status' => 'revoked', 'document' => [
            'document_kind_label' => 'Legalisir', 'document_number' => '12', 'revoked_at' => '2026-05-02', 'revocation_reason' => 'Salah nama',
        ]], null);
        $this->assertFalse($page['documentResult']['ok']);
        $this->assertSame('2 Mei 2026', $page['documentResult']['rows']['Dicabut']);
        $this->assertSame('Salah nama', $page['documentResult']['rows']['Alasan']);
    }

    public function test_contact_lists_only_known_channels(): void
    {
        $this->school->update(['phone' => '021-555 0199', 'settings' => ['service_hours' => 'Senin sampai Jumat']]);

        $this->get('/kontak')->assertOk()->assertSee('tel:0215550199', false)->assertSee('Senin sampai Jumat')
            ->assertDontSee('<dt>WhatsApp</dt>', false)->assertDontSee('<dt>Alamat</dt>', false);
    }

    public function test_permit_form_uses_the_portal_page_only_in_this_theme(): void
    {
        $this->get('/layanan/izin-siswa')->assertOk()->assertSee('pt-body pt-inner', false)
            ->assertInertia(fn ($page) => $page->component('Public/Services/PortalStudentPermit')->where('tabs.Izin siswa.current', true));

        config(['public_portal.theme' => null]);
        $this->get('/layanan/izin-siswa')->assertInertia(fn ($page) => $page->component('Public/Services/StudentPermit'));
        foreach (['/e-layanan' => 'Services/Index', '/lacak' => 'Tracking/Index', '/verifikasi' => 'Verification/Index', '/kontak' => 'School/Contact'] as $path => $component) {
            $this->get($path)->assertInertia(fn ($page) => $page->component('Public/'.$component));
        }
    }
}
