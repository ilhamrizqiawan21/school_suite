# Standardisasi UI Panel Admin (arahan Claude → eksekusi Antigravity)

Tanggal: 3 Desember 2026 · Pengarah/Reviewer: Claude · Pelaksana: Antigravity (Gemini)
Acuan wajib: `/home/ilhamzp/Projects/standar-ui-project/admin-panel-standards/rules/` (01, 02, 03, 04, 06, 07, 08, 11) dan skill `antislop-ui`.
Dasar: inspeksi Claude pada 3 Des 2026 (kode + tangkapan layar dasbor, Data siswa, Halaman & Section, login).

## 0. Status lapisan dasar (sudah dikerjakan Claude, BELUM diverifikasi visual menyeluruh)

Perubahan ini ada di working tree bersama pekerjaan topbar (P5) yang belum di-commit:

1. **Font**: `resources/fonts/plus-jakarta-sans-*.woff2` (disalin dari `CBT-Sekolah`, lisensi OFL) + `resources/css/fonts.css`, diimpor di `app.css`. Sebelumnya font tidak pernah termuat: `--admin-font` menyebut "Plus Jakarta Sans" tetapi tidak ada `@font-face`, sehingga panel jatuh ke font sistem.
2. **Token** di `resources/css/shell.css`: skala tipe ke 12/14/16/18/20/24/30 px, `--weight-heavy` 800→700, tracking judul -.035em→-.01em, radius kartu/dialog 8 px dan kontrol 6 px, padding kartu 16 px, `.app-shell` berukuran dasar 14 px.
3. **Penyeragaman otomatis** (skrip) di 104 berkas `resources/css/*.css` (kecuali `public-portfolio.css`, `fonts.css`, `theme.css`) dan `resources/js/**/*.vue` (kecuali `Pages/Public/`, `components/Public*`, `Pages/Welcome.vue`, `Pages/Auth/`): `font-size` mentah dipetakan ke skala, `font-weight` 800/900→700 dan 300→400, `border-radius` >8 px→8 px (pil/lingkaran dibiarkan), `text-transform: uppercase` dan `letter-spacing` positif dihapus, kelas Tailwind `uppercase`/`tracking-wide*`/`font-extrabold`/`font-black`/`rounded-xl..3xl`/`text-[9..11px]` diganti.
4. `npm run build` lulus. Hanya halaman Data siswa yang sempat dilihat setelahnya.

**Tugas pertama Antigravity (Langkah 0):** bangun ulang, buka tiap kelompok halaman (lihat §3) di 1440×900, 1280×720, 390×844, terang dan gelap, perbaiki regresi akibat lapisan dasar (teks terpotong, tombol/badge kekecilan setelah 11 px→12 px, ikon-kotak yang kini bukan lingkaran, tabel yang meluber, dialog). Pastikan `document.fonts` melaporkan "Plus Jakarta Sans" berstatus `loaded`. Catat setiap perbaikan di HANDOFF.

## 1. Temuan inspeksi (alasan pekerjaan ini)

| # | Temuan | Aturan |
|---|--------|--------|
| 1 | Font tidak termuat (lihat §0.1) | 01 Jenis huruf |
| 2 | Ukuran huruf liar: 13 px (38×), 11 px (36×), 12.5, 14.5, 15 px, banyak nilai rem (1.05, .78, .8, .85, 1.1, 1.15, 1.2, 1.35) | 01 Skala tetap |
| 3 | Berat 800 (61×) dan 900 (7×) | 01 Berat |
| 4 | Radius 10/12/14/16/18 px dan puluhan nilai rem | 01 Radius |
| 5 | `uppercase` + letter-spacing di ±160 tempat; "eyebrow" kecil berhuruf kapital di atas hampir setiap judul halaman | 01, antislop |
| 6 | Judul halaman tidak seragam: Dasbor ±36 px, Data siswa ±34 px bold di kartu hero, Halaman & Section 24 px normal | 01 "semua judul halaman text-2xl" |
| 7 | Gutter halaman tidak seragam (60 px dasbor, 36 px Data siswa, 24 px Halaman & Section) | 01 spacing |
| 8 | Kartu ringkasan berlatar pastel penuh + border berwarna + isi rata tengah + angka berwarna kategori | 11 (kartu: tile ikon + garis aksen 3 px, angka berwarna foreground, rata kiri) |
| 9 | Kartu hero/judul halaman bergradien (`linear-gradient(135deg, surface, primary-soft 180%)`) di ±22 halaman, ditambah gradien lain: >1 area per layar | 08 |
| 10 | Dasbor: bagian "Akses cepat" mengulang menu navigasi; tombol panah teks "→" | antislop, 11 |
| 11 | Tabel: judul kolom tidak seragam, URL dengan font monospace besar, tanda kosong "-" bukan "—", nama dan NIS bertumpuk dua baris | 03, 07 |
| 12 | Login: kapsul/lencana ("Sistem Informasi Akademik", "Portal Utama", "Akses Terpadu: Admin Guru Staf TU"), eyebrow kapital, latar gelap bergradien, pesan galat berwarna merah di atas input yang bukan sumber galat | 04, antislop |
| 13 | Data seed bocor ke UI: "[DEMO] Fajar Hidayat", "DEMO-2026-006", "demo siswa" | 07 |
| 14 | Placeholder berawalan "Contoh:" (Layanan Publik, Integrasi) dan domain `api.contoh.sch.id` | 07 |
| 15 | Warna hex mentah di komponen (toast `#26344d`, aksen metrik `#2563eb`, `#16a34a`, `#d97706`) alih-alih token kategori | 01, 05, 11 |
| 16 | Aturan akhir: puluhan deklarasi `!important` dan override berlapis di `app.css`/`modern-ui.css`/`shell.css` | 01 token terpusat |

