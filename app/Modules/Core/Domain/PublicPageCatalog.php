<?php

declare(strict_types=1);

namespace App\Modules\Core\Domain;

/**
 * Katalog halaman situs publik dan daftar kode layanan untuk panel admin Situs Publik.
 */
final class PublicPageCatalog
{
    /**
     * @return list<array{slug: string, label: string, url: string, has_seo: bool, description: string}>
     */
    public static function pages(): array
    {
        return [
            ['slug' => 'home', 'label' => 'Beranda', 'url' => '/', 'has_seo' => true, 'description' => 'Halaman utama portal publik sekolah.'],
            ['slug' => 'profile', 'label' => 'Profil Sekolah', 'url' => '/profil-sekolah', 'has_seo' => true, 'description' => 'Visi, misi, nilai, dan pilar keunggulan sekolah.'],
            ['slug' => 'programs', 'label' => 'Akademik & Fasilitas', 'url' => '/akademik-fasilitas', 'has_seo' => true, 'description' => 'Peminatan, program unggulan, dan fasilitas belajar.'],
            ['slug' => 'student-life', 'label' => 'Kesiswaan & Prestasi', 'url' => '/kesiswaan-prestasi', 'has_seo' => true, 'description' => 'Kegiatan pembinaan siswa dan ekstrakurikuler.'],
            ['slug' => 'achievements', 'label' => 'Prestasi', 'url' => '/prestasi', 'has_seo' => true, 'description' => 'Capaian prestasi siswa dan sekolah.'],
            ['slug' => 'teachers', 'label' => 'Direktori GTK', 'url' => '/direktori-gtk', 'has_seo' => true, 'description' => 'Direktori guru dan tenaga kependidikan.'],
            ['slug' => 'contact', 'label' => 'Kontak', 'url' => '/kontak', 'has_seo' => true, 'description' => 'Informasi kontak, alamat, jam layanan, dan peta.'],
            ['slug' => 'news', 'label' => 'Berita', 'url' => '/berita', 'has_seo' => true, 'description' => 'Arsip berita, agenda, dan pengumuman.'],
            ['slug' => 'gallery', 'label' => 'Galeri Foto', 'url' => '/galeri', 'has_seo' => true, 'description' => 'Album foto kegiatan sekolah.'],
            ['slug' => 'videos', 'label' => 'Galeri Video', 'url' => '/galeri/video', 'has_seo' => true, 'description' => 'Koleksi video kegiatan sekolah.'],
            ['slug' => 'downloads', 'label' => 'Pusat Unduh', 'url' => '/pusat-unduh', 'has_seo' => true, 'description' => 'Dokumen resmi, formulir, dan panduan.'],
            ['slug' => 'integrity', 'label' => 'Zona Integritas', 'url' => '/zona-integritas', 'has_seo' => true, 'description' => 'Komitmen WBK/WBBM dan survei IKM.'],
            ['slug' => 'perpustakaan', 'label' => 'Perpustakaan', 'url' => '/perpustakaan', 'has_seo' => true, 'description' => 'Portal informasi perpustakaan sekolah.'],
            ['slug' => 'services', 'label' => 'E-Layanan', 'url' => '/e-layanan', 'has_seo' => true, 'description' => 'Daftar layanan daring terpadu untuk siswa, wali, dan alumni.'],
            ['slug' => 'shell', 'label' => 'Kerangka Situs', 'url' => '/', 'has_seo' => false, 'description' => 'Navigasi dan footer portal publik.'],
        ];
    }

    /** @return ?array{slug: string, label: string, url: string, has_seo: bool, description: string} */
    public static function find(string $slug): ?array
    {
        foreach (self::pages() as $page) {
            if ($page['slug'] === $slug) {
                return $page;
            }
        }

        return null;
    }

    public static function sourceCategory(string $type, string $key = ''): string
    {
        if ($type === PublicSectionType::COLLECTION->value) {
            return 'auto';
        }
        if ($type === PublicSectionType::CONFIG->value || in_array($key, ['welcome', 'footer', 'contact'], true)) {
            return 'identity';
        }

        return 'manual';
    }

    /** @return array<string, string> */
    public static function defaultServices(): array
    {
        return [
            'ptsp' => 'Pelayanan Terpadu Satu Pintu (PTSP)',
            'legalization' => 'Legalisir Ijazah & Dokumen',
            'external_letter' => 'Pengajuan Surat Dinas Masuk',
            'student_permit' => 'Izin Siswa',
            'mutation' => 'Mutasi Siswa',
            'graduation' => 'Layanan Kelulusan & SKL',
            'power_of_attorney' => 'Surat Kuasa Pengambilan Dokumen',
            'complaint' => 'Layanan Pengaduan Masyarakat',
            'guestbook' => 'Buku Tamu Digital',
            'ppdb' => 'Penerimaan Peserta Didik Baru (SPMB)',
            'library' => 'Perpustakaan Digital',
            'tracking' => 'Pelacakan Berkas Terpadu',
            'verification' => 'Verifikasi Dokumen Resmi',
        ];
    }
}
