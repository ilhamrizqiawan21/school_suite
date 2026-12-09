# Prompt Paket T3b — Beranda Alumni dan Poster SOP (sisa konvergensi visual)

Tanggal: 9 Desember 2026 · Pengarah/Reviewer: Claude · Pelaksana: **Codex** · Lanjutan T3 (disetujui Claude, 9 Des 2026)
Status: SIAP_DIKERJAKAN · Keputusan di bawah dibuat Claude atas delegasi User.

## Latar

Setelah T3, dua area publik masih tampak sangat berbeda dari admin (lihat `output/playwright/t3/perbandingan/data-alumni-1440.png` dan `legalisir-1440.png`):

1. **`Pages/Public/Alumni/Home.vue`** (2.348 baris): panel krem "Hall of Fame" (krem dilarang, aturan 08), strip pintasan gelap kedua di tengah halaman, kotak statistik berangka "0" dengan gaya lama, label kapital kecil ("HALL OF FAME", "PROGRAM & LAYANAN UNGGULAN"), 90 kelas palet Tailwind, 4 gradien lokal.
2. **Poster SOP** di `components/LegalizationProcedure.vue` dan `components/MutationProcedure.vue` (tampil di `/layanan/legalisir` dan `/layanan/mutasi`): banner hijau gelap bergradien, "STANDAR OPERASIONAL PROSEDUR" dan judulnya berhuruf kapital lewat `public/madrasah-theme/procedures.css` (`text-transform: uppercase` di baris 67, 78, 340, 351), `MutationProcedure` memuat 161 hex dan style inline.

## Keputusan Claude (mengikat)

- **K-T3b-1. Struktur dan isi dipertahankan** (langkah 01–06, ikon, jadwal, klaim "Bebas Pungli", urutan section alumni). Hanya gaya yang berubah; tidak ada teks yang dihapus kecuali mengubah huruf kapital menjadi kalimat biasa.
- **K-T3b-2. Poster SOP.** Banner → bidang solid `--public-deep` (tanpa gradien, tanpa bayangan besar), teks `--public-on-deep`; "Standar operasional prosedur" dan judul dalam kalimat biasa (hapus `text-transform: uppercase` pada selektor `.sop-*`); kartu langkah `--surface` + `--line`, radius 8, nomor langkah bertoken; ilustrasi SVG memakai `currentColor`/token (K-T2-7) sehingga ikut warna dasar sekolah. Batasi perubahan CSS pada selektor `.sop-*` di `procedures.css` agar halaman Blade paritas (home, PTSP, Lapor) **tidak** berubah; buktikan dengan tangkapan layar Blade sebelum/sesudah identik.
- **K-T3b-3. Alumni — panel krem.** "Hall of Fame" menjadi kartu `--surface`, border `--line`, garis aksen atas 3 px `--public-accent`, radius 8; keadaan kosong memakai `StateFeedback` (sebut sebab + satu aksi).
- **K-T3b-4. Alumni — strip pintasan gelap.** Ubah menjadi baris kartu terang (`--surface`, `--line`) dengan ikon dan label; tanpa latar gelap. Hanya **satu** area berlatar primer/gelap per layar: overlay hero (jika ada) atau pita judul, bukan keduanya.
- **K-T3b-5. Alumni — statistik** memakai `MetricSummaryCard` (nol tampil "—", aksen `--chart-*`); satu strip saja, bukan dua (hero dan setelahnya) — pertahankan yang di bawah judul halaman, hapus duplikasi bila datanya sama persis.
- **K-T3b-6. Alumni — label dan palet.** Label kapital → kalimat biasa; kelas palet Tailwind di `Alumni/Home.vue` (90) → token (K-T2-6); gradien lokal dihapus; radius 6/8/12/999/50% saja; tombol lewat `AppButton` (satu primer per konteks).
- **K-T3b-7. Tidak mengubah** rute, controller, data, atau alur pencarian/filter alumni (tidak menghapus pencarian ganda dalam paket ini; catat sebagai temuan bila ada).

## Prompt (salin utuh ke Codex)

```text
Peran: Codex, Tangan Kanan Claude. Kerjakan Paket T3b dari docs/PROMPT_T3B_ALUMNI_DAN_POSTER_SOP.md. Keputusan K-T3b-1..7 mengikat. Baca juga bagian "Review Claude — Paket T3" di docs/HANDOFF.md (perbaikan tabel/header yang sudah dibuat Claude jangan dibalik).

Aturan: hanya dua area ini. Semua nilai lewat token. Maks 2 percobaan per akar masalah. Tanpa commit. Jangan membaca .env. Halaman publik tidak butuh login.

TAHAP A — Baseline: tangkapan layar SEBELUM (1440×900 dan 390×844) untuk /data-alumni, /layanan/legalisir, /layanan/mutasi, serta halaman Blade paritas / (beranda), /layanan/ptsp, dan /perpustakaan (kontrol "tidak berubah"). Simpan di output/playwright/t3b/sebelum/. Sesuaikan path dengan php artisan route:list.
TAHAP B — Poster SOP (K-T3b-2): LegalizationProcedure.vue, MutationProcedure.vue (0 hex; hapus style inline berwarna), selektor .sop-* di public/madrasah-theme/procedures.css. Pastikan tidak ada selektor non-.sop yang ikut berubah.
TAHAP C — Alumni (K-T3b-3..6) di Pages/Public/Alumni/Home.vue. Kerjakan section demi section dan jalankan npm run build di tiap akhir section.
TAHAP D — Verifikasi: (1) tangkapan layar SESUDAH nama berkas sama di output/playwright/t3b/sesudah/ plus gambar perbandingan sebelum|sesudah per halaman; halaman Blade kontrol harus identik secara piksel (laporkan jumlah piksel berbeda, harus 0 di luar kolom tanggal/jam bila ada); (2) tiga warna dasar #3157a4, #047857, #7255ae pada /layanan/legalisir dan /data-alumni; (3) npm run ui:audit (tidak ada kategori naik; laporkan palet/hex Alumni/Home sebelum-sesudah, target palet 0 dan hex 0 di berkas yang disentuh), npm run test:ui, npm run build, npm run typecheck (0 galat), php artisan test --filter='Public|MadrasahPublicTheme|Branding|Alumni|Legalization|Mutation'; (4) kontras ≥4,5:1 untuk banner SOP dan kartu Hall of Fame; keyboard pada pintasan alumni; 0 galat konsol, 0 overflow pada 1440/768/390; (5) pulihkan theme_primary.
Keluaran: laporan format standar + bagian "Paket T3b — Codex — <tanggal> — SIAP_REVIEW" di docs/HANDOFF.md. Perbarui tabel "Pelanggaran K-T3 tersisa".
```

## Kriteria penerimaan Claude

1. Poster SOP tampil solid tanpa gradien/kapital, sekeluarga dengan header halaman dalam; berubah mengikuti warna dasar pada tiga warna uji.
2. `/data-alumni` tanpa panel krem, tanpa strip gelap kedua, statistik satu strip, label kalimat biasa.
3. Halaman Blade paritas (beranda, PTSP, Perpustakaan) identik dengan baseline.
4. Palet Tailwind dan hex di berkas yang disentuh = 0; audit, build, typecheck, dan tes lulus.