## 2. Arahan per komponen

Kerjakan **satu komponen per paket kecil**; tiap paket dikirim ke Claude untuk review sebelum lanjut. Semua nilai memakai token (`--type-*`, `--weight-*`, `--radius-*`, `--card-*`, `--line`, `--surface`, `--ink*`, `--primary*`); tidak ada hex baru.

### K1. Judul halaman (`.hero-card`, `.page-heading`, `.compact-heading`, 22 halaman)
- Satu pola: breadcrumb di atas (sudah ada), lalu `h1` `text-2xl` (24/32) berat 600, deskripsi `text-sm` `--ink-soft` satu baris, aksi di kanan.
- **Hapus eyebrow** di judul halaman (dibuang dari markup, bukan disembunyikan): informasinya sudah ada di breadcrumb.
- Latar `--surface` solid, border `--line`, radius 8, padding 16–20 px. **Tanpa gradien**, tanpa bayangan. Hapus semua `linear-gradient(135deg, var(--surface)…)` pada hero (app.css, settings.css, learning.css).
- Pusatkan definisi di satu tempat (satu komponen `PageHeader.vue` atau satu blok CSS), halaman memanggil pola yang sama; hapus varian lokal di `settings.css`, `learning.css`, `teacher.css`, `modern-ui.css` (`.reporting-hero`).
- Gutter konten sama di semua halaman (24 px desktop, 16 px ponsel), lebar maksimum konsisten; hapus padding ganda (dasbor 60 px, Data siswa 36 px).

### K2. Kartu ringkasan (`MetricSummaryCard.vue` + kartu serupa di Dashboard/Index halaman)
**Status: DIKERJAKAN CLAUDE (3 Des 2026, atas permintaan User).** `MetricSummaryCard.vue` ditulis ulang sesuai spesifikasi di bawah (102 pemakaian ikut berubah). Kartu lokal diganti komponen ini di: `Dashboard.vue` (admin + peran lain), `Admissions/Index.vue` (strip pendaftar dan verifikasi), `Core/PublicContent/PagesIndex.vue`, `Learning/TaskSubmissions.vue`, `Learning/Index.vue`, `Academic/Lifecycle/Index.vue`; CSS lama dihapus. Belum diganti (Antigravity di U2): `Assessment/Exams/Monitor.vue`, `Assessment/Analytics/Index.vue`, `Academic/Attendance/Kiosk.vue`, kartu di Administration (Ptsp, Guestbook), serta pil `decision-stat-pill` di SPMB (boleh tetap sebagai chip).
Tulis ulang sesuai aturan 11:
- Latar `--surface`, border `--line`, radius 8, padding 16, garis aksen atas 3 px berwarna kategori.
- Isi rata kiri: baris pertama tile ikon 40×40 (latar `--tint-<kategori>`, ikon Lucide 20 px berwarna kategori) + label `text-sm` 500 `--ink-soft`; lalu angka `text-3xl` 700 `tabular-nums` berwarna `--ink`; lalu keterangan `text-xs`.
- Peta kategori tetap dan dicatat di `projects/school_suite/theme.md` di repo standar: siswa = biru, guru = hijau, kelas = amber, mata pelajaran = ungu, peringatan/perlu tindakan = amber, galat = merah. Dua kartu bersebelahan tidak boleh sama warna kecuali sama makna. Ganti hex `#2563eb/#16a34a/#d97706/#7c3aed/#e11d48/#475569` dengan `--chart-1..6` + `--tint-*`.
- Angka nol/tidak tersedia tampil "—". Kartu yang punya `href` mendapat hover naik 1–2 px dan bayangan lembut; kartu non-klik tanpa hover.
- Maks 4 kartu per baris desktop, 2 di tablet/ponsel.
- **Pengecualian (26 Des 2026, disetujui User): halaman bergaya buku kerja tidak memakai kartu ringkasan.** Angkanya ditulis sebagai satu kalimat di bawah judul, dan yang ditandai hanya hal yang perlu tindakan. Sudah berlaku di `Academic/Attendance/Index.vue`, `Academic/Schedules/Index.vue`, Beranda guru serta wali kelas (`Dashboard/TeacherHome.vue`), Data siswa (`Academic/Students/Index.vue`, angkanya menjadi tab penyaring), dan semua beranda peran lain (`Pages/Dashboard/`).

