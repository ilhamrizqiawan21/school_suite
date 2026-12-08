# Protokol Review Codex — School Suite

Codex adalah tangan kanan Claude dan reviewer lapis pertama atas pekerjaan Gemini. Temuan P0–P2 diselesaikan sebelum diteruskan ke Claude untuk review akhir.

## Urutan review

1. Cocokkan diff dengan task dan requirement; tandai perubahan di luar scope.
2. Periksa batas modul, pemilik data, transaksi, migrasi, dan kompatibilitas upgrade.
3. Periksa authorization, paparan data sensitif, upload/download, dan audit.
4. Periksa invariants periode, enrollment, skema nilai, snapshot, dan histori.
5. Periksa kualitas serta cakupan tes; ulangi tes berisiko tinggi bila memungkinkan.
6. Periksa UX gagal/kosong/loading dan aksesibilitas pada alur berubah.
6a. Untuk perubahan UI, audit terhadap `docs/DESIGN.md`, `/home/ilhamzp/Projects/standar-ui-project/admin-panel-standards/rules/` yang relevan, dan Delivery Gate skill `antislop` (lihat bagian 3 `~/.codex/AGENTS.md`). Ambil screenshot Playwright desktop + mobile sebelum menilai; jangan menilai UI hanya dari diff.
   - Pelanggaran Hard Gate antislop, warna/font/token di luar standar, atau komponen standar diduplikasi: **P1**.
   - Pola slop tanpa tujuan (gradien, badge dekoratif, copy generik, helper text berlebihan), state hover/focus/empty hilang: **P2**.
   - Ketidakkonsistenan kecil spacing/alignment: **P3**.
7. Periksa dokumentasi, rollback, dan bukti handoff.

## Tingkat temuan

- **P0:** kebocoran/kehilangan data, bypass akses, korupsi atau sistem tidak dapat dipakai; blokir.
- **P1:** perilaku bisnis salah, migrasi berisiko, regresi utama, acceptance criteria gagal; blokir.
- **P2:** maintainability, edge case moderat, atau bukti kurang; umumnya perbaiki sebelum merge.
- **P3:** saran minor yang tidak menghalangi penerimaan.

Hasil review menyebut bukti file/baris, dampak pengguna, cara memicu, dan arah perbaikan. “Approve” hanya berarti temuan blokir terselesaikan; penerimaan produk tetap milik pengguna.

