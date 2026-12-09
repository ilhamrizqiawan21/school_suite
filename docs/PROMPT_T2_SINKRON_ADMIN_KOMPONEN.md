# Prompt Paket T2 — Penyelarasan Admin dengan Situs Publik (Dashboard, Tabel/CRUD, Komponen)

Tanggal: 9 Desember 2026 · Pengarah/Reviewer akhir: Claude · Pelaksana: **Codex** (Bagian 1 dan Bagian 2; diputuskan User 9 Des 2026) · Review: Claude langsung per bagian
Status: SIAP_DIKERJAKAN · Bagian 1 DISETUJUI Claude (9 Des 2026); Bagian 2 siap. Catatan review: docs/HANDOFF.md "Review Claude — T2 Bagian 1".

## Latar (audit kode Claude, 9 Des 2026, setelah commit `8bf9176`)

Setelah T1, `Pages/Public` sudah 0 hex. Yang sekarang tertinggal adalah **admin dan komponen bersama**, sehingga pengalaman admin ↔ publik masih tidak seimbang.

| # | Temuan | Lokasi |
|---|--------|--------|
| 1 | Header dashboard admin bergradien dan dicampur teal tetap (`#0c2734`, `#113d42`), bayangan besar. Melanggar K-T3 dan K1. | `Pages/Dashboard.vue:809-820` |
| 2 | Kartu "Kehadiran sekolah" kepala sekolah memakai ungu `#3d3158` dan emas `#f4ca74` tetap | `Dashboard.vue:732-739` |
| 3 | Komponen prosedur yang tampil di publik (`/layanan/mutasi`, `/layanan/legalisir`) masih penuh hex, termasuk ilustrasi hijau `#0D5C3A`. Tidak tertangkap audit T1 karena audit hanya mencakup `Pages/Public` | `components/MutationProcedure.vue` (161), `LegalizationProcedure.vue` (73) |
| 4 | Utilitas warna palet Tailwind (`bg-slate-*`, `text-emerald-*`, dll.) tidak ikut tema maupun mode gelap: admin 536, publik 246, komponen 20 | top: `Assessment/Schemes`, `Attendance/Index`, `Homeroom/Discipline`, `Homeroom/Dashboard`, `Core/Users`, `Academic/Teachers`, `Public/Alumni/Home` |
| 5 | `MetricSummaryCard` aksen hex tetap; `.metric-primary` bergradien biru tetap | `MetricSummaryCard.vue:39,79-84`, `shell.css:326` |
| 6 | Netral admin kehijauan (`--surface-subtle #f4f7f6`, `--surface-strong #eaf0ee`), padahal netral publik diturunkan dari warna dasar | `shell.css:29-30` |
| 7 | Token yang dirujuk dokumen **tidak didefinisikan**: `--success`, `--warning`, `--destructive`, `--tint-*`, `--chart-*` | seluruh `resources/css` |
| 8 | `--edit: #68bf84` membuat aksi Ubah hijau (hijau hanya untuk status) | `shell.css` |
| 9 | 16 halaman bertabel tanpa `.app-table` (pakai `data-table` atau Tailwind `divide-slate-*`) | daftar di Tahap D |
| 10 | `TablePagination` hanya dipakai 2 halaman; ±14 halaman memakai pager sendiri (`.pager`, `decision-pagination-bar`, …) | daftar di Tahap D |
| 11 | `RowActionButton` hanya 9 halaman dari 54 halaman bertabel; `<button>` mentah 236 di admin | — |
| 12 | Badge lokal: `status-pill` (22), `status-badge` (11), `score-pill`, `alumni-status-pill`, `schedule-status-pill`, `decision-stat-pill` | — |
| 13 | `DateText`/`MoneyText` (U6) dipakai di 0 halaman | `components/DateText.vue`, `MoneyText.vue` |
| 14 | Glif panah `↗`/`→` 33 di admin (15 di dashboard) | — |
| 15 | Login mendefinisikan ulang `--ink`/`--surface`/`--line` dengan hex slate | `Auth/Login.vue:733-740` |
| 16 | Tombol header publik memakai kelas sendiri `.header-action` (44 px/700), bukan varian `AppButton` | `public-portfolio.css:80-95` |

## Keputusan Claude (mengikat)

