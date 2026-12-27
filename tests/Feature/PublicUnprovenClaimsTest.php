<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Core\Infrastructure\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman publik tidak boleh menyatakan prestasi, akreditasi, jumlah, jaminan,
 * jam, atau program yang tidak berasal dari data sekolah.
 */
class PublicUnprovenClaimsTest extends TestCase
{
    use RefreshDatabase;

    private const PATHS = [
        '/', '/profil-sekolah', '/direktori-gtk', '/berita', '/prestasi', '/galeri', '/galeri/video',
        '/akademik-fasilitas', '/kontak', '/perpustakaan', '/perpustakaan/portal', '/pusat-unduh',
        '/zona-integritas', '/ppdb', '/e-layanan', '/lacak', '/alumni', '/layanan/ptsp',
        '/layanan/legalisir', '/layanan/izin-siswa', '/layanan/mutasi', '/layanan/kelulusan',
        '/layanan/lapor', '/layanan/buku-tamu', '/layanan/surat-dinas',
    ];

    private const CLAIMS = [
        'prestasi' => '/Medali Emas|\bKSM\b|Tradisi Juara|Juara \d|Prestasi Gemilang|Prestasi Unggulan/iu',
        'akreditasi' => '/A \(Unggul\)|OPAC 4\.0|terakreditasi|Status Akreditasi:? A\b/iu',
        'status lembaga' => '/\bWBK\b|\bWBBM\b|Adiwiyata|Sekolah Riset|Madrasah Unggul|Sekolah Unggul|Negeri unggulan|KemenPAN|EMIS 4\.0/iu',
        'jaminan' => '/100% ?(Bebas|Anonim|Terlindungi)|Bebas Pungli|Bebas Calo|Anti-Copy 100%|Aman (&|&amp;) Terpercaya|Bebas Pelacakan|Jaminan Whistleblower|jaminan kerahasiaan|Pelayanan Bersih/iu',
        'biaya' => '/Rp ?0,-|Bebas Biaya|\bGRATIS\b/u',
        'waktu layanan' => '/24 Jam|1-2 Hari Kerja|1–2 Hari Kerja|0\.2 Detik|maksimal 1 hari kerja|10-15 Menit/iu',
        'jumlah' => '/ribuan (koleksi|buku|e-book)|ratusan judul|\d+ Layanan Aktif|1420|\b[3-9] Judul\b/iu',
        'tanggal dan jam tetap' => '/19 November 2026|Bulan November|\b2026\/2027\b|\d{2}[:.]\d{2} WITA/u',
        'program' => '/MIPA Unggulan|Tembus Kedokteran|Beasiswa Timur Tengah|Robotik (&|&amp;) IoT|Riset Lahan Basah/iu',
        'kunci terjemahan mentah' => '/\bpublic\.[a-z]+\.[a-z_]+\b/u',
        'bukti' => '/Eviden Otentik|Pakta Integritas|Eviden SK/iu',
    ];

    /** @return array<string, array{string|null}> */
    public static function themes(): array
    {
        return ['tema madrasah' => ['madrasah'], 'tema portal' => ['portal'], 'tampilan bawaan' => [null]];
    }

    #[DataProvider('themes')]
    public function test_school_without_data_shows_no_unproven_claims(?string $theme): void
    {
        config(['public_portal.theme' => $theme]);
        School::query()->create([
            'name' => 'Sekolah Uji Netral', 'npsn' => '30990002', 'level' => 'MA', 'timezone' => 'Asia/Jakarta',
        ]);

        $found = [];
        foreach (self::PATHS as $path) {
            if ($theme !== 'madrasah' && $path === '/galeri/video') {
                continue; // Halaman video hanya ada di tema madrasah.
            }
            // Tema portal mengalihkan sebagian alamat lama; isi halaman tujuannya yang diperiksa.
            $html = (string) $this->followingRedirects()->get($path)->assertOk()->getContent();
            $found = [...$found, ...$this->claimsIn($path, html_entity_decode($html))];
        }

        $this->assertSame([], $found);
    }

    public function test_built_in_copy_and_vue_sources_contain_no_unproven_claims(): void
    {
        $sources = ['public_content.blocks' => json_encode(School::defaultPublicContentBlocks(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('js/Pages/Public'), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $sources[$file->getFilename().' ('.basename($file->getPath()).')'] = (string) file_get_contents($file->getPathname());
        }

        foreach (['LegalizationProcedure', 'MutationProcedure'] as $component) {
            $sources[$component] = (string) file_get_contents(resource_path("js/components/{$component}.vue"));
        }

        $found = [];
        foreach ($sources as $name => $text) {
            $found = [...$found, ...$this->claimsIn($name, $text)];
        }

        $this->assertSame([], $found);
    }

    public function test_school_data_is_still_shown_when_filled(): void
    {
        config(['public_portal.theme' => 'madrasah']);
        School::query()->create([
            'name' => 'Sekolah Uji Netral', 'npsn' => '30990002', 'level' => 'MA', 'timezone' => 'Asia/Jakarta',
            'accreditation' => 'Baik Sekali', 'vision' => 'Visi tertulis sekolah.', 'mission' => "Misi pertama.\nMisi kedua.",
            'settings' => ['service_hours' => 'Senin–Kamis, 08.00–14.00'],
        ]);

        $this->get('/')->assertSee('Baik Sekali')->assertSee('Senin–Kamis, 08.00–14.00');
        $this->get('/profil-sekolah')->assertSee('Baik Sekali')->assertSee('Visi tertulis sekolah.')->assertSee('Misi kedua.');
    }

    public function test_empty_profile_does_not_invent_vision_mission_or_accreditation(): void
    {
        config(['public_portal.theme' => 'madrasah']);
        School::query()->create(['name' => 'Sekolah Uji Netral', 'npsn' => '30990002', 'level' => 'MA', 'timezone' => 'Asia/Jakarta']);

        $this->get('/profil-sekolah')
            ->assertSee('Visi sekolah belum diisi.')
            ->assertSee('Misi sekolah belum diisi.')
            ->assertDontSee('Akreditasi:')
            ->assertDontSee('Pilar Keunggulan')
            ->assertDontSee('Terwujudnya Generasi');
    }

    /** @return list<string> */
    private function claimsIn(string $source, string $text): array
    {
        $found = [];
        foreach (self::CLAIMS as $kind => $pattern) {
            if (preg_match_all($pattern, $text, $matches) > 0) {
                $found[] = $source.' · '.$kind.': '.implode(', ', array_unique($matches[0]));
            }
        }

        return $found;
    }
}
