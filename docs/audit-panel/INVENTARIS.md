# Inventaris sumber tampilan

[Kembali ke audit](README.md) · 16 Desember 2026 · `9e8e2e1`

## Halaman dan rute

Setiap baris mewakili satu berkas di `resources/js/Pages`. Pemetaan memakai daftar rute Laravel dan panggilan `Inertia::render` di metode pengendali beserta metode bantu. Rute menunjukkan titik masuk yang mungkin. Middleware, hak akses, kondisi data, dan pilihan tema tetap menentukan tampilan akhirnya. Rute POST pratinjau memerlukan masukan yang valid.

Berkas tanpa rute perlu dibedakan. `QuickAnalysis` tertanam dalam Analytics. `Communication/Whatsapp` memiliki pemanggilan di `EngagementController`, tetapi daftar rute audit tidak memuat aksi tersebut. Untuk `Welcome` tidak ditemukan rute aktif. Pertahankan ketiganya sampai referensi dinamis diperiksa.

Kolom komponen mencatat referensi langsung menurut nama berkas, bukan pemakaian turunan atau jumlah instans. Kolom CSS menandai blok `<style>` di berkas itu sendiri.

### Academic

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Academic/Alumni/Index.vue](../../resources/js/Pages/Academic/Alumni/Index.vue) | AppLayout | `GET /akademik/alumni` | — | `AppButton`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Academic/Attendance/Cards.vue](../../resources/js/Pages/Academic/Attendance/Cards.vue) | AppLayout | `GET /akademik/kartu-siswa` | Ya | `AppButton`, `FormField`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Academic/Attendance/Index.vue](../../resources/js/Pages/Academic/Attendance/Index.vue) | AppLayout | `GET /akademik/presensi` | Ya | `AppButton` |
| [Pages/Academic/Attendance/Kiosk.vue](../../resources/js/Pages/Academic/Attendance/Kiosk.vue) | OperationsLayout | `GET /kios-presensi` | Ya | `MetricSummaryCard`, `QrScanPanel` |
| [Pages/Academic/Attendance/Recap.vue](../../resources/js/Pages/Academic/Attendance/Recap.vue) | AppLayout | `GET /akademik/presensi/rekap`<br>`GET /kepsek/laporan/rekap-absensi` | Ya | `AppButton` |
| [Pages/Academic/Classes/Index.vue](../../resources/js/Pages/Academic/Classes/Index.vue) | AppLayout | `GET /akademik/kelas` | Ya | `AppButton`, `MetricSummaryCard`, `StateFeedback` |
| [Pages/Academic/Graduation/Index.vue](../../resources/js/Pages/Academic/Graduation/Index.vue) | AppLayout | `GET /akademik/kelulusan` | — | `AppButton`, `DateText`, `FormField`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Academic/Imports/Preview.vue](../../resources/js/Pages/Academic/Imports/Preview.vue) | AppLayout | `POST /akademik/guru/import`<br>`POST /akademik/guru/import/preview`<br>`POST /akademik/siswa/import`<br>`POST /akademik/siswa/import/preview` | Ya | `AppButton` |
| [Pages/Academic/Journals/Index.vue](../../resources/js/Pages/Academic/Journals/Index.vue) | AppLayout | `GET /akademik/jurnal` | Ya | `AppButton`, `DateText`, `RowActionButton`, `StateFeedback`, `StatusBadge`, `TablePagination` |
| [Pages/Academic/Lifecycle/Index.vue](../../resources/js/Pages/Academic/Lifecycle/Index.vue) | AppLayout | `GET /akademik/siklus-siswa` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Academic/Mutations/Index.vue](../../resources/js/Pages/Academic/Mutations/Index.vue) | AppLayout | `GET /akademik/mutasi` | — | `AppButton`, `FormField`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Academic/OnlineClasses/Attendance.vue](../../resources/js/Pages/Academic/OnlineClasses/Attendance.vue) | AppLayout | `GET /akademik/kelas-daring/{onlineClassSession}/presensi` | Ya | `AppButton` |
| [Pages/Academic/OnlineClasses/Index.vue](../../resources/js/Pages/Academic/OnlineClasses/Index.vue) | AppLayout | `GET /akademik/kelas-daring` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Academic/Schedules/Index.vue](../../resources/js/Pages/Academic/Schedules/Index.vue) | AppLayout | `GET /akademik/jadwal` | Ya | `AppButton`, `RowActionButton`, `StatusBadge` |
| [Pages/Academic/Settings/Index.vue](../../resources/js/Pages/Academic/Settings/Index.vue) | AppLayout | `GET /akademik/pengaturan` | Ya | `AppButton`, `RowActionButton` |
| [Pages/Academic/Students/Index.vue](../../resources/js/Pages/Academic/Students/Index.vue) | AppLayout | `GET /akademik/siswa` | Ya | `AppButton`, `FormField`, `MetricSummaryCard`, `StateFeedback`, `StatusBadge`, `TablePagination` |
| [Pages/Academic/Students/Ledger/Index.vue](../../resources/js/Pages/Academic/Students/Ledger/Index.vue) | AppLayout | `GET /akademik/buku-induk` | Ya | `AppButton`, `ButtonIcon`, `RowActionButton`, `StatusBadge`, `TablePagination` |
| [Pages/Academic/Students/Ledger/Show.vue](../../resources/js/Pages/Academic/Students/Ledger/Show.vue) | AppLayout | `GET /akademik/buku-induk/{studentId}` | Ya | `AppButton` |
| [Pages/Academic/TeacherOperations/Attendance.vue](../../resources/js/Pages/Academic/TeacherOperations/Attendance.vue) | AppLayout | `GET /akademik/absensi-guru` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Academic/TeacherOperations/Leave.vue](../../resources/js/Pages/Academic/TeacherOperations/Leave.vue) | AppLayout | `GET /akademik/izin-guru` | Ya | `AppButton`, `DateText`, `RowActionButton`, `StatusBadge`, `TablePagination` |
| [Pages/Academic/TeacherOperations/Recap.vue](../../resources/js/Pages/Academic/TeacherOperations/Recap.vue) | AppLayout | `GET /akademik/absensi-guru/rekap` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Academic/TeacherOperations/Substitutes.vue](../../resources/js/Pages/Academic/TeacherOperations/Substitutes.vue) | AppLayout | `GET /akademik/absensi-guru/{attendanceId}/pengganti` | — | `AppButton` |
| [Pages/Academic/Teachers/Index.vue](../../resources/js/Pages/Academic/Teachers/Index.vue) | AppLayout | `GET /akademik/guru` | Ya | `AppButton`, `MetricSummaryCard`, `StateFeedback`, `StatusBadge`, `TablePagination` |