- **K-T2-1. Token semantik dan kategori resmi.** Tambahkan di `shell.css` (terang + gelap) sebagai **alias** token yang sudah ada, bukan palet baru:
  `--success: var(--green)`, `--success-soft: var(--green-soft)`, `--warning: var(--gold)`, `--warning-soft: var(--gold-soft)`, `--destructive: var(--red)`, `--destructive-soft: var(--red-soft)`, `--info: var(--blue)`, `--info-soft: var(--blue-soft)`;
  `--chart-1..6` = blue, green, gold, violet, pink, ink-faint; `--tint-1..6` = pasangan `-soft`-nya.
  Token lama (`--green`, `--gold`, …) tetap ada agar tidak ada yang rusak. Kode baru wajib memakai nama semantik/kategori.
- **K-T2-2. Netral tanpa hue.** `--surface-subtle` dan `--surface-strong` menjadi abu netral (tanpa hijau), sama dengan keluarga `--line`/`--ink` (slate). `--canvas` admin boleh diberi tint primer tipis (≤2,5%) agar senada dengan `--public-paper`, kontras tetap dicek.
- **K-T2-3. Aksi netral.** `--edit` = netral (`--ink-soft` di atas `--surface-strong`). Warna hanya: hapus = destructive, arsip = warning.
- **K-T2-4. Satu area bergradien per layar = topbar.** Header dashboard admin, `.metric-primary`, dan kartu kepala sekolah menjadi solid bertoken (`--primary`/`--topbar-ribbon-bg`/`--surface`) tanpa bayangan besar. Hanya **satu** kartu utama boleh berlatar primer per dashboard.
- **K-T2-5. Komponen bersama wajib** untuk tabel/CRUD: `.app-table`, `TablePagination`, `RowActionButton`, `StatusBadge`, `StateFeedback`, `DateText`, `MoneyText`, `ConfirmDialog`. `TablePagination` boleh **diperluas** (bukan diduplikasi) agar menerima bentuk `{current,last,total,previous,next}` dan mode klien (`v-model:page`). Satu peta status→nada di `StatusBadge`.
- **K-T2-6. Palet Tailwind dilarang** di `Pages/**` dan `components/**` untuk warna (`text|bg|border|divide|ring|from|via|to-<palet>-<n>`). Gantinya kelas bertoken atau `[color:var(--...)]`. Utilitas tata letak Tailwind tetap boleh.
- **K-T2-7. Ilustrasi SVG** di komponen memakai `currentColor`/`var(--primary|--accent|--line|--surface)`, bukan hex.
- **K-T2-8. Varian tombol besar.** `AppButton` mendapat `size="lg"` (44 px, untuk target sentuh publik). `.header-action`/`.login-link` publik dipetakan ke varian itu; berat 600, bukan 700.
- **K-T2-9. Paritas MAN 4 Banjar tetap.** Tata letak `/login` dan portal madrasah tidak diubah; hanya nilai warnanya yang ditokenkan (Login: hapus redefinisi `--ink/--surface/--line` dengan hex, turunkan dari `--mix-deep`/token gelap).
- **K-T2-10. Audit otomatis.** Audit tidak lagi hanya grep hex di `Pages/Public`. Ada satu skrip yang mencakup admin + publik + komponen, juga palet Tailwind. Angka baseline dicatat dan tidak boleh naik.

## Koridor

- Acuan: `docs/DESIGN.md`, `docs/UI_STANDARDISASI_ADMIN.md`, `docs/PROMPT_GEMINI_SINKRON_TEMA_PUBLIK_ADMIN.md`, aturan standar UI 01, 03, 04, 05, 07, 08, 11 (`standar-ui-project`; bila path tidak terjangkau dari Windows, catat dan pakai dokumen repo). Skill `antislop` + `antislop-ui`.
- Hex hanya boleh di: `shell.css` (token dasar), `theme.css` (fallback galat), `School.php`/`adminBranding.ts`/`publicTheme.ts` (fallback), blok `--brand-*`, dan **fallback di dalam `var(--x, #hex)`** pada komponen bersama (dihitung terpisah, boleh tetap).
- Tidak mengubah skema DB, rute, controller, atau arsitektur modul. Tidak mengubah isi konten/teks kecuali glif panah dan label tombol yang menyebut warna.
- Jangan melemahkan test; jangan commit; jangan membaca `.env`; kata sandi tidak ditulis di berkas/log/laporan.
- Maksimal 2 percobaan untuk akar masalah yang sama, lalu berhenti dan catat.

