# Tahap 0 — Audit tampilan School Suite

16 Desember 2026 · Revisi `9e8e2e1` · Acuan UI-1 sampai UI-3 · Inventaris dan bukti awal

**Prioritas desain pertama adalah transisi dari login ke panel.** Pada build terbaru, login madrasah sudah membawa warna dan logo portal. Setelah masuk, warna utama berganti, logo cadangan berubah dan nama sekolah menjadi teks sekunder. Di ponsel, nama sekolah hilang dari bilah atas. Mulai mockup dengan tiga layar berurutan untuk melihat perubahan ini dalam satu alur.

| Bahan review | Isi |
|---|---|
| [Inventaris](INVENTARIS.md) | Berkas Vue, rute, layout, komponen, CSS dan template Blade |
| [Peran](PERAN.md) | 17 peran, asal akun, jenis pintasan dan kunci navigasi aktual |
| [Indeks bukti](BUKTI.md) | 52 skenario beserta rute, status HTTP, tema dan luapan |
| [Galeri lokal](../../storage/framework/testing/panel-20261216/index.html) · [Arsip ZIP](../../storage/framework/testing/panel-20261216/baseline.zip) | 180 PNG asli. Ekstrak ZIP dan buka `index.html` untuk meninjau secara luring. |

Galeri dan arsip disimpan di direktori pengujian lokal yang diabaikan Git. Salin arsip sebelum membersihkan direktori itu. Dokumen inventaris, peran dan indeks tetap bisa dibaca tanpa gambar.

## Temuan yang memengaruhi refactor

### 1. Identitas berubah setelah autentikasi

Bandingkan bukti 01–07, 19 dan 31. Sekolah sintetis memiliki `theme_primary` bernilai `#277450` tanpa pengaturan `admin_theme.primary` tersendiri. Browser membaca `--school-primary` bernilai `#277450` di kedua varian login dan `#3157a4` di dashboard admin. Ini mengoreksi audit awal yang menggunakan aset lama.