### Administration

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Administration/Correspondence/Index.vue](../../resources/js/Pages/Administration/Correspondence/Index.vue) | AppLayout | `GET /administrasi/persuratan`<br>`GET /administrasi/persuratan/arsip`<br>`GET /administrasi/persuratan/surat-keluar`<br>`GET /administrasi/persuratan/surat-masuk` | Ya | `AppButton`, `DateText`, `MetricSummaryCard`, `RowActionButton`, `StateFeedback`, `StatusBadge`, `TablePagination` |
| [Pages/Administration/Facilities/Index.vue](../../resources/js/Pages/Administration/Facilities/Index.vue) | AppLayout | `GET /administrasi/sarpras` | Ya | `AppButton` |
| [Pages/Administration/Guestbook/Index.vue](../../resources/js/Pages/Administration/Guestbook/Index.vue) | AppLayout | `GET /administrasi/buku-tamu` | Ya | `AppButton`, `DateText`, `FormField`, `MetricSummaryCard`, `RowActionButton`, `StateFeedback`, `StatusBadge`, `TablePagination` |
| [Pages/Administration/Legalization/Index.vue](../../resources/js/Pages/Administration/Legalization/Index.vue) | AppLayout | `GET /administrasi/legalisir` | — | `AppButton`, `DateText`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Administration/Ptsp/Index.vue](../../resources/js/Pages/Administration/Ptsp/Index.vue) | AppLayout | `GET /administrasi/ptsp` | Ya | `AppButton`, `DateText`, `FormField`, `MetricSummaryCard`, `RowActionButton`, `StateFeedback`, `StatusBadge`, `TablePagination` |
| [Pages/Administration/StaffTasks/Index.vue](../../resources/js/Pages/Administration/StaffTasks/Index.vue) | AppLayout | `GET /administrasi/tugas` | Ya | `AppButton`, `DateText`, `MetricSummaryCard`, `RowActionButton`, `StatusBadge`, `TablePagination` |

### Admissions

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Admissions/Index.vue](../../resources/js/Pages/Admissions/Index.vue) | AppLayout | `GET /spmb`<br>`GET /spmb/berkas`<br>`GET /spmb/daftar-ulang`<br>`GET /spmb/jalur`<br>`GET /spmb/laporan`<br>`GET /spmb/panitia`<br>`GET /spmb/pendaftar`<br>`GET /spmb/pengaturan`<br>`GET /spmb/pengumuman`<br>`GET /spmb/periode`<br>`GET /spmb/seleksi` | Ya | `AppButton`, `ConfirmDialog`, `DateText`, `MetricSummaryCard`, `RowActionButton`, `StateFeedback`, `StatusBadge`, `TablePagination` |

