# Blueprint Refactor Konten Publik ↔ Panel Admin

Tanggal: 1 Desember 2026 · Arsitek: Claude · Keputusan: [ADR-0012](adr/0012-konten-publik-terstruktur-dan-renderer-tunggal.md)
Status: **rencana; R1 sebagian tertulis (belum di-commit), direvisi oleh "Revisi 2" di bawah.**

## 0. Prasyarat & urutan terhadap pekerjaan lain

- **Pekerjaan netralisasi Gemini ([PROMPT_GEMINI_NETRALISASI_LANDING.md](PROMPT_GEMINI_NETRALISASI_LANDING.md)) harus selesai, di-review Claude, dan masuk `main` sebelum fase R2.** Keduanya menyentuh `config/public_content.php` dan `resources/views/public/madrasah/*`.
- Fase R0–R1 (skema + migrasi data, additive) boleh dikerjakan paralel karena tidak menyentuh file tampilan.
- Setting baru dari netralisasi (`parent_agency`, `prayer_location`) tetap di `schools.settings` sesuai ADR butir 7.

## 1. Peta halaman → sumber data target

| Halaman / section | Sumber sekarang | Sumber target |
|---|---|---|
| Hero, ticker, sambutan | blok `home.hero`/`home.welcome` + `text_NNN` + kolom `schools` | `public_sections` (home/hero, home/ticker items) + `schools.principal_*` |
| Zona Integritas (komitmen, dokumentasi, 6 area) | `settings.integrity_zone` + slot tetap | sections `home/zi`, `integrity/areas` + items |
| Kartu layanan PTSP di beranda & katalog E-Layanan | slot tetap + `settings.service_catalog` | `public_service_catalog` (status) + section `home/services` (judul) |
| Jumlah GTK | teks "75+" | query Academic (jumlah guru/tendik aktif) |
| Peminatan | slot tetap 4 kartu | section `home/programs` + items (badge, fitur di `meta.features[]`) |
| Fasilitas | slot tetap 4 kartu | section `home/facilities` + items (gambar, tautan) |
| Berita, prestasi, galeri, unduhan, organisasi, GTK, IKM | tabel domain ✅ | tetap. Hanya judul section yang pindah ke `public_sections` |
| Video | `settings.public_videos` | `public_videos` |
| Banner PPDB | teks | periode aktif Admissions (buka/tutup/segera) + section `home/ppdb` |
| Profil: nilai, pilar | blok `profile.*` | sections `profile/values`, `profile/pillars` + items |
| Footer, kontak | `shell.footer` + kolom `schools` | section `shell/footer` + `schools` + `settings` |
| Hero tiap halaman layanan | blok `*.hero` | section `<page>/hero` |
| SEO per halaman | blok `seo.*` | section `<page>/seo` |
| Label tombol, bantuan form, pesan | `copy.*` `text_NNN` (2.681 field) | `lang/id/public.php` (tidak bisa diedit admin) |

## 2. Fase kerja

### R0 — Baseline (Codex)
- Snapshot Playwright semua halaman konten (1280×720, 390×844) sebagai pembanding visual.
- Ekspor contoh `schools.settings` dari DB dev sebagai fixture test migrasi.
- Daftar seluruh pembaca/penulis `settings.public_content|public_videos|integrity_zone|service_catalog` (controller, service, Vue admin).

### R1 — Skema & migrasi data (Codex) · paralel dengan Gemini
- Migrasi 5 tabel sesuai ADR (FK `school_id` cascade, index `(school_id, page, sort_order)`).
- Model + `PublicContentService` (Core/Application) dengan method `sectionsFor(school, page, draft)`, `publish(school, actor, expectedRevision)`, `restore(...)`, `schedule(...)`. Terbit memakai transaksi + `SchoolScopeService::lockSchool()`.
- Mapping `text_NNN` → section/item ditulis eksplisit di `app/Modules/Core/Infrastructure/PublicContent/LegacyBlockMap.php` (hanya untuk konten sekolah; microcopy tidak dipetakan).
- Command `public-content:migrate-settings --dry-run` + laporan.
- Seeder default netral (section kosong dengan judul generik) untuk instalasi baru.
- Test: round-trip migrasi, idempotensi, publish/restore/konflik revisi, retensi 15, preview butuh otorisasi.

