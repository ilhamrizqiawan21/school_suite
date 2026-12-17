# Peran dan navigasi

[Kembali ke audit](README.md) · 16 Desember 2026

Sumber peran berasal dari [RoleEnum](../../app/Modules/Core/Domain/RoleEnum.php). Setiap baris memakai satu akun sekolah aktif di SQLite terisolasi. Akun tambahan hanya mendapat peran sistem tanpa penugasan khusus atau relasi keluarga.

Daftar berikut merupakan hasil [visibleKeys](../../app/Shared/Navigation/SidebarNavigationService.php) pada konfigurasi uji. Kunci dapat dikelompokkan dalam satu menu. Ini bukan daftar seluruh izin dan tidak menggantikan pengujian policy. Jumlah bisa berubah berdasarkan penugasan, data, dan konfigurasi.

| Peran | Nama | Akun | Pintasan Dashboard.vue | Kunci navigasi |
|---|---|---|---|---:|
| `admin` | Administrator | Seeder | Khusus | 64 |
| `operator` | Operator Tata Usaha | Seeder | Khusus | 59 |
| `principal` | Kepala Sekolah | Seeder | Khusus | 41 |
| `teacher` | Guru Mata Pelajaran | Seeder | Khusus | 25 |
| `homeroom` | Wali Kelas | Seeder | Khusus | 29 |
| `counselor` | Guru Bimbingan Konseling | Seeder | Umum | 4 |
| `librarian` | Pustakawan | Tambahan | Umum | 3 |
| `student` | Peserta Didik / Siswa | Seeder | Khusus | 11 |
| `parent` | Wali Murid / Orang Tua | Tambahan | Umum | 1 |
| `alumni` | Alumni | Tambahan | Umum | 1 |
| `committee` | Panitia Kegiatan / PPDB | Tambahan | Umum | 3 |
| `ptsp` | Petugas TU / PTSP | Tambahan | Umum | 10 |
| `receptionist` | Penyambut Tamu / Resepsionis | Tambahan | Umum | 2 |
| `picket` | Petugas Piket | Tambahan | Umum | 4 |
| `security_guard` | Satpam / Pos Jaga | Tambahan | Umum | 2 |
| `task_force` | Satgas Pengaduan | Tambahan | Umum | 2 |
| `signatory` | Pejabat Penandatangan | Tambahan | Umum | 5 |

