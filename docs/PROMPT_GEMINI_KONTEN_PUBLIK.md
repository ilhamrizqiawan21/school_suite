# Prompt Gemini · Refactor Konten Publik ↔ Panel Admin (P1–P4)

Tanggal: 2 Desember 2026 · Penyusun: Claude (Architect) · Pelaksana: Gemini · Reviewer: Claude
Kerjakan **satu paket per sesi, berurutan menurut tabel di blueprint** (P1 dan P2 boleh paralel; P3 dan P4 menunggu syaratnya). Salin blok "Pembuka" lalu blok paket yang dipilih.

## Pembuka (wajib di setiap sesi)

```text
Anda adalah Implementator Code School Suite di bawah arahan dan review Claude. Baca dulu, berurutan:
1. docs/GEMINI.md dan docs/AI_RULES.md
2. docs/adr/0012-konten-publik-terstruktur-dan-renderer-tunggal.md (termasuk ADDENDUM 1; addendum menang bila bertentangan)
3. docs/BLUEPRINT_REFACTOR_KONTEN_PUBLIK.md (bagian "Revisi 2" menang atas fase lama)
4. docs/MENU_TARGET_SITUS_PUBLIK.md
5. Untuk paket UI: docs/mockup/figcraft-konten-publik/README.md + png/ (KP-00..KP-20 + KP-00b, revisi 4; baca bagian "Perubahan revisi 4") dan /home/ilhamzp/Projects/standar-ui-project (AGENTS.md, admin-panel-standards/rules/, components/, themes/).

Aturan kerja:
- Nyatakan dulu: paket, asumsi, berkas yang akan disentuh, risiko, tes yang akan dibuat. Jika butuh keputusan produk/arsitektur baru, berhenti dan ajukan opsi; jangan memilih diam-diam.
- Jangan mengubah ADR/DECISIONS.md. Jangan menyentuh perubahan lokal belum di-commit di luar ruang lingkup paket. Tabel/berkas P1 yang belum ter-commit (2026_12_02_100000_create_public_content_tables.php, PublicContentService, LegacyBlockMap, model Public*) BOLEH diubah langsung.
- Modular monolith: akses lintas modul hanya lewat service/query contract. Otorisasi di server (Gate/Policy), transaksi untuk perubahan multi-entitas.
- Maksimal 2 percobaan perbaikan per akar masalah, lalu berhenti dan laporkan opsi. Jangan mengulang command yang sama tanpa alasan baru.
- Tes tepat sasaran dan paralel: php artisan test --parallel --filter=<relevan>. Jangan melemahkan assertion lama. Laporkan hanya hasil yang benar-benar dijalankan.
- Bahasa UI dan copy: Indonesia, netral (tanpa identitas sekolah tertentu). Gunakan skill antislop/antislop-ui/playwright-cli untuk UI.
- Serah terima: perbarui docs/HANDOFF.md (paket, ringkasan, berkas/migrasi, keputusan/asumsi/override, tes + hasil, risiko, langkah review manual, rollback). Jangan menulis "selesai" bila ada tes gagal atau kriteria belum terbukti.
```

---

## P1 — Skema & service (backend, tanpa tampilan)