### Assessment

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Assessment/Analytics/Index.vue](../../resources/js/Pages/Assessment/Analytics/Index.vue) | AppLayout | `GET /kepsek/statistik`<br>`GET /penilaian/analisis` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Assessment/Analytics/QuickAnalysis.vue](../../resources/js/Pages/Assessment/Analytics/QuickAnalysis.vue) | Bagian Analytics | — | Ya | `AppButton` |
| [Pages/Assessment/Attitudes/Index.vue](../../resources/js/Pages/Assessment/Attitudes/Index.vue) | AppLayout | `GET /penilaian/sikap` | Ya | `AppButton` |
| [Pages/Assessment/Exams/Attempt.vue](../../resources/js/Pages/Assessment/Exams/Attempt.vue) | Mandiri | `GET /ujian/attempt/{attempt}` | Ya | `AppButton` |
| [Pages/Assessment/Exams/Index.vue](../../resources/js/Pages/Assessment/Exams/Index.vue) | AppLayout | `GET /ujian` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Assessment/Exams/Monitor.vue](../../resources/js/Pages/Assessment/Exams/Monitor.vue) | AppLayout | `GET /ujian/{exam}/monitor` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Assessment/Exams/Results.vue](../../resources/js/Pages/Assessment/Exams/Results.vue) | AppLayout | `GET /ujian/{exam}/hasil` | Ya | `AppButton` |
| [Pages/Assessment/QuestionBank/ImportPreview.vue](../../resources/js/Pages/Assessment/QuestionBank/ImportPreview.vue) | AppLayout | `POST /penilaian/bank-soal/import/preview` | Ya | `AppButton`, `TablePagination` |
| [Pages/Assessment/QuestionBank/Index.vue](../../resources/js/Pages/Assessment/QuestionBank/Index.vue) | AppLayout | `GET /penilaian/bank-soal` | Ya | `AppButton`, `MetricSummaryCard`, `RowActionButton`, `StateFeedback`, `StatusBadge`, `TablePagination` |
| [Pages/Assessment/QuestionPacks/Documents.vue](../../resources/js/Pages/Assessment/QuestionPacks/Documents.vue) | AppLayout | `GET /penilaian/paket-soal/{pack}/dokumen` | Ya | `AppButton` |
| [Pages/Assessment/QuestionPacks/Index.vue](../../resources/js/Pages/Assessment/QuestionPacks/Index.vue) | AppLayout | `GET /penilaian/paket-soal` | Ya | `AppButton`, `ExamDocumentSettings`, `MetricSummaryCard`, `RowActionButton`, `StatusBadge`, `TablePagination` |
| [Pages/Assessment/QuestionShares/Index.vue](../../resources/js/Pages/Assessment/QuestionShares/Index.vue) | AppLayout | `GET /penilaian/berbagi-soal` | Ya | `AppButton`, `DateText`, `RowActionButton`, `StatusBadge`, `TablePagination` |
| [Pages/Assessment/QuestionShares/Show.vue](../../resources/js/Pages/Assessment/QuestionShares/Show.vue) | AppLayout | `GET /penilaian/berbagi-soal/{share}` | Ya | `AppButton` |
| [Pages/Assessment/Reporting/Index.vue](../../resources/js/Pages/Assessment/Reporting/Index.vue) | AppLayout | `GET /kepsek/performa-guru`<br>`GET /laporan` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Assessment/Reports/Index.vue](../../resources/js/Pages/Assessment/Reports/Index.vue) | AppLayout | `GET /kepsek/laporan/nilai`<br>`GET /penilaian/rapor` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Assessment/Reports/Ledger.vue](../../resources/js/Pages/Assessment/Reports/Ledger.vue) | AppLayout | `GET /penilaian/ledger` | Ya | `AppButton`, `MetricSummaryCard` |
| [Pages/Assessment/Reports/Show.vue](../../resources/js/Pages/Assessment/Reports/Show.vue) | AppLayout | `GET /penilaian/rapor/{report}` | Ya | `AppButton` |
| [Pages/Assessment/Schemes/Index.vue](../../resources/js/Pages/Assessment/Schemes/Index.vue) | AppLayout | `GET /penilaian/skema` | Ya | `AppButton`, `StatusBadge` |
| [Pages/Assessment/Scores/InputGrid.vue](../../resources/js/Pages/Assessment/Scores/InputGrid.vue) | AppLayout | `GET /penilaian/skor` | Ya | `AppButton`, `MetricSummaryCard` |

### Auth

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Auth/Login.vue](../../resources/js/Pages/Auth/Login.vue) | Mandiri | `GET /login` | Ya | `AppButton`, `FormField` |

### Communication

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Communication/Chat.vue](../../resources/js/Pages/Communication/Chat.vue) | AppLayout | `GET /guru/chat`<br>`GET /komunikasi/chat` | Ya | `AppButton` |
| [Pages/Communication/Index.vue](../../resources/js/Pages/Communication/Index.vue) | AppLayout | `GET /guru/pengumuman`<br>`GET /kepsek/kalender`<br>`GET /kepsek/pengumuman`<br>`GET /komunikasi` | Ya | `AppButton`, `MetricSummaryCard`, `RowActionButton` |
| [Pages/Communication/Whatsapp.vue](../../resources/js/Pages/Communication/Whatsapp.vue) | AppLayout | — | Ya | `AppButton` |