### R2 — Panel admin "Konten Publik" (Gemini, UI dirancang Claude)
- **Mockup acuan wajib:** [docs/mockup/figcraft-konten-publik/](mockup/figcraft-konten-publik/README.md) (25 artboard KP-00 s.d. KP-20 + KP-00b). Penyimpangan dari mockup dicatat sebagai override di HANDOFF.
- Navigasi: Halaman → Section → Item. Tiap section: toggle tampil, urutan (drag + tombol naik/turun untuk keyboard), field berlabel manusia, unggah gambar (validasi mime/ukuran, simpan di disk publik per sekolah).
- Bar status global: *Draft belum terbit (n perubahan)* · Pratinjau · Terbitkan · Jadwalkan · Riwayat (restore).
- Halaman Video dan Katalog Layanan sebagai CRUD tabel biasa.
- Editor `text_NNN` lama dihapus dari `Core/School/Edit.vue` (form identitas sekolah tetap).
- Ikuti `standar-ui-project` + antislop. Uji keyboard/fokus.

### R3 — Renderer Blade membaca data baru (Gemini)
- Ganti slot tetap dengan `@foreach` item. Section/koleksi kosong mengikuti aturan empty state netralisasi.
- Microcopy dipindah ke `lang/id/public.php` (`__('public.home.read_more')`).
- Angka GTK dan banner PPDB dari query domain.
- Bandingkan visual dengan snapshot R0: tampilan harus sama saat data hasil migrasi identik.

### R4 — Pensiun renderer Vue duplikat (Codex)
- Route konten selalu me-render Blade: `/`, `/profil-sekolah`, `/direktori-gtk`, `/berita`, `/berita/{slug}`, `/galeri`, `/galeri/video`, `/prestasi`, `/perpustakaan`.
- Halaman konten yang hanya ada di Vue (`akademik-fasilitas`, `kesiswaan-prestasi`, `kontak`, `struktur-organisasi`, `pusat-unduh`, `zona-integritas`, `jadwal-salat`, `e-layanan`, `data-siswa`) dibuat versi Blade-nya, lalu Vue-nya dihapus. Halaman transaksi layanan tetap Vue di dalam shell.
- Hapus `Pages/Public/School/*` dan halaman sejenis yang sudah punya versi Blade, cabang `PUBLIC_PORTAL_THEME`, dan blok `copy.vue_*`.

### R5 — Pembersihan & penerimaan (Codex + review Claude)
- Hapus fallback pembacaan JSON, blok `copy.*`, dan key konten di `settings` (dengan backup).
- Grep: tidak ada `copy.blade_`, `copy.vue_`, atau `text_[0-9]{3}` di `resources/` dan `app/`.
- Suite paralel penuh + Playwright E2E: admin ubah → pratinjau → terbit → publik berubah → restore.
- Perbarui `HANDOFF.md`, `TODO_ADMIN_PUBLIC_INTEGRATION.md` (AP-04/05/06/07/08 merujuk ADR-0012), dan `INSTALLATION.md`.

## 3. Pembagian peran

| Fase | Pelaksana | Review |
|---|---|---|
| R0, R1, R4, R5 | Codex (backend/migrasi kritis) | Claude |
| R2, R3 | Gemini (UI) sesuai rancangan Claude | Claude |

## 4. Risiko

| Risiko | Mitigasi |
|---|---|
| Override `text_NNN` milik MAN 4 Banjar hilang saat migrasi | `--dry-run` + laporan unmapped + backup JSON. Flag `public_content.source` untuk rollback |
| Bentrok dengan netralisasi Gemini | R2+ menunggu merge netralisasi |
| Regresi visual | Snapshot R0 sebagai pembanding wajib di R3/R4 |
| Instalasi MAN 4 Banjar yang sudah live | Migrasi additive, jalankan di staging dengan dump produksi sebelum rilis |

---

## Revisi 2 — 2 Desember 2026 (mengikat; menang atas fase di atas bila bertentangan)

Dasar: [ADR-0012 Addendum 1](adr/0012-konten-publik-terstruktur-dan-renderer-tunggal.md) dan [MENU_TARGET_SITUS_PUBLIK.md](MENU_TARGET_SITUS_PUBLIK.md). **Gemini menjadi pelaksana semua fase kode**; Codex hanya dipanggil bila Gemini buntu (aturan 2 percobaan). Claude mereview setiap paket.

