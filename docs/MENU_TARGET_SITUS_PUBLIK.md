# Peta Menu Target — Panel Admin School Suite

Tanggal: 2 Desember 2026 · Penyusun: Claude (Architect) · Pelaksana: Gemini · Menggantikan [mockup/MENU_MAP.md](mockup/MENU_MAP.md) (usang)
Dasar: ADR-0012 Addendum 1, `standar-ui-project` aturan 02 (layout & navigasi), mockup KP-00.
Status verifikasi: hasil analisis statis `SidebarNavigation.vue`, `config/navigation.php`, `route:list` (512 route). Belum diuji di browser.

## 1. Prinsip
1. **Satu sumber kebenaran menu:** `resources/js/components/SidebarNavigation.vue` (struktur) + `config/navigation.php` (hak akses per key). Setiap key di Vue wajib punya entri di config, kecuali key khusus yang dicatat di §6.
2. **Grup top-level maksimal 10 + Beranda** untuk peran terlengkap (admin). Item di dalam grup yang panjang dibagi dengan **sub-judul** (bukan submenu bersarang).
3. **Konten publik ≠ Pengaturan.** Pengaturan hanya konfigurasi akun/sistem.
4. **Hanya ubah URI, jangan nama route** saat memindahkan halaman, agar tidak memecah `route()`/Ziggy. URI lama jawab **301** ke URI baru selama satu rilis.

## 2. Struktur target (urutan topbar kiri → kanan)

| # | Grup | Ikon Lucide | Item (label · key · URI) |
|---|---|---|---|
| 0 | **Beranda** | `house` | Beranda · `home` · `/dashboard` |
| 1 | **SPMB** | `clipboard-list` | tetap 4 item: Dashboard & Laporan, Pendaftar & Verifikasi, Seleksi & Daftar Ulang, Pengaturan SPMB (key `admissions*` tidak berubah) |
| 2 | **Akademik** | `graduation-cap` | *Data Induk:* Data Siswa `students`, Buku Induk `student-ledger`, Data Guru `teachers`, Rombel/Kelas `classes` · *Kegiatan Belajar:* Jadwal Pelajaran `schedules`, Jurnal Guru `journals`, Kelas Daring `online-classes` · *Kehadiran:* Absensi Guru `teacher-attendance`, Izin & Cuti Guru `teacher-leave`, Absensi Siswa `attendance`, Rekap Absensi `attendance-report`, Kartu RFID/QR `student-cards`, Kios Presensi `attendance-kiosk` · *Siklus Siswa:* Siklus Siswa `student-lifecycle`, Mutasi `student-mutations`, Kelulusan & SKL `student-graduation`, Alumni & Tracer `alumni-moderation` · *(tanpa sub-judul)* Pengaturan Akademik `academic-settings` |
| 3 | **Pembelajaran** | `book-open` | *LMS:* Materi, Tugas, Progress Belajar · *Asesmen & CBT:* Bank Soal, Paket Soal, Berbagi Soal, Ujian/CBT (menggabungkan grup "Pembelajaran LMS" + "Asesmen & CBT"; key tidak berubah) |
| 4 | **Penilaian & Rapor** | `chart-column` | tetap 7 item: Input Nilai, Penilaian Sikap, Skema, Rapor, Analisis, Pusat Laporan, Kinerja Guru |
| 5 | **Kesiswaan** | `users` | *Wali Kelas:* Ruang Wali Kelas, Catatan Observasi & BK, Kedisiplinan & Prestasi, Verifikasi Izin Siswa · *Piket & Keamanan:* Izin Keluar Piket, Pos Jaga Satpam · *BK & Satgas:* Kasus Disiplin BK, Antrean Satgas Aduan (menggabungkan "Perwalian" + "Piket, Pos & BK", **tanpa** Kelola Perpustakaan) |
| 6 | **Komunikasi** | `message-square` | Pengumuman & Agenda, Diskusi Chat (label khusus Kepsek tetap: "Pengumuman", "Kalender") |
| 7 | **Tata Usaha** | `briefcase` | *Surat & Layanan:* Persuratan (Dashboard, Surat Masuk, Surat Keluar, Arsip), Pelayanan PTSP, Legalisir Ijazah, Buku Tamu Digital · *Kegiatan:* Tugas Staf, Proposal Kegiatan Guru, Proposal & LPJ Mandiri, Telaah Proposal & LPJ · *Aset:* Sarana & Prasarana, **Kelola Perpustakaan** `library-manage` (dipindah dari Piket, Pos & BK) |
| 8 | **Situs Publik** (baru) | `globe` | lihat §3 |
| 9 | **Pengaturan** | `settings` | Profil Saya `profile`, Keamanan `security`, Pengguna `users`, Profil Sekolah `school`, Integrasi & Kanal `integration-settings` |

Hitungan grup admin: 9 + Beranda. Peran lain melihat lebih sedikit (grup tanpa item terlihat disembunyikan, perilaku sekarang dipertahankan).

## 3. Grup "Situs Publik" (item, key, URI, route name, akses)

