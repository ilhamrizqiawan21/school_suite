# Rencana kerja panel: Paket 1–6

Disusun 26 Desember 2026. Status: **implementasi Paket 1 tersedia untuk ditinjau. Paket 2–6 menunggu rancangan masing-masing.**

Lanjutan dari Presensi, Jadwal, Data siswa, dan beranda per peran yang sudah selesai. Rencana ini menggabungkan sisa halaman panel dengan sisa perapian P3 di [AUDIT-2026-12-26.md](AUDIT-2026-12-26.md).

| Paket | Isi | Jenis | Status |
|---|---|---|---|
| 1 | Perbaikan data | Bug | Implementasi selesai. Lihat bukti dan pemeriksaan terbuka di [handoff](../HANDOFF.md#paket-1--perbaikan-data-panel). |
| 2 | Guru dan rombel | Tampilan | Enam halaman sudah diterapkan. Guru dan Rombel diterima pengguna. Empat halaman operasional terbuka untuk tinjauan. |
| 3 | Nilai dan rapor | Tampilan | Belum dimulai |
| 4 | SPMB | Tampilan | Belum dimulai |
| 5 | Pembelajaran dan ujian | Tampilan | Belum dimulai |
| 6 | Kesiswaan, layanan, situs publik, pengaturan | Tampilan | Belum dimulai |

Paket 1 dikerjakan lebih dulu. Paket 2–6 tidak saling bergantung, jadi urutannya boleh ditukar.

## Aturan untuk semua paket

**Cara kerja**
1. Paket 2–6 dimulai dengan riset singkat dan gambar rancangan. Kode baru diubah setelah gambar disetujui.
2. Perubahan server didahului tes yang gagal.
3. Setelah selesai, kirim screenshot asli, perbarui status di tabel atas, dan catat hasilnya di [HANDOFF.md](../HANDOFF.md).
4. Commit hanya bila diminta.

**Aturan tampilan** (rinciannya di [UI_STANDARDISASI_ADMIN.md](../UI_STANDARDISASI_ADMIN.md))
- Susunan mengikuti pekerjaan di halaman itu, tidak diseragamkan.
- Kartu angka (`MetricSummaryCard`) diganti satu kalimat atau tab penyaring berisi jumlah. Angka 0 yang tidak perlu tindakan tidak ditonjolkan.
- Tombol selebar isinya. Aksi utama ada di kanan judul, bukan membentang satu halaman.
- Warna sekolah, Plus Jakarta Sans, skala huruf, dan radius tetap. Tidak ada hex, kelas palet Tailwind, gradien, atau `!important` baru.
- Berkas yang disentuh dan lebih dari 800 baris dipecah per bagian halaman.

**Pemeriksaan sebelum paket dinyatakan selesai**
- Tipe, build, Pint, `test:ui`, `ui:audit`, tes JS, dan suite PHP penuh. Kegagalan yang boleh tersisa hanya tiga yang sudah ada: `test_demo_operations_are_additive_repeatable_and_preserve_edits`, `test_learning_progress_counts_only_matching_student_and_subject`, dan `test_deployment_artifacts_exist_and_are_executable`.
- Peramban di 1280, 1024, dan 390 px, terang dan gelap, untuk tiap peran yang boleh membuka halaman: kontras 4,5:1, tidak meluber, target sentuh 44 px di ponsel, konsol bersih.
- Alur utama benar-benar dijalankan: simpan, ubah, hapus, dan galat validasi.
- Jumlah kueri sebelum dan sesudah dibandingkan bila server berubah.

**Yang tidak diubah:** skema database, hak akses, dan rute, kecuali disebut di bagian "Perlu keputusan".

---

## Paket 1 · Perbaikan data

### 1.1 Tanggal mundur satu hari
**Masalah.** Model mengirim tanggal sebagai waktu UTC, lalu halaman memotong 10 huruf pertamanya. Tanggal 15 Desember 2014 dikirim sebagai `2014-12-14T17:00:00Z` dan masuk ke formulir sebagai 14 Desember. Di data uji, 7 dari 7 tanggal lahir siswa dan 4 dari 4 tanggal tahun ajaran dan semester yang diperiksa bergeser. Formulir ubah siswa mengirim kembali nilai itu saat disimpan.

**Yang dikerjakan**
- Ubah cast menjadi `date:Y-m-d` di `Student`, `StudentMutation`, `AcademicYear`, `Term`, `AdmissionApplicant`, dan `AdmissionPeriod`; `immutable_date:Y-m-d` di `Teacher`.
- Periksa pemakai nilai lama: `Academic/Students/Index.vue:194`, `Teachers/Index.vue:146`, `Admissions/Index.vue:406`, `Academic/Settings/Index.vue:30,47,51`, `Lifecycle/Index.vue:31–35`, `Journals/Index.vue:521`, dan `Classes/Index.vue`.
- `Academic/Settings/Index.vue` menampilkan tanggal lewat `DateText`, bukan `2026-12-19`.
- `ActivityProposal` memakai cast yang sama. Periksa tiga halaman yang menampilkan `start_date`-nya mentah: `TeacherIndex.vue:278`, `ReviewQueue.vue:149`, `IndependentPortal.vue:305`.

**Tes:** `AcademicControllersTest` dan `AdmissionsControllersTest` memastikan tanggal yang dikirim sama dengan basis data, dan simpan tanpa perubahan tidak menggeser tanggal.

**Data yang telanjur salah.** Log audit `academic.student.updated` menyimpan nilai lama dan baru. Siapkan perintah **baca saja** yang mendaftar siswa yang tanggal lahirnya pernah mundur tepat satu hari. Koreksinya diputuskan sekolah, tidak otomatis.

### 1.2 Formulir memilih siswa pertama secara otomatis
**Masalah.** Catatan bisa tersimpan untuk siswa yang salah.
- `Homeroom/Bk/Index.vue:61`, `Homeroom/Picket/Index.vue:68`, `Homeroom/Permits/Index.vue:45`: nilai awal kosong, pilihan pertama "Pilih siswa", wajib diisi.
- Setelah simpan, pilihan kembali kosong. Pindai kartu tetap mengisi siswa seperti sekarang.
- **Tes:** `OperationsPermitKioskPicketBkTest` menolak kiriman tanpa siswa.

### 1.3 "Hadir" sebelum dicatat
**Masalah.** Presensi guru dan kelas daring menampilkan "Hadir" untuk orang yang belum dicatat.
- `TeacherOperationsController.php:58` dan `OnlineClassController.php:109`: kirim status kosong bila belum ada catatan.
- `TeacherOperations/Attendance.vue` dan `OnlineClasses/Attendance.vue`: tampil "Belum dicatat", dengan tombol "Tandai sisanya hadir".
- Ringkasan status hanya menghitung yang sudah tercatat. Kalimat "isian awal Hadir adalah usulan" dihapus.
- **Tes:** `TeacherOperationsControllersTest` dan `DailyOperationsControllersTest`.

### 1.4 Angka yang berbeda antarhalaman

| Angka | Sekarang | Sebab | Perbaikan |
|---|---|---|---|
| Kehadiran | Pelaporan 83,8%, beranda kepala sekolah 86,7% | Pelaporan ikut menghitung 188 presensi setelah semester berakhir | `ReportingController` dibatasi tanggal semester dan siswa aktif |
| SPMB "Diterima" | Ringkasan 3, halaman lain 2 | Ringkasan ikut menghitung yang sudah daftar ulang | Satu definisi: diterima termasuk yang sudah daftar ulang |
| SPMB perlu diperiksa | 5 dan 11 | Yang satu menghitung pendaftar, yang lain berkas | Tulis satuannya: "5 pendaftar" dan "11 berkas" |
| Kelengkapan buku induk | 38% tertulis "Sebagian" dan "Belum diisi" | Label melihat ada tidaknya baris detail, bukan persentasenya | `StudentLedgerController::calculateCompleteness` memakai jumlah isian |

**Tes:** `AssessmentControllersTest`, `AdmissionsControllersTest`, `StudentLedgerControllersTest`.

**Risiko Paket 1:** format tanggal model juga dibaca ekspor, PDF, dan halaman publik, jadi semua pemakainya dicari dulu.
**Selesai bila:** ubah siswa lalu simpan tanpa perubahan tidak mengubah tanggal lahir, dan keempat angka di atas cocok antarhalaman.

---

## Paket 2 · Guru dan rombel

| Halaman | Sekarang | Yang dikerjakan |
|---|---|---|
| Data guru `Teachers/Index.vue` | 3 kartu angka; kolom Masa Pensiun dan Kontak kosong untuk semua guru demo | Tab Aktif, Nonaktif, Mendekati pensiun, Tanpa akun. Kolom baru "Mengajar" (mapel dan jumlah rombel). Pensiun dan kontak pindah ke baris kecil dan hanya tampil bila ada |
| Rombel `Classes/Index.vue` | 3 kartu angka dan kisi 6 kartu besar | Satu tabel dikelompokkan per tingkat: siswa/kapasitas, wali kelas, mapel terjadwal. Kelebihan kapasitas dan wali kosong ditandai. "Ubah wali kelas" langsung dari barisnya |
| Presensi guru `TeacherOperations/Attendance.vue` | 4 kartu, 3 kotak filter, dan aksi massal sebelum tabel | Buku absen H/I/S/A seperti Presensi siswa; tanggal di samping judul; aksi massal menjadi "Tandai sisanya hadir" |
| Rekap `TeacherOperations/Recap.vue` | 4 kartu angka | Tabel per guru, urut dari kehadiran terendah |
| Izin guru `TeacherOperations/Leave.vue` | 4 kartu angka yang diulang oleh tab di bawahnya | Tab saja; yang menunggu di atas, dengan tombol bertulisan "Setujui" dan "Tolak". Tampilkan jadwal mengajar yang terdampak |
| Guru pengganti `TeacherOperations/Substitutes.vue` | Daftar slot | Samakan dengan pola izin; tandai slot yang belum punya pengganti |

- **Server:** `TeacherController` menambah ringkasan penugasan dan jumlah per tab; `ClassGroupController` memakai `SchoolReadinessService` yang sudah ada; `TeacherOperationsController` menambah jadwal terdampak.
- **Berkas baru:** `Teachers/TeacherTable.vue`, `Classes/ClassTable.vue`.
- **Tes:** `AcademicControllersTest`, `TeacherOperationsControllersTest`.
- **Risiko:** formulir guru juga mengatur tautan akun, jadi alur itu tidak diubah.
- **Selesai bila:** operator bisa menemukan guru tanpa penugasan dan rombel tanpa wali kelas tanpa membuka formulir.

---

## Paket 3 · Nilai dan rapor

| Halaman | Sekarang | Yang dikerjakan |
|---|---|---|
| Rapor `Reports/Index.vue` | 3 kartu angka; kelengkapan mapel tersembunyi di balik tombol; 4 tombol berwarna per siswa | Jawab dulu "apa yang menahan rapor kelas ini": daftar mapel yang belum lengkap, jumlah nilai kosong, dan gurunya. Aksi per siswa: "Lengkapi" dan satu menu cetak |
| Leger `Reports/Ledger.vue` | 3 kartu angka | Kalimat ringkas; nilai kosong dan di bawah KKTP ditandai pada selnya; kolom nama terkunci |
| Lihat rapor `Reports/Show.vue` | 21 warna hex, 9 `!important` | Pindah ke token; tampilan cetak dan PDF tidak berubah |
| Skema `Schemes/Index.vue` | Komponen berulang untuk tiap rombel; daftar bobot menumpuk di kanan | Dikelompokkan per mapel, bobot per rombel dalam satu baris. Rombel yang bobotnya bukan 100% paling atas |
| Input nilai `Scores/InputGrid.vue` | 3 kartu angka, 23 `!important` | Lembar nilai langsung tampil setelah kelas dipilih; kalimat "18 dari 32 terisi, 3 di bawah KKTP" |
| Sikap `Attitudes/Index.vue` | Skala angka tanpa arti, 19 hex | Keterangan skala di atas tabel; pindah ke token |
| Analisis `Analytics/Index.vue`, `QuickAnalysis.vue` | 4 kartu angka dan komposisi soal lebih dulu | Hasil ujian dan butir yang paling banyak salah di atas; komposisi bank soal di bawah |
| Pelaporan `Reporting/Index.vue` | 4 kartu angka; bulan tertulis `2026-12` | Daftar laporan yang bisa diunduh di atas, lalu kelengkapan kerja guru; bulan ditulis "Desember 2026" |

- **Server:** tidak perlu data baru untuk kesiapan rapor; nama guru serta jumlah siswa yang sudah dinilai per mapel sudah dikirim (`SubjectReadiness`). Perhitungan nilai tidak diubah.
- **Berkas baru:** `Reports/ReportReadiness.vue`, `Reports/ReportCompletionForm.vue`, `Schemes/SubjectScheme.vue`.
- **Ikut dirapikan:** "Semester Semester Ganjil" di `Ledger.vue:174`.
- **Tes:** `AssessmentControllersTest`, `ReportSnapshotImmutabilityTest`.
- **Risiko:** rapor adalah dokumen resmi. PDF sebelum dan sesudah dibandingkan, dan rapor yang sudah terbit tidak boleh berubah.
- **Selesai bila:** wali kelas tahu mapel dan guru mana yang ditunggu tanpa membuka tiap siswa.

---

## Paket 4 · SPMB

Semua halaman SPMB memakai satu berkas, `Admissions/Index.vue` (2.034 baris), dengan 4 kartu angka yang sama di setiap menu.

| Halaman | Yang dikerjakan |
|---|---|
| Ringkasan `/spmb` | Tahap yang sedang berjalan menjadi bidang utama: nama tahap, sisa waktu, dan satu tombol kerja. Di bawahnya antrean dan kuota per jalur |
| Pendaftar `/spmb/pendaftar` | Tab status berisi jumlah menggantikan 6 kartu. Tabel langsung terlihat; berkas yang kurang ditulis di barisnya |
| Seleksi `/spmb/seleksi` | Urutan peringkat dengan garis batas kuota per jalur; calon yang belum diputuskan ditandai |
| Pengaturan `/spmb/pengaturan` | Daftar kesiapan hanya menampilkan yang belum lengkap; kartu angka dihapus |

- **Pemecahan berkas:** `Admissions/Index.vue` tinggal memilih bagian. Isinya pindah ke `Overview.vue`, `Applicants.vue`, `Selection.vue`, `Settings.vue`, `ApplicantDialog.vue`, dan `admissions.ts` untuk tipe serta perhitungan.
- **Langkah:** pecah dulu tanpa mengubah tampilan dan pastikan hasilnya sama, baru ubah tampilannya.
- **Ikut dirapikan:** glif "↗", 15 hex, dan 5 `!important`.
- **Tes:** `AdmissionsControllersTest`, `AdmissionsWorkflowTest`, dan tes JS untuk `admissions.ts`.
- **Risiko:** ini paket dengan peluang regresi terbesar karena satu berkas melayani 11 alamat. Semua alamat `/spmb/*` diuji.
- **Selesai bila:** panitia yang membuka SPMB langsung melihat tahap berjalan dan pekerjaan berikutnya.

---

## Paket 5 · Pembelajaran dan ujian

| Halaman | Sekarang | Yang dikerjakan |
|---|---|---|
| Progres `Learning/Progress.vue` | 1.607 baris kode; 1.288 baris siswa × mapel dan sebagian besar "Belum ada aktivitas" | Satu baris per siswa dengan jumlah tugas dan materi, urut dari yang tertinggal; mapel dibuka dari barisnya. Memakai `student_groups` yang sudah dikirim server |
| Pembelajaran `Learning/Index.vue` | 992 baris kode, 13 kartu angka untuk berbagai peran | Guru: tugas yang perlu dinilai di atas, lalu materi. Siswa: daftar "Harus dikerjakan" yang sama dengan beranda |
| Pengumpulan `Learning/TaskSubmissions.vue` | 5 kartu angka | Tab Perlu dinilai, Belum kumpul, Sudah dinilai |
| Detail tugas `Learning/TaskShow.vue` | Sudah ringkas | Samakan status dan tenggat dengan daftar tugas |
| Kelas daring `OnlineClasses/Index.vue` | 4 kartu angka | Kelas berikutnya di atas, dengan tombol masuk |
| Ujian `Exams/Index.vue` | 8 kartu angka, 354 baris gaya, tipe data `any` | Guru: dikelompokkan Berlangsung, Akan datang, Perlu dinilai, Selesai. Siswa: ujian yang bisa dikerjakan di atas. Beri tipe data |
| Pantau dan hasil `Exams/Monitor.vue`, `Results.vue` | 4 kartu angka | Siswa terkunci atau melanggar di atas; periksa ulang kepala tabel yang ikut berubah saat Data siswa dikerjakan |
| Bank soal, paket, berbagi `QuestionBank/*`, `QuestionPacks/*`, `QuestionShares/*` | Kartu angka dan komposisi sebelum soal | Daftar soal langsung tampil; komposisi menjadi keterangan filter |
| Jurnal `Journals/Index.vue` | Bagian P2 sudah dikerjakan | Pertemuan yang belum berjurnal di atas; pecah berkas 840 baris |

- **Pemecahan berkas:** `Progress.vue` menjadi `ProgressTable.vue` dan `StudentProgress.vue`; `Learning/Index.vue` menjadi `TeacherWork.vue` dan `StudentWork.vue`.
- **Ikut dirapikan:** `window.alert` di `ExamDocumentSettings.vue:11,18` diganti pesan di formulir.
- **Tes:** `LearningControllersTest`, `QuestionWorkflowParityTest`, `AssessmentControllersTest`.
- **Risiko:** layar pengerjaan ujian (`Exams/Attempt.vue`) tidak diubah supaya ujian yang berjalan tidak terganggu.
- **Selesai bila:** guru melihat siapa yang tertinggal dan apa yang harus dinilai pada layar pertama.

---

## Paket 6 · Kesiswaan, layanan, situs publik, pengaturan

Paling luas, jadi dikerjakan dalam empat bagian dengan persetujuan masing-masing.

### 6A. Kesiswaan dan wali kelas
- **Ruang wali kelas** `Homeroom/Dashboard/Index.vue`: siswa yang perlu perhatian di atas; perbaiki "Semester Semester Ganjil" (baris 165).
- **Izin** `Permits`, **Catatan** `Observations`, **Kedisiplinan** `Discipline`, **Aduan** `Complaints`: yang menunggu keputusan di atas, dan riwayat di bawah.
- **BK, piket, pos jaga** `Bk`, `Picket`, `SecurityPost`: susunan P2 dipertahankan; hanya dicek terhadap aturan baru.
- **Siklus siswa, mutasi, kelulusan** `Lifecycle`, `Mutations`, `Graduation`: tombol selebar halaman diperkecil, kartu angka dan panduan panjang diringkas, dan istilah "enrollment", "term", serta "batch" diganti bahasa sekolah.
- **Alumni** `Alumni/Index.vue`: yang menunggu moderasi di atas.
- **Buku induk** `Students/Ledger/*`: dikelompokkan per rombel seperti Data siswa, urut dari yang paling belum lengkap.
- **Kartu siswa** `Attendance/Cards.vue`: tabel kartu lebih dulu; dua kotak pendaftaran menjadi tombol di kanan judul.
- **Rekap presensi** `Attendance/Recap.vue` dan **pratinjau impor** `Imports/Preview.vue`: warna mentah dan `!important` dibersihkan.

### 6B. Layanan tata usaha
- **Persuratan** `Correspondence/Index.vue` (1.240 baris): surat dikelompokkan menurut langkah berikutnya; 10 kartu angka dihapus; dipecah menjadi daftar, formulir, dan arsip.
- **PTSP** `Ptsp/Index.vue`: 5 kartu angka menjadi tab antrean, dengan permohonan terlama di atas.
- **Sarana** `Facilities/Index.vue`: peminjaman yang terlambat di atas; 54 hex dan 22 `!important` dibersihkan.
- **Buku tamu** `Guestbook/Index.vue`: tamu yang masih di sekolah di atas, dengan tombol "Catat pulang".
- **Tugas staf** `StaffTasks/Index.vue`: urut tenggat, dan yang terlambat ditandai.
- **Legalisir** `Legalization/Index.vue` dan **perpustakaan** `Library/Manage/Index.vue`: antrean lebih dulu, formulir tambah di belakang tombol.

### 6C. Situs publik dan komunikasi
- Lebar halaman disamakan. Berita, Galeri, Zona Integritas, dan Struktur organisasi berhenti di sekitar 1.100 px, dan Pusat unduh berada di tengah.
- `PublicContent/*`: status draf dan terbit ditulis sebagai kalimat; kartu angka dihapus.
- `News`, `Gallery`, `Downloads`, `Organization`, `Integrity`: angka 0 dan kotak statistik dihapus; warna mentah dibersihkan.
- **Struktur organisasi:** daftar bertingkat yang rapat, bukan kartu bertumpuk.
- **Pengumuman** `Communication/Index.vue`, `Chat.vue`, `Whatsapp.vue`: kartu angka dihapus karena jumlahnya sudah ada di tab.

### 6D. Pengaturan
- **Profil sekolah** `School/Edit.vue`: tinggi halaman 5.115 px dibagi menjadi bagian dengan daftar isi di samping. Simpan tetap satu tombol.
- **Pengguna** `Users/Index.vue`: teks filter Peran dan Status yang terpotong diperbaiki; tab per kelompok peran.
- **Periode dan mapel** `Settings/Index.vue`: tahun ajaran aktif menonjol; mapel menjadi tabel. Formulirnya memakai komponen bersama.
- **Integrasi** `Integration/Settings/Index.vue`: "unconfigured" menjadi "Belum diatur"; hanya sistem yang dipakai yang terbuka.
- **Proposal** `Proposals/*`: 4 kartu angka menjadi tab; tombol "Muat Contoh Webinar" dihapus dari tampilan pemakai.
- **Keamanan, profil, ganti sandi** `Security/*`, `Profile/Edit.vue`: login gagal dibuka lebih dulu; sisanya hanya dirapikan.

- **Tes:** `HomeroomControllersTest`, `StudentLifecycleAndAlumniTest`, `AdministrationCorrespondenceTest`, `PtspAndTataUsahaTest`, `FacilitiesControllersTest`, `PublicContentAdminTest`, `UserManagementTest`, `ProposalAndIntegrationTest`.
- **Risiko:** profil sekolah mengatur warna dan kop surat seluruh aplikasi, jadi formulirnya diuji sampai tersimpan.
- **Selesai bila:** setiap halaman antrean membuka pekerjaan yang menunggu lebih dulu, dan lebar serta letak tombol utama konsisten.

---

## Tidak termasuk
- Kios presensi (`Attendance/Kiosk.vue`), login (`Auth/Login.vue`), dan layar pengerjaan ujian (`Exams/Attempt.vue`): layar khusus.
- Situs publik untuk pengunjung (`Pages/Public/*`).
- Presensi siswa, Jadwal, Data siswa, dan beranda per peran: sudah selesai.

## Perlu keputusan
1. **Commit pekerjaan sebelumnya.** Ada sekitar 96 berkas yang belum di-commit. Saran: commit sebelum Paket 1 supaya perbaikannya mudah ditinjau.
2. **Akun siswa.** Panel belum bisa menautkan akun ke siswa. Ini fitur baru yang menyentuh hak akses, jadi perlu rencana sendiri dan tidak dimasukkan ke Paket 6.
3. **Koreksi tanggal lahir lama.** Setelah daftar dari 1.1 ada, sekolah yang menentukan mana yang dikoreksi.

## Batas rencana ini
Tampilan 36 halaman menu admin dilihat langsung di desktop dengan data uji. Halaman yang hanya dibuka peran lain dibaca dari kodenya, dan akan dipotret saat paketnya dimulai. Susunan akhir tiap halaman ditentukan oleh gambar rancangan yang disetujui.
