# Prompt Gemini — Sinkronisasi Tema Situs Publik dengan Panel Admin (Paket T1)

Tanggal: 9 Desember 2026 · Pengarah/Reviewer: Claude · Pelaksana: Gemini · Review lapis pertama: Codex (`docs/CODEX_REVIEW.md`)
Status: SIAP_DIKERJAKAN · Satu sesi, dikerjakan bertahap A→F; setiap tahap dicatat di `docs/HANDOFF.md`.

## Latar (hasil inspeksi Claude, 9 Des 2026)

- Backend sudah benar: `SchoolController@update` menyimpan satu **Warna dasar sekolah** (`settings.theme_primary`) dan menyalinnya ke `admin_theme.primary`; `School::publicTheme()` memakai warna yang sama untuk `primary` publik. UI pengaturannya ada di `Pages/Core/School/Edit.vue` ("Satu warna ini diterapkan merata pada portal publik dan panel admin").
- Frontend yang membuat publik dan admin tetap berbeda:
  1. `resources/js/composables/publicTheme.ts`: bila `publicPortalTheme === 'madrasah'` dan `use_identity_color` mati, palet **hijau `#047857` dipaksa** dan mengabaikan warna dasar.
  2. Fallback bawaan tidak sama: `theme_primary` = `#3157a4`, sedangkan `School::adminTheme()`, `lib/adminBranding.ts` (`defaultAdminTheme`) dan `shell.css` (`--school-primary`) = `#047857`.
  3. `shell.css` mencampur primary dengan hitam kehijauan (`#022c22`, `#022018`) untuk `--primary-strong`, `--primary-action-strong`, dan `--topbar-ribbon-*`. Akibatnya, kalau warna dasarnya biru/ungu, pita topbar ikut kehijauan.
  4. `theme.css` (halaman galat) memakai `#047857` mentah.
  5. Preset publik (`editorial`/`institutional`/`campus`) membawa `ink`/`muted`/`surface` dengan hue tetap (mis. ink hijau `#18352b`). Hasilnya bertabrakan bila warna dasar berbeda hue.
  6. Sekitar **971 hex mentah** di `resources/js/Pages/Public`. Yang terbanyak: `Alumni/Home.vue` 161, `Services/ExternalLetter.vue` 82, `Services/Legalization.vue` 67, `Services/StudentPermit.vue` 61, `Admissions/Index.vue` 45, `Students/Index.vue` 41, `Services/Ptsp.vue` 25, `Services/Mutation.vue` 23, `Alumni/Portal.vue` 18, `School/Home.vue` 13, `School/Programs.vue` 12, `Tracking/Index.vue` 11. Ditambah `PublicHeader.vue` 56, `PublicOrganizationTreeNode.vue` 14, dan `public-portfolio.css` 87. Ada juga `#007bff` (biru Bootstrap) sebanyak 18×.
  7. Bentuk berbeda: radius publik 10/12/14/16/18/28 px (admin 8 kartu, 6 kontrol), 44 gradien, sekitar 90 `box-shadow`, label kapital dan teks bergradien di hero Beranda/PTSP.

## Keputusan Claude (mengikat untuk paket ini)

- **K-T1. Satu sumber warna.** Semua warna identitas di admin **dan** publik diturunkan dari *Warna dasar sekolah* (`theme_primary` → `--school-primary`) dan *Aksen* (`admin_theme.accent`). Tidak ada lagi palet yang dipaksa per portal. Portal `madrasah` hanya mengubah **struktur/tata letak** (paritas MAN 4 Banjar), **bukan warna**.
- **K-T2. Bawaan produk = Academic Blue `#3157a4`** (`docs/DESIGN.md` §Identitas). Samakan fallback di PHP, TS, dan CSS. Sekolah pilot yang ingin hijau mengaturnya lewat Pengaturan atau seeder setting, bukan lewat kode.
- **K-T3. Turunan warna dari base via `color-mix`** (aturan 05: hover/active/focus/disabled/surface/border/teks otomatis). Campuran gelap memakai satu token netral `--mix-deep` (hampir hitam tanpa hue, mis. `#0b0f14`), bukan hitam kehijauan.
- **K-T4. Preset publik tidak lagi membawa hex.** `editorial`/`institutional`/`campus` hanya menentukan *nuansa*: kekuatan tint latar (2,5% / 4% / 6%) dan varian hero bawaan. `ink`, `muted`, dan `surface` publik diturunkan dari base. Label dan deskripsi preset di `School/Edit.vue` diperbarui agar jujur ("nuansa", bukan "warna").
- **K-T5. Aksen publik = aksen admin** (`admin_theme.accent`, bawaan `#fbc128`). Aksen hanya untuk penanda/tautan aktif/sorotan judul, tidak pernah untuk teks bergradien atau latar besar (aturan 09).
- **K-T6. Satu lapis token bersama, satu lapis khusus publik.** Publik memakai token admin (`--type-*`, `--weight-*`, `--radius-*`, `--line`, `--surface`, `--ink*`, `--primary*`, `--success/--warning/--destructive`). Token `--public-*` boleh ada hanya sebagai **alias** token bersama, ditambah hal yang memang khas publik: overlay hero, latar "malam", dan radius media 12 px.
- **K-T7. Komponen bersama dipakai ulang** di publik: `AppButton`, `ButtonIcon`, `StatusBadge`, `FormField`, `StateFeedback`, `TablePagination`, `ConfirmDialog`, `MetricSummaryCard` (bila relevan), dan gaya `.app-table`. Jangan membuat varian tombol/badge publik baru.
- **K-T8. Konten tidak dihapus di paket ini.** Teks klaim/lencana (mis. "100% Bebas Pungli", "Layanan Digital Aktif 24 Jam", "Sekolah Riset & Adiwiyata") hanya dirapikan gayanya: tanpa kapital semua, tanpa gradien, tanpa kapsul dekoratif. Daftarkan sebagai temuan aturan 09 di laporan untuk diputuskan User. Struktur paritas MAN 4 Banjar dipertahankan.