[School::adminTheme](../../app/Modules/Core/Infrastructure/Models/School.php#L106) mengisi nilai bawaan biru. [AppLayout](../../resources/js/layouts/AppLayout.vue#L161) memprioritaskan nilai itu di atas warna sekolah. [Login](../../resources/js/Pages/Auth/Login.vue#L32) dan [panel](../../resources/js/layouts/AppLayout.vue#L27) juga memakai logo cadangan berbeda. Pada desktop, [judul aplikasi](../../resources/js/layouts/AppLayout.vue#L318) lebih menonjol daripada nama sekolah.

**Uji penerimaan berikutnya.** Bandingkan sekolah tanpa kustomisasi, sekolah dengan warna khusus, serta konfigurasi lama yang menyimpan dua warna berbeda. Pertahankan Academic Blue sebagai bawaan. Dokumentasikan prioritas konfigurasi lama sebelum mengubahnya. Uji dengan dan tanpa logo unggahan di kedua portal.

### 2. Tiga pintasan wali murid berakhir di halaman 403

Bukti 35–38. Masuk sebagai `parent`, buka Beranda dan periksa tujuan Data siswa, Presensi siswa dan Input nilai. Ketiga URL mengembalikan 403. Kontrol akses menolak permintaan sesuai pengujian. Masalahnya ada pada pilihan pintasan yang ditampilkan.

[Dashboard.vue](../../resources/js/Pages/Dashboard.vue#L203) memiliki enam cabang khusus dan satu daftar umum untuk sebelas peran lain. Belum ada bukti bahwa semua tujuan tersebut gagal pada kesebelas peran. Cocokkan aksi dengan kemampuan yang diberikan server dan uji setiap tautan yang ditampilkan. Bila tidak ada aksi, sediakan konteks yang relevan tanpa menambahkan izin.

### 3. Filter Satgas Pengaduan keluar layar

Bukti 51. Masuk sebagai `task_force`, buka `/satgas/aduan` dengan antrean kosong pada 360 × 800. Di kedua tema, lebar dokumen 587 px, selisih 227 px. Filter kedua berada di luar layar awal. Periksa [kelompok filter](../../resources/js/Pages/Homeroom/Complaints/Index.vue#L98) dan susun vertikal saat ruang sempit. Uji ulang kondisi kosong dan berisi. Lebar dokumen harus sama dengan lebar viewport.

### 4. Konteks sekolah dan periode hilang di ponsel

Bandingkan bukti 07, 19, 21 dan 31 di kedua ukuran. [CSS header](../../resources/css/shell.css#L596) menyembunyikan nama sekolah dan [layout](../../resources/js/layouts/AppLayout.vue#L528) menyembunyikan periode. Kepala sekolah masih memiliki informasi periode di isi beranda. Untuk mockup, prioritaskan nama singkat sekolah dan semester yang terbaca di semua peran. Uji nama panjang, menu, profil dan akses keluar pada 360 px.

### 5. Perubahan komponen saja belum menjangkau seluruh halaman

Dari 124 berkas di Pages, 78 memakai AppLayout, 4 memakai OperationsLayout, 37 milik portal publik, 3 berdiri sendiri, satu komponen tertanam dan satu Welcome. Pemetaan menemukan 121 berkas dengan titik masuk rute. Jumlah berkas tidak mewakili jumlah layar unik.

Sebanyak 67 dari 78 berkas AppLayout memiliki blok gaya lokal. Sebanyak 77 merujuk AppButton secara langsung, sedangkan 4 merujuk AppCard. Uji dampak token di Data siswa, Input nilai dan Laporan sebelum menyebarkan perubahan kartu. Pisahkan pengujian BK, piket, kios presensi dan pos jaga karena kebutuhan pemindaian dan layar penuhnya berbeda.

## Cakupan dan cara membandingkan ulang

1. Gunakan salinan proyek terisolasi, dependensi terkunci, `npm ci`, `npm run build`, lingkungan testing dan SQLite baru. Gunakan seeder demo. Tetapkan nama aplikasi School Suite. Siapkan sepuluh akun tambahan sesuai [matriks peran](PERAN.md), tanpa mengubah policy. Selesaikan perubahan sandi awal bila diminta.
2. Jalankan portal dengan `PUBLIC_PORTAL_THEME=madrasah` dan varian Vue terpisah. Rekam beranda, login umum dan login siswa pada keduanya. Gunakan varian madrasah untuk skenario internal. Gunakan konteks browser terpisah untuk tiap akun.
3. Ikuti [indeks](BUKTI.md) dalam Chromium melalui playwright-cli pada 1280 × 800 dan 360 × 800, gerak dikurangi, aset eksternal diblokir. Rekam area awal layar setelah font siap. Gunakan tombol tema bila tersedia. Ukur `document.documentElement.scrollWidth` dan periksa URL akhir, HTTP, judul dan isi.
4. Bandingkan dengan gambar bernomor sama. Tanggal, jumlah kegiatan, dan log dapat berubah. Periksa perbedaan susunan, identitas, navigasi dan keterbacaan secara manual.

**Hasil.** Semua 17 dashboard terbuka. Dari 52 skenario, 49 memberi HTTP 200 dan tiga memberi 403. Sebanyak 38 skenario direkam dalam dua tema dan 14 dalam tampilan bawaan. Seluruh PNG diperiksa ukuran dan integritasnya. Lembar perbandingan ditinjau untuk semua gambar, dengan pemeriksaan ukuran asli pada sampel.

**Batas audit.** Inventaris sumber menyeluruh untuk direktori yang tercantum. Bukti browser mencakup sampel halaman kerja, bukan setiap rute, isi di bawah lipatan, dialog atau status data. Akun tambahan tidak memiliki relasi khusus. Keyboard, kontras terukur, pemindai, pengujian hak akses menyeluruh dan regresi fungsi belum diverifikasi. Tahap ini tidak mengubah antarmuka.