### Pelaksana dan urutan paket

| Paket | Isi | Bergantung pada | Prompt |
|---|---|---|---|
| **P1** | Perbaikan skema + service (ADR A2–A6): kolom tambahan, `type`, `uuid`, soft delete, restore → draft, SEO mapping, Gate `public-content.*`, command `prune-media` | — (tidak menyentuh tampilan) | PROMPT_GEMINI_KONTEN_PUBLIK §P1 |
| **P2** | Menu & route (M1): grup Situs Publik di sidebar yang ada, `config/navigation.php`, URI `/situs-publik/*` + redirect 301, breadcrumb, tes navigasi | — (paralel dengan P1) | §P2 |
| **P3** | Editor "Halaman & Section", Video, Katalog, Riwayat & Jadwal Terbit (R2) | P1, P2, **netralisasi merged**, mockup KP-00..KP-20 | §P3 |
| **P4** | Renderer Blade membaca tabel + `lang/id/public.php` (R3) | P1, P3 data tersedia, netralisasi merged | §P4 |
| **P5** | Topbar (M2) | **KP-00b disetujui User** (artboard sudah digambar, revisi 4) | ditulis setelah persetujuan |
| R4, R5 | Pensiun Vue duplikat; pembersihan | P4 diterima | prompt terpisah nanti |

### Perubahan atas R1 (menggantikan butir lama)
- Skema mengikuti ADR A2 (kolom `type`, `uuid`, `visible_from/until`, `*_alt`, `updated_by`, soft delete; revisi `note/published_at/restored_from_revision_no`).
- `restore()` hanya menyalin snapshot ke tabel kerja (draft); **tidak** membuat revisi terbit.
- Video dan Katalog: tulis langsung + buang cache; tidak masuk snapshot.
- `LegacyBlockMap`: SEO → `page=<slug>, key=seo`; kolom generik dipetakan per `type`; entri tak terpetakan masuk laporan.
- Gate `public-content.edit` (admin, operator) dan `public-content.publish` (admin).

### Perubahan atas R2 (menggantikan butir lama)
- Menu: grup **Situs Publik** dengan 9 item sesuai MENU_TARGET §3. Editor `text_NNN` di `Core/School/Edit.vue` dihapus; form identitas sekolah tetap di Pengaturan › Profil Sekolah.
- **Override mockup:** mockup revisi 4 sudah memuat butir 1–4 di bawah (KP-12/13, KP-10/09, KP-01, KP-14/15). Bila ada selisih, daftar ini menang:
  1. KP-12 (Video) dan KP-13/KP-13b (Katalog): **tidak ada bar "Draft belum terbit"**, tombol **"Simpan"** bukan "Simpan ke draft"; simpan = tayang.
  2. KP-10 (Riwayat/Restore): tombol **"Pulihkan ke draft"**, dialog menjelaskan bahwa hasilnya belum tayang sampai diterbitkan.
  3. KP-01: kartu/filter "Disembunyikan" dibaca **"Section tersembunyi"**.
  4. KP-14 (Identitas & SEO): Identitas/tema **tidak** dibuat di grup Situs Publik; SEO menjadi **tab "SEO"** di editor halaman. Papan identitas mockup hanya acuan visual untuk form Profil Sekolah.
  5. Tombol Terbitkan/Jadwalkan/Tarik hanya tampil untuk Admin; Operator melihat info "Menunggu persetujuan admin" (teks netral) dan bisa menyimpan draft.
- Pilihan jenis section di dialog "Tambah section" mengikuti katalog ADR A3 (bukan field bebas).

### Perubahan atas R3
- Tambahan: rentang tayang (`visible_from/until`) dievaluasi saat render; item/section di luar rentang tidak dirender.
- Gambar yang punya `*_alt` memakai alt-nya; tanpa alt → `alt=""` dan dekoratif.

### Gerbang penerimaan per paket
Setiap paket: tes relevan paralel (`php artisan test --parallel --filter=...`), `npm run build` (bila menyentuh JS), `vendor/bin/pint --test` pada berkas yang diubah, entri HANDOFF, dan daftar override/asumsi. Paket UI (P3, P5) wajib Playwright 1280×720 dan 390×844 dengan screenshot di `output/playwright/konten-publik/` serta pemeriksaan keyboard.
