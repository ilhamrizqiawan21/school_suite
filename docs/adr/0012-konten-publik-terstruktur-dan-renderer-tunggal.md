# ADR-0012: Konten Publik Terstruktur dan Renderer Tunggal Blade Madrasah

- Status: **Accepted** (diputuskan User, 1 Desember 2026)
- Penyusun: Claude (Lead/Architect)
- Rencana kerja: [BLUEPRINT_REFACTOR_KONTEN_PUBLIK.md](../BLUEPRINT_REFACTOR_KONTEN_PUBLIK.md)

## Konteks

Hasil audit 1 Desember 2026 atas alur landing page ↔ panel admin:

1. Seluruh konten publik yang bisa diedit disimpan di satu kolom JSON `schools.settings`: `public_content` (draft, published, scheduled, sampai 15 revisi), `public_videos`, `integrity_zone`, `service_catalog`, dan `prayer_times`. Data ini tidak bisa di-query atau direlasikan, setiap penyimpanan menulis ulang satu blob, dan konflik revisi ditangani manual di JSON.
2. `School::defaultPublicContentBlocks()` mendefinisikan 118 blok. 50 di antaranya blok `copy.*` dengan 2.681 field bernama posisi (`text_001`, `href_265`, …) yang dibuat otomatis dari template. Admin mengedit string berdasarkan nomor, bukan berdasarkan arti, dan nomornya rapuh jika template berubah.
3. Koleksi berulang di landing page (fasilitas, peminatan, komitmen ZI, kartu layanan, pilar profil, hero, ticker) ditulis sebagai slot tetap di Blade. Admin tidak bisa menambah, menghapus, mengurutkan, atau memasang gambar.
4. Ada dua renderer untuk halaman yang sama: Inertia Vue (`resources/js/Pages/Public/*`, key `copy.vue_*`) dan Blade madrasah (`resources/views/public/madrasah/*`, key `copy.blade_*`), dipilih lewat `PUBLIC_PORTAL_THEME`. Setiap perubahan dikerjakan dua kali.
5. Sebagian angka dan status di landing page tidak mengambil data domain (contoh "75+ Dewan Guru", status banner PPDB).

Konten yang sudah benar karena diambil dari tabel: berita, galeri foto, prestasi siswa, pusat unduh, IKM, struktur organisasi, direktori GTK, dan seluruh transaksi layanan.

## Opsi

| Opsi | Ringkas | Alasan ditolak / diterima |
|---|---|---|
| A. Pertahankan JSON, rapikan nama key | Murah | Tidak menyelesaikan koleksi dinamis, query, revisi, dan konkurensi |
| B. Tabel generik section + item + revisi; microcopy UI ke file bahasa | Sedang | **Dipilih.** Satu model untuk semua section, admin bisa CRUD/urut/gambar, revisi teraudit |
| C. Tabel khusus per section (facilities, programs, pillars, …) | Mahal | Ledakan tabel dan editor, padahal bentuk datanya hampir sama |

Renderer: dipertahankan dua (ditolak, kerja ganda), satu Vue (ditolak, tampilan madrasah harus di-port dulu), **satu Blade madrasah (dipilih)** karena tampilan inilah yang diminta klien dan paritasnya paling lengkap.

## Keputusan

1. **Renderer tunggal per halaman.** Halaman konten/landing dirender Blade madrasah. Halaman transaksi layanan (PTSP, legalisir, izin, mutasi, kelulusan, lapor, buku tamu, surat dinas, surat kuasa, lacak, verifikasi, PPDB, alumni, akun PTSP) tetap Inertia Vue di dalam shell Blade madrasah, seperti sekarang. Halaman Vue publik yang punya kembaran Blade dipensiunkan. `PUBLIC_PORTAL_THEME` tidak lagi memilih renderer. Variasi tampilan hanya lewat token tema (`School::PUBLIC_THEME_PRESETS`).
2. **Pemilik data: modul Core.** Tabel baru:
   - `public_sections`: `id, school_id, page, key, visible, sort_order, eyebrow, title, subtitle, body, cta_label, cta_url, media_path, options(json), timestamps`, unik `(school_id, page, key)`.
   - `public_section_items`: `id, section_id, sort_order, visible, title, subtitle, body, badge, icon, image_path, link_url, link_label, meta(json), timestamps`.
   - `public_content_revisions`: `id, school_id, revision_no, status(draft|published|scheduled|archived), snapshot(json), publish_at, published_by, created_by, timestamps`, unik `(school_id, revision_no)`.
   - `public_videos`: `id, school_id, title, youtube_id, description, published_at, is_featured, sort_order, visible, timestamps`.
   - `public_service_catalog`: `id, school_id, code, available, maintenance_message, sort_order, visible, label_override, timestamps`, unik `(school_id, code)`.