```text
Paket P1. Terapkan ADR-0012 Addendum 1 pada kode R1 yang sudah ada.

Kerjakan:
1. Migrasi (ubah berkas yang ada, ADR A2): tambah kolom tabel sesuai addendum — public_sections (type, uuid unik, visible_from, visible_until, media_alt, updated_by, deleted_at), public_section_items (uuid unik, visible_from, visible_until, image_alt, updated_by, deleted_at), public_content_revisions (note, published_at, restored_from_revision_no), public_videos (updated_by, deleted_at, indeks school_id+is_featured), public_service_catalog (updated_by), plus indeks tambahan. Model: SoftDeletes, uuid otomatis (Str::uuid) saat creating, cast timestamp, $fillable.
2. Katalog jenis (ADR A3): enum/konstanta PublicSectionType (hero,text,cards,list,notice,collection,seo,config) dengan metode fields() yang menyebut field wajib/diizinkan per jenis. PublicContentService memvalidasi: jenis tak dikenal → ValidationException; field di luar jenis diabaikan.
3. Snapshot (A4): isi section+item (visible & tersembunyi, tanpa soft-deleted) memakai uuid, bukan id. Terbit memakai transaksi + SchoolScopeService::lockSchool() + token expectedRevision.
4. restore(): ubah agar HANYA menyalin snapshot ke tabel kerja (draft). Tidak membuat revisi terbit, tidak mengubah konten tayang. Salinan memetakan berdasarkan uuid: baris yang ada diperbarui, yang hilang dibuat ulang, yang tidak ada di snapshot di-soft-delete. Catat restored_from_revision_no yang dipakai saat terbit berikutnya. Perbarui tes lama yang mengasumsikan restore langsung terbit (sebutkan di handoff).
5. Video & katalog (A1.1): service terpisah/metode tulis langsung (create/update/delete/reorder) + buang cache publik; tidak ikut snapshot. Jaga satu video featured per sekolah.
6. Hak akses: definisikan Gate public-content.edit (admin, operator) dan public-content.publish (admin saja) di Core. Service publish/schedule/unschedule/unpublish memeriksa Gate publish; restore & simpan draft memeriksa edit.
7. LegacyBlockMap (A5): SEO seo.vue_* / seo.blade_* → page=<slug>, key=seo, type=seo (buat peta nama blok → slug halaman, dokumentasikan). Kolom generik dipetakan per type. Entri tak terpetakan masuk laporan command, tidak dibuang.
8. Command public-content:prune-media (A6): default dry-run, opsi --force; hapus berkas public-content/{school_id}/... yang tidak dirujuk draft maupun snapshot mana pun.

Acceptance:
- php artisan migrate:fresh sukses; PublicContentTablesTest dan PublicContentLifecycleTest hijau setelah penyesuaian.
- Tes baru: restore hanya mengubah draft (konten publik tak berubah) dan bisa diterbitkan sesudahnya; restore setelah baris dihapus memakai uuid dengan benar; operator ditolak saat terbit/jadwalkan (AuthorizationException/403) tapi boleh simpan draft & restore; jenis section tak valid ditolak; SEO terpetakan ke page=<slug>; prune-media dry-run tidak menghapus apa pun dan --force hanya menghapus berkas yatim; video/katalog tampil publik seketika tanpa terbit.
- Tidak ada perubahan pada resources/views atau resources/js.
```

---

## P2 — Menu, route, dan izin (M1, tetap sidebar)