### Core

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Core/Downloads/Index.vue](../../resources/js/Pages/Core/Downloads/Index.vue) | AppLayout | `GET /situs-publik/pusat-unduh` | Ya | `AppButton`, `ConfirmDialog`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Core/Gallery/Index.vue](../../resources/js/Pages/Core/Gallery/Index.vue) | AppLayout | `GET /situs-publik/galeri` | Ya | `AppButton`, `ConfirmDialog` |
| [Pages/Core/Integrity/Index.vue](../../resources/js/Pages/Core/Integrity/Index.vue) | AppLayout | `GET /situs-publik/zona-integritas` | Ya | `AppButton`, `ConfirmDialog`, `RowActionButton`, `StatusBadge` |
| [Pages/Core/News/Index.vue](../../resources/js/Pages/Core/News/Index.vue) | AppLayout | `GET /situs-publik/berita` | Ya | `AppButton`, `ConfirmDialog`, `StateFeedback` |
| [Pages/Core/Organization/Index.vue](../../resources/js/Pages/Core/Organization/Index.vue) | AppLayout | `GET /situs-publik/struktur-organisasi` | Ya | `AppButton`, `ConfirmDialog`, `StateFeedback` |
| [Pages/Core/Profile/Edit.vue](../../resources/js/Pages/Core/Profile/Edit.vue) | AppLayout | `GET /profil` | Ya | `AppButton`, `ConfirmDialog` |
| [Pages/Core/PublicContent/History.vue](../../resources/js/Pages/Core/PublicContent/History.vue) | AppLayout | `GET /situs-publik/riwayat` | Ya | `AppButton`, `ConfirmDialog`, `DraftStatusBar`, `StateFeedback`, `StatusBadge` |
| [Pages/Core/PublicContent/PageEditor.vue](../../resources/js/Pages/Core/PublicContent/PageEditor.vue) | AppLayout | `GET /situs-publik/halaman/{page}` | Ya | `AppButton`, `ConfirmDialog`, `DraftStatusBar`, `RowActionButton`, `SectionEditorDialog`, `SectionItemDialog`, `StatusBadge` |
| [Pages/Core/PublicContent/PagesIndex.vue](../../resources/js/Pages/Core/PublicContent/PagesIndex.vue) | AppLayout | `GET /situs-publik/halaman` | Ya | `AppButton`, `DraftStatusBar`, `MetricSummaryCard`, `StateFeedback`, `StatusBadge` |
| [Pages/Core/PublicContent/ServiceCatalog.vue](../../resources/js/Pages/Core/PublicContent/ServiceCatalog.vue) | AppLayout | `GET /situs-publik/katalog-layanan` | Ya | `AppButton`, `StatusBadge` |
| [Pages/Core/PublicContent/Videos.vue](../../resources/js/Pages/Core/PublicContent/Videos.vue) | AppLayout | `GET /situs-publik/video` | Ya | `AppButton`, `ConfirmDialog`, `StateFeedback`, `StatusBadge` |
| [Pages/Core/School/Edit.vue](../../resources/js/Pages/Core/School/Edit.vue) | AppLayout | `GET /pengaturan/sekolah` | Ya | `AppButton`, `ConfirmDialog` |
| [Pages/Core/Security/ChangePassword.vue](../../resources/js/Pages/Core/Security/ChangePassword.vue) | Mandiri | `GET /ganti-password` | Ya | `AppButton`, `FormField` |
| [Pages/Core/Security/Index.vue](../../resources/js/Pages/Core/Security/Index.vue) | AppLayout | `GET /pengaturan/keamanan` | Ya | `AppButton`, `ConfirmDialog`, `DateText`, `RowActionButton`, `StatusBadge`, `TablePagination` |
| [Pages/Core/Users/Index.vue](../../resources/js/Pages/Core/Users/Index.vue) | AppLayout | `GET /pengaturan/pengguna` | Ya | `AppButton`, `ConfirmDialog`, `RowActionButton`, `StateFeedback`, `StatusBadge` |

### Dashboard

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Dashboard.vue](../../resources/js/Pages/Dashboard.vue) | AppLayout | `GET /dashboard` | Ya | `AppButton`, `ButtonIcon`, `MetricSummaryCard` |

### Homeroom

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Homeroom/Bk/Index.vue](../../resources/js/Pages/Homeroom/Bk/Index.vue) | OperationsLayout | `GET /bk/kasus` | — | `AppButton`, `DateText`, `FormField`, `OperationsScanner`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Homeroom/Complaints/Index.vue](../../resources/js/Pages/Homeroom/Complaints/Index.vue) | AppLayout | `GET /satgas/aduan` | — | `AppButton`, `FormField`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Homeroom/Dashboard/Index.vue](../../resources/js/Pages/Homeroom/Dashboard/Index.vue) | AppLayout | `GET /wali-kelas` | Ya | — |
| [Pages/Homeroom/Discipline/Index.vue](../../resources/js/Pages/Homeroom/Discipline/Index.vue) | AppLayout | `GET /wali-kelas/kedisiplinan` | Ya | `AppButton` |
| [Pages/Homeroom/Observations/Index.vue](../../resources/js/Pages/Homeroom/Observations/Index.vue) | AppLayout | `GET /wali-kelas/catatan` | Ya | `AppButton`, `RowActionButton` |
| [Pages/Homeroom/Permits/Index.vue](../../resources/js/Pages/Homeroom/Permits/Index.vue) | AppLayout | `GET /wali-kelas/izin` | Ya | `AppButton`, `DateText`, `FormField`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Homeroom/Picket/Index.vue](../../resources/js/Pages/Homeroom/Picket/Index.vue) | OperationsLayout | `GET /piket/izin-keluar` | — | `AppButton`, `DateText`, `FormField`, `OperationsScanner`, `RowActionButton`, `StateFeedback`, `StatusBadge` |
| [Pages/Homeroom/SecurityPost/Index.vue](../../resources/js/Pages/Homeroom/SecurityPost/Index.vue) | OperationsLayout | `GET /pos-jaga` | — | `AppButton`, `DateText`, `FormField`, `QrScanPanel`, `StateFeedback`, `StatusBadge` |

### Integration

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Integration/Proposals/IndependentPortal.vue](../../resources/js/Pages/Integration/Proposals/IndependentPortal.vue) | AppLayout | `GET /layanan/proposal` | — | `AppButton`, `AppCard`, `FormField`, `ProposalBudgetEditor`, `StateFeedback`, `StatusBadge` |
| [Pages/Integration/Proposals/ReviewQueue.vue](../../resources/js/Pages/Integration/Proposals/ReviewQueue.vue) | AppLayout | `GET /administrasi/proposal` | — | `AppButton`, `AppCard`, `MetricSummaryCard`, `StateFeedback`, `StatusBadge` |
| [Pages/Integration/Proposals/TeacherIndex.vue](../../resources/js/Pages/Integration/Proposals/TeacherIndex.vue) | AppLayout | `GET /guru/proposal` | — | `AppButton`, `AppCard`, `FormField`, `ProposalBudgetEditor`, `StateFeedback`, `StatusBadge` |
| [Pages/Integration/Settings/Index.vue](../../resources/js/Pages/Integration/Settings/Index.vue) | AppLayout | `GET /pengaturan/integrasi` | — | `AppButton`, `AppCard`, `StateFeedback`, `StatusBadge` |