3. **Draft/publish pada tingkat situs.** Admin mengedit tabel kerja (`public_sections`/`items`). Tombol *Terbitkan* membuat snapshot di `public_content_revisions` dengan status published. Halaman publik membaca snapshot terbit terakhir (di-cache per sekolah, cache dibuang saat terbit/restore). Preview draft membaca tabel kerja, khusus pengguna yang lolos `Gate::allows('update', $school)`. Restore = salin snapshot ke tabel kerja, lalu buat revisi baru. Retensi revisi tetap 15, nomor revisi tidak pernah dipakai ulang.
4. **Microcopy UI tidak lagi bisa diedit admin.** Label tombol, teks bantuan formulir, dan pesan sistem dipindahkan ke `lang/id/public.php` dengan key semantik. Yang bisa diedit admin hanya konten milik sekolah (judul/subjudul section, item, CTA, SEO per halaman). Blok `copy.*` beserta field `text_NNN`/`href_NNN` dihapus setelah migrasi data.
5. **SEO per halaman** disimpan sebagai section `page=<slug>, key=seo` (title, description di `title`/`subtitle`, gambar OG di `media_path`).
6. **Angka dan status dari domain, bukan teks.** Jumlah GTK diambil dari kontrak query Academic yang sudah ada. Status banner PPDB dari periode aktif Admissions. Status layanan dari `public_service_catalog`. Akses lintas modul hanya lewat service/query contract, tidak ada akses tabel langsung.
7. **`schools.settings` hanya untuk konfigurasi kecil**: tema, lokasi sholat, media sosial, jam layanan, kontak darurat, URL peta/WhatsApp, kop surat, instansi induk. Tidak ada lagi konten publik di sana.

## Konsekuensi

- (+) Admin bisa CRUD, mengurutkan, menyembunyikan, dan memasang gambar pada semua koleksi landing page. Satu sumber data untuk satu tampilan.
- (+) Revisi teraudit per baris, dan konkurensi ditangani database (row lock pada `schools` saat terbit).
- (+) Pekerjaan UI tidak dobel lagi.
- (−) Migrasi data dari JSON harus akurat. Override lama dengan key `text_NNN` hanya bisa dipetakan ke section/item jika mapping-nya ditetapkan. Override microcopy yang tidak terpetakan dilaporkan, tidak dibuang diam-diam.
- (−) Tema "Calm Academic" (Vue) hilang sebagai pilihan renderer. Jika masih dibutuhkan, cukup dibuat sebagai preset token warna di Blade.

## Migrasi & rollback

1. Migrasi skema bersifat additive. Tabel lama/JSON tidak disentuh.
2. Command idempoten `php artisan public-content:migrate-settings {--school=} {--dry-run}` memindahkan JSON ke tabel. Command ini juga mencetak laporan: blok terpetakan, override microcopy yang tidak terpetakan, dan jumlah item per section.
3. Satu rilis transisi: reader membaca tabel baru. Jika sekolah belum punya revisi terbit, reader memakai JSON lama (feature flag `public_content.source=tables|settings`, default `tables` setelah verifikasi).
4. Setelah diterima, rilis berikutnya menghapus pembacaan JSON, menghapus `copy.*` dari `defaultPublicContentBlocks()`, dan membersihkan key `public_content`, `public_videos`, `integrity_zone`, `service_catalog` dari `settings` lewat command terpisah (dengan backup JSON ke `storage/app/backups/`).
5. Rollback rilis transisi: set flag ke `settings`. JSON lama masih utuh.

## Bukti yang diwajibkan

Feature test migrasi (round-trip data JSON contoh → tabel → render sama), test draft/preview/publish/restore/konflik, test otorisasi preview, snapshot Playwright 1280×720 dan 390×844 sebelum/sesudah untuk halaman konten, serta grep bahwa tidak ada lagi `copy.blade_` / `copy.vue_` / `text_[0-9]{3}` di `resources/` setelah fase pembersihan.

---

## Addendum 1 — 2 Desember 2026 (Accepted oleh User)

Hasil review skema R1 (`2026_12_02_100000_create_public_content_tables.php`, `PublicContentService`, `LegacyBlockMap`) dan keputusan User. Addendum ini **mengubah** butir 2 dan 3 di atas bila bertentangan.

### A1. Keputusan produk (User)
1. **Video dan Katalog E-Layanan berlaku langsung.** Keduanya tidak ikut draft/snapshot: simpan = tayang. Cache publik dibuang saat simpan. Section/halaman lain tetap draft → terbit.
2. **Restore revisi = salin snapshot ke draft**, TIDAK langsung terbit. Admin meninjau pratinjau lalu menekan Terbitkan. (`PublicContentService::restore()` sekarang menerbitkan langsung; wajib diubah.)
3. **Hak akses:** Admin dan Operator boleh mengubah draft dan memulihkan revisi ke draft. **Terbitkan, Jadwalkan, Batalkan jadwal, dan Tarik terbit hanya Admin.**

### A2. Kolom tambahan skema
Migrasi R1 belum pernah dijalankan di lingkungan mana pun dan belum di-commit, jadi **ubah berkas migrasi yang ada**, jangan membuat migrasi susulan. Jika ternyata sudah ter-commit/ter-migrate, buat migrasi baru.

