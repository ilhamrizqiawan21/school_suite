<?php

declare(strict_types=1);

namespace App\Modules\Core\Infrastructure\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    use HasFactory;

    /** @var array<string, array{label: string, description: string, tint: float, hero_variant_default: string}> */
    private const PUBLIC_THEME_PRESETS = [
        'editorial' => [
            'label' => 'Editorial',
            'description' => 'Nuansa lembut dan bersih untuk cerita sekolah (warna mengikuti Warna dasar sekolah).',
            'tint' => 2.5,
            'hero_variant_default' => 'collage',
        ],
        'institutional' => [
            'label' => 'Institutional',
            'description' => 'Nuansa tenang dan tepercaya untuk profil formal (warna mengikuti Warna dasar sekolah).',
            'tint' => 4.0,
            'hero_variant_default' => 'single',
        ],
        'campus' => [
            'label' => 'Campus',
            'description' => 'Nuansa lebih berkarakter untuk komunitas belajar (warna mengikuti Warna dasar sekolah).',
            'tint' => 6.0,
            'hero_variant_default' => 'collage',
        ],
    ];

    private const PUBLIC_HERO_VARIANTS = [
        'collage' => 'Kolase foto',
        'single' => 'Satu foto fokus',
        'minimal' => 'Minimal dengan overlay',
    ];

    protected $table = 'schools';

    protected $fillable = [
        'name',
        'legal_name',
        'npsn',
        'level',
        'school_status',
        'accreditation',
        'address',
        'phone',
        'email',
        'principal_name',
        'website',
        'timezone',
        'vision',
        'mission',
        'about',
        'principal_message',
        'logo_path',
        'favicon_path',
        'settings',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    /** @return list<array{value: string, label: string, description: string, tint: float}> */
    public static function publicThemePresetOptions(): array
    {
        $options = [];

        foreach (self::PUBLIC_THEME_PRESETS as $value => $preset) {
            $options[] = [
                'value' => $value,
                'label' => $preset['label'],
                'description' => $preset['description'],
                'tint' => $preset['tint'],
            ];
        }

        return $options;
    }

    /** @return list<array{value: string, label: string}> */
    public static function publicHeroVariantOptions(): array
    {
        return array_map(
            static fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys(self::PUBLIC_HERO_VARIANTS),
            self::PUBLIC_HERO_VARIANTS
        );
    }

    /** @return array<string, mixed> */
    public function adminTheme(): array
    {
        $theme = array_replace([
            'primary' => '#3157a4', 'accent' => '#fbc128', 'success' => '#047857',
            'warning' => '#b45309', 'danger' => '#b91c1c',
            'font' => 'system', 'radius' => 8, 'density' => 'comfortable', 'navigation_default' => 'active',
        ], is_array(data_get($this->settings, 'admin_theme')) ? $this->settings['admin_theme'] : []);

        return [...$theme, 'primary' => $this->baseColor() ?? $theme['primary']];
    }

    /** Warna dasar sekolah: satu sumber untuk portal, login, dan panel. */
    private function baseColor(): ?string
    {
        $color = data_get($this->settings, 'theme_primary');

        return is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1 ? $color : null;
    }

    public function publicTheme(): array
    {
        $settings = $this->settings ?? [];
        $publicTheme = data_get($settings, 'public_theme', []);
        $selectedPreset = data_get($publicTheme, 'preset');
        $preset = is_string($selectedPreset) && array_key_exists($selectedPreset, self::PUBLIC_THEME_PRESETS)
            ? $selectedPreset
            : 'editorial';
        $presetConfig = self::PUBLIC_THEME_PRESETS[$preset];

        // Satu sumber warna: primary dari Warna dasar sekolah, accent dari admin_theme.accent.
        $primary = $this->baseColor() ?? '#3157a4';

        $adminTheme = $this->adminTheme();
        $accent = is_string($adminTheme['accent'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $adminTheme['accent']) === 1
            ? $adminTheme['accent']
            : '#fbc128';

        $heroVariant = data_get($publicTheme, 'hero_variant');
        $hero = static fn (string $key): ?string => is_string(data_get($publicTheme, $key)) && trim((string) data_get($publicTheme, $key)) !== ''
            ? trim((string) data_get($publicTheme, $key))
            : null;

        return [
            'preset' => $preset,
            'tint' => $presetConfig['tint'],
            'use_identity_color' => (bool) data_get($publicTheme, 'use_identity_color', true),
            'primary' => $primary,
            'accent' => $accent,
            'hero_variant' => is_string($heroVariant) && array_key_exists($heroVariant, self::PUBLIC_HERO_VARIANTS)
                ? $heroVariant
                : $presetConfig['hero_variant_default'],
            'sections' => [
                'explore' => data_get($publicTheme, 'show_explore', true) !== false,
                'news' => data_get($publicTheme, 'show_news', true) !== false,
                'gallery' => data_get($publicTheme, 'show_gallery', true) !== false,
            ],
            'hero' => [
                'title' => $hero('hero_title'),
                'accent' => $hero('hero_accent'),
                'primary_label' => $hero('hero_primary_label'),
                'secondary_label' => $hero('hero_secondary_label'),
            ],
        ];
    }

    public function publicBrandingUrl(string $kind): ?string
    {
        if (! in_array($kind, ['logo', 'favicon'], true)) {
            throw new \InvalidArgumentException('Unsupported branding asset.');
        }
        $path = $kind === 'logo' ? $this->logo_path : $this->favicon_path;

        return $path ? route('branding.school', [$this, $kind, 'v' => substr(hash('sha256', $path), 0, 12)]) : null;
    }

    public function publicContentRegistry(): array
    {
        $content = data_get($this->settings, 'public_content', []);
        $content = is_array($content) ? $content : [];
        $defaults = self::defaultPublicContentBlocks($this);
        $published = $defaults;
        foreach (is_array($content['published'] ?? null) ? $content['published'] : [] as $id => $fields) {
            if (isset($defaults[$id]) && is_array($fields)) {
                $published[$id] = array_replace($defaults[$id], $fields);
            }
        }
        $draft = $published;
        foreach (is_array($content['draft'] ?? null) ? $content['draft'] : [] as $id => $fields) {
            if (isset($defaults[$id]) && is_array($fields)) {
                $draft[$id] = array_replace($published[$id], $fields);
            }
        }

        if (! app()->environment(['local', 'testing'])) {
            $published['shell.options']['hide_demo_fallbacks'] = true;
            $draft['shell.options']['hide_demo_fallbacks'] = true;
        }

        return [
            'published' => $published, 'draft' => $draft,
            'revision' => (int) ($content['revision'] ?? 0),
            'revisions' => is_array($content['revisions'] ?? null) ? array_values($content['revisions']) : [],
            'scheduled' => is_array($content['scheduled'] ?? null) ? $content['scheduled'] : null,
            'status' => (string) ($content['status'] ?? 'published'),
        ];
    }

    public function publishedPublicContentBlocks(): array
    {
        return array_map(
            static fn (array $block): array => ($block['visible'] ?? true) === false
                ? ['id' => $block['id'], 'visible' => false] : $block,
            $this->publicContentRegistry()['published'],
        );
    }

    public function compactPublicContentBlocks(array $blocks): array
    {
        $defaults = self::defaultPublicContentBlocks($this);
        foreach ($blocks as $id => $fields) {
            if (! str_starts_with($id, 'copy.')) {
                continue;
            }
            $changes = array_filter($fields, fn ($value, $field) => $field !== 'id' && $value !== ($defaults[$id][$field] ?? null), ARRAY_FILTER_USE_BOTH);
            if ($changes === []) {
                unset($blocks[$id]);
            } else {
                $blocks[$id] = ['id' => $id, ...$changes];
            }
        }

        return $blocks;
    }

    /**
     * Default structured content blocks with stable IDs for public pages (AP-04.02, AP-04.12).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defaultPublicContentBlocks(?self $school = null): array
    {
        $schoolName = $school?->name ?: 'Madrasah';
        $accreditation = $school?->accreditation ?: 'belum diisi';

        $blocks = [
            'home.hero' => [
                'id' => 'home.hero',
                'visible' => true,
                'badge_primary' => 'Sekolah Riset & Adiwiyata',
                'badge_secondary' => 'Zona Integritas',
                'headline_prefix' => 'Mencetak Generasi',
                'headline_highlight' => 'Cerdas, Berkarakter',
                'headline_suffix' => ', dan Berintegritas',
                'description' => sprintf(
                    'Selamat datang di Portal Resmi %s. Lembaga pendidikan Islam modern terakreditasi "%s" yang menghadirkan integrasi kedalaman ilmu syar\'i, sains teknologi abad 21, serta layanan digital terpadu.',
                    $schoolName,
                    $accreditation,
                ),
                'cta_ppdb_label' => 'Daftar PPDB',
                'cta_ptsp_label' => 'PTSP Online',
                'cta_lapor_label' => 'Siap Lapor',
                'cta_lacak_label' => 'Lacak Berkas',
                'cta_ppdb_icon' => 'fa-solid fa-graduation-cap',
                'cta_ptsp_icon' => 'fa-solid fa-stamp',
                'cta_lapor_icon' => 'fa-solid fa-shield-heart',
                'cta_lacak_icon' => 'fa-solid fa-magnifying-glass',
                'integrity_commitment' => '100%',
            ],
            'home.welcome' => [
                'id' => 'home.welcome',
                'visible' => true,
                'badge' => 'Sambutan Kepala Madrasah',
                'title' => 'Meneguhkan Eksistensi Madrasah Unggul: Berakar pada Nilai Keislaman, Bertumbuh dalam Sains & Teknologi, dan Mendunia dengan Karakter Mulia',
                'greeting' => 'Assalamu\'alaikum Warahmatullahi Wabarakatuh.',
                'lead' => 'Selamat datang di portal resmi madrasah.',
            ],
            'home.zi' => [
                'id' => 'home.zi',
                'visible' => true,
                'badge' => 'MENUJU WILAYAH BEBAS DARI KORUPSI (WBK & WBBM)',
                'title_prefix' => 'Komitmen Pelayanan Bersih,',
                'title_highlight' => 'Transparan & Berintegritas',
                'subtitle' => sprintf(
                    '%s berkomitmen menyelenggarakan tata kelola madrasah yang bebas dari korupsi, kolusi, nepotisme, dan gratifikasi serta memberikan pelayanan publik yang prima dan ramah bagi seluruh santri, wali murid, dan masyarakat.',
                    $schoolName,
                ),
            ],
            'home.services' => [
                'id' => 'home.services',
                'visible' => true,
                'eyebrow' => 'TRANSFORMASI DIGITAL KEMENAG',
                'title' => 'Layanan Terpadu Satu Pintu (PTSP)',
                'subtitle' => 'Permudah pengurusan administrasi siswa, alumni, dan orang tua secara daring tanpa antre.',
            ],
            'home.notice' => [
                'id' => 'home.notice',
                'visible' => false,
                'eyebrow' => 'Pengumuman sekolah',
                'title' => 'Informasi terbaru untuk warga sekolah',
                'message' => 'Gunakan bagian ini untuk menyampaikan pengumuman publik yang singkat dan terjadwal.',
                'variant' => 'info',
                'link_label' => '',
                'link_url' => '',
                'dismissible' => true,
                'starts_at' => '',
                'ends_at' => '',
            ],
            'home.programs' => [
                'id' => 'home.programs',
                'visible' => true,
                'eyebrow' => 'Pilihan Konsentrasi Belajar',
                'title' => 'Peminatan & Kurikulum Merdeka',
                'subtitle' => 'Memberikan ruang eksplorasi bakat, minat, dan proyek penguatan profil pelajar rahmatan lil \'alamin.',
            ],
            'school.programs' => [
                'id' => 'school.programs',
                'visible' => true,
                'title' => 'Program dan fasilitas pilihan',
                'subtitle' => 'Informasi program, ruang belajar, dan kegiatan yang diterbitkan sekolah.',
                'items' => [['id' => 'program-item-1', 'title' => '', 'description' => '', 'image_url' => '', 'link' => '']],
            ],
            'school.student_life' => [
                'id' => 'school.student_life',
                'visible' => true,
                'title' => 'Kegiatan dan pembinaan siswa',
                'subtitle' => 'Informasi kesiswaan yang telah disetujui untuk dipublikasikan.',
                'show_student_names' => false,
                'items' => [['id' => 'student-life-item-1', 'title' => '', 'description' => '', 'image_url' => '', 'link' => '']],
            ],
            'home.facilities' => [
                'id' => 'home.facilities',
                'visible' => true,
                'eyebrow' => 'Lingkungan Belajar Asri',
                'title' => 'Sarana & Prasarana Madrasah',
            ],
            'home.news' => [
                'id' => 'home.news',
                'visible' => true,
                'empty_message' => 'Belum ada konten yang diterbitkan.',
                'eyebrow' => 'Kabar Madrasah',
                'title' => 'Warta & Agenda Terkini',
            ],
            'home.achievements' => [
                'id' => 'home.achievements',
                'visible' => true,
                'empty_message' => 'Belum ada prestasi yang diterbitkan.',
                'eyebrow' => 'Tradisi Juara Siswa Banua',
                'title' => 'Prestasi Gemilang Siswa',
                'subtitle' => 'Capaian membanggakan siswa dalam bidang sains riset, seni kaligrafi, tilawah Al-Qur\'an, olahraga, dan keagamaan.',
            ],
            'home.gallery' => [
                'id' => 'home.gallery',
                'visible' => true,
                'eyebrow' => 'Ilustrasi Aktivitas',
                'title' => 'Galeri & Kegiatan Madrasah',
                'subtitle' => 'Kilas balik suasana belajar, pembiasaan religius, dan kegiatan kesiswaan santri & siswa.',
            ],
            'home.ppdb' => [
                'id' => 'home.ppdb',
                'visible' => true,
                'badge' => 'Penerimaan Peserta Didik Baru',
                'title' => sprintf('Terima Kasih atas Antusiasme & Kepercayaan Menuju %s', $schoolName),
                'subtitle' => 'Lihat jadwal dan jalur pendaftaran, pantau hasil seleksi, atau periksa informasi daftar ulang di portal PPDB.',
            ],
            'home.contact' => [
                'id' => 'home.contact',
                'visible' => true,
                'eyebrow' => 'Hubungi Kami',
                'subtitle' => 'Kami siap melayani kebutuhan informasi pendidikan putra-putri Anda. Silakan berkunjung pada hari dan jam kerja madrasah.',
            ],
            'profile.values' => [
                'id' => 'profile.values',
                'visible' => true,
                'title' => '5 Nilai Budaya Kerja Kementerian Agama',
                'subtitle' => sprintf('Pondasi karakter dan integritas seluruh aparatur, pendidik, dan tenaga kependidikan %s.', $schoolName),
            ],
            'profile.pillars' => [
                'id' => 'profile.pillars',
                'visible' => true,
                'title' => sprintf('4 Pilar Keunggulan %s', $schoolName),
            ],
            'shell.options' => [
                'id' => 'shell.options',
                'visible' => true,
                'hide_demo_fallbacks' => true,
                'ptsp_ticker_text' => 'Kini pengurusan permohonan surat keterangan aktif, legalisir, mutasi siswa, dan rekomendasi beasiswa dapat diajukan secara online melalui portal PTSP.',
            ],
            'shell.footer' => [
                'id' => 'shell.footer',
                'visible' => true,
                'tagline' => 'Madrasah Aliyah Negeri unggulan yang mengedepankan pendidikan berbasis adiwiyata, karakter islami, dan riset sains teknologi modern.',
                'copyright_notice' => 'Hak Cipta Dilindungi Undang-Undang.',
            ],
            'ptsp.hero' => [
                'id' => 'ptsp.hero',
                'visible' => true,
                'label' => 'PTSP Digital & Layanan Akademik',
                'use_custom_title' => false,
                'title' => sprintf('Pelayanan Terpadu Satu Pintu %s', $schoolName),
                'subtitle' => 'Pengajuan surat keterangan, rekomendasi, serta layanan administrasi masyarakat & wali siswa secara terpadu.',
                'about_title' => 'Sekilas Tentang PTSP',
                'about_description' => sprintf(
                    'PTSP (Pelayanan Terpadu Satu Pintu) adalah pusat layanan administrasi dan persuratan resmi %s yang menyatukan permohonan surat keterangan siswa, wali murid, alumni, dan masyarakat dalam satu pintu dengan nomor resi dan pelacakan transparan.',
                    $schoolName,
                ),
            ],
            'external_letter.hero' => [
                'id' => 'external_letter.hero',
                'visible' => true,
                'badge' => 'Agenda Persuratan Tata Usaha',
                'title' => 'Layanan Penerimaan',
                'highlight' => 'Surat Dinas Eksternal',
                'lead' => sprintf(
                    'Saluran resmi penyampaian surat dinas, undangan, permohonan kerja sama, maupun pemberitahuan dari instansi pemerintah, swasta, dan mitra masyarakat ke Tata Usaha %s.',
                    $schoolName,
                ),
                'standard_badge' => 'Standar Pelayanan: Konfirmasi Penerimaan & Disposisi 1–2 Hari Kerja',
            ],
            'guestbook.hero' => [
                'id' => 'guestbook.hero',
                'visible' => true,
                'label' => 'Resepsionis & Buku Tamu Digital',
                'greeting' => 'Ahlan wa Sahlan / Selamat Datang',
                'title' => sprintf('Buku Tamu Digital %s', $schoolName),
                'description' => 'Silakan isi formulir registrasi kunjungan di bawah ini sebelum menuju ruang layanan atau menemui pejabat/pendidik di lingkungan sekolah.',
                'reception_hours' => data_get($school?->settings, 'service_hours') ?: 'Senin–Jumat, 07.30–15.00',
            ],
            'student_permit.hero' => [
                'id' => 'student_permit.hero',
                'visible' => true,
                'badge' => 'Layanan Resmi Perizinan Siswa',
                'title' => 'Surat Izin Siswa Online',
                'academic_year_label' => 'TA 2026/2027',
                'description' => 'Layanan permohonan izin tidak masuk sekolah (Sakit / Kepentingan Keluarga) resmi yang diajukan oleh Orang Tua / Wali Siswa secara online, cepat, dan disertai tanda tangan digital sah.',
            ],
            'mutation.hero' => [
                'id' => 'mutation.hero',
                'visible' => true,
                'badge' => 'Layanan Mutasi Siswa Online',
                'academic_year_label' => 'Tahun Pelajaran 2026/2027',
                'description' => 'Informasi alur prosedur & formulir permohonan mutasi masuk dan mutasi keluar siswa secara online.',
            ],
            'graduation.hero' => [
                'id' => 'graduation.hero',
                'visible' => true,
                'badge' => 'Pengumuman Kelulusan Resmi',
                'academic_year_label' => '2026/2027',
                'description' => 'Layanan resmi pengecekan status kelulusan peserta didik dan pengunduhan Surat Keterangan Lulus (SKL) digital mandiri secara online.',
            ],
            'legalization.hero' => [
                'id' => 'legalization.hero',
                'visible' => true,
                'badge' => 'Layanan Legalisir Ijazah Online',
                'academic_year_label' => 'Tahun Pelajaran 2026/2027',
                'description' => 'Formulir Permohonan Legalisir, Pembuatan Surat Kuasa & SPTJM dengan Tanda Tangan Digital Langsung secara online.',
            ],
            'complaint.hero' => [
                'id' => 'complaint.hero',
                'visible' => true,
                'pill_label' => 'Whistleblowing & Layanan Aspirasi Terpadu',
                'pill_accent' => '100% Bebas Intimidasi',
                'headline' => 'Suara Anda Lindungi Madrasah.',
                'headline_highlight' => 'Laporkan Kendala & Sampaikan Ide.',
                'lead' => sprintf(
                    'Saluran pengaduan resmi %s. Tangani perundungan, sarana belajar, ketertiban, dan layanan madrasah secara aman dengan opsi Kirim Sebagai Anonim.',
                    $schoolName,
                ),
            ],
            'alumni.hero' => [
                'id' => 'alumni.hero',
                'visible' => true,
                'badge' => 'OFFICIAL ALUMNI NETWORK & CAREER HUB',
                'title' => 'Temu Silaturahmi,',
                'highlight' => 'Keluarga Besar Alumni',
                'description' => sprintf(
                    'Wadah resmi penelusuran lulusan (tracer study), jejaring karir profesional, peluang beasiswa perguruan tinggi, bursa kerja aktif, dan kontribusi nyata bagi almamater tercinta %s.',
                    $schoolName,
                ),
            ],
            'admissions.hero' => [
                'id' => 'admissions.hero',
                'visible' => true,
                'open_badge' => 'Pendaftaran dibuka',
                'closed_badge' => 'Pendaftaran belum dibuka',
                'open_title' => 'Penerimaan siswa baru sedang dibuka.',
                'closed_title' => 'Penerimaan siswa baru belum dibuka.',
                'period_eyebrow' => 'Informasi SPMB',
                'period_title' => 'Periode dan jalur penerimaan.',
            ],
            'tracking.hero' => [
                'id' => 'tracking.hero',
                'visible' => true,
                'label' => 'PUSAT LAYANAN INFORMASI & PELACAKAN RESMI',
                'title' => 'Pusat Lacak Status Layanan Terpadu',
                'subtitle' => 'Lacak progres seluruh permohonan online Anda secara transparan dan realtime dengan memasukkan Nomor Tiket atau Kode Registrasi Pengajuan beserta PIN Verifikasi.',
                'keywords_hint' => 'No. Tiket • Kode Resi • PIN Verifikasi',
                'placeholder' => 'Contoh: PTSP-2026..., IZN-2026..., MUT-2026..., LEG-2026..., ADU-2026...',
            ],
        ];

        return array_replace($blocks, config('public_content.blocks', []));
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'school_id');
    }

    /**
     * @return HasMany<SchoolGalleryPhoto, $this>
     */
    public function galleryPhotos(): HasMany
    {
        return $this->hasMany(SchoolGalleryPhoto::class, 'school_id')->orderBy('sort_order')->orderByDesc('created_at');
    }

    /** @return HasMany<SchoolGalleryAlbum, $this> */
    public function galleryAlbums(): HasMany
    {
        return $this->hasMany(SchoolGalleryAlbum::class, 'school_id')->orderBy('sort_order')->orderByDesc('created_at');
    }

    /** @return HasMany<SchoolOrganizationMember, $this> */
    public function organizationMembers(): HasMany
    {
        return $this->hasMany(SchoolOrganizationMember::class, 'school_id')->orderBy('sort_order')->orderBy('name');
    }
}