### K3. Dasbor (`Pages/Dashboard.vue`, 1.227 baris)
- Salam: satu baris `text-2xl`; tanggal sebagai teks biasa di kanan (bukan kapsul).
- **Hapus bagian "Akses cepat"** (mengulang menu). "Mulai dari sini" diubah menjadi daftar tugas per peran dengan data nyata (jumlah yang perlu tindakan, link ke daftar terfilter); bila tidak ada data, tampilkan empty state yang menyebut sebabnya dan satu aksi.
- Ganti glif "→" dengan ikon Lucide `chevron-right` 16 px.
- "Kabar sekolah": tampilkan hanya data nyata; hentikan teks "demo".
- **Beranda guru dan wali kelas (26 Des 2026, disetujui User):** `Dashboard/TeacherHome.vue` membuka dengan agenda pekan, dan hari ini satu-satunya bidang berwarna penuh. Daftar "Belum tuntas" hanya memuat pekerjaan yang jumlahnya lebih dari 0, berurutan: presensi, jurnal, tugas, nilai, jadwal bentrok. Nilai dihitung hanya pada komponen milik penugasan guru yang sudah mulai diisi. Tidak ada pintasan menu, kartu angka, atau grafik.
- **Beranda peran lain (26 Des 2026, disetujui User):** satu komponen per peran di `Pages/Dashboard/`, sengaja tidak diseragamkan. Kepala sekolah: kehadiran dan kemajuan semester beserta penanggung jawabnya. Admin: daftar yang belum lengkap dan login gagal. Operator: tabel kelengkapan rombel, dan hanya isian yang kurang yang menjadi tautan. Siswa: pelajaran terdekat, lalu tugas dan ujian yang masih bisa dikerjakan. Peran layanan: antreannya, lalu halaman kerja yang diizinkan. Bingkai bersama ada di `dashboard-workspace.css`; paling banyak satu bidang berwarna penuh (`.home-lead`) per beranda.
- Tombol di beranda harus membuka halaman yang bisa menyelesaikan pekerjaan itu. Jumlah akun siswa di beranda operator hanya informasi karena panel belum bisa menautkan akun ke siswa.
- Maksimal satu area bergradien (topbar). Panel daftar memakai kepala tint lembut yang sama dengan header tabel.

### K4. Tabel (`.app-table`, `.table-card table`, tabel per halaman)
- Header: latar tint primary 8% (gelap 16%), teks `text-sm` 600 `--ink`, rata tengah, garis bawah 1 px, sticky bila tabel tinggi.
- Isi: `text-sm`, baris 40 px, padding 12×8, garis tipis antarbaris, tanpa zebra; hover tint tipis.
- Rata: nama dan teks panjang kiri; kode/NIS/kelas/status/tanggal tengah; uang/desimal kanan `tabular-nums`. Kolom pertama "No" sempit.
- Satu sel satu baris: NIS dan NISN dipisah kolom atau digabung "NIS / NISN" dengan pemisah yang sama di semua tabel; hapus pola "kode + tanda `-` di baris kedua".
- Sel kosong selalu "—". Teks panjang dipotong dengan elipsis + tooltip.
- URL/ID teknis boleh monospace `text-xs`, tidak lebih.
- Aksi: kolom paling kanan, tombol ikon persegi 32×32 seragam; Lihat/Ubah netral, Hapus destruktif; tooltip + `aria-label` + konfirmasi hapus. Ikon "kunci" pada Data siswa harus punya tooltip yang menyebut aksinya.
- **Data siswa (26 Des 2026, disetujui User):** baris dikelompokkan per rombel lewat baris kepala kelompok (`scope="rowgroup"`), urutannya dari server, dan siswa aktif tanpa rombel di paling atas. Kelompok yang bersambung ke halaman berikutnya diberi kepala lagi dengan kata "lanjutan". `StatusBadge` di tabel ini tampil sebagai ikon dan teks tanpa kapsul (pengecualian K5).

