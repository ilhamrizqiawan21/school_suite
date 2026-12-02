<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Application\Services\PublicContentService;
use App\Modules\Core\Domain\PublicSectionType;
use App\Modules\Core\Infrastructure\Models\PublicContentRevision;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\PublicSectionItem;
use App\Modules\Core\Infrastructure\Models\PublicServiceCatalogEntry;
use App\Modules\Core\Infrastructure\Models\PublicVideo;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\PublicContent\LegacyBlockMap;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PublicContentTablesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $actor;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::query()->create(['name' => 'Sekolah Tabel', 'npsn' => '99887766', 'level' => 'SMP']);
        $adminRole = Role::query()->create(['name' => 'admin', 'label' => 'Administrator', 'is_system' => true]);
        $operatorRole = Role::query()->create(['name' => 'operator', 'label' => 'Operator', 'is_system' => true]);

        $this->actor = User::query()->create([
            'school_id' => $this->school->id,
            'role_id' => $adminRole->id,
            'name' => 'Pengelola',
            'email' => 'tabel@example.test',
            'password' => 'Password123',
            'is_active' => true,
        ]);

        $this->operator = User::query()->create([
            'school_id' => $this->school->id,
            'role_id' => $operatorRole->id,
            'name' => 'Operator Konten',
            'email' => 'operator@example.test',
            'password' => 'Password123',
            'is_active' => true,
        ]);
    }

    private function service(): PublicContentService
    {
        return app(PublicContentService::class);
    }

    public function test_migration_command_is_idempotent_and_dry_run_writes_nothing(): void
    {
        $this->school->update(['settings' => [
            'public_videos' => [['title' => 'Tur', 'src' => 'https://youtu.be/dQw4w9WgXcQ', 'is_featured' => true, 'sort_order' => 1]],
            'service_catalog' => ['ptsp' => ['available' => false, 'maintenance_message' => 'Tutup']],
            'integrity_zone' => ['declaration' => 'Komitmen'],
            'public_content' => [
                'draft' => [
                    'seo.vue_school_home' => ['title' => 'Beranda Resmi', 'description' => 'Deskripsi beranda'],
                    'seo.blade_perpustakaan' => ['title' => 'Perpustakaan', 'description' => 'Katalog buku'],
                    'seo.unknown_custom' => ['title' => 'Tak Terpetakan'],
                ],
                'published' => [],
                'revisions' => [],
            ],
        ]]);

        $this->artisan('public-content:migrate-settings', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, PublicSection::query()->count());

        $this->artisan('public-content:migrate-settings')
            ->expectsOutputToContain('tidak dipetakan: seo.unknown_custom')
            ->assertSuccessful();

        $sections = PublicSection::query()->count();
        $this->assertGreaterThan(5, $sections);
        $this->assertSame('dQw4w9WgXcQ', PublicVideo::query()->firstOrFail()->youtube_id);
        $this->assertFalse(PublicServiceCatalogEntry::query()->where('code', 'ptsp')->firstOrFail()->available);
        $this->assertSame('Komitmen', PublicSection::query()->where(['page' => 'integrity', 'key' => 'config'])->firstOrFail()->body);
        $this->assertDatabaseMissing('public_sections', ['page' => 'copy']);
        $this->assertDatabaseMissing('public_sections', ['page' => 'seo']);

        $homeSeo = PublicSection::query()->where(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'seo'])->firstOrFail();
        $this->assertSame(PublicSectionType::SEO->value, $homeSeo->type);
        $this->assertSame('Beranda Resmi', $homeSeo->title);
        $this->assertSame('Deskripsi beranda', $homeSeo->subtitle);

        $librarySeo = PublicSection::query()->where(['school_id' => $this->school->id, 'page' => 'perpustakaan', 'key' => 'seo'])->firstOrFail();
        $this->assertSame(PublicSectionType::SEO->value, $librarySeo->type);

        $this->artisan('public-content:migrate-settings')->assertSuccessful();
        $this->assertSame($sections, PublicSection::query()->count());
        $this->assertSame(1, PublicVideo::query()->count());
    }

    public function test_seo_block_map_maps_vue_and_blade_keys_to_page_slugs(): void
    {
        $this->assertSame(
            ['page' => 'home', 'key' => 'seo', 'type' => PublicSectionType::SEO],
            LegacyBlockMap::target('seo.vue_school_home'),
        );
        $this->assertSame(
            ['page' => 'perpustakaan', 'key' => 'seo', 'type' => PublicSectionType::SEO],
            LegacyBlockMap::target('seo.blade_perpustakaan'),
        );
        $this->assertNull(LegacyBlockMap::target('seo.non_existent_page'));
    }

    public function test_publish_snapshot_is_what_public_reads_and_draft_is_separate(): void
    {
        $section = PublicSection::query()->create(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'facilities', 'type' => 'cards', 'title' => 'Fasilitas']);
        $section->items()->create(['title' => 'Lab', 'sort_order' => 0]);

        $this->assertSame([], $this->service()->sectionsFor($this->school, 'home'));
        $this->assertSame('Fasilitas', $this->service()->sectionsFor($this->school, 'home', true)[0]['title']);

        $this->service()->publish($this->school, $this->actor, 0);
        $section->update(['title' => 'Draft baru']);

        $this->assertSame('Fasilitas', $this->service()->sectionsFor($this->school, 'home')[0]['title']);
        $this->assertSame('Lab', $this->service()->sectionsFor($this->school, 'home')[0]['items'][0]['title']);
        $this->assertSame('Draft baru', $this->service()->sectionsFor($this->school, 'home', true)[0]['title']);
    }

    public function test_stale_revision_conflicts_and_restore_only_updates_draft_until_published(): void
    {
        $section = PublicSection::query()->create(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'hero', 'type' => 'hero', 'title' => 'Satu']);
        $this->service()->publish($this->school, $this->actor, 0);
        $section->update(['title' => 'Dua']);
        $this->service()->publish($this->school, $this->actor, 1);

        try {
            $this->service()->publish($this->school, $this->actor, 1);
            $this->fail('Konflik revisi harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('expected_revision', $e->errors());
        }

        // Restore hanya menyalin snapshot ke draft; konten tayang tetap 'Dua' dan revisi tetap 2.
        $this->service()->restore($this->school, $this->actor, 2, 1);
        $this->assertSame(2, $this->service()->currentRevisionNo($this->school));
        $this->assertSame('Satu', PublicSection::query()->where('school_id', $this->school->id)->firstOrFail()->title);
        $this->assertSame('Satu', $this->service()->sectionsFor($this->school, 'home', true)[0]['title']);
        $this->assertSame('Dua', $this->service()->sectionsFor($this->school, 'home')[0]['title']);

        // Setelah diterbitkan, revisi baru mencatat restored_from_revision_no = 1 dan publik berubah ke 'Satu'.
        $published = $this->service()->publish($this->school, $this->actor, 2);
        $this->assertSame(3, $published->revision_no);
        $this->assertSame(1, $published->restored_from_revision_no);
        $this->assertSame('Satu', $this->service()->sectionsFor($this->school, 'home')[0]['title']);
    }

    public function test_restore_after_rows_deleted_recreates_and_soft_deletes_using_uuid(): void
    {
        $section = $this->service()->saveSection($this->school, $this->actor, 'home', 'programs', 'cards', ['title' => 'Program Unggulan']);
        $item = $this->service()->saveItem($this->school, $this->actor, $section, ['title' => 'Sains']);
        $sectionUuid = $section->uuid;
        $itemUuid = $item->uuid;

        $this->service()->publish($this->school, $this->actor, 0);

        // Hapus section & item lama, lalu buat section baru di draft
        $this->service()->deleteSection($this->school, $this->actor, $section);
        $extra = $this->service()->saveSection($this->school, $this->actor, 'home', 'extra', 'text', ['title' => 'Tambahan']);

        $this->service()->restore($this->school, $this->actor, 1, 1);

        $restoredSection = PublicSection::query()->where('uuid', $sectionUuid)->firstOrFail();
        $this->assertFalse($restoredSection->trashed());
        $this->assertSame('Program Unggulan', $restoredSection->title);

        $restoredItem = PublicSectionItem::query()->where('uuid', $itemUuid)->firstOrFail();
        $this->assertFalse($restoredItem->trashed());
        $this->assertSame('Sains', $restoredItem->title);

        $this->assertSoftDeleted('public_sections', ['id' => $extra->id]);
    }

    public function test_operator_can_edit_and_restore_draft_but_cannot_publish_or_schedule(): void
    {
        $section = $this->service()->saveSection($this->school, $this->operator, 'home', 'hero', 'hero', ['title' => 'Draft Operator']);
        $this->assertSame('Draft Operator', $section->title);

        $this->service()->publish($this->school, $this->actor, 0);
        $this->service()->saveSection($this->school, $this->operator, 'home', 'hero', 'hero', ['title' => 'Ubah Lagi']);
        $this->service()->restore($this->school, $this->operator, 1, 1);
        $this->assertSame('Draft Operator', $this->service()->sectionsFor($this->school, 'home', true)[0]['title']);

        $this->expectException(AuthorizationException::class);
        $this->service()->publish($this->school, $this->operator, 1);
    }

    public function test_operator_is_forbidden_from_schedule_unschedule_and_unpublish(): void
    {
        $this->service()->saveSection($this->school, $this->actor, 'home', 'hero', 'hero', ['title' => 'Hero']);
        $this->service()->publish($this->school, $this->actor, 0);

        foreach ([
            fn () => $this->service()->schedule($this->school, $this->operator, 1, CarbonImmutable::now()->addHour()),
            fn () => $this->service()->unschedule($this->school, $this->operator, 1),
            fn () => $this->service()->unpublish($this->school, $this->operator, 1),
        ] as $action) {
            try {
                $action();
                $this->fail('Operator harus ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_invalid_section_type_is_rejected_and_disallowed_fields_are_ignored(): void
    {
        $section = $this->service()->saveSection($this->school, $this->actor, 'home', 'ticker', 'list', [
            'title' => 'Pengumuman Singkat',
            'eyebrow' => 'Harus Diabaikan',
            'media_path' => 'public-content/1/ignored.png',
        ]);

        $this->assertSame('Pengumuman Singkat', $section->title);
        $this->assertNull($section->eyebrow);
        $this->assertNull($section->media_path);

        $this->expectException(ValidationException::class);
        $this->service()->saveSection($this->school, $this->actor, 'home', 'bad', 'unknown_type', ['title' => 'Invalid']);
    }

    public function test_videos_and_service_catalog_go_live_immediately_and_keep_single_featured_video(): void
    {
        $v1 = $this->service()->createVideo($this->school, $this->operator, ['title' => 'Video 1', 'youtube_id' => 'abc12345678', 'is_featured' => true]);
        $v2 = $this->service()->createVideo($this->school, $this->operator, ['title' => 'Video 2', 'youtube_id' => 'xyz12345678', 'is_featured' => true]);

        $this->assertFalse($v1->fresh()->is_featured);
        $this->assertTrue($v2->fresh()->is_featured);
        $this->assertCount(2, $this->service()->videosFor($this->school));

        $this->service()->upsertServiceCatalog($this->school, $this->operator, 'ptsp', ['available' => false, 'maintenance_message' => 'Pemeliharaan']);
        $catalog = $this->service()->serviceCatalogFor($this->school);
        $this->assertCount(1, $catalog);
        $this->assertFalse($catalog->first()->available);
        $this->assertSame(0, PublicContentRevision::query()->count());
    }

    public function test_prune_media_dry_run_keeps_all_and_force_deletes_only_orphans(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');

        $draftFile = "public-content/{$this->school->id}/draft-hero.jpg";
        $snapshotFile = "public-content/{$this->school->id}/snapshot-item.jpg";
        $orphanFile = "public-content/{$this->school->id}/orphan.jpg";

        $disk->put($draftFile, 'draft');
        $disk->put($snapshotFile, 'snapshot');
        $disk->put($orphanFile, 'orphan');

        // Simpan ke snapshot lalu hapus dari draft agar snapshotFile hanya dirujuk oleh snapshot
        $cards = $this->service()->saveSection($this->school, $this->actor, 'home', 'facilities', 'cards', ['title' => 'Fasilitas']);
        $this->service()->saveItem($this->school, $this->actor, $cards, ['title' => 'Lab', 'image_path' => $snapshotFile]);
        $this->service()->publish($this->school, $this->actor, 0);
        $this->service()->deleteSection($this->school, $this->actor, $cards);

        // Simpan draft baru yang merujuk draftFile
        $this->service()->saveSection($this->school, $this->actor, 'home', 'hero', 'hero', ['title' => 'Hero', 'media_path' => $draftFile]);

        $this->artisan('public-content:prune-media', ['--school' => $this->school->id])->assertSuccessful();
        $disk->assertExists($draftFile);
        $disk->assertExists($snapshotFile);
        $disk->assertExists($orphanFile);

        // Berkas yatim yang baru diunggah (< 24 jam) tidak dihapus oleh --force default
        $this->artisan('public-content:prune-media', ['--school' => $this->school->id, '--force' => true])->assertSuccessful();
        $disk->assertExists($orphanFile);

        // Dengan --min-age=0, berkas yatim dihapus sementara berkas draft & snapshot tetap aman
        $this->artisan('public-content:prune-media', ['--school' => $this->school->id, '--min-age' => 0, '--force' => true])->assertSuccessful();
        $disk->assertExists($draftFile);
        $disk->assertExists($snapshotFile);
        $disk->assertMissing($orphanFile);
    }

    public function test_incomplete_draft_is_allowed_but_publish_requires_required_fields_on_visible_sections(): void
    {
        $hero = $this->service()->saveSection($this->school, $this->operator, 'home', 'hero', 'hero', [
            'eyebrow' => 'Selamat Datang',
        ]);
        $this->assertNull($hero->title);

        try {
            $this->service()->publish($this->school, $this->actor, 0);
            $this->fail('Terbit harus menolak section visible yang field wajibnya kosong.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('sections', $e->errors());
        }

        // Jika section disembunyikan atau title diisi, terbit berhasil
        $this->service()->saveSection($this->school, $this->operator, 'home', 'hero', 'hero', [
            'title' => 'Portal Resmi',
        ]);
        $rev = $this->service()->publish($this->school, $this->actor, 0);
        $this->assertSame(1, $rev->revision_no);
    }

    public function test_published_snapshot_caches_null_to_avoid_repeated_queries(): void
    {
        $this->assertNull($this->service()->publishedSnapshotOrNull($this->school));

        DB::enableQueryLog();
        $this->service()->publishedSnapshotOrNull($this->school);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(0, $queries);
    }

    public function test_retention_keeps_15_and_never_reuses_numbers(): void
    {
        PublicSection::query()->create(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'hero', 'type' => 'hero', 'title' => 'X']);
        for ($i = 0; $i < 17; $i++) {
            $this->service()->publish($this->school, $this->actor, $i);
        }
        $this->assertSame(15, PublicContentRevision::query()->count());
        $this->assertSame(3, (int) PublicContentRevision::query()->min('revision_no'));
        $this->assertSame(18, $this->service()->publish($this->school, $this->actor, 17)->revision_no);
    }

    public function test_scheduled_revision_goes_live_only_when_due(): void
    {
        PublicSection::query()->create(['school_id' => $this->school->id, 'page' => 'home', 'key' => 'hero', 'type' => 'hero', 'title' => 'Terjadwal']);
        $rev = $this->service()->schedule($this->school, $this->actor, 0, CarbonImmutable::now()->addHour());
        $this->assertSame([], $this->service()->sectionsFor($this->school, 'home'));
        $this->assertSame(0, $this->service()->publishDue($this->school));

        $rev->update(['publish_at' => now()->subMinute()]);
        $this->assertSame(1, $this->service()->publishDue($this->school));
        $this->assertSame('Terjadwal', $this->service()->sectionsFor($this->school, 'home')[0]['title']);
    }
}