| Tabel | Tambahan |
|---|---|
| `public_sections` | `type string(30)` (katalog jenis di A3), `uuid` unik (identitas stabil lintas snapshot), `visible_from timestamp null`, `visible_until timestamp null`, `media_alt string(200) null`, `updated_by FK users null`, `deleted_at` (soft delete) |
| `public_section_items` | `uuid` unik, `visible_from`, `visible_until`, `image_alt string(200) null`, `updated_by`, `deleted_at` |
| `public_content_revisions` | `note string(255) null`, `published_at timestamp null`, `restored_from_revision_no unsigned int null` |
| `public_videos` | `updated_by`, `deleted_at`, indeks `(school_id, is_featured)` |
| `public_service_catalog` | `updated_by` |

Indeks tambahan: `public_sections (school_id, type)`, `public_section_items (section_id, visible, sort_order)`. Snapshot menyimpan `uuid`, bukan `id`, agar restore tidak salah sasaran setelah baris dihapus/dibuat ulang.

### A3. Katalog jenis section (`public_sections.type`)
Daftar tertutup, divalidasi di `PublicContentService` dan dipakai editor untuk memilih field yang tampil. Jenis baru = perubahan kode, bukan data.

| type | Dipakai untuk | Field section | Item |
|---|---|---|---|
| `hero` | hero beranda & hero halaman layanan | eyebrow, title, subtitle, cta, media | tidak |
| `text` | sambutan, tentang, komitmen | eyebrow, title, body, media | tidak |
| `cards` | layanan, peminatan, fasilitas, pilar, nilai | eyebrow, title, subtitle | title, subtitle, icon/image, link, badge, `meta.features[]` |
| `list` | ticker, syarat, FAQ ringkas | title | title, body |
| `notice` | pengumuman publik beranda | title, body, cta, `options.variant`, jadwal tayang | tidak |
| `collection` | berita, prestasi, galeri, unduhan, GTK (data dari domain) | eyebrow, title, subtitle, `options.empty_message`, `options.limit` | tidak (item dari domain) |
| `seo` | SEO per halaman | title, subtitle (=description), media (=OG) | tidak |
| `config` | konfigurasi kecil section (mis. komitmen ZI) | title, body | tidak |

Pembeda sumber isi di UI (mockup): **Konten manual** (`text/cards/list/notice/hero`), **Data otomatis** (`collection`), **Identitas sekolah** (dari `schools`).

### A4. Aturan snapshot dan revisi
1. Snapshot = seluruh section + item `visible` maupun tersembunyi (agar restore utuh), memakai `uuid`. Soft-deleted tidak ikut.
2. `revision_no` naik monoton per sekolah, tidak dipakai ulang walau retensi 15 memangkas lama. Restore membuat **draft** (bukan revisi terbit); `restored_from_revision_no` dicatat pada revisi berikutnya yang terbit.
3. Terbit: transaksi + `SchoolScopeService::lockSchool()` + cek token revisi (`expectedRevision`); konflik → `ValidationException` tanpa menimpa.
4. Reader publik membaca snapshot terbit terakhir; jadwal tayang (`visible_from/until`) dievaluasi saat render, bukan saat terbit.
5. `visible_from/until` hanya untuk section `notice` dan item `cards`; jenis lain mengabaikannya.

### A5. SEO
Section `page=<slug>, key=seo, type=seo`, `<slug>` = slug halaman publik (mis. `home`, `news`, `gallery`). `LegacyBlockMap` sekarang memetakan SEO ke `page=seo` — **salah**, wajib diperbaiki dan dipetakan dari `seo.vue_*` / `seo.blade_*` ke slug halaman yang sesuai. Entri tak terpetakan dilaporkan, bukan dibuang.

### A6. Media
`media_path`, `image_path` hanya menunjuk berkas di disk publik `public-content/{school_id}/…`. Hapus section/item (soft delete) tidak menghapus berkas; command `public-content:prune-media` (dry-run default) menghapus berkas yang tidak dirujuk draft maupun snapshot mana pun. `*_alt` wajib saat gambar bermakna (validasi lunak: peringatan di UI, bukan blokir).

### A7. Tata letak menu
Konten publik keluar dari grup Pengaturan menjadi grup top-level **Situs Publik**. Rincian: [MENU_TARGET_SITUS_PUBLIK.md](../MENU_TARGET_SITUS_PUBLIK.md). Identitas/tema/kontak/sosial/instansi induk/lokasi sholat tetap di **Pengaturan › Profil Sekolah** (dipakai juga oleh kop surat dan dokumen); SEO per halaman berada sebagai tab di editor halaman.

### A8. Dampak ke fase
R1 direvisi (A2–A5), R2 mencakup menu dan hak akses (A1.3, A7). Lihat [BLUEPRINT_REFACTOR_KONTEN_PUBLIK.md](../BLUEPRINT_REFACTOR_KONTEN_PUBLIK.md) bagian "Revisi 2".