### K5. Lencana status (`StatusBadge.vue` + badge lokal)
- Satu bentuk: tinggi 22 px, `text-xs` 500, latar tint status, teks kontras ≥4,5:1, radius pil. Hanya status nyata (aktif, draft, gagal, pemeliharaan); tidak ada lencana dekoratif. Peta kata→warna dibuat sekali.
- Hapus badge duplikat (mis. "Belum Ada Rombel" berwarna amber dan "Belum ada akun" abu dengan gaya berbeda): satu komponen.
- Warna kategori dilarang untuk status.

### K6. Tombol (`AppButton.vue`, `ButtonIcon.vue`, `RowActionButton.vue`, `buttons.css`)
- Tinggi 36 (`sm` 32), radius 6, `text-sm` 500, ikon 16 px. Satu aksi primer per konteks; sekunder netral; destruktif merah hanya pada hapus.
- Keadaan lengkap: hover, active (`scale(.98)`), focus-visible ring primary 2 px offset, disabled, loading (cegah kirim ganda).
- Ikon ekspor Excel/PDF icon-only berwarna identitas format, tooltip wajib. Hapus panah dekoratif di tombol.

### K7. Form (`FormField.vue`, input/select/textarea, dialog form)
- Input/select 36 px, radius 6, label `text-sm` 500 di atas dengan jarak 6 px, jarak antar-field 16, bantuan/galat `text-xs`. Galat tampil di bawah field yang salah, bukan blok merah umum di atas. Placeholder hanya mengacu format ("08xx-xxxx-xxxx", "nama@sekolah.sch.id"), **tanpa kata "Contoh"**.
- Select asli diberi tampilan seragam (panah sama, tinggi sama) di Filter Data siswa.
- Kolom pencarian seragam dengan topbar; hapus `!important` dengan memindahkan aturan ke komponen.

### K8. Dialog, konfirmasi, toast (`ConfirmDialog.vue`, `ActionConfirmationHost.vue`, `.admin-form-dialog`, `.app-toast`)
- Dialog di tengah, radius 8, judul `text-lg` 600, aksi di kanan (primer paling kanan), Esc menutup, fokus kembali ke pemicu, 200 ms.
- Toast: pakai token (`--ink`/`--surface-strong`, status via `--success/--destructive`), bukan hex `#26344d`; ikon status, tutup berukuran 32 px; berpindah ke bawah-kanan; mendukung `prefers-reduced-motion`.

### K9. Keadaan kosong/muat/galat (`StateFeedback.vue`)
- Kosong: sebut sebabnya dan satu aksi yang mengisi ("Belum ada rombel. Tambah rombel untuk menempatkan siswa."). Tersaring-nol berbeda dari pertama-kali dan dari izin-ditolak.
- Muat: skeleton bentuk nyata, bukan spinner kosong. Galat: apa yang gagal + tombol coba lagi. Ikon 24 px tanpa ilustrasi dekoratif.

### K10. Sidebar/topbar (hasil P5)
- Pertahankan. Cek hanya: kontras teks di pita hijau tua, fokus keyboard, item aktif memakai bentuk selain warna, mode ikon tidak memotong label, drawer ponsel.

### K11. Login (`Pages/Auth/*`)
Tulis ulang bersih:
- Dua kolom di desktop: kiri identitas sekolah (logo, nama, satu kalimat fungsi, tanpa kapsul/lencana/eyebrow kapital/grid kartu fitur), kanan formulir. Ponsel: satu kolom.
- Ikuti tema terang/gelap pengguna, bukan selalu gelap. Maksimal satu area gradien atau tanpa gradien.
- Formulir: Email/nama pengguna, Kata sandi (tombol lihat), Ingat saya, tombol "Masuk". Galat kredensial tampil sekali dalam `role="alert"` di atas formulir; jangan diletakkan di bawah salah satu input seolah salah satunya yang keliru.
- Tautan sekunder ("Masuk sebagai siswa/wali", "Lupa kata sandi") satu baris, tanpa peringatan berlebih.

