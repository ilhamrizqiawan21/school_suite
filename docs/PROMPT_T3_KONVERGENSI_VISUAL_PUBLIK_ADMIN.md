# Prompt Paket T3 — Konvergensi Visual Halaman Dalam Publik ↔ Admin (perubahan yang terlihat)

Tanggal: 9 Desember 2026 · Pengarah/Reviewer: Claude · Pelaksana: **Codex** · Didahulukan (keputusan Claude 9 Des 2026): tidak menunggu sisa T2 (Tahap E lanjutan dan F) maupun U6b. Halaman publik tidak butuh login.
Status: SIAP_DIKERJAKAN

## Latar

T1 dan T2 menyatukan sumber warna dan komponen, tetapi hasilnya belum terlihat oleh pengguna (keluhan User, 9 Des 2026). Perbandingan tangkapan layar `output/playwright/tema-sinkron/biru-3157a4/home-1440.png` dengan dashboard dan Data siswa admin menunjukkan perbedaan bentuk, bukan warna:

1. Pita judul halaman dalam publik: bidang biru gelap bergradien setinggi ±190 px, judul di tengah, kapsul "Direktori Resmi Sekolah". Admin: judul 24 px rata kiri, tanpa pita.
2. Tombol berwarna-warni (kuning, biru, merah, hitam) di publik; admin hanya primer dan netral.
3. Label kapital dan kapsul dekoratif di banyak tempat.
4. Tabel `/data-siswa`: kolom tidak sejajar (header tengah, isi kiri, kolom Kelas berlatar tint sendiri, nomor menempel kiri). Ini cacat tampilan, bukan gaya.
5. Kontrol formulir publik 44 px dan lebih bulat; admin 36 px, radius 6.
6. Strip statistik publik berangka warna-warni (biru, merah, hijau); admin memakai `MetricSummaryCard` dengan angka `--ink`.

## Keputusan Claude (mengikat)

- **K-T3-1. Cakupan.** Hanya **halaman dalam** situs publik. Beranda, `/login`, dan halaman paritas MAN 4 Banjar yang diminta identik oleh klien (home madrasah, PTSP landing, Lapor landing, Perpustakaan Blade) **tidak diubah strukturnya**. Daftar halaman dalam: Data Siswa, Data Alumni (Home/Directory/Portal), Legalisir, Surat Izin, Mutasi, Pengaduan (form dan transparansi), Cek Kelulusan, Tracking, Verifikasi, Kuasa, Perpustakaan Vue, Berita/Unduhan/Direktori bila memakai Vue.
- **K-T3-2. Satu kerangka halaman dalam.** Buat satu komponen `PublicPageHeader` (atau perluas `PublicSectionLayout`, pilih yang sudah ada; alasan di laporan) berisi: breadcrumb, judul 24/32 berat 600 rata kiri, deskripsi satu baris `--ink-soft`, aksi di kanan, latar `--surface` atau `--public-paper`, garis bawah `--line`, tanpa gradien, tanpa kapsul. Menggantikan pita gradien di semua halaman dalam. Jarak horizontal sama dengan gutter admin.
- **K-T3-3. Tabel publik = `.app-table`**, termasuk perbaikan penyelarasan: header dan sel sejajar per kolom (nomor sempit tengah, nama kiri, angka kanan `tabular-nums`, status tengah), tanpa kolom berlatar tint tersendiri, kosong "—", `TablePagination`.
- **K-T3-4. Tombol dan kontrol.** `AppButton` md (36 px) untuk aksi dalam halaman; satu primer per konteks, sisanya sekunder; tidak ada tombol merah/hitam/kuning kecuali hapus (merah) dan satu CTA utama per layar. Input/select/textarea lewat `FormField` (36 px, radius 6). Ukuran `lg` hanya untuk header situs.
- **K-T3-5. Strip statistik** memakai `MetricSummaryCard` (angka `--ink`, aksen `--chart-*`), maksimal 4 per baris, 2 di ponsel.
- **K-T3-6. Lencana/label.** Kapsul dekoratif dihapus; yang benar-benar status memakai `StatusBadge`; label kapital semua → kalimat biasa. Teks klaim tidak dihapus (K-T8 T1).
- **K-T3-7. Tidak mengubah** rute, controller, data, atau isi konten selain gaya. Tanpa komponen baru selain K-T3-2 (dengan alasan).

