<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Admissions\Infrastructure\Models\AdmissionPeriod;
use App\Modules\Core\Application\Services\PortalThemeService;
use App\Modules\Core\Application\Services\SchoolScopeService;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\Models\SchoolNews;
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
        $this->get('/profil-sekolah')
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

    private function news(string $title, string $status, mixed $publishedAt): void
    {
        SchoolNews::query()->forceCreate([
            'school_id' => $this->school->id,
            'title' => $title,
            'slug' => str($title)->slug()->toString(),
            'excerpt' => 'Ringkasan.',
            'body' => 'Isi.',
            'category' => 'berita',
            'status' => $status,
            'published_at' => $publishedAt,
        ]);
    }
}