### K12. Konten yang terlihat pengguna
- Seeder pilot memakai nama netral nyata atau data dev saja; label "[DEMO]", "DEMO-…", "demo siswa" tidak boleh tampil di lingkungan non-dev. Tambahkan flag/seeder terpisah (`APP_ENV=local` saja).
- Ganti seluruh placeholder "Contoh: …" dan `api.contoh.sch.id` (Integration/Settings, Public/Services/*).
- Format data sesuai aturan 07: tanggal `26 Nov 2026, 06.52`, uang `Rp 1.250.000`, kosong `—`. Buat/gunakan helper bersama `DateText`/`MoneyText`; hapus pemformatan manual per halaman.

### K13. Pembersihan CSS
- Hapus gradien dekoratif (§K1), `box-shadow` berlapis, `!important` yang kini tak perlu, dan nilai mentah yang masih lolos (font-size/weight/radius di berkas yang dikecualikan skrip: `Pages/Auth`, `components/Public*`).
- Satu sumber untuk judul halaman, kartu, tabel, badge: hapus duplikat di `modern-ui.css`/`app.css`/`settings.css`/`learning.css`/`teacher.css`.

## 3. Kelompok halaman untuk verifikasi visual

Dasbor · Data siswa/guru/rombel · Jadwal & Presensi · SPMB · LMS & Asesmen/CBT · Penilaian & Rapor · Kesiswaan (Perwalian, Piket/BK) · Komunikasi · Tata Usaha (Perpustakaan) · Situs Publik (9 halaman P3) · Pengaturan (Profil, Keamanan, Pengguna, Profil Sekolah, Integrasi) · Login & ganti kata sandi · halaman galat 403/404/500.
Peran yang diuji: admin, operator, guru, siswa (dasbor dan menu berbeda).

## 4. Kriteria penerimaan (Claude akan menjalankan ulang)

1. `grep` berikut menghasilkan **0** di `resources/css` (selain `public-portfolio.css`) dan `resources/js` (selain `Pages/Public`, `components/Public*`, `Welcome.vue`): `font-weight:\s*(800|900)`, `font-size:\s*(?!var)` di luar skala 12/14/16/18/20/24/30 px, `border-radius` >8 px selain `999px|50%`, `text-transform:\s*uppercase`, kata `contoh|dummy|sample|demo` pada teks UI.
2. Maks 1 area bergradien per layar (topbar); tidak ada glow, glass, atau animasi berulang.
3. Plus Jakarta Sans `loaded`; semua judul halaman 24 px/600; teks isi 14 px.
4. Tangkapan layar setiap kelompok halaman di 1440×900, 1280×720, 390×844, terang dan gelap, di `output/playwright/ui-standar/`; 0 galat konsol.
5. Kontras teks ≥4,5:1 (periksa dengan skrip kontras `antislop-human`), fokus terlihat, navigasi keyboard menyeluruh pada dialog dan tabel.
6. Tes: `php artisan test` untuk suite yang terdampak (navigasi, konten publik, auth), `npm run build`, `vendor/bin/pint --test`.
7. HANDOFF memuat daftar berkas per paket, keputusan yang menyimpang, dan risiko tersisa.

## 5. Urutan paket

U0 verifikasi lapisan dasar → U1 judul halaman + gutter (K1) → U2 kartu ringkasan + dasbor (K2, K3) → U3 tabel + badge (K4, K5) → U4 tombol + form + dialog + toast (K6–K8) → U5 state + login (K9, K11) → U6 konten/seed/placeholder (K12) → U7 pembersihan CSS + audit grep (K13). Satu paket per sesi; Claude mereview tiap paket sebelum berikutnya.

## 6. Prompt untuk Antigravity

### Pembuka (salin di setiap sesi)

```text
Peran: kamu implementator. Claude adalah arsitek dan reviewer; semua hasilmu direview Claude.
Baca: docs/UI_STANDARDISASI_ADMIN.md, docs/HANDOFF.md, dan aturan di /home/ilhamzp/Projects/standar-ui-project/admin-panel-standards/rules/ (01, 02, 03, 04, 06, 07, 08, 11). Pakai skill antislop-ui dan playwright-cli.
Aturan: kerjakan HANYA paket yang disebut; jangan melebar. Semua nilai lewat token, tanpa hex baru. Maksimal 2 percobaan perbaikan untuk akar masalah yang sama, lalu berhenti dan laporkan. Jalankan hanya tes yang relevan. Laporkan hanya hasil yang benar-benar dijalankan. Jangan commit; Claude yang meminta commit.
Login Playwright lokal: gunakan sesi/akun pilot yang sudah ada; jangan menaruh kata sandi di berkas, log, atau laporan.
Keluaran: ringkasan per berkas, bukti (perintah + hasil), tangkapan layar di output/playwright/ui-standar/, catatan di docs/HANDOFF.md.
```

### Paket U0
```text
Paket U0. Verifikasi lapisan dasar (UI_STANDARDISASI_ADMIN.md §0). Bangun ulang, buka tiap kelompok halaman §3 di 1440×900, 1280×720, 390×844, terang dan gelap, dan perbaiki regresi dari penyeragaman otomatis (teks terpotong, badge/tombol kekecilan, ikon-kotak, tabel meluber). Pastikan Plus Jakarta Sans berstatus loaded. Jangan mengubah desain; hanya memulihkan layout. Acceptance: tidak ada elemen terpotong/meluber, 0 galat konsol, build lulus, tangkapan layar terlampir.
```

### Paket U1
```text
Paket U1. Terapkan K1 (judul halaman dan gutter) pada semua halaman yang memakai hero-card, page-heading, compact-heading. Buat satu komponen/CSS sumber tunggal, hapus eyebrow dari markup, hapus gradien hero, seragamkan gutter. Acceptance: semua judul 24 px/600, tidak ada eyebrow, tidak ada gradien hero, gutter sama di Dasbor, Data siswa, Halaman & Section; tangkapan layar sebelum/sesudah untuk 6 halaman.
```

### Paket U2
```text
Paket U2. Terapkan K2 (MetricSummaryCard dan kartu ringkasan serupa) dan K3 (Dasbor). Peta kategori tetap; catat di docs. Hapus "Akses cepat", ganti "→" dengan ikon Lucide, hentikan data demo di "Kabar sekolah". Acceptance: kartu sesuai aturan 11, angka berwarna foreground, rata kiri, hex warna metrik hilang, dasbor per peran (admin, operator, guru) diuji.
```

### Paket U3
```text
Paket U3. Terapkan K4 (tabel) dan K5 (badge) di Data siswa, Data guru, Rombel, Halaman & Section, Riwayat, Video, Katalog, Pengguna. Acceptance: header tint primary, baris 40 px, rata sesuai aturan 03, "—" untuk kosong, satu komponen StatusBadge, ikon aksi persegi seragam dengan tooltip dan aria-label.
```

### Paket U4
```text
Paket U4. Terapkan K6 (tombol), K7 (form), K8 (dialog, konfirmasi, toast). Acceptance: tinggi 36/32, radius 6, semua keadaan tombol, galat di bawah field, placeholder tanpa kata "Contoh", toast tanpa hex, Esc dan fokus kembali di semua dialog, uji keyboard.
```

### Paket U5
```text
Paket U5. Terapkan K9 (empty/loading/error) dan K11 (login dan ganti kata sandi, dua tema). Acceptance: tiap empty state menyebut sebab dan satu aksi, login tanpa kapsul/eyebrow/chip, galat satu kali dalam role="alert", kontras AA di terang dan gelap, uji ponsel 390×844.
```

### Paket U6
```text
Paket U6. Terapkan K12: hentikan "[DEMO]/DEMO-/demo" tampil di lingkungan non-dev (pisahkan seeder dev), ganti semua placeholder "Contoh:" dan api.contoh.sch.id, rapikan format tanggal/uang/kosong lewat helper bersama. Acceptance: grep kata terlarang di teks UI = 0, helper dipakai di tabel dan kartu.
```

### Paket U7
```text
Paket U7. Terapkan K13 dan jalankan audit penerimaan §4 butir 1–2. Hapus duplikat CSS dan !important yang tak perlu, gradien dekoratif, bayangan berlapis. Laporkan hasil grep sebelum/sesudah dan tangkapan layar akhir seluruh kelompok halaman.
```
