# Prompt Paket U6b — Data Seed Pilot Tanpa Kata "demo/contoh"

Tanggal: 9 Desember 2026 · Pengarah/Reviewer: Claude · Pelaksana: **Codex** · Dikerjakan setelah T2 Bagian 2, atau paralel di sesi Codex terpisah (berkasnya tidak bersinggungan).
Status: SIAP_DIKERJAKAN

## Latar

Dashboard admin masih menampilkan "Info belajar VII-A – demo siswa" (tangkapan layar T2 Bagian 1). Sumbernya data seed pilot. Dari grep, teks yang tampil ke pengguna dengan kata `demo|contoh|dummy|sample` ada ±70 di 11 seeder:
`DemoAlumniSeeder` (19), `DemoLearningCommunicationSeeder` (11), `DemoAssessmentContentSeeder` (10), `DemoTeacherSessionsSeeder` (10), `DemoLandingPageSeeder` (7), `DemoAdmissionsSeeder` (6), `DemoSchoolOperationsSeeder` (2), `DemoStaffFacilitiesSeeder` (2), `DemoReportSeeder`, `DemoRosterSeeder`, `PilotSchoolSeeder` (1).

`DatabaseSeeder` sudah membatasi seeder Demo* hanya untuk `local`/`testing` atau `SEED_DEMO=true`, dan tidak pernah di produksi. Paket ini **tidak** mengubah pembatasan itu.

## Keputusan Claude (mengikat)

- **K-U6b-1.** Semua teks seed yang **tampil di UI** (judul, isi, deskripsi, nama, label, placeholder, nomor dokumen) bebas kata `demo|contoh|dummy|sample|[DEMO]|DEMO-` dan diganti padanan realistis bergaya sekolah Indonesia. Contoh: "Info belajar VII-A", "Agenda kelas VII-A: pembahasan materi dan persiapan ujian", "Pengingat pembelajaran VII-A".
- **K-U6b-2.** Nama kelas seeder (`Demo*Seeder`), variabel internal, pesan `$this->command->warn()` untuk developer, dan flag `SEED_DEMO` **tidak** diubah, karena tidak tampil ke pengguna.
- **K-U6b-3. Idempoten.** Banyak seeder memakai `firstOrCreate` dengan kunci judul. Ubah judul sambil **mengganti nama baris lama** (update judul lama → judul baru sebelum `firstOrCreate`, atau kunci ganti ke atribut stabil), supaya seeder yang dijalankan ulang di DB lokal yang sudah berisi tidak menghasilkan duplikat. Jangan menghapus data akademik/histori.
- **K-U6b-4.** Tidak mengubah skema, migrasi, model, controller, atau UI.

## Prompt (salin utuh ke Codex)

```text
Peran: Codex, Tangan Kanan Claude. Kerjakan Paket U6b dari docs/PROMPT_U6B_SEED_TANPA_DEMO.md. Keputusan K-U6b-1..4 mengikat. Jangan menyentuh berkas Vue/CSS (wilayah T2 Bagian 2).

1. Inventaris: grep teks seed yang tampil ke pengguna di database/seeders/*.php yang memuat demo|contoh|dummy|sample (abaikan nama kelas, variabel, warn(), SEED_DEMO). Catat angka sebelum per berkas.
2. Ganti dengan teks realistis (K-U6b-1). Jaga konsistensi istilah sekolah (rombel, wali kelas, Ruang Belajar, Diskusi Chat) dan format data (tanggal, nomor dokumen tanpa awalan DEMO-).
3. Idempoten (K-U6b-3): jalankan `php artisan db:seed` dua kali di DB lokal. Jumlah baris tabel yang disentuh (announcements, academic_calendar_events, learning tasks, alumni, dll.) harus sama setelah run ke-1 dan ke-2, dan tidak ada judul lama yang tersisa.
4. Test: tambahkan tests/Feature/SeedContentWordingTest.php yang menjalankan DatabaseSeeder di environment testing, lalu menegaskan kolom teks yang tampil (judul/isi/deskripsi/nama pada tabel yang di-seed) tidak memuat demo|contoh|dummy|sample (case-insensitive, batas kata). Jalankan bersama test seeder/pilot terkait yang sudah ada (php artisan test --filter=...).
5. vendor/bin/pint --test untuk berkas PHP yang diubah.
6. Bukti visual: satu tangkapan layar /dashboard admin dan satu dashboard siswa setelah reseed, di output/playwright/u6b/.

Keluaran: laporan format standar (Status / Ringkasan / File / Verifikasi / Keputusan / Risiko), dengan angka grep sebelum-sesudah dan bukti idempoten (jumlah baris run 1 vs run 2). Tambahkan bagian "Paket U6b — Codex — <tanggal> — SIAP_REVIEW" di docs/HANDOFF.md. Jangan commit. Jangan membaca .env.
```

## Kriteria penerimaan Claude

1. Grep teks seed yang tampil = 0 untuk kata terlarang; angka sebelum-sesudah tercatat.
2. Reseed dua kali tidak menambah baris dan tidak menyisakan judul lama.
3. `SeedContentWordingTest` lulus dan gagal bila kata terlarang dimasukkan kembali.
4. Pint lulus; tidak ada perubahan di luar `database/seeders/`, test baru, dan HANDOFF.
