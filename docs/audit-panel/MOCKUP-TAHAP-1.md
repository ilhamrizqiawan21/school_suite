# Mockup panel School Suite · Tahap 1

[Buka file FigCraft](mockup/school-suite-tahap-1.figcraft) · [Audit awal](README.md) · [Matriks izin navigasi](PERAN.md)

16 Desember 2026 · UI-1 sampai UI-3 · Siap ditinjau

## Urutan tinjauan

Buka file FigCraft, pilih halaman **02 · Alur portal, navigasi dan panel**, lalu mulai Present dari frame berikut. Gunakan nama frame atau tautan FigCraft setelah membuka file.

| Alur portal | Desktop 1280 px | Ponsel 360 px |
|---|---|---|
| Warna sekolah, terang | [2603](figcraft://present/2603) | [2636](figcraft://present/2636) |
| Warna sekolah, gelap | [2778](figcraft://present/2778) | [2811](figcraft://present/2811) |
| Academic Blue, terang | [2953](figcraft://present/2953) | [2986](figcraft://present/2986) |

Pilih **Masuk ke panel** untuk dasbor administrator atau **Masuk sebagai siswa** untuk dasbor siswa. Di panel warna sekolah, coba tombol tema. Dari dasbor admin, buka **Akademik → Data siswa** di desktop atau **Menu → Data siswa** di ponsel. Coba **Tambah siswa**, ikon **Lihat**, dan tutup dialog. Menu desktop admin dan laci ponsel menyediakan **Keluar** untuk kembali ke mockup login.

| Frame acuan | 1280 terang / gelap | 360 terang / gelap |
|---|---|---|
| Lembar komponen dan token | 2 / 180 | Gunakan lembar desktop |
| Menu Akademik | 359 / 846 | 553 / 1040 |
| Menu akun admin | 459 / 946 | 553 / 1040 |
| Dasbor Administrator | 1333 / 1968 | 1418 / 2053 |
| Dasbor Kepala Sekolah | 1461 / 2096 | 1534 / 2169 |
| Dasbor Guru | 1589 / 2224 | 1647 / 2282 |
| Dasbor Siswa | 1690 / 2325 | 1743 / 2378 |
| Data siswa | 1781 / 2416 | 1912 / 2547 |

## Keputusan desain

- **Identitas.** Academic Blue `#3157a4` tetap bawaan. Hijau `#277450` menggambarkan satu warna institusi sintetis. Portal, login, dan panel memakai warna, nama, dan perlakuan logo yang sama. Monogram menandai slot logo, sedangkan ikon buku menandai logo cadangan. Pada 360 px, panel memakai nama singkat dan semester. Laci menu menampilkan nama lengkap dua baris dengan semester di bawahnya.
- **Navigasi.** Desktop menempatkan kelompok kerja di tengah dan akun di pita identitas. Ponsel memakai laci dengan bentuk yang menandai posisi aktif. Usulan titik pindah tata letak adalah 1024 px. Verifikasi tampilan antara 360 dan 1280 px tetap diperlukan saat implementasi, termasuk perilaku grup yang tidak muat dan fokus ketika laci ditutup.
- **Prioritas peran.** Administrator melihat antrean data, pendaftaran, dan surat. Kepala sekolah melihat proses yang menunggu keputusan. Guru melihat jadwal mengajar serta jurnal dan penilaian yang tertunda. Siswa melihat tenggat tugas serta jadwal berikutnya. Cocokkan setiap pintasan dengan izin server dan penugasan sebelum menghubungkannya ke aplikasi, terutama untuk peran dengan akses sempit.
- **Daftar siswa.** Desktop memakai kepala tabel bertint, garis baris tipis, dan aksi ikon. Tampilan 360 px memakai daftar dengan nama, NIS, rombel, status dan aksi lihat yang tetap terlihat. Gunakan komponen yang sudah ada seperti `AppButton`, `FormField`, `MetricSummaryCard`, `StatusBadge`, `StateFeedback`, `ConfirmDialog`, dan `TablePagination`. Ukuran acuan 36 px untuk tombol, 32 px untuk aksi tabel desktop, radius 6 px pada kontrol dan 8 px pada kartu, serta judul 24 px tanpa kartu.

## Design Gate

| Pemeriksaan | Bukti |
|---|---|
| Arah dan hierarki | Plus Jakarta Sans mengikuti identitas produk. Energy 2, Rhythm 2, Motion 1. Bidang warna solid menahan fokus pada identitas, daftar tindakan menjadi fokus dasbor, dan prototipe berpindah seketika. Ikon menunjukkan makna kategori atau aksi. Kartu siswa memakai biru, guru hijau, dan rombel kuning tua. |
| Reflow dan keterbacaan | 68 PNG diekspor dan diperiksa dimensinya. Tinjauan visual pada lembar ringkas serta sampel lebih besar menemukan tumpang tindih nama sekolah dan semester di laci. Setelah perbaikan, keduanya terlihat di 360 px pada tema terang dan gelap. |
| Kontras | Audit aksesibilitas FigCraft melaporkan 0 temuan. Hitung WCAG terpisah untuk 11 pasangan teks dan latar yang mewakili kedua tema serta warna institusi menghasilkan 5,68:1–12,39:1. |
| Struktur prototipe | Integritas arsip diperiksa. Enam titik mulai, 132 aksi pindah dengan tujuan frame valid pada halaman yang sama, dan 24 aksi kembali. Render memakai data sintetis. |
| Keadaan komponen | Lembar memuat keadaan fokus, nonaktif, memuat, kosong, gagal, izin ditolak, status, konfirmasi dan notifikasi dalam dua tema. |
| Batas verifikasi | Prototipe memeragakan perpindahan layar. Field, penyimpanan, beberapa menu dan aksi tabel merupakan representasi visual. Alur autentikasi, otorisasi, keyboard, pengelolaan fokus dan pengujian browser aplikasi belum diverifikasi karena pekerjaan ini berupa desain. |

**Bukti lokal.** PNG ukuran asli tersimpan di [direktori render](../../storage/framework/testing/panel-tahap-1/), dengan nama sesuai ID frame. Pemeriksaan ulang laci memakai [553.png](../../storage/framework/testing/panel-tahap-1/553.png) dan [1040.png](../../storage/framework/testing/panel-tahap-1/1040.png). Bandingkan portal, login, dan empat peran dengan bukti 01–08, 19, 21, serta 31 di [indeks Tahap 0](BUKTI.md).

**Deviasi untuk review.** Portal yang digambar memperagakan titik masuk dan identitas. Struktur isi varian Madrasah dan Vue tetap mengacu pada bukti awal. Prototipe mencakup kelompok navigasi dan submenu Akademik yang relevan untuk tinjauan, sementara matriks peran dan navigasi aplikasi menjadi acuan untuk item, mode ciut, dan overflow lengkap. Academic Blue memiliki dasbor terang dan gelap, dengan portal dan login pada mode terang. Urutan kompatibilitas konfigurasi warna lama menunggu Tahap 2.

**Evaluasi diri.** Akurasi 4/5 karena rasio warna dan tujuan frame diukur, sementara kondisi aplikasi belum diuji. Kelengkapan 4/5 karena alur inti tersedia dan peta menu penuh belum digambar. Kejelasan 4/5 karena frame dikelompokkan menurut peran, lebar, dan tema. Kemudahan ditindaklanjuti 4/5 karena ada titik mulai dan pemeriksaan kompatibilitas yang spesifik. Keringkasan 4/5 karena indeks menyatukan referensi yang perlu dicari saat review.
