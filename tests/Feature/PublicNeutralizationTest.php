<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Application\Services\RolePermissionRegistryService;
use App\Modules\Core\Infrastructure\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNeutralizationTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['public_portal.theme' => 'madrasah']);

        $roles = app(RolePermissionRegistryService::class)->syncSystemRolesAndPermissions();

        $this->school = School::query()->create([
            'name' => 'Nama Sekolah',
            'npsn' => '00000000',
            'level' => 'MA',
            'timezone' => 'Asia/Makassar',
        ]);

        $this->admin = User::factory()->create([
            'school_id' => $this->school->id,
            'role_id' => $roles['admin']->id,
            'is_active' => true,
        ]);
    }

    public function test_empty_school_renders_home_and_service_pages_without_reference_strings(): void
    {
        $forbidden = [
            'MAN 4 BANJAR',
            'MAN 4 Banjar',
            'man4banjar',
            'Martapura',
            'Balangan',
            '426101',
            'Olimpiade Bahasa Arab',
            'MYRES',
            'Kemenag RI',
            'KEMENAG RI',
        ];

        $paths = [
            '/',
            '/profil-sekolah',
            '/direktori-gtk',
            '/berita',
            '/galeri',
            '/galeri/video',
            '/prestasi',
            '/perpustakaan',
            '/pusat-unduh',
            '/zona-integritas',
            '/jadwal-salat',
            '/kontak',
            '/ppdb',
            '/e-layanan',
            '/lacak',
            '/alumni',
            '/layanan/ptsp',
            '/layanan/legalisir',
            '/layanan/surat-kuasa',
            '/layanan/izin-siswa',
            '/layanan/mutasi',
            '/layanan/kelulusan',
            '/layanan/lapor',
            '/layanan/buku-tamu',
            '/layanan/surat-dinas',
        ];

        foreach ($paths as $path) {
            $response = $this->get($path);
            $response->assertOk();
            foreach ($forbidden as $needle) {
                $response->assertDontSee($needle, false);
            }
        }
    }

    public function test_filled_school_renders_identity_parent_agency_and_prayer_location(): void
    {
        $this->school->update([
            'name' => 'MA Harapan Baru',
            'npsn' => '30309999',
            'address' => 'Jl. Merdeka Raya No. 12',
            'phone' => '081122334455',
            'email' => 'kontak@maharapanbaru.sch.id',
            'principal_name' => 'Drs. Budi Santoso',
            'settings' => [
                'parent_agency' => 'Kementerian Pendidikan',
                'prayer_location' => 'Kota Baru',
                'prayer_city' => 'Kota Baru',
                'prayer_times' => [['name' => 'Subuh', 'time' => '04:40'], ['name' => 'Dzuhur', 'time' => '12:05']],
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('MA Harapan Baru')
            ->assertSee('Kementerian Pendidikan')
            ->assertSee('Waktu Sholat:');

        $this->get('/perpustakaan')
            ->assertOk()
            ->assertSee('MA Harapan Baru')
            ->assertSee('Kementerian Pendidikan')
            ->assertSee('kontak@maharapanbaru.sch.id')
            ->assertSee('081122334455')
            ->assertSee('Kota Baru');
    }

    public function test_null_parent_agency_and_empty_prayer_location_are_hidden_for_visitors(): void
    {
        $this->school->update([
            'name' => 'MA Mandiri',
            'settings' => [
                'parent_agency' => null,
                'prayer_location' => null,
                'prayer_city' => null,
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('KEMENAG RI', false)
            ->assertDontSee('id="activePrayerDisplay"', false);

        $this->get('/perpustakaan')
            ->assertOk()
            ->assertDontSee('KEMENAG RI', false);
    }

    public function test_school_settings_update_validates_and_persists_parent_agency_and_prayer_location(): void
    {
        $this->actingAs($this->admin)
            ->put(route('core.school.update'), [
                'name' => 'MA Nusantara Jaya',
                'npsn' => '30308888',
                'level' => 'MA',
                'timezone' => 'Asia/Makassar',
                'parent_agency' => str_repeat('A', 121),
                'prayer_location' => str_repeat('B', 121),
            ])
            ->assertSessionHasErrors(['parent_agency', 'prayer_location']);

        $this->actingAs($this->admin)
            ->put(route('core.school.update'), [
                'name' => 'MA Nusantara Jaya',
                'npsn' => '30308888',
                'level' => 'MA',
                'timezone' => 'Asia/Makassar',
                'parent_agency' => 'Dinas Pendidikan Daerah',
                'prayer_location' => 'Kota Nusantara',
            ])
            ->assertSessionHasNoErrors();

        $this->school->refresh();
        $this->assertSame('Dinas Pendidikan Daerah', data_get($this->school->settings, 'parent_agency'));
        $this->assertSame('Kota Nusantara', data_get($this->school->settings, 'prayer_location'));
        $this->assertSame('Kota Nusantara', data_get($this->school->settings, 'prayer_city'));
    }
}