### Learning

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Learning/Index.vue](../../resources/js/Pages/Learning/Index.vue) | AppLayout | `GET /pembelajaran`<br>`GET /pembelajaran/materi`<br>`GET /pembelajaran/tugas`<br>`GET /siswa/materi`<br>`GET /siswa/tugas` | Ya | `AppButton`, `MetricSummaryCard`, `RowActionButton`, `StateFeedback` |
| [Pages/Learning/Progress.vue](../../resources/js/Pages/Learning/Progress.vue) | AppLayout | `GET /pembelajaran/progress`<br>`GET /siswa/progress` | Ya | `AppButton`, `MetricSummaryCard`, `RowActionButton`, `StatusBadge`, `TablePagination` |
| [Pages/Learning/TaskShow.vue](../../resources/js/Pages/Learning/TaskShow.vue) | AppLayout | `GET /pembelajaran/tugas/{assignment}`<br>`GET /siswa/tugas/{assignment}` | Ya | `AppButton`, `StatusBadge` |
| [Pages/Learning/TaskSubmissions.vue](../../resources/js/Pages/Learning/TaskSubmissions.vue) | AppLayout | `GET /pembelajaran/tugas/{assignment}/pengumpulan` | Ya | `AppButton`, `MetricSummaryCard`, `StateFeedback` |

### Library

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Library/Manage/Index.vue](../../resources/js/Pages/Library/Manage/Index.vue) | AppLayout | `GET /perpustakaan/kelola` | — | `AppButton`, `DateText`, `FormField`, `RowActionButton`, `StateFeedback`, `StatusBadge` |