## Koridor (jangan keluar dari sini)

- Acuan wajib: `/home/ilhamzp/Projects/standar-ui-project/admin-panel-standards/rules/` **01, 03, 04, 05, 06, 07, 08, 09, 11**, dan `AGENTS.md` repo standar. Skill: `antislop` + `antislop-ui`, `antislop-human` (cek kontras), `antislop-layoutmobile`, `playwright-cli`.
- **Jangan mengubah isi** `standar-ui-project/admin-panel-standards/` maupun `themes/`. Yang boleh hanya **menambah** catatan proyek di `standar-ui-project/projects/school_suite/` (`README.md` berisi pilihan acuan landing aturan 09 = acuan 1 "madrasah-terpadu" untuk portal madrasah, acuan 2 untuk portal umum; `theme.md` berisi tabel token turunan base).
- Dilarang: hex baru di halaman/komponen; warna kategori untuk status; teks bergradien; label kapital semua; glow/glass; lebih dari satu area bergradien per layar (overlay hero ber-tint primary dihitung sebagai satu); krem/kertas tua (aturan 08); kata `contoh|dummy|sample|demo` di teks UI.
- Hex hanya boleh ada di: `resources/css/shell.css` (token dasar), `resources/css/theme.css` (fallback halaman galat via variabel), `School.php`/`adminBranding.ts`/`publicTheme.ts` (fallback bawaan), dan **warna merek pihak ketiga** (WhatsApp, YouTube, Instagram, TikTok, Facebook) yang dikumpulkan sebagai token `--brand-*` di satu tempat.
- Tidak mengubah arsitektur modul, skema DB, atau rute. Perubahan PHP terbatas pada `School.php` (preset dan fallback), `SchoolController` (fallback), dan seeder bila perlu menyetel warna sekolah pilot.
- Jangan melemahkan test. `tests/Feature/MadrasahPublicThemeTest.php` dan `BrandingProfileTest.php` **diubah asersinya** agar membuktikan bahwa warna mengikuti base (bukan hijau tetap), bukan dihapus.

## Prompt (salin utuh ke Gemini)