```text
Paket P2. Terapkan docs/MENU_TARGET_SITUS_PUBLIK.md §2–4, §6–8 pada sidebar yang ada. TIDAK membuat topbar (itu P5, menunggu KP-00b).

Kerjakan:
1. SidebarNavigation.vue: susun ulang grup sesuai §2 (gabung Pembelajaran+Asesmen; gabung Perwalian+Piket/BK menjadi Kesiswaan; pindah Kelola Perpustakaan ke Tata Usaha; tambah sub-judul di Akademik, Kesiswaan, Tata Usaha; tambah grup Situs Publik dengan 9 item). Hapus sub-grup publication-settings dan school-settings dari Pengaturan; Pengaturan berisi Profil Saya, Keamanan, Pengguna, Profil Sekolah, Integrasi & Kanal. Pertahankan override label/href Kepsek, guru, siswa. Pertahankan perilaku collapse, localStorage grup, dan aksesibilitas yang ada. Sub-judul adalah teks non-interaktif (role="presentation" atau heading kecil), bukan tombol.
2. config/navigation.php: rename public-site-editor → public-pages; tambah public-videos, public-service-catalog, public-history (admin, operator); hapus learning.
3. Route Core (web.php): pindahkan URI berita, galeri, pusat-unduh, zona-integritas, struktur-organisasi, portal-publik ke /situs-publik/* sesuai §3 TANPA mengubah nama route. Tambah redirect 301 dari URI lama (mempertahankan query string). Tambah route placeholder untuk halaman baru (public-pages, public-videos, public-service-catalog, public-history) yang me-render halaman Inertia sederhana "Segera hadir" bergaya standar (diganti penuh di P3), dilindungi middleware role admin,operator.
4. Perbarui semua tautan hardcode ke URI lama (grep resources/js, app, tests, docs), breadcrumb halaman-halaman terkait (induk "Situs Publik"), dan activePrefix.
5. Tes (Pest): (a) visibleKeys per peran: admin & operator melihat 9 item Situs Publik; principal, teacher, homeroom, student tidak; (b) setiap key di SidebarNavigation.vue ada di config/navigation.php dan sebaliknya, kecuali daftar pengecualian §6 (tes membaca berkas Vue sebagai teks); (c) redirect 301 + query string untuk 6 URI lama; (d) label Kepsek tidak berubah; (e) route placeholder 200 untuk admin, 403 untuk teacher.

Acceptance: kriteria §8 poin 1–7; php artisan test --parallel --filter=Navigation|Sidebar|PublicPortal|Branding hijau; npm run build sukses; Playwright 1280×720 dan 390×844 (admin): sidebar menampilkan grup baru, item aktif menyala pada URI baru, tidak ada tautan mati. Screenshot di output/playwright/konten-publik/menu/.
```

---

## P3 — Editor Situs Publik (R2, UI)

Syarat mulai: P1 dan P2 diterima Claude, **netralisasi landing merged**, tidak ada komitmen UI di `Core/School/Edit.vue` yang belum di-merge.

```text
Paket P3. Bangun halaman admin Situs Publik mengikuti mockup (docs/mockup/figcraft-konten-publik/png/) dan override di Blueprint Revisi 2 ("Perubahan atas R2"). Ganti route placeholder P2.

Halaman:
1. Halaman & Section (/situs-publik/halaman, /situs-publik/halaman/{page}): daftar halaman (KP-01) dengan jumlah section, section tersembunyi, sumber isi (Konten manual / Data otomatis / Identitas sekolah). Editor halaman (KP-02..): daftar section berurutan (drag + tombol naik/turun keyboard), toggle tampil, dialog Tambah section (pilihan jenis dari katalog ADR A3), editor field per jenis, editor item (dialog tengah, KP-"ITEM"), unggah gambar dengan alt, jadwal tayang untuk notice/cards, tab SEO per halaman. Bar status global draft: n perubahan · Pratinjau · Terbitkan · Jadwalkan (Terbitkan/Jadwalkan hanya jika can.publish; operator melihat info netral).
2. Pratinjau: membuka halaman publik dengan draft (route preview yang sudah ada/ADR butir 3), butuh Gate edit, header no-store.
3. Video (/situs-publik/video) dan Katalog E-Layanan (/situs-publik/katalog-layanan): CRUD biasa, simpan = tayang (tanpa bar draft). Video: validasi URL/ID YouTube, satu featured. Katalog: toggle tersedia + pesan pemeliharaan, urutan, label override.
4. Riwayat & Jadwal Terbit (/situs-publik/riwayat): daftar revisi (nomor, status, penulis, waktu, catatan), "Pulihkan ke draft" dengan dialog penjelasan, jadwal terbit dan batalkan jadwal (admin saja), konflik revisi (KP "TERBIT-KONFLIK") dengan pesan jelas.
5. Hapus editor text_NNN dari resources/js/Pages/Core/School/Edit.vue; field identitas/tema/kontak/sosial/instansi induk/lokasi sholat tetap.

Standar: Plus Jakarta Sans, skala tipografi tetap, ikon Lucide, header tabel tint primary, aksi tabel ikon-saja dengan tooltip, dialog di tengah, breadcrumb, empty/loading/error state, warna kategori tetap sesuai aturan 11, anggaran warna aturan 08. Komponen dipecah (jangan satu berkas raksasa); kontrak data lewat props Inertia, validasi lewat FormRequest, otorisasi di controller.

Acceptance:
- Feature test controller: CRUD section/item, urut, tampil/sembunyi, unggah gambar (mime/ukuran), simpan draft tidak mengubah publik, terbit oleh admin berhasil, operator 403, konflik revisi → pesan validasi, restore → draft, video/katalog tayang langsung.
- Playwright (skill playwright-cli) 1280×720 + 390×844: alur admin ubah judul hero → pratinjau memperlihatkan draft → publik belum berubah → terbit → publik berubah → riwayat → pulihkan ke draft → terbit. Operator: tombol terbit tidak ada. Uji keyboard: Tab/Enter/Space/Esc pada dialog dan reorder tombol naik/turun. Screenshot di output/playwright/konten-publik/editor/.
- Tidak ada kontras/fokus yang melanggar antislop-human; npm run build sukses; lint/typecheck proyek hijau.
```

