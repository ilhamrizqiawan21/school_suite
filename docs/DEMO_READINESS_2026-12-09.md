# Kesiapan demo — 9 Desember 2026

## Status

Siap untuk demo terarah menggunakan data sintetis di https://ilham.didzacorp.com/school_suite/.
Status ini tidak mengesahkan penggunaan data sekolah nyata atau kesiapan operasional produksi.

## Ringkasan

- Database SQLite lama rusak. Salinan lama dipertahankan; database baru dimigrasikan dan diisi secara terpisah sebelum diaktifkan secara atomik.
- Izin runtime PHP-FPM dipulihkan untuk database, storage, dan cache. Health check membuktikan database dapat diakses dan storage dapat ditulis.
- Instalasi demo menggunakan SQLite WAL, cache file, dan sesi file agar penghitung rate limit tidak berebut kunci database. Rate limit dan kewajiban mengganti password tetap aktif; debug nonaktif.
- URL gambar, logo, favicon, navigasi, formulir publik, dan permintaan JavaScript mempertahankan prefiks `/school_suite`.
- Header admin memakai logo sekolah yang dikonfigurasi. Font ikon tersedia lokal, termasuk kompatibilitas ikon perpustakaan.
- Preview paket soal tidak lagi membaca konstanta Word sebelum pustaka dimuat. Ekspor dengan logo memakai byte gambar yang tersedia di browser.
- Katalog perpustakaan ditambahkan ke rangkaian seeder demo, bersama data operasional dan alumni. Seeder katalog tidak menyentuh sekolah lain, mempertahankan penyuntingan, dan tidak berjalan di production.

## Akses dan urutan presentasi

Login: https://ilham.didzacorp.com/school_suite/login.
Kata sandi tersimpan hanya di `storage/app/private/demo-access.txt`, tidak di dokumen ini atau Git.
Ketujuh akun di bawah sudah mengganti password awal melalui alur aplikasi.

| Peran | Username | Fokus presentasi |
|---|---|---|
| Admin | `admin_pilot` | Data sekolah, akademik, administrasi, SPMB, situs publik |
| Operator/TU | `operator_pilot` | Data siswa, administrasi, pendaftar |
| Kepala sekolah | `kepsek_pilot` | Ringkasan sekolah dan laporan |
| Wali kelas | `budi` | Perwalian, presensi, catatan siswa |
| Guru IPA | `dewi` | Materi, tugas, nilai, bank soal, dokumen paket soal |
| BK | `rina` | Ruang kerja dan layanan yang diizinkan untuk BK |
| Siswa | `siswa_26001` | Jadwal, pembelajaran, rapor pribadi |

Urutan yang disarankan: portal publik → login admin → data siswa/kelas → login guru → pembelajaran dan penilaian → preview/unduh Word paket soal → login siswa → PDF rapor → perpustakaan dan layanan publik.
Data SPMB berada pada tahap verifikasi, sehingga pendaftaran baru tidak sedang dibuka.

## Data yang tersedia

| Data | Jumlah |
|---|---:|
| Akun | 40 |
| Siswa | 186 |
| Guru | 7 |
| Kelas | 6 |
| Jadwal | 16 |
| Pertemuan pembelajaran | 88 |
| Catatan presensi | 1.951 |
| Nilai | 649 |
| Snapshot rapor | 4 |
| Materi | 18 |
| Tugas | 1 |
| Butir soal / paket soal | 6 / 1 |
| Pendaftar SPMB | 17 |
| Alumni | 180 |
| Koleksi perpustakaan | 8 |

Jumlah dapat bertambah setelah interaksi demo.

## File dan verifikasi