```text
Peran: kamu implementator. Claude arsitek dan reviewer akhir; Codex reviewer lapis pertama. Kerjakan Paket T1 (sinkronisasi tema situs publik dengan panel admin) dalam satu sesi, tahap A sampai F berurutan.

Baca dulu, secukupnya:
- docs/PROMPT_GEMINI_SINKRON_TEMA_PUBLIK_ADMIN.md (dokumen ini: latar, keputusan K-T1..K-T8, koridor). Keputusan di sana mengikat; jangan berimprovisasi gaya.
- docs/DESIGN.md, docs/UI_STANDARDISASI_ADMIN.md, docs/HANDOFF.md (bagian teratas).
- /home/ilhamzp/Projects/standar-ui-project/AGENTS.md dan admin-panel-standards/rules/ 01, 03, 04, 05, 06, 07, 08, 09, 11.
Skill: antislop (mode during), antislop-ui, antislop-human, antislop-layoutmobile, playwright-cli.

Aturan kerja: hanya paket ini, jangan melebar ke U4–U7 kecuali yang disebut. Semua nilai lewat token. Maksimal 2 percobaan perbaikan untuk akar masalah yang sama; jika masih gagal, berhenti di tahap itu, catat, lanjutkan hanya bila tahap berikutnya tidak bergantung padanya. Jalankan test yang relevan saja (php artisan test --filter=..., suite publik/branding paralel). Laporkan hanya hasil yang benar-benar dijalankan. Jangan commit. Jangan membaca atau mencetak .env. Login Playwright memakai akun pilot yang ada; jangan menulis kata sandi di berkas/log/laporan.

TAHAP A — Satu sumber warna (K-T1, K-T2, K-T3, K-T5)
1. Samakan fallback bawaan ke #3157a4: School::adminTheme() 'primary' dan 'success' tetap semantik (success tetap hijau #047857 karena itu warna status, bukan identitas), lib/adminBranding.ts defaultAdminTheme.primary, shell.css --school-primary, SchoolController fallback.
2. composables/publicTheme.ts: hapus palet hijau paksa untuk portal madrasah. --public-primary = warna dasar, --public-accent = aksen admin. Tambahkan 'accent' admin ke data publicTheme() di School.php (accent publik = admin_theme.accent, bukan = primary).
3. shell.css: tambah token --mix-deep (netral, tanpa hue). Ganti #022c22 dan #022018 pada --primary-strong, --primary-action-strong, --topbar-ribbon-bg, --topbar-ribbon-border, dan di theme.css (--topbar-ribbon-*) dengan --mix-deep. Pastikan teks putih di pita topbar tetap kontras ≥4,5:1 untuk base biru, hijau, dan ungu.
4. theme.css halaman galat: ganti #047857/#059669 dengan var(--school-primary, #3157a4) dan turunannya; pastikan layout blade errors menyuntikkan --school-primary dari setting sekolah bila tersedia.
5. Bila sekolah pilot lokal perlu tetap hijau, setel lewat seeder setting theme_primary (bukan kode tampilan).
Bukti tahap A: di browser, getComputedStyle(document.documentElement).getPropertyValue('--school-primary') pada /dashboard sama dengan --public-primary pada / dan /layanan/ptsp.

TAHAP B — Preset publik tanpa hex (K-T4)
1. School::PUBLIC_THEME_PRESETS: hapus primary/accent/surface/ink/muted hex; ganti dengan 'tint' (editorial 2.5, institutional 4, campus 6) dan 'hero_variant_default'. Jaga kompatibilitas: data lama yang masih punya key warna tidak boleh error.
2. public-portfolio.css dan publicTheme.ts: --public-ink, --public-muted, --public-muted-strong, --public-surface, --public-paper, --public-line, --public-deep, --public-link diturunkan dari --public-primary + --mix-deep/putih via color-mix, dengan kekuatan tint dari preset (--public-tint).
3. Pages/Core/School/Edit.vue: label bagian preset menjadi "Nuansa situs publik"; deskripsi menyebut bahwa warna tetap mengikuti Warna dasar sekolah. Pratinjau preset memakai warna dasar yang sedang dipilih.

TAHAP C — Jembatan token publik ↔ admin (K-T6)
1. Di awal public-portfolio.css, petakan: --public-radius-sm → 6px (kontrol), --public-radius-md → 8px (kartu/panel), --public-radius-lg → 12px (khusus media/foto hero). Satu --public-shadow (lembut, 1 lapis) menggantikan shadow-soft/deep; kartu klik saja yang mendapat bayangan saat hover.
2. Ukuran/berat huruf publik memakai --type-* dan --weight-* (skala 12/14/16/18/20/24/30 + display hero clamp yang sudah ada maksimal 1 tempat). Berat maksimal 700.
3. Status (berhasil/menunggu/ditolak/galat) di publik memakai --success/--warning/--destructive dan StatusBadge, bukan hex.
4. Kumpulkan warna merek pihak ketiga (WhatsApp, YouTube, Instagram, TikTok, Facebook) sebagai --brand-* di satu blok public-portfolio.css.
5. Kurangi !important di public-portfolio.css yang hanya ada untuk menimpa token admin; bila tidak bisa dihapus aman, biarkan dan catat.

TAHAP D — Komponen bersama (K-T7)
1. PublicHeader.vue (56 hex), PublicOrganizationTreeNode.vue, PublicSectionLayout.vue: nol hex; tombol "Masuk"/"Login Siswa" memakai AppButton (primer = primary, sekunder = netral; aksen hanya untuk penanda, bukan tombol oranye/emas besar kecuali satu CTA utama per layar). Fokus terlihat (ring primary 2 px, offset).
2. Semua form layanan publik (Services/*, Admissions, Tracking, Verification, Alumni/Portal) memakai FormField, AppButton, StateFeedback; galat di bawah field; placeholder tanpa kata "Contoh".
3. Tabel publik (Downloads, Directory, ComplaintTransparency, Students, Alumni/Directory) memakai gaya .app-table (header tint primer, baris 40 px, "—" untuk kosong) dan TablePagination.
4. Komponen baru hanya bila tidak ada padanan; sebutkan alasannya di laporan.

TAHAP E — Sapuan halaman publik
Urutan: School/Home.vue, Services/Ptsp.vue (dua layar paling sering dilihat), lalu Alumni/Home, Services/ExternalLetter, Services/Legalization, Services/StudentPermit, Admissions/Index, Students/Index, Services/Mutation, Alumni/Portal, School/Programs, Tracking/Index, lalu sisa Pages/Public.
Per halaman:
- hex → token (lihat koridor untuk pengecualian); #007bff dihapus.
- gradien: maksimal satu overlay hero ber-tint primary per layar; hapus teks bergradien (judul sorotan memakai warna aksen solid).
- label kapital semua dan letter-spacing lebar dihapus (judul PTSP "LAYANAN ONLINE TERINTEGRASI…" menjadi kalimat biasa, tombol "AJUKAN PERMOHONAN" menjadi "Ajukan permohonan").
- kapsul/lencana dekoratif menjadi teks biasa atau satu StatusBadge bila memang status; teks klaim JANGAN dihapus, catat di laporan (K-T8).
- radius dan bayangan mengikuti Tahap C.
- tata letak paritas MAN 4 Banjar dan isi konten tidak diubah.

TAHAP F — Verifikasi (wajib, sebelum menulis laporan)
1. Grep di resources/js/Pages/Public, resources/js/components/Public*.vue, resources/css/public-portfolio.css:
   - hex di luar blok --brand-* dan token dasar = 0 (laporkan angka sebelum/sesudah per berkas; baseline Pages/Public = 971);
   - 'gradient' hanya pada overlay hero (sebut lokasinya);
   - text-transform: uppercase = 0; font-weight 800/900 = 0; border-radius selain 6/8/12/999px/50% = 0;
   - kata contoh|dummy|sample|demo di teks UI = 0.
2. Uji tiga warna dasar lewat Pengaturan > Profil sekolah (Warna dasar sekolah): #3157a4 (biru), #047857 (hijau), #7255ae (ungu). Untuk tiap warna, tangkapan layar 1440×900 dan 390×844 pada: /dashboard (admin, terang & gelap), /, /layanan/ptsp, satu form layanan, satu tabel publik, /login, satu halaman galat 404. Simpan di output/playwright/tema-sinkron/<warna>/. Buktikan --school-primary == --public-primary di tiap halaman (log JSON). Kembalikan warna dasar ke nilai semula setelah uji.
3. Kontras: jalankan skrip kontras antislop-human untuk teks di atas primary, teks muted di atas surface publik, pita topbar, dan tombol aksen, untuk ketiga warna. Semua ≥4,5:1 (teks besar ≥3:1). Bila sebuah warna dasar tidak lolos, mekanisme assertAccessibleColor di SchoolController yang menolaknya; jangan mengakalinya di CSS.
4. Keyboard: Tab melalui header publik, menu E-Layanan, satu form layanan; fokus terlihat; 0 galat konsol.
5. Test: php artisan test --parallel --filter='Branding|MadrasahPublicTheme|PublicNeutralization|PublicContent|PublicBladeRenderer|PublicEditable|SchoolProfile'; perbarui asersi MadrasahPublicThemeTest agar membuktikan warna mengikuti theme_primary. npm run build. vendor/bin/pint --test untuk berkas PHP yang diubah.

KELUARAN
- docs/HANDOFF.md: bagian baru "Paket T1 — Sinkronisasi Tema Publik & Admin — Gemini — <tanggal> — SIAP_REVIEW", format: Status / Ringkasan per tahap / File / Verifikasi (perintah + hasil nyata, angka grep sebelum-sesudah) / Keputusan yang menyimpang / Risiko / Temuan konten aturan 09 untuk User / Design Gate antislop.
- standar-ui-project/projects/school_suite/README.md dan theme.md (tambahan catatan proyek saja).
- Tanpa commit. Setelah selesai, hasil direview Codex (docs/CODEX_REVIEW.md) lalu Claude.
```

## Kriteria penerimaan Claude

1. Mengganti Warna dasar sekolah di Pengaturan langsung mengubah admin **dan** seluruh situs publik (termasuk portal madrasah, login, dan halaman galat) tanpa sisa hijau/biru tetap.
2. Grep Tahap F butir 1 terpenuhi; angka sebelum/sesudah tercatat.
3. Kontras AA lolos untuk tiga warna uji; topbar tidak kehijauan pada base non-hijau.
4. Komponen publik memakai komponen bersama; tidak ada varian tombol/badge baru tanpa alasan.
5. Struktur paritas MAN 4 Banjar dan isi konten tidak berubah; temuan aturan 09 diserahkan ke User.
6. Test terdampak, build, dan pint lulus; tangkapan layar lengkap di `output/playwright/tema-sinkron/`.