### Public

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Public/Admissions/Index.vue](../../resources/js/Pages/Public/Admissions/Index.vue) | Publik | `GET /ppdb` | Ya | `AppButton`, `FormField`, `PublicHead`, `PublicHeader`, `StatusBadge` |
| [Pages/Public/Alumni/Directory.vue](../../resources/js/Pages/Public/Alumni/Directory.vue) | Publik | `GET /alumni/direktori` | — | `AppButton`, `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StateFeedback`, `StatusBadge` |
| [Pages/Public/Alumni/Home.vue](../../resources/js/Pages/Public/Alumni/Home.vue) | Publik | `GET /alumni` | Ya | `MetricSummaryCard`, `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StateFeedback`, `StatusBadge` |
| [Pages/Public/Alumni/Portal.vue](../../resources/js/Pages/Public/Alumni/Portal.vue) | Publik | `GET /layanan/tracer-alumni` | Ya | `AppButton`, `FormField`, `PublicHead`, `PublicHeader`, `StatusBadge` |
| [Pages/Public/Directory/Teachers.vue](../../resources/js/Pages/Public/Directory/Teachers.vue) | Publik | `GET /direktori-gtk` | Ya | `PublicHead`, `PublicHeader`, `StateFeedback` |
| [Pages/Public/Downloads/Index.vue](../../resources/js/Pages/Public/Downloads/Index.vue) | Publik | `GET /pusat-unduh` | Ya | `PublicHead`, `PublicHeader`, `StateFeedback`, `StatusBadge` |
| [Pages/Public/Gallery/Index.vue](../../resources/js/Pages/Public/Gallery/Index.vue) | Publik | `GET /galeri` | Ya | `PublicHead`, `PublicHeader` |
| [Pages/Public/Integrity/Index.vue](../../resources/js/Pages/Public/Integrity/Index.vue) | Publik | `GET /zona-integritas` | Ya | `FormField`, `PublicHead`, `PublicHeader`, `StatusBadge` |
| [Pages/Public/Library/Index.vue](../../resources/js/Pages/Public/Library/Index.vue) | Publik | `GET /perpustakaan/portal` | — | `AppButton`, `FormField`, `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StateFeedback` |
| [Pages/Public/News/Index.vue](../../resources/js/Pages/Public/News/Index.vue) | Publik | `GET /berita` | Ya | `PublicHead`, `PublicHeader` |
| [Pages/Public/News/Show.vue](../../resources/js/Pages/Public/News/Show.vue) | Publik | `GET /berita/{slug}` | Ya | `PublicHead`, `PublicHeader` |
| [Pages/Public/Organization/Index.vue](../../resources/js/Pages/Public/Organization/Index.vue) | Publik | `GET /struktur-organisasi` | Ya | `PublicHead`, `PublicHeader`, `PublicOrganizationTreeNode` |
| [Pages/Public/Prayer/Index.vue](../../resources/js/Pages/Public/Prayer/Index.vue) | Publik | `GET /jadwal-salat` | Ya | `PublicHead`, `PublicHeader`, `StatusBadge` |
| [Pages/Public/School/Achievements.vue](../../resources/js/Pages/Public/School/Achievements.vue) | Publik | `GET /prestasi` | Ya | `PublicHead`, `PublicHeader`, `StateFeedback` |
| [Pages/Public/School/Contact.vue](../../resources/js/Pages/Public/School/Contact.vue) | Publik | `GET /kontak` | Ya | `PublicSectionLayout` |
| [Pages/Public/School/Home.vue](../../resources/js/Pages/Public/School/Home.vue) | Publik | `GET /` | Ya | `PublicHead`, `PublicHeader` |
| [Pages/Public/School/Profile.vue](../../resources/js/Pages/Public/School/Profile.vue) | Publik | `GET /profil-sekolah` | Ya | `AppButton`, `PublicHead`, `PublicHeader` |
| [Pages/Public/School/Programs.vue](../../resources/js/Pages/Public/School/Programs.vue) | Publik | `GET /akademik-fasilitas` | Ya | `PublicSectionLayout` |
| [Pages/Public/School/StudentLife.vue](../../resources/js/Pages/Public/School/StudentLife.vue) | Publik | `GET /kesiswaan-prestasi` | Ya | `PublicSectionLayout` |
| [Pages/Public/Services/Complaint.vue](../../resources/js/Pages/Public/Services/Complaint.vue) | Publik | `GET /layanan/lapor` | — | `AppButton`, `FormField`, `PublicHead`, `PublicHeader`, `PublicPageHeader` |
| [Pages/Public/Services/ComplaintTransparency.vue](../../resources/js/Pages/Public/Services/ComplaintTransparency.vue) | Publik | `GET /lapor/transparansi` | — | `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StateFeedback`, `StatusBadge` |
| [Pages/Public/Services/ExternalLetter.vue](../../resources/js/Pages/Public/Services/ExternalLetter.vue) | Publik | `GET /layanan/surat-dinas` | Ya | `FormField`, `PublicHead`, `PublicHeader` |
| [Pages/Public/Services/ExternalLetterReceipt.vue](../../resources/js/Pages/Public/Services/ExternalLetterReceipt.vue) | Publik | `GET /layanan/surat-dinas/tanda-terima/{ticketCode}` | Ya | `PublicHead`, `PublicHeader`, `StatusBadge` |
| [Pages/Public/Services/Graduation.vue](../../resources/js/Pages/Public/Services/Graduation.vue) | Publik | `GET /layanan/kelulusan` | — | `AppButton`, `FormField`, `PublicHead`, `PublicHeader`, `PublicPageHeader` |
| [Pages/Public/Services/Guestbook.vue](../../resources/js/Pages/Public/Services/Guestbook.vue) | Publik | `GET /layanan/buku-tamu` | Ya | `FormField`, `PublicHead`, `PublicHeader` |
| [Pages/Public/Services/Index.vue](../../resources/js/Pages/Public/Services/Index.vue) | Publik | `GET /e-layanan` | Ya | `PublicHead`, `PublicHeader`, `StateFeedback` |
| [Pages/Public/Services/Legalization.vue](../../resources/js/Pages/Public/Services/Legalization.vue) | Publik | `GET /layanan/legalisir` | Ya | `FormField`, `LegalizationProcedure`, `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StatusBadge` |
| [Pages/Public/Services/Mutation.vue](../../resources/js/Pages/Public/Services/Mutation.vue) | Publik | `GET /layanan/mutasi` | Ya | `AppButton`, `FormField`, `MutationProcedure`, `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StatusBadge` |
| [Pages/Public/Services/PowerOfAttorney.vue](../../resources/js/Pages/Public/Services/PowerOfAttorney.vue) | Publik | `GET /layanan/surat-kuasa` | — | `AppButton`, `FormField`, `PublicHead`, `PublicHeader`, `PublicPageHeader` |
| [Pages/Public/Services/Ptsp.vue](../../resources/js/Pages/Public/Services/Ptsp.vue) | Publik | `GET /layanan/ptsp` | Ya | `FormField`, `PublicHead`, `PublicHeader`, `StateFeedback`, `StatusBadge` |
| [Pages/Public/Services/PtspAccount.vue](../../resources/js/Pages/Public/Services/PtspAccount.vue) | Publik | `GET /layanan/ptsp/akun` | Ya | `FormField`, `PublicHead`, `PublicHeader` |
| [Pages/Public/Services/PtspReceipt.vue](../../resources/js/Pages/Public/Services/PtspReceipt.vue) | Publik | `GET /layanan/ptsp/resi/{ticketCode}` | Ya | `AppButton`, `FormField`, `PublicHead`, `PublicHeader`, `StatusBadge` |
| [Pages/Public/Services/PtspRevision.vue](../../resources/js/Pages/Public/Services/PtspRevision.vue) | Publik | `GET /layanan/ptsp/{ticketCode}/perbaiki` | Ya | `FormField`, `PublicHead`, `PublicHeader`, `StatusBadge` |
| [Pages/Public/Services/StudentPermit.vue](../../resources/js/Pages/Public/Services/StudentPermit.vue) | Publik | `GET /layanan/izin-siswa` | Ya | `FormField`, `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StatusBadge` |
| [Pages/Public/Students/Index.vue](../../resources/js/Pages/Public/Students/Index.vue) | Publik | `GET /data-siswa`<br>`POST /data-siswa/cek` | Ya | `FormField`, `MetricSummaryCard`, `PublicHead`, `PublicHeader`, `PublicPageHeader` |
| [Pages/Public/Tracking/Index.vue](../../resources/js/Pages/Public/Tracking/Index.vue) | Publik | `GET /lacak`<br>`POST /lacak` | Ya | `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StateFeedback`, `StatusBadge` |
| [Pages/Public/Verification/Index.vue](../../resources/js/Pages/Public/Verification/Index.vue) | Publik | `GET /verifikasi`<br>`POST /verifikasi` | — | `AppButton`, `FormField`, `PublicHead`, `PublicHeader`, `PublicPageHeader`, `StatusBadge` |

### Welcome

| Berkas | Layout atau konteks | Rute | CSS | Komponen bersama |
|---|---|---|---|---|
| [Pages/Welcome.vue](../../resources/js/Pages/Welcome.vue) | Tanpa rute terdeteksi | — | — | — |

