# Mockup · Panel Admin "Situs Publik" (ADR-0012, fase R2)

- Berkas FigCraft yang bisa diedit: [school-suite-konten-publik.figcraft](school-suite-konten-publik.figcraft)
- Pratinjau klik-tayang: [index.html](index.html) (buka langsung di browser, memuat `png/`)
- Keputusan & rencana: [ADR-0012](../../adr/0012-konten-publik-terstruktur-dan-renderer-tunggal.md) · [Blueprint](../../BLUEPRINT_REFACTOR_KONTEN_PUBLIK.md)

Status: **revisi 4 (2 Des 2026), menunggu tinjauan User.** KP-00b (topbar) wajib disetujui sebelum paket P5; artboard lain mengikuti Blueprint "Revisi 2" untuk P3.

## Perubahan revisi 4 (menu & keputusan User)

- **Menu 10 grup** (ditambah Kesiswaan) dengan aturan overflow "Lainnya"; semua artboard memakai topbar ini. Rincian: [MENU_TARGET_SITUS_PUBLIK.md](../../MENU_TARGET_SITUS_PUBLIK.md).
- **KP-00** dropdown Situs Publik 9 item (Berita & Prestasi, Galeri Foto, Video, Struktur Organisasi, Riwayat & Jadwal Terbit); tanpa menu "Prestasi" terpisah.
- **KP-00b (baru):** topbar 1280 px dengan overflow, dropdown Akademik bersub-judul, dropdown "Lainnya", sidebar ponsel.
- **KP-01:** "Disembunyikan" → "Section tersembunyi".
- **KP-12/KP-13/13b:** Video dan Katalog **langsung tayang** — bar draft dihapus (KP-12 memakai info "langsung tampil"), tombol "Simpan".
- **KP-09/10:** halaman bernama "Riwayat & Jadwal Terbit"; pemulihan = ke draft.
- **KP-14:** dipindah ke Pengaturan › Profil Sekolah (tanpa tab SEO, tanpa istilah "terbit"). **KP-15:** SEO adalah tab di editor halaman.

## Perubahan revisi 3 (evaluasi terhadap `standar-ui-project`)

- **Tipografi:** Plus Jakarta Sans (aturan 01), skala tetap 12/14/16/18/24, berat 500 untuk label/tombol/badge dan 600 untuk judul.
- **Ikon:** Lucide 1.75 (vektor asli, berkas di [icons/](icons/)); Ubah = `pencil`, Hapus = `trash-2`, Lihat = `eye`. Menu top-level kini berikon.
- **Tabel:** header rata tengah, tanpa kapital, tint primary 8%; isi nama/alamat rata kiri, lainnya tengah; aksi Ubah/Lihat netral, Hapus merah.
- **Warna:** kuning hanya untuk draft/diubah (dan aksen identitas: logo, avatar, menu aktif). Sumber isi section memakai warna kategori tetap: konten manual = hijau, data otomatis = biru, identitas sekolah = ungu. Petakan ke `projects/<project>/theme.md` saat implementasi.
- **Beranda (KP-02):** badge sumber diganti tile ikon berwarna + label kategori; badge teks hanya untuk "Diubah"/"Disembunyikan"; panel ringkasan menggantikan pratinjau skematis dan legenda.
- **Bar status draft:** satu baris 44 px, lengket di bawah topbar; kartu ringkasan (aturan 11) ditambahkan di KP-01.
- **Kata terlarang:** tidak ada lagi "Contoh" di UI (nama sekolah fiktif "SMA Nusantara"; instalasi kosong memakai "Nama sekolah belum diisi").
- **Dialog & state:** KP-08 dipisah menjadi normal dan konflik (KP-08b); toast memakai ikon status, bukan pill teks; empty state memakai ikon 24 px; KP-14 memakai progres "2 dari 7" dan penanda Wajib/Disarankan/Opsional; KP-18 memakai target sentuh 44 px dan bar draft menempel di bawah; KP-20 baru: state hover/fokus/ditekan/memuat/nonaktif.

## Arah desain

Revisi 2 Des 2026: admin diselaraskan dengan portal publik tema madrasah, tidak lagi biru netral. Pita identitas hijau tua `#053c2c` dengan logo dan avatar emas `#fbc128`, aksen utama hijau `#047857`, penanda menu aktif emas, latar `#f9fafc`, dan badge/draft hangat. Warna diambil dari screenshot `output/playwright/netralisasi/terisi-beranda-1280x720.png`.

Nilai warna di mockup hanyalah preset awal. Di aplikasi, warna admin tetap berasal dari `School::adminTheme()` (lima warna semantic, font, radius), sehingga sekolah dengan tema publik lain otomatis mendapat admin yang selaras. Jangan menanam hex ini ke komponen.

