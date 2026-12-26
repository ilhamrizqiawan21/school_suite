<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Core\Infrastructure\Models\School;
use App\Shared\Navigation\SidebarNavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NavigationSitusPublikTest extends TestCase
{
    use RefreshDatabase;

    private const PUBLIC_SITE_KEYS = [
        'public-pages',
        'news',
        'gallery',
        'public-videos',
        'downloads',
        'public-service-catalog',
        'integrity-zone',
        'organization',
        'public-history',
    ];

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::query()->create(['name' => 'Sekolah Uji Navigasi', 'npsn' => '88776655', 'level' => 'MA']);
    }

    private function makeUser(string $roleName): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName], ['label' => ucfirst($roleName), 'is_system' => true]);

        return User::query()->create([
            'school_id' => $this->school->id,
            'role_id' => $role->id,
            'name' => 'User '.$roleName,
            'email' => $roleName.'-nav@example.test',
            'password' => 'Password123',
            'is_active' => true,
        ]);
    }

    public function test_visible_keys_for_public_site_group_per_role(): void
    {
        $nav = app(SidebarNavigationService::class);

        foreach (['admin', 'operator'] as $allowedRole) {
            $keys = $nav->visibleKeys($this->makeUser($allowedRole));
            foreach (self::PUBLIC_SITE_KEYS as $key) {
                $this->assertContains($key, $keys, "Role {$allowedRole} harus melihat {$key}");
            }
        }

        foreach (['principal', 'teacher', 'homeroom', 'student'] as $deniedRole) {
            $keys = $nav->visibleKeys($this->makeUser($deniedRole));
            foreach (self::PUBLIC_SITE_KEYS as $key) {
                $this->assertNotContains($key, $keys, "Role {$deniedRole} tidak boleh melihat {$key}");
            }
        }
    }

    public function test_sidebar_keys_and_navigation_config_match_except_documented_exemptions(): void
    {
        $menuSource = file_get_contents(resource_path('js/lib/navigation.ts'));
        $this->assertIsString($menuSource);

        preg_match_all("/\bkey:\s*'([a-z0-9-]+)'/", $menuSource, $matches);
        $menuKeys = array_values(array_unique($matches[1]));
        $configKeys = array_keys(config('navigation.roles', []));

        // §6 pengecualian: key yang diatur kode di SidebarNavigationService, bukan config/navigation.php
        $menuExemptions = [
            'home',
            'account-settings',
            'admissions-applicants',
            'admissions-selection',
            'admissions-settings',
        ];

        $missingInConfig = array_values(array_diff($menuKeys, $configKeys, $menuExemptions));
        $missingInMenu = array_values(array_diff($configKeys, $menuKeys));

        $this->assertSame([], $missingInConfig, 'Key di lib/navigation.ts yang belum ada di config/navigation.php: '.implode(', ', $missingInConfig));
        $this->assertSame([], $missingInMenu, 'Key di config/navigation.php yang tidak ada di lib/navigation.ts: '.implode(', ', $missingInMenu));
    }

    public function test_old_pengaturan_public_uris_redirect_301_with_query_string(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        $map = [
            '/pengaturan/berita' => '/situs-publik/berita',
            '/pengaturan/galeri' => '/situs-publik/galeri',
            '/pengaturan/pusat-unduh' => '/situs-publik/pusat-unduh',
            '/pengaturan/zona-integritas' => '/situs-publik/zona-integritas',
            '/pengaturan/struktur-organisasi' => '/situs-publik/struktur-organisasi',
            '/pengaturan/portal-publik' => '/situs-publik/halaman',
        ];

        foreach ($map as $old => $new) {
            $response = $this->get($old.'?page=2&tab=aktif');
            $response->assertStatus(301);
            $response->assertRedirect($new.'?page=2&tab=aktif');
        }
    }

    public function test_principal_menu_labels_remain_unchanged(): void
    {
        $menuSource = file_get_contents(resource_path('js/lib/navigation.ts'));
        $this->assertIsString($menuSource);

        foreach ([
            "reports: 'Rapor Siswa'",
            "'assessment-analytics': 'Statistik'",
            "reporting: 'Pusat Laporan'",
            "'teacher-performance': 'Kinerja Guru'",
            "communication: 'Pengumuman'",
            "'communication-chat': 'Kalender'",
            "'attendance-report': 'Rekap Absensi'",
        ] as $expectedSnippet) {
            $this->assertStringContainsString($expectedSnippet, $menuSource);
        }
    }

    public function test_placeholder_routes_return_200_for_admin_and_403_for_teacher(): void
    {
        $admin = $this->makeUser('admin');
        $teacher = $this->makeUser('teacher');

        foreach ([
            '/situs-publik/halaman' => 'Core/PublicContent/PagesIndex',
            '/situs-publik/video' => 'Core/PublicContent/Videos',
            '/situs-publik/katalog-layanan' => 'Core/PublicContent/ServiceCatalog',
            '/situs-publik/riwayat' => 'Core/PublicContent/History',
        ] as $uri => $component) {
            $this->actingAs($admin)->get($uri)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));

            $this->actingAs($teacher)->get($uri)->assertForbidden();
        }
    }
}