Khusus menunjukkan percabangan daftar aksi di [Dashboard.vue](../../resources/js/Pages/Dashboard.vue#L209). Tampilan aktual juga dipengaruhi kondisi template dan metrik operasional.

## Administrator — `admin`

`academic-settings`, `admissions`, `admissions-announcement`, `admissions-applicants`, `admissions-committee`, `admissions-documents`, `admissions-periods`, `admissions-re-registration`, `admissions-reports`, `admissions-selection`, `admissions-settings`, `admissions-tracks`, `alumni-moderation`, `assessment-analytics`, `attendance-kiosk`, `bk-cases`, `classes`, `communication`, `correspondence`, `correspondence-archive`, `correspondence-dashboard`, `correspondence-incoming`, `correspondence-outgoing`, `downloads`, `facilities`, `gallery`, `guestbook`, `homeroom-permits`, `independent-proposals`, `integration-settings`, `integrity-zone`, `learning-progress`, `legalization`, `library-manage`, `news`, `organization`, `picket-passes`, `profile`, `proposal-review`, `ptsp`, `public-history`, `public-pages`, `public-service-catalog`, `public-videos`, `reporting`, `reports`, `schedules`, `schemes`, `school`, `security`, `security-gate`, `staff-tasks`, `student-cards`, `student-graduation`, `student-ledger`, `student-lifecycle`, `student-mutations`, `students`, `task-force-complaints`, `teacher-attendance`, `teacher-leave`, `teacher-proposals`, `teachers`, `users`

## Operator Tata Usaha — `operator`

`academic-settings`, `admissions`, `admissions-announcement`, `admissions-applicants`, `admissions-committee`, `admissions-documents`, `admissions-periods`, `admissions-re-registration`, `admissions-reports`, `admissions-selection`, `admissions-settings`, `admissions-tracks`, `alumni-moderation`, `assessment-analytics`, `attendance-kiosk`, `classes`, `communication`, `correspondence`, `correspondence-archive`, `correspondence-dashboard`, `correspondence-incoming`, `correspondence-outgoing`, `downloads`, `facilities`, `gallery`, `guestbook`, `homeroom-permits`, `independent-proposals`, `integration-settings`, `integrity-zone`, `learning-progress`, `legalization`, `news`, `organization`, `picket-passes`, `profile`, `proposal-review`, `ptsp`, `public-history`, `public-pages`, `public-service-catalog`, `public-videos`, `reporting`, `reports`, `schedules`, `schemes`, `school`, `security-gate`, `staff-tasks`, `student-cards`, `student-graduation`, `student-ledger`, `student-lifecycle`, `student-mutations`, `students`, `teacher-attendance`, `teacher-leave`, `teachers`, `users`

## Kepala Sekolah — `principal`

`academic-settings`, `admissions`, `admissions-announcement`, `admissions-applicants`, `admissions-committee`, `admissions-documents`, `admissions-periods`, `admissions-re-registration`, `admissions-reports`, `admissions-selection`, `admissions-settings`, `admissions-tracks`, `assessment-analytics`, `attendance-report`, `classes`, `communication`, `communication-chat`, `correspondence`, `correspondence-archive`, `correspondence-dashboard`, `correspondence-incoming`, `correspondence-outgoing`, `learning-progress`, `legalization`, `profile`, `proposal-review`, `ptsp`, `reporting`, `reports`, `schedules`, `schemes`, `school`, `security`, `staff-tasks`, `student-graduation`, `student-lifecycle`, `student-mutations`, `students`, `teacher-performance`, `teachers`, `users`

## Guru Mata Pelajaran — `teacher`

`assessment-analytics`, `attendance`, `attitudes`, `classes`, `communication`, `communication-chat`, `exams`, `independent-proposals`, `journals`, `learning-assignments`, `learning-materials`, `learning-progress`, `online-classes`, `profile`, `question-bank`, `question-packs`, `question-shares`, `reports`, `schedules`, `scores`, `staff-tasks`, `students`, `teacher-attendance`, `teacher-leave`, `teacher-proposals`

## Wali Kelas — `homeroom`

`assessment-analytics`, `attendance`, `attitudes`, `classes`, `communication`, `communication-chat`, `exams`, `homeroom`, `homeroom-discipline`, `homeroom-observations`, `homeroom-permits`, `independent-proposals`, `journals`, `learning-assignments`, `learning-materials`, `learning-progress`, `online-classes`, `profile`, `question-bank`, `question-packs`, `question-shares`, `reports`, `schedules`, `scores`, `staff-tasks`, `students`, `teacher-attendance`, `teacher-leave`, `teacher-proposals`

## Guru Bimbingan Konseling — `counselor`

`bk-cases`, `profile`, `staff-tasks`, `task-force-complaints`

## Pustakawan — `librarian`

`library-manage`, `profile`, `staff-tasks`

## Peserta Didik / Siswa — `student`

`communication`, `communication-chat`, `exams`, `independent-proposals`, `learning-assignments`, `learning-materials`, `learning-progress`, `online-classes`, `profile`, `reports`, `schedules`

## Wali Murid / Orang Tua — `parent`

`profile`

## Alumni — `alumni`

`profile`

## Panitia Kegiatan / PPDB — `committee`

`independent-proposals`, `profile`, `proposal-review`

## Petugas TU / PTSP — `ptsp`

`correspondence`, `correspondence-archive`, `correspondence-dashboard`, `correspondence-incoming`, `correspondence-outgoing`, `guestbook`, `legalization`, `profile`, `ptsp`, `student-mutations`

## Penyambut Tamu / Resepsionis — `receptionist`

`guestbook`, `profile`

## Petugas Piket — `picket`

`attendance-kiosk`, `homeroom-permits`, `picket-passes`, `profile`

## Satpam / Pos Jaga — `security_guard`

`profile`, `security-gate`

## Satgas Pengaduan — `task_force`

`profile`, `task-force-complaints`

## Pejabat Penandatangan — `signatory`

`legalization`, `profile`, `ptsp`, `student-graduation`, `student-mutations`

