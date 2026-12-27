<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Core\Infrastructure\Models\PublicContentRevision;
use App\Modules\Core\Infrastructure\Models\PublicSection;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\PublicContent\LegacyDefaultClaims;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NeutralizePublicContentDefaultsTest extends TestCase
{
    use RefreshDatabase;

    private const COMMAND = 'public-content:neutralize-defaults';

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->school = School::query()->create([
            'name' => 'Sekolah Uji', 'npsn' => '30990003', 'level' => 'MA', 'accreditation' => 'Baik',
            'settings' => [
                'service_hours' => 'Senin, 08.00',
                'prayer_times' => $this->inventedPrayerTimes(),
                'public_content' => ['draft' => ['complaint.hero' => ['id' => 'complaint.hero', 'pill_accent' => '100% Bebas Intimidasi', 'headline' => 'Judul sendiri']]],
            ],
        ]);
        $this->section('home', 'hero', 'hero', [
            'eyebrow' => 'Sekolah Riset & Adiwiyata', 'title' => 'Judul milik sekolah',
            'subtitle' => LegacyDefaultClaims::blocksFor('Sekolah Uji', 'Baik')['home.hero']['description'],
        ]);
        $this->section('home', 'zi', 'config', ['options' => ['title_prefix' => 'Komitmen Pelayanan Bersih,', 'catatan' => 'tetap']]);
        $this->section('home', 'achievements', 'collection', ['eyebrow' => 'Tradisi Juara Sekolah Uji', 'title' => 'Prestasi Gemilang Siswa']);
    }

    public function test_report_mode_changes_nothing(): void
    {
        $before = $this->state();

        $this->artisan(self::COMMAND)
            ->expectsOutputToContain('6 isian akan diganti')
            ->expectsOutputToContain('perlu ditinjau manual: home.achievements.eyebrow')
            ->assertSuccessful();

        $this->assertSame($before, $this->state());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_force_replaces_only_exact_old_defaults(): void
    {
        $this->artisan(self::COMMAND, ['--force' => true])->assertSuccessful();

        $hero = $this->find('home', 'hero');
        $this->assertSame('', $hero->eyebrow);
        $this->assertSame('Judul milik sekolah', $hero->title);
        $this->assertStringStartsWith('Selamat datang di situs Sekolah Uji.', $hero->subtitle);
        $this->assertEquals(['title_prefix' => 'Penilaian Layanan', 'catatan' => 'tetap'], $this->find('home', 'zi')->options);
        $this->assertSame('Tradisi Juara Sekolah Uji', $this->find('home', 'achievements')->eyebrow);
        $this->assertSame('Prestasi Siswa', $this->find('home', 'achievements')->title);

        $settings = $this->school->refresh()->settings;
        $this->assertArrayNotHasKey('prayer_times', $settings);
        $this->assertSame('Senin, 08.00', $settings['service_hours']);
        $this->assertSame('', $settings['public_content']['draft']['complaint.hero']['pill_accent']);
        $this->assertSame('Judul sendiri', $settings['public_content']['draft']['complaint.hero']['headline']);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'core.public_content.claims_neutralized', 'school_id' => $this->school->id]);

        $this->artisan(self::COMMAND, ['--force' => true])->expectsOutputToContain('0 isian diganti')->assertSuccessful();
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_real_prayer_times_and_the_keep_option_are_respected(): void
    {
        $this->artisan(self::COMMAND, ['--force' => true, '--keep-prayer-times' => true])->assertSuccessful();
        $this->assertEquals($this->inventedPrayerTimes(), $this->school->refresh()->settings['prayer_times']);

        $real = $this->inventedPrayerTimes();
        $real[0]['time'] = '04:31';
        $this->school->update(['settings' => ['prayer_times' => $real]]);
        $this->artisan(self::COMMAND, ['--force' => true])->assertSuccessful();
        $this->assertEquals($real, $this->school->refresh()->settings['prayer_times']);
    }

    public function test_restore_returns_old_values_but_keeps_later_edits(): void
    {
        $before = $this->state();
        $this->artisan(self::COMMAND, ['--force' => true])->assertSuccessful();
        $file = Storage::disk('local')->allFiles()[0];

        $this->artisan(self::COMMAND, ['--restore' => $file])->assertSuccessful();
        $this->assertEquals($before, $this->state());

        $this->artisan(self::COMMAND, ['--force' => true])->assertSuccessful();
        $this->find('home', 'achievements')->update(['title' => 'Suntingan baru']);
        $this->artisan(self::COMMAND, ['--restore' => $file])
            ->expectsOutputToContain('dilewati karena sudah diubah: home.achievements.title')->assertSuccessful();
        $this->assertSame('Suntingan baru', $this->find('home', 'achievements')->title);
        $this->assertSame('Sekolah Riset & Adiwiyata', $this->find('home', 'hero')->eyebrow);
    }

    public function test_revisions_are_reported_but_never_changed(): void
    {
        $snapshot = [['page' => 'home', 'key' => 'hero', 'eyebrow' => 'Sekolah Riset & Adiwiyata', 'items' => []]];
        $revision = PublicContentRevision::query()->create([
            'school_id' => $this->school->id, 'revision_no' => 1, 'status' => 'published', 'snapshot' => $snapshot, 'published_at' => now(),
        ]);

        $this->artisan(self::COMMAND, ['--force' => true])
            ->expectsOutputToContain('terbitkan ulang: revisi 1 (published)')->assertSuccessful();
        $this->assertEquals($snapshot, $revision->refresh()->snapshot);
    }

    public function test_other_schools_and_bad_input_are_left_alone(): void
    {
        $other = School::query()->create(['name' => 'Sekolah Lain', 'npsn' => '30990004', 'level' => 'MA', 'settings' => ['prayer_times' => $this->inventedPrayerTimes()]]);

        $this->artisan(self::COMMAND, ['--school' => $this->school->id, '--force' => true])->assertSuccessful();

        $this->assertEquals($this->inventedPrayerTimes(), $other->refresh()->settings['prayer_times']);
        $this->artisan(self::COMMAND, ['--school' => 999999])->assertFailed();
        $this->artisan(self::COMMAND, ['--restore' => 'tidak-ada.json'])->assertFailed();
    }

    /** @return list<array{name: string, time: string}> */
    private function inventedPrayerTimes(): array
    {
        return array_map(static fn (string $name, string $time): array => ['name' => $name, 'time' => $time],
            array_keys(LegacyDefaultClaims::PRAYER_TIMES), array_values(LegacyDefaultClaims::PRAYER_TIMES));
    }

    /** @param array<string, mixed> $attributes */
    private function section(string $page, string $key, string $type, array $attributes): void
    {
        PublicSection::query()->create(['school_id' => $this->school->id, 'page' => $page, 'key' => $key, 'type' => $type, ...$attributes]);
    }

    private function find(string $page, string $key): PublicSection
    {
        return PublicSection::query()->where('school_id', $this->school->id)->where('page', $page)->where('key', $key)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function state(): array
    {
        return [
            'settings' => $this->school->refresh()->settings,
            'sections' => PublicSection::query()->orderBy('id')->get(['page', 'key', 'eyebrow', 'title', 'subtitle', 'body', 'options'])->toArray(),
        ];
    }
}