## Komponen dan layout

Jumlah dihitung per berkas Vue yang merujuk langsung ke komponen. Referensi di layout dihitung terpisah dari berkas Pages. Angka nol tidak membuktikan bahwa sebuah komponen aman dihapus.

| Komponen | Pages memakai AppLayout | Pages lain | Layout dan komponen lain |
|---|---:|---:|---:|
| [components/ActionConfirmationHost.vue](../../resources/js/components/ActionConfirmationHost.vue) | 0 | 0 | — |
| [components/ActivePeriodBadge.vue](../../resources/js/components/ActivePeriodBadge.vue) | 0 | 0 | — |
| [components/AppButton.vue](../../resources/js/components/AppButton.vue) | 77 | 18 | `AppLayout`, `ConfirmDialog`, `DraftStatusBar`, `ExamDocumentSettings`, `ProposalBudgetEditor`, `PublicContentFields`, `QrScanPanel`, `RowActionButton`, `SectionEditorDialog`, `SectionItemDialog`, `StateFeedback` |
| [components/AppCard.vue](../../resources/js/components/AppCard.vue) | 4 | 0 | — |
| [components/Breadcrumbs.vue](../../resources/js/components/Breadcrumbs.vue) | 0 | 0 | `AppLayout` |
| [components/ButtonIcon.vue](../../resources/js/components/ButtonIcon.vue) | 2 | 0 | `AppButton`, `RowActionButton` |
| [components/ConfirmDialog.vue](../../resources/js/components/ConfirmDialog.vue) | 13 | 0 | `ActionConfirmationHost`, `PublicContentFields` |
| [components/DateText.vue](../../resources/js/components/DateText.vue) | 13 | 3 | — |
| [components/public-content/DraftStatusBar.vue](../../resources/js/components/public-content/DraftStatusBar.vue) | 3 | 0 | — |
| [components/ExamDocumentSettings.vue](../../resources/js/components/ExamDocumentSettings.vue) | 1 | 0 | — |
| [components/FormField.vue](../../resources/js/components/FormField.vue) | 11 | 23 | — |
| [components/LegalizationProcedure.vue](../../resources/js/components/LegalizationProcedure.vue) | 0 | 1 | — |
| [components/MetricSummaryCard.vue](../../resources/js/components/MetricSummaryCard.vue) | 28 | 3 | — |
| [components/MoneyText.vue](../../resources/js/components/MoneyText.vue) | 0 | 0 | — |
| [components/MutationProcedure.vue](../../resources/js/components/MutationProcedure.vue) | 0 | 1 | — |
| [components/OperationsScanner.vue](../../resources/js/components/OperationsScanner.vue) | 0 | 2 | — |
| [components/ProposalBudgetEditor.vue](../../resources/js/components/ProposalBudgetEditor.vue) | 2 | 0 | — |
| [components/PublicContentFields.vue](../../resources/js/components/PublicContentFields.vue) | 0 | 0 | `PublicContentFields` |
| [components/PublicHead.vue](../../resources/js/components/PublicHead.vue) | 0 | 34 | `PublicSectionLayout` |
| [components/PublicHeader.vue](../../resources/js/components/PublicHeader.vue) | 0 | 34 | `PublicSectionLayout` |
| [components/PublicOrganizationTreeNode.vue](../../resources/js/components/PublicOrganizationTreeNode.vue) | 0 | 1 | `PublicOrganizationTreeNode` |
| [components/PublicPageHeader.vue](../../resources/js/components/PublicPageHeader.vue) | 0 | 13 | — |
| [components/PublicSectionLayout.vue](../../resources/js/components/PublicSectionLayout.vue) | 0 | 3 | — |
| [components/QrScanPanel.vue](../../resources/js/components/QrScanPanel.vue) | 0 | 2 | `OperationsScanner` |
| [components/RowActionButton.vue](../../resources/js/components/RowActionButton.vue) | 30 | 2 | — |
| [components/public-content/SectionEditorDialog.vue](../../resources/js/components/public-content/SectionEditorDialog.vue) | 1 | 0 | — |
| [components/public-content/SectionItemDialog.vue](../../resources/js/components/public-content/SectionItemDialog.vue) | 1 | 0 | — |
| [components/SidebarNavigation.vue](../../resources/js/components/SidebarNavigation.vue) | 0 | 0 | `AppLayout` |
| [components/StateFeedback.vue](../../resources/js/components/StateFeedback.vue) | 30 | 13 | — |
| [components/StatusBadge.vue](../../resources/js/components/StatusBadge.vue) | 38 | 20 | — |
| [components/TablePagination.vue](../../resources/js/components/TablePagination.vue) | 16 | 0 | — |
| [components/TopNavbar.vue](../../resources/js/components/TopNavbar.vue) | 0 | 0 | `AppLayout` |

Dua layout bersama adalah [layouts/AppLayout.vue](../../resources/js/layouts/AppLayout.vue) dan [layouts/OperationsLayout.vue](../../resources/js/layouts/OperationsLayout.vue). Shell Inertia berada di [app.blade.php](../../resources/views/app.blade.php).

## Template Blade

Daftar ini mencakup halaman, layout, fragmen, cetak dan ekspor. Berkas cetak dan ekspor perlu dipisahkan dari refactor layar. Beranda madrasah menggunakan Blade, sedangkan varian lainnya menggunakan Vue.

