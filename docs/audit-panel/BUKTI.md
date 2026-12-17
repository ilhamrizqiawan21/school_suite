# Bukti visual awal

[Kembali ke audit](README.md) · [Galeri lokal](../../storage/framework/testing/panel-20261216/index.html)

Nomor merujuk ke galeri lokal. Setiap pasangan mencakup 1280 × 800 dan 360 × 800. Kolom tema menunjukkan pilihan pada panel. “Bawaan” berarti tampilan awal tanpa mengubah tema, termasuk login madrasah yang berlatar gelap. Kode HTTP diperiksa pada navigasi dokumen.

| No. | Peran atau portal | Rute | HTTP | Tampilan | Gambar | Luapan dokumen |
|---:|---|---|---:|---|---:|---|
| 01 | `madrasah` | `/` | 200 | Bawaan | 2 | — |
| 02 | `madrasah` | `/login` | 200 | Bawaan | 2 | — |
| 03 | `madrasah` | `/login?portal=siswa` | 200 | Bawaan | 2 | — |
| 04 | `vue` | `/` | 200 | Bawaan | 2 | — |
| 05 | `vue` | `/login` | 200 | Bawaan | 2 | — |
| 06 | `vue` | `/login?portal=siswa` | 200 | Bawaan | 2 | — |
| 07 | `admin` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 08 | `admin` | `/akademik/siswa` | 200 | Terang dan gelap | 4 | — |
| 09 | `admin` | `/pengaturan/sekolah` | 200 | Terang dan gelap | 4 | — |
| 10 | `admin` | `/pengaturan/pengguna` | 200 | Terang dan gelap | 4 | — |
| 11 | `admin` | `/situs-publik/halaman` | 200 | Terang dan gelap | 4 | — |
| 12 | `admin` | `/spmb` | 200 | Terang dan gelap | 4 | — |
| 13 | `admin` | `/administrasi/sarpras` | 200 | Terang dan gelap | 4 | — |
| 14 | `admin` | `/pengaturan/integrasi` | 200 | Terang dan gelap | 4 | — |
| 15 | `admin` | `/ganti-password` | 200 | Bawaan | 2 | — |
| 16 | `admin` | `/profil` | 200 | Terang dan gelap | 4 | — |
| 17 | `admin` | `/akademik/kelas` | 200 | Terang dan gelap | 4 | — |
| 18 | `operator` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 19 | `principal` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 20 | `principal` | `/laporan` | 200 | Terang dan gelap | 4 | — |
| 21 | `teacher` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 22 | `teacher` | `/akademik/jurnal` | 200 | Terang dan gelap | 4 | — |
| 23 | `teacher` | `/penilaian/bank-soal` | 200 | Terang dan gelap | 4 | — |
| 24 | `teacher` | `/penilaian/skor` | 200 | Terang dan gelap | 4 | — |
| 25 | `homeroom` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 26 | `homeroom` | `/wali-kelas` | 200 | Terang dan gelap | 4 | — |
| 27 | `counselor` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 28 | `counselor` | `/bk/kasus` | 200 | Bawaan | 2 | — |
| 29 | `librarian` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 30 | `librarian` | `/perpustakaan/kelola` | 200 | Terang dan gelap | 4 | — |
| 31 | `student` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 32 | `student` | `/siswa/tugas` | 200 | Terang dan gelap | 4 | — |
| 33 | `student` | `/komunikasi` | 200 | Terang dan gelap | 4 | — |
| 34 | `student` | `/ujian` | 200 | Terang dan gelap | 4 | — |
| 35 | `parent` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 36 | `parent` | `/akademik/siswa` | 403 | Bawaan | 2 | — |
| 37 | `parent` | `/akademik/presensi` | 403 | Bawaan | 2 | — |
| 38 | `parent` | `/penilaian/skor` | 403 | Bawaan | 2 | — |
| 39 | `alumni` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 40 | `committee` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 41 | `ptsp` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 42 | `ptsp` | `/administrasi/ptsp` | 200 | Terang dan gelap | 4 | — |
| 43 | `receptionist` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 44 | `receptionist` | `/administrasi/buku-tamu` | 200 | Terang dan gelap | 4 | — |
| 45 | `picket` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 46 | `picket` | `/piket/izin-keluar` | 200 | Bawaan | 2 | — |
| 47 | `picket` | `/kios-presensi` | 200 | Bawaan | 2 | — |
| 48 | `security_guard` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 49 | `security_guard` | `/pos-jaga` | 200 | Bawaan | 2 | — |
| 50 | `task_force` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
| 51 | `task_force` | `/satgas/aduan` | 200 | Terang dan gelap | 4 | 587 px pada 360 px |
| 52 | `signatory` | `/dashboard` | 200 | Terang dan gelap | 4 | — |