---

## P4 — Renderer Blade membaca tabel (R3)

Syarat mulai: P1 diterima, P3 menghasilkan data, netralisasi merged, snapshot visual R0 tersedia (ambil dulu bila belum: Playwright semua halaman konten 1280×720 + 390×844 ke output/playwright/baseline-konten/).

```text
Paket P4. Ubah resources/views/public/madrasah/* agar membaca section/item hasil terbit, bukan blob contentBlocks['copy.blade_*']['text_NNN'].

Kerjakan:
1. PublicPortalService::madrasahShellData() memuat sections terbit via PublicContentService::sectionsFor(school, page, draft) dengan cache per sekolah (dibuang saat terbit/restore/simpan video-katalog). Sediakan helper Blade @section-like yang mengembalikan struktur terurut dan memfilter visible, visible_from/until, soft delete.
2. Ganti slot tetap dengan @foreach atas item (hero, ticker, layanan, peminatan, fasilitas, pilar, nilai, footer, hero halaman layanan). Layout, kelas, dan urutan tampilan TIDAK berubah.
3. Section collection (berita, prestasi, galeri, video, unduhan, GTK): data tetap dari domain; judul/empty_message dari section. Kosong → empty state netral, bukan kartu dummy.
4. Microcopy statis (label tombol, bantuan form, pesan) pindah ke lang/id/public.php dengan key semantik; panggil __('public...'). Mapping blok lama yang tak terpetakan dilaporkan di HANDOFF.
5. Angka GTK dari query Academic (kontrak yang ada), banner SPMB dari periode aktif Admissions (buka/tutup/segera), bukan teks.
6. SEO per halaman dari section page=<slug>,key=seo; fallback ke profil sekolah.
7. Flag public_content.source (tables|settings) sesuai ADR migrasi butir 3; default tables hanya jika sekolah punya revisi terbit, selain itu fallback JSON lama.

Acceptance:
- Tes: render dengan data migrasi identik menghasilkan HTML yang memuat teks yang sama dengan sebelum refactor (golden assertions pada ≥6 halaman); section tersembunyi/di luar rentang tak dirender; empty state netral; perubahan draft tidak tampil di publik sebelum terbit; flag settings mengembalikan perilaku lama; PublicNeutralizationTest, MadrasahPublicThemeTest, PublicPortalTest, PublicEditableContentTest tetap hijau (assertion lama tidak dilemahkan).
- Playwright dibandingkan dengan baseline R0 pada 1280×720 dan 390×844: tampilan sama untuk data identik. Selisih piksel yang disengaja dijelaskan. Screenshot di output/playwright/konten-publik/renderer/.
- Grep: tidak ada penambahan baru pola text_[0-9]{3} di resources/views.
```

---

## Setelah paket selesai
Claude mereview diff dan bukti (tes, screenshot), lalu menandai paket diterima di `docs/HANDOFF.md`. P5 (topbar) dan R4/R5 diberi prompt terpisah setelah gerbangnya terpenuhi.