- [academic/alumni-ekta.blade.php](../../resources/views/academic/alumni-ekta.blade.php)
- [academic/graduation-skl.blade.php](../../resources/views/academic/graduation-skl.blade.php)
- [academic/journal-pdf.blade.php](../../resources/views/academic/journal-pdf.blade.php)
- [academic/mutation-letter.blade.php](../../resources/views/academic/mutation-letter.blade.php)
- [academic/schedules-export.blade.php](../../resources/views/academic/schedules-export.blade.php)
- [academic/student-ledger.blade.php](../../resources/views/academic/student-ledger.blade.php)
- [academic/students-export.blade.php](../../resources/views/academic/students-export.blade.php)
- [academic/teacher-attendance-recap.blade.php](../../resources/views/academic/teacher-attendance-recap.blade.php)
- [administration/external-letter-receipt.blade.php](../../resources/views/administration/external-letter-receipt.blade.php)
- [administration/legalization-proof.blade.php](../../resources/views/administration/legalization-proof.blade.php)
- [administration/power-of-attorney.blade.php](../../resources/views/administration/power-of-attorney.blade.php)
- [administration/ptsp-receipt.blade.php](../../resources/views/administration/ptsp-receipt.blade.php)
- [administration/ptsp-result.blade.php](../../resources/views/administration/ptsp-result.blade.php)
- [administration/sptjm.blade.php](../../resources/views/administration/sptjm.blade.php)
- [admissions/registration-proof.blade.php](../../resources/views/admissions/registration-proof.blade.php)
- [app.blade.php](../../resources/views/app.blade.php)
- [correspondence/letter.blade.php](../../resources/views/correspondence/letter.blade.php)
- [correspondence/partials/body.blade.php](../../resources/views/correspondence/partials/body.blade.php)
- [correspondence/partials/letterhead.blade.php](../../resources/views/correspondence/partials/letterhead.blade.php)
- [correspondence/partials/metadata.blade.php](../../resources/views/correspondence/partials/metadata.blade.php)
- [correspondence/partials/signature.blade.php](../../resources/views/correspondence/partials/signature.blade.php)
- [correspondence/templates/assignment.blade.php](../../resources/views/correspondence/templates/assignment.blade.php)
- [correspondence/templates/invitation.blade.php](../../resources/views/correspondence/templates/invitation.blade.php)
- [correspondence/templates/official_school.blade.php](../../resources/views/correspondence/templates/official_school.blade.php)
- [correspondence/templates/statement.blade.php](../../resources/views/correspondence/templates/statement.blade.php)
- [correspondence/verify.blade.php](../../resources/views/correspondence/verify.blade.php)
- [errors/403.blade.php](../../resources/views/errors/403.blade.php)
- [errors/404.blade.php](../../resources/views/errors/404.blade.php)
- [errors/500.blade.php](../../resources/views/errors/500.blade.php)
- [errors/503.blade.php](../../resources/views/errors/503.blade.php)
- [errors/page.blade.php](../../resources/views/errors/page.blade.php)
- [homeroom/permit-proof.blade.php](../../resources/views/homeroom/permit-proof.blade.php)
- [library/clearance-letter.blade.php](../../resources/views/library/clearance-letter.blade.php)
- [public/layouts/madrasah.blade.php](../../resources/views/public/layouts/madrasah.blade.php)
- [public/madrasah/achievements.blade.php](../../resources/views/public/madrasah/achievements.blade.php)
- [public/madrasah/assets.blade.php](../../resources/views/public/madrasah/assets.blade.php)
- [public/madrasah/footer.blade.php](../../resources/views/public/madrasah/footer.blade.php)
- [public/madrasah/gallery.blade.php](../../resources/views/public/madrasah/gallery.blade.php)
- [public/madrasah/home.blade.php](../../resources/views/public/madrasah/home.blade.php)
- [public/madrasah/library-book-card.blade.php](../../resources/views/public/madrasah/library-book-card.blade.php)
- [public/madrasah/navigation.blade.php](../../resources/views/public/madrasah/navigation.blade.php)
- [public/madrasah/news.blade.php](../../resources/views/public/madrasah/news.blade.php)
- [public/madrasah/perpustakaan.blade.php](../../resources/views/public/madrasah/perpustakaan.blade.php)
- [public/madrasah/profile.blade.php](../../resources/views/public/madrasah/profile.blade.php)
- [public/madrasah/teachers.blade.php](../../resources/views/public/madrasah/teachers.blade.php)
- [public/madrasah/videos.blade.php](../../resources/views/public/madrasah/videos.blade.php)
- [reports/class-ledger.blade.php](../../resources/views/reports/class-ledger.blade.php)
- [reports/question-analysis.blade.php](../../resources/views/reports/question-analysis.blade.php)
- [reports/report-card.blade.php](../../resources/views/reports/report-card.blade.php)
- [reports/student-roster.blade.php](../../resources/views/reports/student-roster.blade.php)
- [welcome.blade.php](../../resources/views/welcome.blade.php)

## CSS aplikasi

- [app.css](../../resources/css/app.css)
- [buttons.css](../../resources/css/buttons.css)
- [dashboard-workspace.css](../../resources/css/dashboard-workspace.css)
- [fonts.css](../../resources/css/fonts.css)
- [learning.css](../../resources/css/learning.css)
- [modern-ui.css](../../resources/css/modern-ui.css)
- [public-portfolio.css](../../resources/css/public-portfolio.css)
- [settings.css](../../resources/css/settings.css)
- [shell.css](../../resources/css/shell.css)
- [teacher.css](../../resources/css/teacher.css)
- [theme.css](../../resources/css/theme.css)
- [typography.css](../../resources/css/typography.css)