| Label | Key (config) | URI target | Route name | Lihat/ubah draft | Terbit |
|---|---|---|---|---|---|
| Halaman & Section | `public-pages` *(ganti nama dari `public-site-editor`)* | `/situs-publik/halaman` (+ `/{page}`) | `core.public-pages.*` baru; `core.school.public-editor` dipertahankan sebagai alias redirect | admin, operator | — |
| Berita & Prestasi | `news` | `/situs-publik/berita` | `core.news.*` (tetap) | admin, operator | langsung* |
| Galeri Foto | `gallery` | `/situs-publik/galeri` | `core.gallery.*` (tetap) | admin, operator | langsung* |
| Video | `public-videos` *(baru)* | `/situs-publik/video` | `core.public-videos.*` baru | admin, operator | langsung |
| Pusat Unduh | `downloads` | `/situs-publik/pusat-unduh` | `core.downloads.*` (tetap) | admin, operator | langsung* |
| Katalog E-Layanan | `public-service-catalog` *(baru)* | `/situs-publik/katalog-layanan` | `core.public-service-catalog.*` baru | admin, operator | langsung |
| Zona Integritas & IKM | `integrity-zone` | `/situs-publik/zona-integritas` | `core.ikm.*` (tetap) | admin, operator | langsung* |
| Struktur Organisasi | `organization` | `/situs-publik/struktur-organisasi` | `core.organization.*` (tetap) | admin, operator | langsung* |
| Riwayat & Jadwal Terbit | `public-history` *(baru)* | `/situs-publik/riwayat` | `core.public-history.*` baru | admin, operator (lihat, pulihkan ke draft) | **hanya admin** (terbit/jadwal/tarik) |

\* Koleksi domain (berita, galeri, unduhan, ZI, organisasi) sudah punya status terbit sendiri per item; tidak ikut snapshot situs.

Keputusan terkait:
- **"Prestasi" bukan menu sendiri.** Halaman publik `/prestasi` membaca berita berkategori `prestasi`/`agenda`. Label menu: **Berita & Prestasi**; filter kategori ada di daftar.
- Tombol **Pratinjau** dan bar status draft berada di dalam halaman Situs Publik (header konten), bukan item menu.
- Peran `principal` tidak melihat grup ini (sama seperti sekarang untuk konten publik). Pengecualian: tidak ada.

## 4. Perubahan hak akses `config/navigation.php`
| Aksi | Key | Nilai |
|---|---|---|
| Ganti nama | `public-site-editor` → `public-pages` | `['admin', 'operator']` |
| Tambah | `public-videos`, `public-service-catalog`, `public-history` | `['admin', 'operator']` |
| Hapus | `learning` (tidak punya entri Vue) | — |
| Tetap | `news`, `gallery`, `downloads`, `integrity-zone`, `organization`, `school`, `security`, `integration-settings` | tanpa perubahan |

**Hak terbit bukan urusan menu.** Tambahkan Gate/Policy server-side:
- `public-content.edit` → admin, operator
- `public-content.publish` → **admin saja** (terbit, jadwalkan, batalkan jadwal, tarik terbit)
Tombol di UI memakai prop izin dari server (`can.publish`), tetapi **enforcement wajib di controller** dan diuji (operator → 403 untuk terbit).

## 5. Topbar vs sidebar (aturan 02)
- Saat ini hanya sidebar yang dipakai; `SidebarNavigation` sudah punya `mode="topbar"` tetapi belum ada layout yang memakainya.
- **Target:** topbar rata tengah di ≥1024px, ikon di depan label grup, dropdown per grup dengan sub-judul; sidebar geser pada <1024px. Grup yang tidak muat masuk dropdown **"Lainnya"** (urutan prioritas: dari kanan ke kiri, tetapi Pengaturan dan Situs Publik selalu bisa diakses).
- **Syarat sebelum implementasi (aturan 10):** artboard **KP-00b** (topbar 10 grup + overflow "Lainnya" + dropdown Akademik dengan sub-judul + sidebar mobile) harus digambar Claude dan disetujui User. **Tahap M2 di bawah diblokir sampai itu.** Tahap M1 (struktur, config, route, izin) tidak terblokir karena tetap memakai sidebar yang ada.

## 6. Key khusus (bukan bug)
`home`, `account-settings`, `admissions-applicants|selection|settings` tidak ada di `config/navigation.php` karena diatur kode (`SidebarNavigationService`: `admissions` lewat `AdmissionsPolicy`, `users`, `school`). Jangan "diperbaiki". `publication-settings` dan `school-settings` (sub-grup Pengaturan lama) **dihapus** karena item di dalamnya pindah.

## 7. Berkas yang disentuh
`resources/js/components/SidebarNavigation.vue` (struktur & sub-judul; sumber tunggal), `config/navigation.php`, `app/Shared/Navigation/SidebarNavigationService.php` (jika perlu), `app/Modules/Core/Interface/Routes/web.php` (URI baru + redirect 301), controller Core terkait (hanya path/ability), seluruh `href`/`route()` hardcode ke `/pengaturan/{berita,galeri,pusat-unduh,zona-integritas,struktur-organisasi,portal-publik}` (grep di `resources/js`, `app`, `tests`, `docs`), breadcrumb halaman terkait (induk "Situs Publik"), tes navigasi.

## 8. Kriteria penerimaan menu
1. Grep tidak menemukan `/pengaturan/(berita|galeri|pusat-unduh|zona-integritas|struktur-organisasi|portal-publik)` di `resources/js`, `app`, `tests` selain tes redirect.
2. URI lama → 301 ke URI baru dan query string terbawa (tes).
3. Admin melihat grup Situs Publik dengan 9 item; operator 9 item; principal/teacher/student **tidak** melihatnya (tes `visibleKeys`).
4. Operator `POST` terbit → 403; admin → sukses (tes).
5. Setiap key di `SidebarNavigation.vue` punya entri config (kecuali §6) dan sebaliknya; ada tes yang membandingkan keduanya.
6. Breadcrumb halaman Situs Publik: *Situs Publik › {Halaman}*; item aktif menyala di topbar/sidebar untuk semua URI baru (`activePrefix`).
7. Label menu Kepsek (`Pengumuman`, `Kalender`, `Kinerja Guru`, dst.) tidak berubah.