Aturan `standar-ui-project` yang diterapkan: breadcrumb di setiap halaman, aksi tabel ikon (Ubah/Hapus/Lihat) dengan label aksesibel, dialog CRUD dan konfirmasi destruktif di tengah, toast 4 jenis, empty/skeleton/read-only state, alternatif keyboard untuk drag (↑/↓, Alt + ↑/↓), dan galat inline per field. Data memakai sekolah fiktif netral "SMA Nusantara", tanpa identitas MAN 4 Banjar.

## Artboard (25)

| ID | Layar | Poin keputusan |
|---|---|---|
| KP-00 | Navigasi Situs Publik | Grup top-level baru, 9 item. Berita/galeri/unduhan/ZI/organisasi tetap modul lama |
| KP-00b | Topbar 10 grup + overflow | Aturan "Lainnya", dropdown Akademik bersub-judul, sidebar ponsel |
| KP-01 | Daftar halaman publik | Status draft per halaman, filter, bar status global |
| KP-02 | Editor Beranda | 13 section: urut, tampil/sembunyi, badge sumber (manual / data otomatis / identitas) |
| KP-03 | Section Fasilitas | Judul section + tabel item dinamis (foto, tautan, tampil) |
| KP-04 | Dialog item | Unggah foto + validasi, teks alternatif, galat tautan |
| KP-05 | Section Hero | CTA sebagai item yang bisa diurutkan, cek kontras otomatis |
| KP-06 | Banner PPDB (data otomatis) | Status dari modul SPMB, teks per status (buka/tutup/belum diatur) |
| KP-07 / 07b | Pratinjau draft desktop / ponsel | Toolbar pratinjau, penanda bagian yang berubah |
| KP-08 / 08b | Dialog terbit | Daftar perubahan, terbit sekarang/jadwalkan; 08b = galat konflik revisi |
| KP-09 | Riwayat revisi | 15 revisi, dijadwalkan/aktif/arsip, pulihkan |
| KP-10 | Konfirmasi pulihkan | Menyebut bahwa draft akan ditimpa |
| KP-11 | Umpan balik & keadaan | Toast, skeleton, empty state instalasi baru, izin terbatas (terbit butuh Admin) |
| KP-12 | Katalog E-Layanan | Langsung tayang; buka/tutup layanan, pesan saat ditutup, urutan |
| KP-13 / 13b | Galeri video + dialog | Langsung tayang; tabel `public_videos`, deteksi ID YouTube |
| KP-14 | Profil Sekolah (Pengaturan) | Identitas & tema; instansi induk, lokasi jadwal sholat, kelengkapan profil |
| KP-15 | SEO per halaman | Tab di editor halaman; hitung karakter, pratinjau hasil pencarian |
| KP-16 | Konfirmasi hapus item | Hapus masuk draft, bisa dibatalkan sebelum terbit |
| KP-17 | Tambah section | Hanya jenis dari katalog. Section data otomatis hanya sekali |
| KP-18 / 19 | Editor & ubah item (ponsel) | Kartu section, bottom sheet, target sentuh 44 px, bar draft menempel di bawah |
| KP-20 | State interaksi | Hover, fokus, ditekan, memuat, nonaktif; baris section default/hover/fokus/terpilih |

Flow prototipe di FigCraft (mode Present): *Navigasi Situs Publik*, *Edit section → terbit*, *Riwayat & pulihkan*, *Editor ponsel*.

## Membangun ulang

Prasyarat: `figcraft-cli` di PATH, font **Plus Jakarta Sans** terpasang di mesin (`fc-list | grep Jakarta`), dan Pillow (opsional, untuk mengukur lebar teks).

```bash
python docs/mockup/figcraft-konten-publik/build_mockup.py   # .figcraft + index.html + boards.json
docs/mockup/figcraft-konten-publik/export_png.sh            # png/<KEY>.png via figcraft-cli
```

Generator memakai format dokumen dan foto ilustratif dari `../figcraft-2026/school-suite-calm-academic.figcraft`. Ikon Lucide (lisensi ISC, [icons/LICENSE.txt](icons/LICENSE.txt)) diubah menjadi vektor oleh `figcraft-cli convert`.

## Batas verifikasi

- Sudah diperiksa: generator berjalan (25 artboard, 125 tautan), render PNG semua artboard lewat `figcraft-cli export`, dan pemeriksaan visual KP-00b, KP-00, KP-12, KP-14 pada render PNG revisi 4 (artboard lain hanya terpengaruh topbar).
- Belum diperiksa: tampilan dan interaksi di aplikasi FigCraft GUI, serta pratinjau `index.html` di browser setelah revisi 3. Lebar teks diukur dari berkas font, sehingga posisi bisa bergeser bila font lain dipakai.
- Pratinjau situs publik (KP-07/07b) tetap skematis dan tidak menjadi acuan visual portal.
- Mode gelap belum dibuat. Implementasi wajib memakai token tema yang sama sehingga mode gelap mengikuti shell admin yang ada.
