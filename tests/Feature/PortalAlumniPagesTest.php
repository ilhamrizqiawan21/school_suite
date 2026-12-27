<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Academic\Infrastructure\Models\AlumniProfile;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Infrastructure\Models\SchoolNews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman alumni pada tema `portal`. */
class PortalAlumniPagesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        config(['public_portal.theme' => 'portal']);
        $this->school = School::query()->create(['name' => 'SMA Negeri 1 Tirtamaya', 'npsn' => '30990001', 'level' => 'SMA', 'timezone' => 'Asia/Jakarta']);
    }

    /** @param array<string, mixed> $attributes */
    private function alumnus(string $name, int $year, array $attributes = []): AlumniProfile
    {
        return AlumniProfile::query()->create([
            'school_id' => $this->school->id, 'full_name' => $name, 'graduation_year' => $year, 'current_status' => 'job_seeking',
            'institution_or_company' => 'PT Rahasia', 'phone' => '0812000111', 'testimonial' => 'Cerita '.$name,
            'opt_in_directory' => true, 'moderation_status' => 'approved', ...$attributes,
        ]);
    }

    public function test_directory_opens_on_the_latest_class_and_shows_only_what_was_allowed(): void
    {
        $this->get('/alumni')->assertOk()->assertSee('Belum ada alumni di direktori.');

        $this->alumnus('Sari Tertutup', 2024);
        $this->alumnus('Budi Terbuka', 2024, ['current_status' => 'working', 'institution_or_company' => 'Bengkel Maju', 'phone' => '0813999', 'opt_in_career' => true, 'opt_in_contact' => true, 'opt_in_testimonial' => true]);
        $this->alumnus('Tono Lama', 1998);
        $this->alumnus('Menunggu Periksa', 2025, ['moderation_status' => 'pending']);
        $this->alumnus('Tidak Izin', 2025, ['opt_in_directory' => false]);

        $this->get('/alumni')->assertOk()->assertSee('Angkatan 2024')->assertSee('2020-an')->assertSee('1990-an')
            ->assertSee('Sari Tertutup')->assertSee('Bekerja, Bengkel Maju')->assertSee('0813999')->assertSee('Cerita Budi Terbuka')
            ->assertDontSee('Mencari kerja')->assertDontSee('PT Rahasia')->assertDontSee('0812000111')->assertDontSee('Cerita Sari Tertutup')
            ->assertDontSee('Tono Lama')->assertDontSee('Menunggu Periksa')->assertDontSee('Tidak Izin');
        $this->get('/alumni?angkatan=1998')->assertSee('Tono Lama')->assertDontSee('Budi Terbuka');
        $this->get('/alumni?q=tono')->assertSee('Tono Lama')->assertSee('1 alumni yang cocok');
        $this->get('/alumni?q=rahasia')->assertSee('Tidak ada alumni yang cocok');
        $this->get('/alumni?q[]=x&angkatan=abc')->assertOk();
        $this->get('/alumni/direktori?search=tono&graduation_year=1998')->assertRedirect('/alumni?q=tono&angkatan=1998');
    }

    public function test_large_class_is_paged(): void
    {
        foreach (range(1, 61) as $number) {
            $this->alumnus(sprintf('Lulusan %02d', $number), 2024);
        }

        $this->get('/alumni')->assertSee('Halaman 1 dari 2')->assertDontSee('Lulusan 61');
        $this->get('/alumni?angkatan=2024&page=2')->assertSee('Lulusan 61');
    }

    public function test_opportunities_appear_only_when_published(): void
    {
        $this->get('/alumni')->assertDontSee('Lowongan');
        SchoolNews::query()->create(['school_id' => $this->school->id, 'title' => 'Staf laboratorium', 'slug' => 'staf-lab', 'body' => 'Isi', 'excerpt' => 'Ringkas', 'category' => 'karir-alumni', 'status' => 'published', 'published_at' => now()->subDay()]);
        $this->get('/alumni')->assertSee('Lowongan')->assertSee('Staf laboratorium')->assertDontSee('Beasiswa');
    }

    public function test_alumnus_saves_data_and_rejected_data_is_reviewed_again(): void
    {
        $this->get('/layanan/tracer-alumni')->assertInertia(fn ($page) => $page->component('Public/Alumni/PortalTracer')->where('authenticatedAlumni', false));
        $this->post('/layanan/ptsp/akun/daftar', ['applicant_type' => 'alumni', 'full_name' => 'Rani Alumni', 'email' => 'rani@example.test', 'phone' => '081234567890', 'password' => 'rahasia-uji-123', 'password_confirmation' => 'rahasia-uji-123']);
        $data = ['full_name' => 'Rani Alumni', 'graduation_year' => 2020, 'current_status' => 'working', 'opt_in_directory' => '1'];

        $this->post('/layanan/tracer-alumni', $data)->assertRedirect('/layanan/tracer-alumni');
        $profile = AlumniProfile::query()->firstOrFail();
        $this->assertSame('pending', $profile->moderation_status);

        $profile->update(['moderation_status' => 'rejected', 'moderation_note' => 'Tahun lulus keliru']);
        $this->get('/layanan/tracer-alumni')->assertInertia(fn ($page) => $page->where('profile.moderation_note', 'Tahun lulus keliru'));
        $this->post('/layanan/tracer-alumni', [...$data, 'graduation_year' => 2021]);
        $this->assertSame('pending', $profile->fresh()->moderation_status);

        $profile->update(['moderation_status' => 'approved']);
        $this->post('/layanan/tracer-alumni', [...$data, 'opt_in_directory' => '0']);
        $this->assertSame('approved', $profile->fresh()->moderation_status);
    }
}