- Backend: 652 tes dijalankan dalam empat proses terisolasi; 650 lulus, 2 dilewati, 7.384 assertions, tanpa kegagalan. Dua skip terkait ketersediaan tabel dalam fixture health check dan drill MySQL yang memerlukan socket terisolasi.
- TypeScript: `npm run typecheck` lulus.
- Build: `npm run build` lulus. Dua peringatan lama pada literal kelas Tailwind dan dependensi `buffer` tetap tercatat; unduhan Word aktual berhasil.
- Pint pada file PHP yang diubah dan `git diff --check`: lulus.
- Tes komponen UI: 10 lulus; regresi JavaScript URL aplikasi dan pemuatan modul preview: 2 lulus.
- Browser: 8 skenario lulus untuk portal publik dan tujuh peran, mencakup login, navigasi menu, dan logout. Uji negatif akses siswa juga lulus.
- Gambar, logo, favicon, dan font ikon diuji pada sembilan halaman publik; beranda/login diperiksa pada 375, 768, dan 1440 piksel.
- Dokumen: 2 skenario lulus, mengunduh Word paket soal dan PDF rapor siswa, dengan pemeriksaan format berkas.
- Screenshot: `output/playwright/demo/`. Pemeriksaan visual ini merupakan smoke test; perbandingan piksel terhadap baseline tersetujui belum dilakukan.
- Design Gate: tidak ada komponen atau gaya baru; perubahan UI terbatas pada pemuatan logo, aset, URL, dan penanda navigasi aktif. Smoke test tiga lebar lulus; paritas piksel belum dinilai.
- Live dan cadangan SQLite: `PRAGMA integrity_check` menghasilkan `ok`.

Tes browser dapat diulang setelah akun disiapkan:

```bash
SCHOOL_DEMO_QA=1 \
SCHOOL_DEMO_CREDENTIALS="$PWD/storage/app/private/demo/qa-credentials.json" \
PLAYWRIGHT_BASE_URL=https://ilham.didzacorp.com/school_suite \
npx playwright test tests/e2e/demo-readiness.spec.ts tests/e2e/demo-documents.spec.ts --workers=3
```

Trace autentikasi dinonaktifkan agar kata sandi tidak masuk artefak tes.
Tes backup/restore kini memakai storage sementara unik agar tidak mengarsipkan berkas instalasi demo atau bercampur dengan tes lain.

## Keputusan operasional

Jika konfigurasi framework perlu dibangun ulang, pertahankan konfigurasi demo ini:

```bash
CACHE_STORE=file SESSION_DRIVER=file ENFORCE_PASSWORD_CHANGE=true APP_DEBUG=false php artisan config:cache
```

Cadangan lokal berada di `storage/app/demo-recovery/`:

- `database-before-recovery-20261209.sqlite`: salinan database lama yang rusak, disimpan untuk investigasi.
- `database-demo-initial-20261209.sqlite`: dataset sebelum penggantian password.
- `database-demo-ready-20261209.sqlite`: cadangan SQLite konsisten setelah tujuh akun siap.

Commit hanya mencakup kode, tes, dan dokumentasi; kredensial, database, cadangan, dan screenshot tetap di luar commit.
Perubahan lokal yang sudah ada pada middleware health check, `phpunit.xml`, dan bootstrap tes disertakan setelah diverifikasi.

## Risiko dan batas

- Integrasi eksternal seperti pengiriman WhatsApp/email dan provider tanda tangan elektronik belum dibuktikan dengan layanan nyata.
- Kesiapan MySQL, restore drill MySQL, worker/scheduler produksi, serta penerimaan format rapor tetap mengikuti gerbang produksi yang terpisah.
- Data ini sintetis dan ditujukan untuk presentasi. Snapshot database demo telah disiapkan untuk pemulihan.

## Evaluasi hasil

| Aspek | Skor | Bukti dan batas |
|---|---:|---|
| Akurasi | 4/5 | HTTP, browser, format unduhan, dan integritas database diverifikasi; provider eksternal belum diuji. |
| Kelengkapan | 4/5 | Tujuh peran, data sintetis, aset, dan dokumen tercakup; gerbang produksi tetap terpisah. |
| Kejelasan | 4/5 | Akun dan urutan demo dicatat; detail teknis dipisahkan dari alur presentasi. |
| Dapat ditindaklanjuti | 4/5 | URL, akses privat, perintah tes, dan cadangan tersedia; pemulihan tetap membutuhkan operator. |
| Keringkasan | 4/5 | Ringkasan operasional tersedia di awal; bukti terperinci membuat dokumen lebih panjang. |

Rata-rata 4,0/5. Peningkatan berikutnya: uji provider eksternal pada sandbox resminya dan ulangi visual regression setelah baseline disetujui. Penilaian ini sesuai cakupan demo; penerimaan produk tetap milik pengguna.