---

## Bagian 1 — Codex (fondasi; berbobot tinggi karena memengaruhi semua halaman)

```text
Peran: Codex, Tangan Kanan Claude. Kerjakan Paket T2 Bagian 1 (Tahap A dan B) dari docs/PROMPT_T2_SINKRON_ADMIN_KOMPONEN.md. Keputusan K-T2-1..10 mengikat. Jangan mengerjakan Tahap C–E (itu Gemini).

TAHAP A — Token dan audit
1. shell.css (terang + html[data-theme='dark']): tambah token K-T2-1; netralkan --surface-subtle/--surface-strong (K-T2-2); --edit netral (K-T2-3); ganti .metric-primary menjadi solid var(--primary) tanpa hex/gradien (K-T2-4).
2. Pastikan tidak ada halaman yang mengandalkan --edit hijau sebagai makna (grep var(--edit); laporkan pemakaiannya).
3. Buat scripts/ui-audit.mjs (Node, tanpa dependensi baru) yang mencetak JSON per berkas + total untuk resources/js/Pages, resources/js/components, resources/css:
   - hex mentah (di luar var(--x, #hex) dan di luar pengecualian koridor), dihitung terpisah: hex-fallback;
   - utilitas palet Tailwind (pola K-T2-6);
   - gradient di luar topbar/hero publik/skeleton/donut (laporkan lokasi);
   - text-transform: uppercase, font-weight 800/900, border-radius selain 0/6/8/12/999px/50%/var(...);
   - glif ↗ → di template;
   - !important per berkas CSS.
   Mode --baseline menulis docs/ui-audit-baseline.json; mode default membandingkan dan exit 1 bila kategori mana pun naik. Tambahkan "ui:audit" ke package.json scripts. Jalankan --baseline SEBELUM perubahan Tahap A lalu sekali lagi setelah A+B (simpan keduanya di laporan).

TAHAP B — Komponen bersama
1. MetricSummaryCard.vue: aksen kategori dari --chart-*, tile dari --tint-*; tanpa hex.
2. TablePagination.vue: dukung tiga bentuk masukan tanpa memecah pemakaian lama: (a) links Laravel (sekarang), (b) objek {current,last,total,previous,next}, (c) mode klien v-model:page + total + perPage. Label "Sebelumnya/Berikutnya", ringkasan "Halaman X dari Y (Z data)", aria lengkap. Tambah test komponen bila ada infrastrukturnya; bila tidak, uji lewat satu halaman di Tahap D (Gemini) dan catat.
3. StatusBadge.vue: tone memakai --success/--warning/--destructive/--info + -soft; satu peta kata→tone yang diekspor (mis. lib/statusTone.ts) untuk dipakai halaman yang kini memakai status-pill lokal.
4. AppButton.vue + buttons.css: size="lg" (K-T2-8). Petakan .public-site .header-action/.login-link ke gaya ui-button--lg (atau ganti markup di PublicHeader.vue ke AppButton size lg) tanpa mengubah tata letak paritas.
5. RowActionButton: pastikan edit/view netral, delete destructive, archive warning; ukuran 32×32 di .app-table.

Verifikasi Bagian 1: npm run build; npm run ui:audit (tunjukkan delta); php artisan test --parallel --filter='Branding|MadrasahPublicTheme|PublicNeutralization|PublicContent|SchoolProfile|ErrorPageRendering|AuthenticationTest'; tangkapan layar /dashboard (terang+gelap), /siswa, satu halaman publik bertabel, 1440×900, untuk warna dasar #3157a4 dan #047857, simpan di output/playwright/t2/bagian1/. Kembalikan theme_primary ke nilai semula.
Keluaran: laporan format standar (Status / Ringkasan / File / Verifikasi / Keputusan / Risiko) + bagian "Paket T2 Bagian 1 — Codex — <tanggal> — SIAP_REVIEW" di docs/HANDOFF.md. Jangan commit.
```

---

