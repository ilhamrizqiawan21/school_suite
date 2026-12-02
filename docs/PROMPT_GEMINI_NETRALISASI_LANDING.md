# Prompt Gemini · Netralisasi Landing Page (Instalasi Kosong untuk Klien Baru)

Tanggal: 1 Desember 2026 · Penyusun: Claude (Lead/Architect) · Pelaksana: Gemini · Reviewer: Claude

Salin blok berikut ke sesi Gemini yang dibuka dari root repositori School Suite.

```text
Anda adalah Implementator Code School Suite di bawah arahan dan review Claude. Baca dulu docs/GEMINI.md dan docs/AI_RULES.md, lalu kerjakan task berikut.

## Konteks
Klien baru (sekolah tetangga MAN 4 Banjar, kontak: Pak Angga) ingin portal publik yang tampilan, struktur, dan alurnya 100% sama dengan tema "madrasah" yang sekarang, tetapi TANPA identitas MAN 4 Banjar. Hosting, server, dan database disediakan pihak klien. Kita menyerahkan instalasi KOSONG: semua identitas dan konten diisi sendiri oleh admin sekolah lewat panel admin.

Arsitektur identitas sudah ada, jadi gunakan yang sudah ada dan jangan membuat sistem baru:
- Model School (app/Modules/Core/Infrastructure/Models/School.php): name, legal_name, npsn, level, address, phone, email, principal_name, vision, mission, about, principal_message, logo_path, favicon_path, settings (JSON).
- PublicPortalService::madrasahShellData() menyuplai profile + contentBlocks ke Blade.
- Content block: teks bawaan di config/public_content.php, override per sekolah dari DB, dan bisa diubah di admin (Pengaturan Sekolah / konten publik).
- Tema publik: School::PUBLIC_THEME_PRESETS + settings.public_theme.

## Tujuan
Pada instalasi baru (migrate + seeder dasar, tanpa demo seeder MAN 4 Banjar), seluruh landing page publik tampil utuh dengan layout yang sama persis. Tidak boleh ada satu pun teks, angka, kontak, lokasi, nama orang, foto, atau dokumen milik MAN 4 Banjar. Semua yang tampil harus berasal dari data School, content block, atau tabel konten, sehingga bisa diubah admin.

## Ruang lingkup (halaman publik saja)
resources/views/public/layouts/madrasah.blade.php, resources/views/public/madrasah/*.blade.php (home, navigation, footer, profile, teachers, news, gallery, videos, achievements, perpustakaan, library-book-card, assets), resources/views/app.blade.php, resources/js/Pages/Public/** (termasuk Services/*, Alumni/*, Students/Index.vue, Library/Index.vue), resources/js/components/*Procedure.vue, config/public_content.php, config/public_portal.php.
Di luar ruang lingkup: panel admin (kecuali placeholder contoh di form), fitur baru (scan pelanggaran publik, live chat publik), dan perubahan skema besar.

## Temuan awal Claude (titik hardcode, belum tentu lengkap; lakukan grep sendiri)
1. perpustakaan.blade.php: email "man4banjar426101@gmail.com" ditulis langsung (±baris 1383), watermark "MAN 4 BANJAR • PERPUSTAKAAN DIGITAL" (±2982), label "Widget Sholat Dinamis Martapura" (±598), "KEMENAG RI" (±579), "Kabupaten Banjar" (±1370).
2. home.blade.php: "Kemenag RI" (±1087, 1262, 1271, 1277, 1371), "Balangan" (±1452–1457), serta fallback copy khas acuan ("Generasi Qur'ani", "Unggul Riset", MYRES, OBA, Kaligrafi, MAPK, dan lain-lain).
3. achievements, profile, teachers blade + layouts/madrasah.blade.php: fallback copy khas acuan.
4. config/public_content.php (±5.900 baris): teks bawaan menyebut MAN 4 Banjar, Martapura, Kab. Banjar, Kalimantan Selatan, Balangan, Kemenag RI, nama/judul berita/prestasi acuan (contoh baris 272, 1486, 1724–1752, 2512–2651, 4244, 4433–4461, 5209–5348).
5. resources/js/components/MutationProcedure.vue:84 berisi syarat "bukan berasal dari madrasah swasta di kota Martapura".
6. resources/js/Pages/Public/Students/Index.vue:155 berisi "Martapura · 16 thn"; Alumni/Portal.vue:208 berisi "Kalimantan Selatan".
7. resources/js/Pages/Core/School/Edit.vue:453 memakai placeholder contoh "Kabupaten Banjar / Kalimantan Selatan" (ganti dengan contoh generik).
8. app/Modules/Integration/Application/Services/ExternalIntegrationService.php:66 berisi "Kab. Banjar". Periksa dan jadikan konfigurasi jika muncul ke publik.
9. Jadwal sholat masih memakai lokasi Martapura. Jadikan konfigurasi per sekolah.
10. Seeder demo (DemoAlumniSeeder, DemoAdmissionsSeeder, dan lain-lain) memakai nama/istilah acuan. Seeder demo TIDAK boleh ikut jalan di instalasi klien.

Perintah grep wajib (hasil akhir harus 0 di ruang lingkup, kecuali nama kelas warna Tailwind "kemenag-*"):
grep -rniE "man ?4|man4banjar|banjar|martapura|balangan|kalimantan|kemenag ri|rafiq|hafiz|426101|myres|mapk|manpk|turats|olimpiade bahasa arab|kaligrafi|generasi qur|unggul riset" resources/views resources/js/Pages/Public resources/js/components config/public_content.php config/public_portal.php

## Keputusan arsitektur (sudah ditetapkan Claude, jangan diubah diam-diam)
A. Layout dan urutan section TIDAK berubah. Kelas Tailwind dan palet "kemenag-*" boleh tetap (itu nama token warna, bukan identitas).
B. Identitas tunggal (nama, alamat, kontak, kepala sekolah, visi-misi, sambutan, logo) diambil HANYA dari School/profile. Jika kosong, pakai placeholder netral yang jelas, contoh: "Nama Sekolah", "Alamat sekolah belum diisi", "Sambutan kepala sekolah belum diisi". Ikuti pola fallback yang sudah ada di app.blade.php.
C. Teks bawaan di config/public_content.php diganti menjadi copy NETRAL dan generik yang berlaku untuk sekolah mana pun (misalnya hero: "Selamat Datang di {Nama Sekolah}"). Jangan menghapus key yang sudah ada karena sudah dipakai override di DB. Pertahankan struktur array dan kedua bentuk key (nested dan flat). Jika teks butuh nama sekolah, gunakan mekanisme interpolasi yang sudah ada. Jika belum ada, render nama dari profile di Blade, jangan ditulis langsung di config.
D. Section berbasis koleksi (berita, prestasi, galeri, video, fasilitas, peminatan, dokumentasi ZI, unduhan, GTK, buku) yang datanya kosong tetap MENAMPILKAN section dan judulnya dengan empty state netral ("Belum ada berita yang dipublikasikan."), supaya demo kosongan ke klien tetap memperlihatkan layout utuh. Jangan membuat kartu dummy palsu yang terlihat seperti konten asli.
E. Rujukan instansi induk ("Kemenag RI" dan sejenisnya) dijadikan setting: settings.parent_agency (string, default null). Jika null, elemen itu disembunyikan. Tambahkan field di form Pengaturan Sekolah, mengikuti pola settings yang ada (validasi di request, simpan di JSON settings, tanpa migrasi).
F. Lokasi jadwal sholat dijadikan setting: settings.prayer_location (nama kota + koordinat/ID kota sesuai API yang sudah dipakai). Jika belum diisi, tampilkan ajakan "Atur lokasi jadwal sholat di pengaturan" untuk admin, dan sembunyikan widget untuk pengunjung.
G. Aturan bisnis khas acuan (contoh: syarat mutasi "Martapura") dijadikan content block yang bisa diedit. Default-nya kalimat generik atau kosong.
H. Statistik/angka acuan (misalnya "75+ Dewan Guru") harus dihitung dari data atau diambil dari content block. Jangan ditulis langsung.
I. Aset gambar/PDF bawaan acuan tidak boleh ada di repo publik. Jika slot gambar kosong, pakai placeholder netral (blok warna tema + ikon), tanpa foto stok yang berpura-pura menjadi foto sekolah.
J. Seeder: pastikan DatabaseSeeder untuk produksi hanya membuat data minimum (satu School kosong + akun admin dari env). Seeder demo hanya jalan jika dipanggil eksplisit atau di environment local/testing. Dokumentasikan perintahnya.

## Acceptance criteria
1. Perintah grep di atas menghasilkan 0 temuan di ruang lingkup.
2. Fresh install: php artisan migrate:fresh --seed (tanpa seeder demo) dengan PUBLIC_PORTAL_THEME=madrasah. Semua halaman berikut tampil tanpa error 500, tanpa teks acuan, dan layout tetap sama: /, /profil-sekolah, /direktori-gtk, /berita, /galeri, /galeri/video, /prestasi, /perpustakaan, /pusat-unduh, /zona-integritas, /jadwal-salat, /kontak, /ppdb, /e-layanan, /lacak, /alumni, /layanan/ptsp, /layanan/legalisir, /layanan/surat-kuasa, /layanan/izin-siswa, /layanan/mutasi, /layanan/kelulusan, /layanan/lapor, /layanan/buku-tamu, /layanan/surat-dinas, /kios-presensi, /pos-jaga, /login.
3. Setelah admin mengisi nama, logo, alamat, kontak, kepala sekolah, parent_agency, dan lokasi sholat lewat panel admin, nilai itu muncul di navbar, hero, sambutan, footer, title tab, favicon, perpustakaan, dan widget sholat. Tidak ada sisa placeholder.
4. Feature test (Pest) baru:
   - render beranda dan minimal 5 halaman layanan dengan School kosong → 200 dan tidak memuat string acuan;
   - render dengan School terisi → memuat nama/kontak sekolah;
   - parent_agency null → teks instansi induk tidak dirender;
   - validasi field settings baru di update Pengaturan Sekolah.
5. Tes yang ada tetap hijau. Jalankan tes relevan secara paralel (php artisan test --parallel --filter=...), lalu suite publik/Core. Jangan melemahkan assertion lama. Jika ada tes lama yang mengasersi teks MAN 4 Banjar, ubah ke teks netral dan sebutkan di handoff.
6. npm run build sukses.
7. Verifikasi visual dengan Playwright (skill playwright-cli) di 1280×720 dan 390×844 untuk beranda, perpustakaan, legalisir, dan PTSP, masing-masing kondisi kosong dan terisi. Simpan screenshot di output/playwright/netralisasi/. Bandingkan dengan screenshot_halaman_asli/ untuk memastikan struktur tetap sama.

## Cara kerja
- Kerjakan bertahap dalam commit kecil yang mudah direview: (1) config/public_content.php netral; (2) Blade madrasah + app.blade; (3) Vue publik + komponen procedure; (4) setting parent_agency + prayer_location + form admin; (5) seeder produksi vs demo; (6) tes + screenshot.
- Jangan menyentuh perubahan lokal yang belum di-commit di docs/AI_RULES.md, docs/DECISIONS.md, dan docs/GEMINI.md.
- Maksimal 2 percobaan perbaikan per akar masalah. Jika buntu, berhenti dan laporkan opsi ke Claude.
- Jika menemukan hardcode di luar daftar Claude, tambahkan ke laporan dengan path:baris.

## Serah terima
Perbarui docs/HANDOFF.md: ringkasan, daftar file, keputusan/asumsi baru, perintah dan hasil tes yang BENAR-BENAR dijalankan, output grep akhir, path screenshot, risiko tersisa, langkah review manual, dan rollback. Tambahkan juga panduan singkat "Instalasi kosong untuk sekolah baru" (env, seeder, urutan isi data di admin) di docs/INSTALLATION.md. Jangan menulis "selesai" jika ada acceptance criteria yang belum terbukti.
```
