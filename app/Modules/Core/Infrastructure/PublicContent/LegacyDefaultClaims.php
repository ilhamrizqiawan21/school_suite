<?php

declare(strict_types=1);

namespace App\Modules\Core\Infrastructure\PublicContent;

/**
 * Teks bawaan halaman publik sebelum 2026-12-26 yang memuat klaim tanpa data sekolah.
 * Dipakai untuk mengenali salinannya di database; jangan ditampilkan ke publik.
 * `{school}` dan `{accreditation}` diisi dengan data sekolah saat pencocokan.
 */
final class LegacyDefaultClaims
{
    public const PRAYER_TIMES = [
        'Subuh' => '04:45', 'Dzuhur' => '12:10', 'Ashar' => '15:25', 'Maghrib' => '18:15', 'Isya' => '19:25',
    ];

    private const BLOCKS = [
        'home.hero' => [
            'badge_primary' => 'Sekolah Riset & Adiwiyata',
            'badge_secondary' => 'Zona Integritas',
            'description' => 'Selamat datang di Portal Resmi {school}. Lembaga pendidikan Islam modern terakreditasi "{accreditation}" yang menghadirkan integrasi kedalaman ilmu syar\'i, sains teknologi abad 21, serta layanan digital terpadu.',
            'integrity_commitment' => '100%',
        ],
        'home.welcome' => [
            'title' => 'Meneguhkan Eksistensi Madrasah Unggul: Berakar pada Nilai Keislaman, Bertumbuh dalam Sains & Teknologi, dan Mendunia dengan Karakter Mulia',
            'lead' => 'Selamat datang di portal resmi madrasah.',
        ],
        'home.zi' => [
            'badge' => 'MENUJU WILAYAH BEBAS DARI KORUPSI (WBK & WBBM)',
            'title_prefix' => 'Komitmen Pelayanan Bersih,',
            'title_highlight' => 'Transparan & Berintegritas',
            'subtitle' => '{school} berkomitmen menyelenggarakan tata kelola madrasah yang bebas dari korupsi, kolusi, nepotisme, dan gratifikasi serta memberikan pelayanan publik yang prima dan ramah bagi seluruh santri, wali murid, dan masyarakat.',
        ],
        'home.services' => [
            'eyebrow' => 'TRANSFORMASI DIGITAL KEMENAG',
            'subtitle' => 'Permudah pengurusan administrasi siswa, alumni, dan orang tua secara daring tanpa antre.',
        ],
        'home.programs' => [
            'eyebrow' => 'Pilihan Konsentrasi Belajar',
            'title' => 'Peminatan & Kurikulum Merdeka',
            'subtitle' => 'Memberikan ruang eksplorasi bakat, minat, dan proyek penguatan profil pelajar rahmatan lil \'alamin.',
        ],
        'home.facilities' => [
            'eyebrow' => 'Lingkungan Belajar Asri',
        ],
        'home.achievements' => [
            'eyebrow' => 'Tradisi Juara Siswa Banua',
            'title' => 'Prestasi Gemilang Siswa',
            'subtitle' => 'Capaian membanggakan siswa dalam bidang sains riset, seni kaligrafi, tilawah Al-Qur\'an, olahraga, dan keagamaan.',
        ],
        'home.gallery' => [
            'eyebrow' => 'Ilustrasi Aktivitas',
            'subtitle' => 'Kilas balik suasana belajar, pembiasaan religius, dan kegiatan kesiswaan santri & siswa.',
        ],
        'home.ppdb' => [
            'title' => 'Terima Kasih atas Antusiasme & Kepercayaan Menuju {school}',
        ],
        'profile.pillars' => [
            'title' => '4 Pilar Keunggulan {school}',
        ],
        'shell.footer' => [
            'tagline' => 'Madrasah Aliyah Negeri unggulan yang mengedepankan pendidikan berbasis adiwiyata, karakter islami, dan riset sains teknologi modern.',
        ],
        'external_letter.hero' => [
            'standard_badge' => 'Standar Pelayanan: Konfirmasi Penerimaan & Disposisi 1–2 Hari Kerja',
        ],
        'guestbook.hero' => [
            'reception_hours' => 'Senin–Jumat, 07.30–15.00',
        ],
        'student_permit.hero' => [
            'academic_year_label' => 'TA 2026/2027',
        ],
        'mutation.hero' => [
            'academic_year_label' => 'Tahun Pelajaran 2026/2027',
        ],
        'graduation.hero' => [
            'academic_year_label' => '2026/2027',
        ],
        'legalization.hero' => [
            'academic_year_label' => 'Tahun Pelajaran 2026/2027',
        ],
        'complaint.hero' => [
            'pill_accent' => '100% Bebas Intimidasi',
        ],
        'tracking.hero' => [
            'subtitle' => 'Lacak progres seluruh permohonan online Anda secara transparan dan realtime dengan memasukkan Nomor Tiket atau Kode Registrasi Pengajuan beserta PIN Verifikasi.',
        ],
    ];

    /** @return array<string, array<string, string>> */
    public static function blocksFor(string $schoolName, ?string $accreditation): array
    {
        $replace = ['{school}' => $schoolName ?: 'Madrasah', '{accreditation}' => $accreditation ?: 'belum diisi'];

        return array_map(
            static fn (array $fields): array => array_map(static fn (string $text): string => strtr($text, $replace), $fields),
            self::BLOCKS,
        );
    }
}