## Bagian 2 — Codex (sapuan halaman; Bagian 1 sudah disetujui Claude)

```text
Peran: Codex, Tangan Kanan Claude, pelaksana. Claude reviewer akhir. Kerjakan Paket T2 Bagian 2 (Tahap C, D, E, F) dari docs/PROMPT_T2_SINKRON_ADMIN_KOMPONEN.md. Keputusan K-T2-1..10 mengikat; token dan komponen dari Bagian 1 sudah tersedia dan disetujui, pakai itu, jangan membuat varian baru.
Bila konteks sesi tidak cukup untuk semua tahap, berhenti di batas tahap (setelah C, D, atau E), catat progres per tahap di HANDOFF dengan status SEBAGIAN, dan sebutkan tahap berikutnya; jangan meninggalkan halaman setengah dimigrasi.

Baca secukupnya: dokumen ini, docs/HANDOFF.md (bagian "Review Claude — T2 Bagian 1" dan "T2 Bagian 1"), docs/UI_STANDARDISASI_ADMIN.md §K1–K5, K12. Skill: antislop (mode during), antislop-ui, playwright-cli.
Aturan kerja: hanya paket ini. Semua nilai lewat token. Maksimal 2 percobaan per akar masalah. Jangan commit. Jangan membaca .env. Kata sandi tidak ditulis di berkas/log/laporan. Jalankan `npm run ui:audit` di awal dan setelah tiap tahap; tidak ada kategori yang boleh naik.

TAHAP C — Dashboard (Pages/Dashboard.vue)
1. .is-admin-dashboard .dashboard-intro (Dashboard.vue:809-820): blok gradien ini kode mati (ditimpa dashboard-workspace.css; layar admin sudah tanpa gradien). HAPUS bloknya, jangan ditata ulang. Pastikan tampilan header admin tidak berubah.
2. .principal-lead: hapus #3d3158/#f4ca74/#e9e0f4/#e3dceb/#302347/#ffda91. Pakai --primary atau --surface + angka --ink; tautan memakai AppButton. Maksimal satu kartu berlatar primer di layar.
3. .footer-mark dan sisa hex lain di Dashboard.vue → token.
4. Semua ↗/→ di Dashboard diganti ikon chevron-right/arrow-up-right 16 px yang sudah dipakai proyek (lihat ikon di AppButton/ButtonIcon), aria-hidden.
5. Uji per peran: admin, kepala sekolah, guru, siswa (terang + gelap).

TAHAP D — Tabel & CRUD
1. Migrasi ke .app-table (header tint primer, baris 40 px, kosong "—", rata sesuai UI_STANDARDISASI K4):
   Academic/Alumni/Index, Academic/Attendance/Cards, Academic/Graduation/Index, Academic/Mutations/Index, Administration/Guestbook/Index, Administration/Legalization/Index, Administration/Ptsp/Index, Core/Downloads/Index, Core/Integrity/Index, Core/PublicContent/PageEditor, Homeroom/Bk/Index, Homeroom/Complaints/Index, Homeroom/Permits/Index, Homeroom/Picket/Index, Homeroom/SecurityPost/Index, Library/Manage/Index.
2. Pager lokal → TablePagination (bentuk a/b/c dari Bagian 1): Academic/Journals, Students/Ledger, TeacherOperations/Leave, Administration/Correspondence, Guestbook, Ptsp, StaffTasks, Admissions (3× decision-pagination-bar), QuestionBank (Index + ImportPreview), QuestionPacks, QuestionShares, Core/Security, Learning/Progress. Hapus CSS pager lokal yang tidak terpakai.
3. Aksi baris di semua halaman yang disentuh: RowActionButton (tooltip + aria-label), hapus lewat ConfirmDialog.
4. Badge lokal (status-pill, status-badge, score-pill, alumni-status-pill, schedule-status-pill) → StatusBadge + peta tone dari Bagian 1. decision-stat-pill di SPMB boleh tetap sebagai chip filter (bukan status), catat.
5. Tanggal dan uang di sel tabel/kartu halaman yang disentuh → DateText/MoneyText.

TAHAP E — Sapuan warna sisa
1. components/MutationProcedure.vue dan LegalizationProcedure.vue (tampil di /layanan/mutasi dan /layanan/legalisir): 0 hex; ilustrasi SVG memakai currentColor/token (K-T2-7).
2. Palet Tailwind → token, urut terbanyak: Assessment/Schemes, Academic/Attendance/Index, Homeroom/Discipline, Homeroom/Dashboard, Core/Users, Academic/Teachers, Students/Ledger (Index+Show), Homeroom/SecurityPost, ProposalBudgetEditor; lalu publik: Public/Alumni/Home, Services/ComplaintTransparency, Library/Index, Alumni/Directory, Alumni/Portal, Services/PowerOfAttorney, Services/Graduation, Services/Mutation, Students/Index, Services/Complaint. Status memakai --success/--warning/--destructive.
3. Hex admin sisa, urut terbanyak: Academic/Attendance/Kiosk, Administration/Facilities/Index, Learning/Progress, Learning/Index, Core/School/Edit (kecuali swatch pemilih warna yang memang menampilkan nilai warna), OperationsScanner, Core/PublicContent/PageEditor, Admissions/Index, FormField (biarkan fallback var(--x,#hex)).
4. Auth/Login.vue: hapus redefinisi --ink/--surface/--line/--ink-soft dengan hex slate; turunkan dari token gelap shell.css atau --mix-deep. Tata letak paritas MAN 4 Banjar TIDAK diubah (K-T2-9).
5. Glif ↗/→ sisa di admin (33) → ikon.

TAHAP F — Verifikasi (wajib sebelum laporan)
1. npm run ui:audit: tampilkan baseline vs akhir per kategori. Target: hex mentah di Pages+components (di luar pengecualian) = 0; palet Tailwind = 0; ↗/→ = 0; gradien hanya topbar/hero publik/skeleton/donut.
2. Playwright (perluas tests/playwright/ui-standar/t1.mjs menjadi t2.mjs): tiga warna dasar #3157a4, #047857, #7255ae; 1440×900 dan 390×844; terang dan gelap untuk admin. Halaman: /dashboard (admin, kepala sekolah, guru, siswa), /akademik/siswa, PTSP admin, Perpustakaan admin, SPMB, /, /layanan/mutasi, /layanan/legalisir, satu tabel publik, /login. Simpan di output/playwright/t2/<warna>/. 0 galat konsol. Kembalikan theme_primary ke nilai semula.
3. Kontras ≥4,5:1 (teks besar ≥3:1) untuk header dashboard, teks tabel, StatusBadge semua tone, tombol lg, untuk ketiga warna, terang dan gelap.
4. Keyboard: Tab melalui satu tabel (aksi baris, pagination) dan satu ConfirmDialog; fokus terlihat; Esc menutup dan fokus kembali.
5. npm run test:ui; npm run typecheck (jumlah galat tidak boleh naik dari 5; perbaiki galat di berkas yang kamu sentuh); php artisan test --filter='Dashboard|Students|Ptsp|Library|Admissions|Guestbook|Homeroom|Branding|MadrasahPublicTheme|PublicContent|AuthenticationTest'; npm run build.

KELUARAN
- docs/HANDOFF.md: bagian "Paket T2 Bagian 2 — Codex — <tanggal> — SIAP_REVIEW" berformat Status / Ringkasan per tahap / File / Verifikasi (perintah + hasil nyata, angka audit sebelum-sesudah) / Keputusan yang menyimpang / Risiko / Design Gate antislop.
- Tanpa commit. Setelah selesai: review Claude.
```

## Kriteria penerimaan Claude

1. Mengganti Warna dasar sekolah mengubah dashboard (semua peran), tabel, badge, dan komponen prosedur publik tanpa sisa teal/ungu/hijau/biru tetap.
2. `npm run ui:audit` lulus terhadap baseline; target Tahap F butir 1 tercapai atau sisanya dicatat beserta alasan.
3. 16 tabel memakai `.app-table`; pagination admin hanya lewat `TablePagination`; badge status hanya lewat `StatusBadge`.
4. Satu area bergradien per layar (topbar); dashboard tanpa bayangan besar.
5. Kontras AA lolos untuk tiga warna, terang dan gelap; tata letak paritas MAN 4 Banjar tidak berubah.
6. Test terdampak dan build lulus; tangkapan layar lengkap di `output/playwright/t2/`.
