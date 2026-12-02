<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Core\Application\Services\RolePermissionRegistryService;
use App\Modules\Core\Infrastructure\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use LogicException;

/**
 * Seeder minimum untuk instalasi kosong produksi:
 * - Sinkronisasi role & permission baku
 * - Satu record School kosong/minimal (identitas diisi admin lewat panel)
 * - Satu akun admin awal dari environment variable
 */
class InitialSchoolSeeder extends Seeder
{
    public function run(): void
    {
        $roles = app(RolePermissionRegistryService::class)->syncSystemRolesAndPermissions();

        $school = School::query()->orderBy('id')->first();

        if ($school === null) {
            $school = School::create([
                'npsn' => (string) env('INITIAL_SCHOOL_NPSN', '00000000'),
                'name' => (string) env('INITIAL_SCHOOL_NAME', 'Nama Sekolah'),
                'level' => (string) env('INITIAL_SCHOOL_LEVEL', 'MA'),
                'timezone' => (string) env('INITIAL_SCHOOL_TIMEZONE', config('app.timezone', 'Asia/Makassar')),
                'settings' => [
                    'public_theme' => [
                        'preset' => config('public_portal.theme') === 'madrasah' ? 'madrasah' : 'default',
                    ],
                ],
            ]);
        }

        $adminEmail = trim((string) env('INITIAL_ADMIN_EMAIL', 'admin@sekolah.sch.id'));
        $adminPassword = (string) (env('INITIAL_ADMIN_PASSWORD') ?: env('PILOT_DEFAULT_PASSWORD') ?: '');

        if ($adminPassword === '' && ! app()->isProduction()) {
            $adminPassword = 'ChangeMeAdmin2026!';
        }

        if (strlen($adminPassword) < 12) {
            throw new LogicException('INITIAL_ADMIN_PASSWORD wajib diisi minimal 12 karakter untuk instalasi produksi.');
        }

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'school_id' => $school->id,
                'role_id' => $roles['admin']->id,
                'username' => trim((string) env('INITIAL_ADMIN_USERNAME', 'admin')),
                'name' => trim((string) env('INITIAL_ADMIN_NAME', 'Administrator Sekolah')),
                'password' => Hash::make($adminPassword),
                'must_change_password' => true,
                'is_active' => true,
            ],
        );
    }
}