## Prompt (salin utuh ke Codex)

```text
Peran: Codex, Tangan Kanan Claude. Kerjakan Paket T3 dari docs/PROMPT_T3_KONVERGENSI_VISUAL_PUBLIK_ADMIN.md. Keputusan K-T3-1..7 mengikat. Tujuan: perubahan yang TERLIHAT jelas bagi pengguna saat berpindah dari admin ke halaman dalam publik. Tidak perlu menunggu sisa T2.

Baca: dokumen ini, docs/DESIGN.md, docs/UI_STANDARDISASI_ADMIN.md (K1, K4, K7), docs/HANDOFF.md bagian T2. Skill: antislop (during), antislop-ui, playwright-cli.
Aturan: hanya halaman dalam (K-T3-1); beranda/login/paritas tidak disentuh. Semua nilai lewat token. Maks 2 percobaan per akar masalah. Tanpa commit. Jangan membaca .env. Kredensial hanya lewat stdin tersembunyi.

TAHAP A0 — Audit jujur: ubah scripts/ui-audit.mjs agar kategori tailwindPalette mengecualikan lapisan kompatibilitas mode gelap di resources/css/app.css (selektor `html[data-theme='dark'] .bg-…` dan blok `button.bg-…` yang memetakan kelas palet ke token). Perbarui baseline dengan catatan alasan; tambah satu tes di tests/ui/ui-audit.test.mjs. Angka lain tidak boleh berubah.
TAHAP A — Baseline visual: tangkapan layar SEBELUM (1440×900 dan 390×844, warna dasar #3157a4) untuk: /data-siswa, /data-alumni, /layanan/legalisir, /layanan/surat-izin, /layanan/mutasi, /layanan/pengaduan, /cek-kelulusan. Simpan di output/playwright/t3/sebelum/. Sesuaikan path dengan rute nyata (php artisan route:list).
TAHAP B — Kerangka: PublicPageHeader (K-T3-2); satu CSS sumber; hapus pita gradien dan kapsul pada halaman dalam.
TAHAP C — Halaman, urut: Data Siswa (termasuk perbaikan tabel K-T3-3 dan strip statistik K-T3-5), Data Alumni, Legalisir, Surat Izin, Mutasi, Pengaduan, Cek Kelulusan, Tracking, Verifikasi, Kuasa, sisanya. Tombol/kontrol sesuai K-T3-4, label sesuai K-T3-6.
TAHAP D — Verifikasi: (1) tangkapan layar SESUDAH dengan nama berkas sama di output/playwright/t3/sesudah/, plus satu gambar perbandingan sebelum|sesudah per halaman; (2) untuk tiga warna dasar #3157a4, #047857, #7255ae pada Data Siswa dan satu form layanan; (3) npm run ui:audit tanpa kenaikan, npm run test:ui, npm run build, npm run typecheck (tidak naik), php artisan test --filter='Public|MadrasahPublicTheme|Branding'; (4) kontras ≥4,5:1; keyboard pada satu form dan satu tabel; 0 galat konsol; (5) pulihkan theme_primary.
Keluaran: laporan format standar + bagian "Paket T3 — Codex — <tanggal> — SIAP_REVIEW" di docs/HANDOFF.md, dengan daftar sebelum|sesudah per halaman dan tabel pelanggaran K-T3 yang tersisa (jika ada) beserta alasannya.
```

## Kriteria penerimaan Claude

1. Dalam perbandingan sebelum|sesudah, halaman dalam publik langsung terbaca sekeluarga dengan admin: judul rata kiri 24 px tanpa pita gradien, tombol satu primer, kontrol 36 px, tabel sejajar.
2. Tabel Data Siswa sejajar per kolom di 1440 dan 390 tanpa overflow.
3. Beranda, `/login`, dan halaman paritas tidak berubah (diff tangkapan layar).
4. Audit, build, typecheck, dan test tidak regresi; tiga warna dasar lolos.
