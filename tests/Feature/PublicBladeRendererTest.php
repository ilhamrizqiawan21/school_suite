<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Application\Services\PublicContentService;
use App\Modules\Core\Domain\PublicSectionType;
use App\Modules\Core\Infrastructure\Models\PublicContentRevision;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\PublicSectionItem;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Interface\Http\Requests\Rules\SafePublicUrl;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicBladeRendererTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private PublicContentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        config(['public_portal.theme' => 'madrasah']);
        config(['public_content.source' => 'tables']);

        $this->school = School::query()->create([
            'name' => 'Madrasah Uji Terpadu',
            'npsn' => '55667788',
            'level' => 'MA',
            'address' => 'Jl. Pendidikan No. 1',
        ]);

        $adminRole = Role::query()->create(['name' => 'admin', 'label' => 'Administrator', 'is_system' => true]);
        $this->admin = User::query()->create([
            'school_id' => $this->school->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin Uji',
            'email' => 'admin-p4@example.test',
            'password' => 'Password123',
            'is_active' => true,
        ]);

        $this->service = app(PublicContentService::class);
    }

    public function test_golden_public_pages_render_from_published_tables(): void
    {
        Artisan::call('public-content:migrate-settings', ['--school' => $this->school->id]);

        // Lengkapi field wajib section sebelum publish agar validasi publish lulus.
        PublicSection::query()->where('school_id', $this->school->id)
            ->whereNull('title')
            ->update(['title' => 'Judul Bagian']);
        PublicSection::query()->where('school_id', $this->school->id)
            ->where('type', PublicSectionType::NOTICE->value)
            ->whereNull('body')
            ->update(['body' => 'Pengumuman resmi sekolah.']);

        $this->service->publish($this->school, $this->admin, 0, 'Publikasi perdana P4');

        $pages = [
            '/',
            '/profil-sekolah',
            '/direktori-gtk',
            '/berita',
            '/galeri',
            '/galeri/video',
            '/prestasi',
        ];

        foreach ($pages as $path) {
            $response = $this->get($path);
            $response->assertOk();
            $response->assertSee('Madrasah Uji Terpadu');
        }
    }

    public function test_public_assets_and_navigation_keep_the_installation_subpath(): void
    {
        config(['app.url' => 'https://school.example.test/school_suite']);
        URL::forceRootUrl('https://school.example.test/school_suite');

        $response = $this->get('https://school.example.test/');
        $response->assertOk();
        $response->assertDontSee('src="/madrasah-theme/', false);
        $response->assertDontSee('href="/madrasah-theme/', false);
        $response->assertDontSee('data-image="/madrasah-theme/', false);
        $response->assertSee('/school_suite/madrasah-theme/images/logo-kemenag.png', false);
        $response->assertSee('href="/school_suite/login"', false);

        $library = $this->get('https://school.example.test/perpustakaan');
        $library->assertOk();
        $library->assertDontSee('href="/madrasah-theme/', false);
        $library->assertDontSee("$.getJSON('/perpustakaan/", false);
        $library->assertSee('/school_suite/perpustakaan/aksi?pg=detail_buku', false);
    }

    public function test_hidden_section_and_out_of_range_scheduled_items_are_not_rendered(): void
    {
        $hero = PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'hero',
            'type' => PublicSectionType::HERO->value,
            'title' => 'Hero Utama Terbit',
            'visible' => true,
            'sort_order' => 1,
        ]);

        PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'programs',
            'type' => PublicSectionType::CARDS->value,
            'title' => 'Section Tersembunyi Rahasia',
            'visible' => false,
            'sort_order' => 2,
        ]);

        PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'notice',
            'type' => PublicSectionType::NOTICE->value,
            'title' => 'Pengumuman Berjalan',
            'body' => 'Isi pengumuman aktif.',
            'visible' => true,
            'visible_from' => CarbonImmutable::now()->subDay(),
            'visible_until' => CarbonImmutable::now()->addDay(),
            'sort_order' => 3,
        ]);

        $facilities = PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'facilities',
            'type' => PublicSectionType::CARDS->value,
            'title' => 'Sarana & Prasarana',
            'visible' => true,
            'sort_order' => 4,
        ]);

        PublicSectionItem::query()->create([
            'section_id' => $facilities->id,
            'title' => 'Fasilitas Aktif Sekarang',
            'visible' => true,
            'visible_from' => CarbonImmutable::now()->subDay(),
            'visible_until' => CarbonImmutable::now()->addDay(),
            'sort_order' => 1,
        ]);

        PublicSectionItem::query()->create([
            'section_id' => $facilities->id,
            'title' => 'Fasilitas Kadaluarsa Kemarin',
            'visible' => true,
            'visible_from' => CarbonImmutable::now()->subDays(5),
            'visible_until' => CarbonImmutable::now()->subDay(),
            'sort_order' => 2,
        ]);

        PublicSectionItem::query()->create([
            'section_id' => $facilities->id,
            'title' => 'Fasilitas Masa Depan',
            'visible' => true,
            'visible_from' => CarbonImmutable::now()->addDay(),
            'visible_until' => CarbonImmutable::now()->addDays(5),
            'sort_order' => 3,
        ]);

        $this->service->publish($this->school, $this->admin, 0, 'Uji jadwal & visibilitas');

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee($hero->title);
        $response->assertDontSee('Section Tersembunyi Rahasia');
        $response->assertSee('Isi pengumuman aktif.');
        $response->assertSee('Fasilitas Aktif Sekarang');
        $response->assertDontSee('Fasilitas Kadaluarsa Kemarin');
        $response->assertDontSee('Fasilitas Masa Depan');
    }

    public function test_empty_collections_render_neutral_empty_state_without_dummy_cards(): void
    {
        PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'news',
            'type' => PublicSectionType::COLLECTION->value,
            'title' => 'Warta Madrasah',
            'options' => ['empty_message' => 'Belum ada warta diterbitkan.'],
            'visible' => true,
            'sort_order' => 1,
        ]);

        $this->service->publish($this->school, $this->admin, 0, 'Uji empty state');

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Belum ada warta diterbitkan.');
        $response->assertDontSee('Kompetisi Akademik & Bahasa Tingkat Nasional');
    }

    public function test_draft_preview_reads_tables_while_live_public_does_not_change_before_publish(): void
    {
        $hero = PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'hero',
            'type' => PublicSectionType::HERO->value,
            'title' => 'Judul Terbit Awal',
            'visible' => true,
            'sort_order' => 1,
        ]);

        $this->service->publish($this->school, $this->admin, 0, 'Revisi 1');

        $hero->update(['title' => 'Judul Draft Baru Belum Terbit']);

        // Publik tetap melihat judul terbit awal
        $liveResponse = $this->get('/');
        $liveResponse->assertOk();
        $liveResponse->assertSee('Judul Terbit Awal');
        $liveResponse->assertDontSee('Judul Draft Baru Belum Terbit');

        // Pengelola dengan preview_draft=1 melihat judul draft dari tabel
        $previewResponse = $this->actingAs($this->admin)->get('/?preview_draft=1');
        $previewResponse->assertOk();
        $previewResponse->assertSee('Judul Draft Baru Belum Terbit');
    }

    public function test_settings_feature_flag_falls_back_to_legacy_json_settings(): void
    {
        PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'hero',
            'type' => PublicSectionType::HERO->value,
            'title' => 'Judul Dari Tabel',
            'visible' => true,
            'sort_order' => 1,
        ]);
        $this->service->publish($this->school, $this->admin, 0, 'Terbit tabel');

        $this->actingAs($this->admin)->post('/pengaturan/sekolah', [
            'name' => $this->school->name,
            'npsn' => $this->school->npsn,
            'level' => 'MA',
            'public_content_mode' => 'publish',
            'public_content_blocks' => [
                'home.hero' => [
                    'headline_prefix' => 'Judul Dari Settings JSON',
                ],
            ],
            'public_content_expected_revision' => $this->school->fresh()->publicContentRegistry()['revision'],
        ])->assertRedirect();

        config(['public_content.source' => 'settings']);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Judul Dari Settings JSON');
        $response->assertDontSee('Judul Dari Tabel');
    }

    public function test_unsafe_href_in_published_snapshot_is_sanitized_in_blade_output(): void
    {
        PublicContentRevision::query()->create([
            'school_id' => $this->school->id,
            'revision_no' => 1,
            'status' => 'published',
            'snapshot' => [
                [
                    'page' => 'home',
                    'key' => 'hero',
                    'type' => PublicSectionType::HERO->value,
                    'title' => 'Hero XSS Check',
                    'cta_label' => 'Klik Aman',
                    'cta_url' => 'javascript:alert(1)',
                    'visible' => true,
                    'sort_order' => 1,
                    'items' => [],
                ],
            ],
            'published_by' => $this->admin->id,
            'published_at' => now(),
        ]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Klik Aman');
        $response->assertDontSee('javascript:alert(1)', false);
    }

    public function test_seo_section_overrides_page_title_and_spmb_badge_renders(): void
    {
        PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'seo',
            'type' => PublicSectionType::SEO->value,
            'title' => 'Judul SEO Kustom Beranda',
            'subtitle' => 'Deskripsi SEO kustom untuk halaman beranda.',
            'visible' => true,
            'sort_order' => 1,
        ]);

        PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'home',
            'key' => 'ppdb',
            'type' => PublicSectionType::HERO->value,
            'eyebrow' => 'SPMB 2026',
            'title' => 'Penerimaan Siswa Baru',
            'visible' => true,
            'sort_order' => 2,
        ]);

        $this->service->publish($this->school, $this->admin, 0, 'SEO & SPMB');

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Judul SEO Kustom Beranda');
        $response->assertSee('SPMB 2026');
    }

    public function test_safe_public_url_rejects_backslash_open_redirect(): void
    {
        $this->assertFalse(SafePublicUrl::isSafe('/\\evil.com'));
        $this->assertFalse(SafePublicUrl::isSafe('//evil.com'));
        $this->assertSame('#', SafePublicUrl::sanitize('/\\evil.com'));
        $this->assertSame('/profil-sekolah', SafePublicUrl::sanitize('/profil-sekolah'));
    }

    public function test_shell_and_perpustakaan_sections_from_tables_render_on_public_pages(): void
    {
        PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'shell',
            'key' => 'navigation',
            'type' => PublicSectionType::CONFIG->value,
            'title' => 'Navigasi Utama',
            'subtitle' => 'Subjudul Navigasi Kustom P4',
            'visible' => true,
            'sort_order' => 1,
        ]);

        $footer = PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'shell',
            'key' => 'footer',
            'type' => PublicSectionType::CONFIG->value,
            'title' => 'Tautan Kustom Footer',
            'body' => 'Tagline Footer Baru Dari Tabel',
            'visible' => true,
            'sort_order' => 2,
        ]);

        PublicSectionItem::query()->create([
            'section_id' => $footer->id,
            'title' => 'Item Tautan Footer P4',
            'link_url' => '/profil-sekolah',
            'visible' => true,
            'sort_order' => 1,
        ]);

        PublicSection::query()->create([
            'school_id' => $this->school->id,
            'page' => 'perpustakaan',
            'key' => 'hero',
            'type' => PublicSectionType::HERO->value,
            'eyebrow' => 'Eyebrow Perpustakaan P4',
            'title' => 'Judul Perpustakaan Dari Tabel',
            'subtitle' => 'Subjudul Perpustakaan Dari Tabel.',
            'visible' => true,
            'sort_order' => 1,
        ]);

        $this->service->publish($this->school, $this->admin, 0, 'Shell & Perpustakaan P4');

        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeResponse->assertSee('Subjudul Navigasi Kustom P4');
        $homeResponse->assertSee('Tautan Kustom Footer');
        $homeResponse->assertSee('Tagline Footer Baru Dari Tabel');
        $homeResponse->assertSee('Item Tautan Footer P4');

        $libraryResponse = $this->get('/perpustakaan');
        $libraryResponse->assertOk();
        $libraryResponse->assertSee('Eyebrow Perpustakaan P4');
        $libraryResponse->assertSee('Judul Perpustakaan Dari Tabel');
        $libraryResponse->assertSee('Subjudul Perpustakaan Dari Tabel.');
    }
}
