<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Application\Services\PublicContentService;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\PublicSectionItem;
use App\Modules\Core\Infrastructure\Models\PublicServiceCatalogEntry;
use App\Modules\Core\Infrastructure\Models\PublicVideo;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Core\Infrastructure\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicContentAdminTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private User $operator;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::query()->create(['name' => 'SMA Nusantara', 'npsn' => '11223344', 'level' => 'MA']);
        $adminRole = Role::query()->create(['name' => 'admin', 'label' => 'Administrator', 'is_system' => true]);
        $operatorRole = Role::query()->create(['name' => 'operator', 'label' => 'Operator', 'is_system' => true]);
        $teacherRole = Role::query()->create(['name' => 'teacher', 'label' => 'Guru', 'is_system' => true]);

        $this->admin = User::query()->create([
            'school_id' => $this->school->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin Sekolah',
            'email' => 'admin-p3@example.test',
            'password' => 'Password123',
            'is_active' => true,
        ]);

        $this->operator = User::query()->create([
            'school_id' => $this->school->id,
            'role_id' => $operatorRole->id,
            'name' => 'Operator Sekolah',
            'email' => 'operator-p3@example.test',
            'password' => 'Password123',
            'is_active' => true,
        ]);

        $this->teacher = User::query()->create([
            'school_id' => $this->school->id,
            'role_id' => $teacherRole->id,
            'name' => 'Guru',
            'email' => 'guru-p3@example.test',
            'password' => 'Password123',
            'is_active' => true,
        ]);
    }

    private function service(): PublicContentService
    {
        return app(PublicContentService::class);
    }

    public function test_pages_index_and_page_editor_render_for_admin_and_operator_and_forbid_teacher(): void
    {
        $this->actingAs($this->admin)->get('/situs-publik/halaman')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Core/PublicContent/PagesIndex')
                ->where('draftStatus.can_publish', true)
                ->has('pages'));

        $this->actingAs($this->operator)->get('/situs-publik/halaman/home')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Core/PublicContent/PageEditor')
                ->where('draftStatus.can_publish', false)
                ->where('pageMeta.slug', 'home'));

        $this->actingAs($this->teacher)->get('/situs-publik/halaman')->assertForbidden();
    }

    public function test_section_and_item_crud_reorder_visibility_and_image_upload_work_in_draft_only(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
            'key' => 'hero',
            'type' => 'hero',
            'title' => 'Hero Draft',
            'subtitle' => 'Subjudul hero',
            'media_alt' => 'Foto sekolah',
            'media' => UploadedFile::fake()->image('hero.jpg', 800, 400),
        ])->assertRedirect();

        $hero = PublicSection::query()->where(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'hero'])->firstOrFail();
        $this->assertNotNull($hero->media_path);
        Storage::disk('public')->assertExists($hero->media_path);

        // Draft belum memengaruhi publik
        $this->assertSame([], $this->service()->sectionsFor($this->school, 'home'));

        // Validasi mime & ukuran gambar
        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
            'key' => 'bad_media',
            'type' => 'text',
            'title' => 'Teks',
            'media' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('media');

        // Tambah section cards + item + reorder + toggle visible
        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
            'key' => 'facilities',
            'type' => 'cards',
            'title' => 'Fasilitas',
        ])->assertRedirect();

        $cards = PublicSection::query()->where(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'facilities'])->firstOrFail();

        $this->actingAs($this->operator)->post("/situs-publik/halaman/home/sections/{$cards->id}/items", [
            'title' => 'Lab IPA',
            'image' => UploadedFile::fake()->image('lab.png', 400, 300),
            'image_alt' => 'Laboratorium IPA',
        ])->assertRedirect();

        $this->actingAs($this->operator)->post("/situs-publik/halaman/home/sections/{$cards->id}/items", [
            'title' => 'Perpustakaan',
        ])->assertRedirect();

        $items = PublicSectionItem::query()->where('section_id', $cards->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $items);

        $this->actingAs($this->operator)->post("/situs-publik/halaman/home/sections/{$cards->id}/items/reorder", [
            'uuids' => [$items[1]->uuid, $items[0]->uuid],
        ])->assertRedirect();
        $this->assertSame(0, $items[1]->fresh()->sort_order);

        // Toggle visibility & reorder sections
        $this->actingAs($this->operator)->put("/situs-publik/halaman/home/sections/{$cards->id}", [
            'visible' => false,
        ])->assertRedirect();
        $this->assertFalse($cards->fresh()->visible);

        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections/reorder', [
            'uuids' => [$cards->uuid, $hero->uuid],
        ])->assertRedirect();
        $this->assertSame(0, $cards->fresh()->sort_order);

        // Hapus item & section
        $this->actingAs($this->operator)->delete("/situs-publik/halaman/home/sections/{$cards->id}/items/{$items[0]->id}")->assertRedirect();
        $this->assertSoftDeleted('public_section_items', ['id' => $items[0]->id]);

        $this->actingAs($this->operator)->delete("/situs-publik/halaman/home/sections/{$cards->id}")->assertRedirect();
        $this->assertSoftDeleted('public_sections', ['id' => $cards->id]);
    }

    public function test_publish_requires_admin_handles_revision_conflict_and_restore_updates_draft_only(): void
    {
        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
            'key' => 'hero',
            'type' => 'hero',
            'title' => 'Hero Versi 1',
        ])->assertRedirect();

        // Operator ditolak saat terbit/jadwalkan
        $this->actingAs($this->operator)->post('/situs-publik/terbitkan', ['expected_revision' => 0])->assertForbidden();
        $this->actingAs($this->operator)->post('/situs-publik/jadwalkan', [
            'expected_revision' => 0,
            'publish_at' => now()->addHour()->toIso8601String(),
        ])->assertForbidden();

        // Admin terbit revisi #1
        $this->actingAs($this->admin)->post('/situs-publik/terbitkan', [
            'expected_revision' => 0,
            'note' => 'Terbit pertama',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Hero Versi 1', $this->service()->sectionsFor($this->school, 'home')[0]['title']);

        // Konflik revisi (expected_revision = 0 padahal sudah 1)
        $this->actingAs($this->admin)->post('/situs-publik/terbitkan', [
            'expected_revision' => 0,
        ])->assertSessionHasErrors('expected_revision');

        // Ubah ke Versi 2 dan terbit revisi #2
        $hero = PublicSection::query()->where(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'hero'])->firstOrFail();
        $this->actingAs($this->admin)->put("/situs-publik/halaman/home/sections/{$hero->id}", [
            'title' => 'Hero Versi 2',
        ])->assertRedirect();
        $this->actingAs($this->admin)->post('/situs-publik/terbitkan', [
            'expected_revision' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Restore revisi #1 -> hanya mengubah draft, publik tetap Versi 2
        $this->actingAs($this->operator)->post('/situs-publik/riwayat/1/pulihkan', [
            'expected_revision' => 2,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Hero Versi 1', $this->service()->sectionsFor($this->school, 'home', true)[0]['title']);
        $this->assertSame('Hero Versi 2', $this->service()->sectionsFor($this->school, 'home')[0]['title']);

        // Halaman riwayat menampilkan daftar revisi
        $this->actingAs($this->admin)->get('/situs-publik/riwayat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Core/PublicContent/History')->has('revisions', 2));
    }

    public function test_videos_and_service_catalog_go_live_immediately_via_controllers(): void
    {
        $this->actingAs($this->operator)->get('/situs-publik/video')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Core/PublicContent/Videos'));

        $this->actingAs($this->operator)->post('/situs-publik/video', [
            'title' => 'Profil Sekolah',
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'is_featured' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $video = PublicVideo::query()->where('school_id', $this->school->id)->firstOrFail();
        $this->assertSame('dQw4w9WgXcQ', $video->youtube_id);
        $this->assertCount(1, $this->service()->videosFor($this->school));

        $this->actingAs($this->operator)->get('/situs-publik/katalog-layanan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Core/PublicContent/ServiceCatalog'));

        $this->actingAs($this->operator)->post('/situs-publik/katalog-layanan', [
            'code' => 'ptsp',
            'available' => false,
            'maintenance_message' => 'Pemeliharaan sistem',
            'label_override' => 'PTSP Digital',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $entry = PublicServiceCatalogEntry::query()->where(['school_id' => $this->school->id, 'code' => 'ptsp'])->firstOrFail();
        $this->assertFalse($entry->available);
        $this->assertSame('PTSP Digital', $entry->label_override);
    }

    public function test_unsafe_url_schemes_are_rejected_and_safe_urls_are_accepted(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html,<script>alert(1)</script>', '//evil.example/phish'] as $badUrl) {
            $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
                'key' => 'hero_bad_'.md5($badUrl),
                'type' => 'hero',
                'title' => 'Hero',
                'cta_url' => $badUrl,
            ])->assertSessionHasErrors('cta_url');
        }

        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
            'key' => 'cards_url',
            'type' => 'cards',
            'title' => 'Kartu',
        ])->assertRedirect();

        $cards = PublicSection::query()->where(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'cards_url'])->firstOrFail();

        $this->actingAs($this->operator)->post("/situs-publik/halaman/home/sections/{$cards->id}/items", [
            'title' => 'Item XSS',
            'link_url' => 'javascript:alert(1)',
            'meta' => ['extra_url' => 'data:text/plain,xss'],
        ])->assertSessionHasErrors(['link_url', 'meta.extra_url']);

        $this->actingAs($this->operator)->post("/situs-publik/halaman/home/sections/{$cards->id}/items", [
            'title' => 'Item Aman',
            'link_url' => '/profil-sekolah',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_negative_cases_oversized_image_duplicate_key_cross_school_404_and_foreign_reorder_uuid(): void
    {
        // Ukuran gambar melebihi 2048 KB
        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
            'key' => 'oversize',
            'type' => 'hero',
            'title' => 'Oversize',
            'media' => UploadedFile::fake()->image('big.jpg')->size(2500),
        ])->assertSessionHasErrors('media');

        // Key section duplikat pada halaman yang sama ditolak
        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
            'key' => 'hero',
            'type' => 'hero',
            'title' => 'Hero Pertama',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($this->operator)->post('/situs-publik/halaman/home/sections', [
            'key' => 'hero',
            'type' => 'hero',
            'title' => 'Hero Duplikat',
        ])->assertSessionHasErrors('key');

        // Akses lintas sekolah (404) & reorder dengan UUID asing (422)
        $otherSchool = School::query()->create(['name' => 'Sekolah Lain', 'npsn' => '55667788', 'level' => 'MA']);
        $otherSection = PublicSection::query()->create(['school_id' => $otherSchool->id, 'page' => 'home', 'key' => 'hero', 'type' => 'hero', 'title' => 'Asing']);
        $otherVideo = PublicVideo::query()->create(['school_id' => $otherSchool->id, 'title' => 'Video Asing', 'youtube_id' => 'abcdefghijk']);
        $otherCatalog = PublicServiceCatalogEntry::query()->create(['school_id' => $otherSchool->id, 'code' => 'ptsp', 'available' => true]);

        $this->actingAs($this->admin)->put("/situs-publik/halaman/home/sections/{$otherSection->id}", ['title' => 'Retas'])->assertNotFound();
        $this->actingAs($this->admin)->delete("/situs-publik/halaman/home/sections/{$otherSection->id}")->assertNotFound();
        $this->actingAs($this->admin)->put("/situs-publik/video/{$otherVideo->id}", ['title' => 'Retas', 'youtube_url' => 'abcdefghijk'])->assertNotFound();
        $this->actingAs($this->admin)->delete("/situs-publik/katalog-layanan/{$otherCatalog->id}")->assertNotFound();

        $this->actingAs($this->admin)->post('/situs-publik/halaman/home/sections/reorder', [
            'uuids' => [$otherSection->uuid],
        ])->assertSessionHasErrors('uuids.0');
    }

    public function test_show_marks_section_dirty_when_subtitle_or_body_changes_after_publish(): void
    {
        $this->actingAs($this->admin)->post('/situs-publik/halaman/home/sections', [
            'key' => 'hero',
            'type' => 'hero',
            'title' => 'Judul Tetap',
            'subtitle' => 'Subjudul Awal',
        ])->assertRedirect();

        $this->actingAs($this->admin)->post('/situs-publik/terbitkan', ['expected_revision' => 0])->assertRedirect();

        $hero = PublicSection::query()->where(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'hero'])->firstOrFail();
        $this->actingAs($this->admin)->put("/situs-publik/halaman/home/sections/{$hero->id}", [
            'subtitle' => 'Subjudul Diubah',
        ])->assertRedirect();

        $this->actingAs($this->admin)->get('/situs-publik/halaman/home')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('sections.0.is_dirty', true));
    }
}
