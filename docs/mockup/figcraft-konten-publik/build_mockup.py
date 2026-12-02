"""Generator mockup FigCraft: Panel Admin "Situs Publik" (ADR-0012, fase R2).

Jalankan dari root repositori:
    python docs/mockup/figcraft-konten-publik/build_mockup.py
Menghasilkan school-suite-konten-publik.figcraft, index.html (pratinjau) dan boards.json di folder ini.

Prasyarat render: font "Plus Jakarta Sans" terpasang di mesin (standar-ui-project aturan 01) dan
`figcraft-cli` ada di PATH (dipakai juga untuk mengubah ikon Lucide di icons/ menjadi vektor).
"""
import copy
import html
import json
import subprocess
import tempfile
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).parent
SOURCE = ROOT.parent / "figcraft-2026" / "school-suite-calm-academic.figcraft"
ICONS = ROOT / "icons"
FONT = "Plus Jakarta Sans"

with ZipFile(SOURCE) as source:
    base = json.loads(source.read("document.json"))
    photo = base["nodes"]["552"]["fills"][-1]
    photo_bytes = source.read("images/" + photo["image"])
    photo_index = [e for e in base["imageIndex"] if e["hash"] == photo["image"]]

# Token diselaraskan dengan portal publik tema madrasah (hijau #047857, pita #053c2c, emas #fbc128).
# Di aplikasi nyata nilai ini datang dari tema sekolah (School::adminTheme()), bukan hardcode.
BG, SURFACE, LINE, LINE2 = "#f9fafc", "#ffffff", "#e2e8f0", "#cbd5e1"
DEEP, GOLD = "#053c2c", "#fbc128"           # identitas: pita atas, logo, avatar, penanda menu aktif
INK, MUTED, FAINT = "#141c2b", "#566074", "#7c8699"
PRIMARY, PRIMARY_SOFT, PRIMARY_INK = "#047857", "#dff5ec", "#065f46"
PRIMARY_HOVER, PRIMARY_PRESSED = "#036a4d", "#025a40"
TABLE_HEAD = "#eaf4f0"                      # tint primary 8% di atas kartu (aturan 03)
SUCCESS, SUCCESS_SOFT = "#15803d", "#dcf5e3"
WARNING, WARNING_SOFT, WARNING_LINE = "#92400e", "#fef3c7", "#f3dc9a"   # hanya untuk draft/diubah
DANGER, DANGER_SOFT = "#b42318", "#fde8e6"
# Warna kategori sumber isi section (makna tetap, bukan status): manual / data otomatis / identitas
INFO, INFO_SOFT = "#1d4ed8", "#e3edff"
VIOLET, VIOLET_SOFT = "#6d28d9", "#ede9fe"
SLATE, SLATE_SOFT = "#475569", "#eef1f6"
OVERLAY = "#0f172a"
W = 1440
SRC = {"Konten manual": (PRIMARY_INK, PRIMARY_SOFT, "square-pen"),
       "Data otomatis": (INFO, INFO_SOFT, "database"),
       "Identitas sekolah": (VIOLET, VIOLET_SOFT, "school")}


def rgba(value, alpha=1.0):
    return dict(zip("rgba", [int(value[i:i + 2], 16) / 255 for i in (1, 3, 5)] + [alpha]))


def paint(value, alpha=1.0):
    return [{"type": "solid", "color": rgba(value), "opacity": alpha, "visible": True, "blend": "normal"}]


nodes, boards, links, notes = {}, {}, [], {}
page = dict(base["nodes"]["1"], name="Situs Publik · Panel Admin", children=[], flows=[])
nodes["1"] = page


def node(kind, name, parent, x, y, w, h, **extra):
    number = len(nodes) + 1
    nodes[str(number)] = dict(id=number, type=kind, name=name, parent=parent,
                              transform=[1, 0, 0, 1, x, y], width=w, height=h, **extra)
    nodes[str(parent)].setdefault("children", []).append(number)
    return number


def box(p, x, y, w, h, color=SURFACE, rad=0, name="Panel", stroke=None, image=False, alpha=1.0, zoom=1.0):
    extra = {"strokes": paint(stroke)} if stroke else {}
    fills = paint(color, alpha) + ([dict(photo, scale=zoom)] if image else [])
    return node("frame", name, p, x, y, w, h, fills=fills,
                corners={"radii": [rad] * 4, "smoothing": 0}, clip=True, **extra)


_fonts = {}


def _measure(value, size, weight):
    """Lebar teks sebenarnya dari berkas font terpasang (PIL); None bila PIL/font tidak tersedia."""
    try:
        from PIL import ImageFont
        key = (size, weight)
        if key not in _fonts:
            path = subprocess.run(["fc-match", "-f", "%{file}", FONT], capture_output=True, text=True).stdout
            font = ImageFont.truetype(path, size * 4)
            font.set_variation_by_axes([weight])
            _fonts[key] = font
        return _fonts[key].getlength(value) / 4
    except Exception:
        return None


def est(value, size=14, bold=False):
    """Lebar teks Plus Jakarta Sans, dipakai untuk menaruh elemen di samping teks."""
    width = _measure(value, size, (600 if size >= 18 else 500) if bold else 400)
    return width if width is not None else len(value) * size * (0.565 if bold else 0.53)


def t(p, x, y, w, value, size=14, color=INK, bold=False, lines=1, weight=None, align=None):
    """Teks. Ukuran mengikuti skala standar 12/14/16/18/20/24; tebal 500 untuk ≤16, 600 untuk judul."""
    style_name = weight or (("Semi Bold" if size >= 18 else "Medium") if bold else "Regular")
    style = dict(font_family=FONT, font_style=style_name, font_size=size,
                 line_height={"unit": "percent", "value": 140}, letter_spacing={"unit": "percent", "value": 0},
                 decoration="none", case="original", fills=None, link=None)
    extra = {"align_h": align} if align else {}
    return node("text", value[:60], p, x, y, w, int(size * 1.4 * lines) + 2, characters=value, style=style,
                fills=paint(color), auto_resize="height", blend="normal", **extra)


def tc(p, x, y, w, value, size=14, color=INK, bold=False, lines=1, weight=None):
    return t(p, x, y, w, value, size, color, bold, lines, weight, align="center")


# ------------------------------------------------------------------ ikon Lucide (icons/*.svg → vektor)
_icon_cache = {}


def icon_doc(name, size, color):
    key = (name, size, color)
    if key not in _icon_cache:
        svg = (ICONS / f"{name}.svg").read_text()
        svg = (svg.replace('width="24"', f'width="{size}"', 1).replace('height="24"', f'height="{size}"', 1)
               .replace('stroke="currentColor"', f'stroke="{color}"').replace('stroke-width="2"', 'stroke-width="1.75"'))
        with tempfile.TemporaryDirectory() as tmp:
            (Path(tmp) / "i.svg").write_text(svg)
            subprocess.run(["figcraft-cli", "convert", str(Path(tmp) / "i.svg"), str(Path(tmp) / "i.figcraft")],
                           check=True, capture_output=True)
            with ZipFile(Path(tmp) / "i.figcraft") as z:
                _icon_cache[key] = json.loads(z.read("document.json"))["nodes"]
    return _icon_cache[key]


def ic(p, x, y, name, size=16, color=INK):
    src = icon_doc(name, size, color)
    root = src["1"]["children"][0]

    def rec(old, parent, top=False):
        n = copy.deepcopy(src[str(old)])
        kids = n.pop("children", [])
        number = len(nodes) + 1
        n["id"], n["parent"] = number, parent
        if "strokes" in n:
            n["strokes"] = paint(color)
        if top:
            n["transform"], n["name"] = [1, 0, 0, 1, x, y], "Ikon · " + name
            n.setdefault("fills", [])
        nodes[str(number)] = n
        nodes[str(parent)].setdefault("children", []).append(number)
        for k in kids:
            rec(k, number)
        return number

    return rec(root, p, True)


def tile(p, x, y, size, name, fg, bg, rad=8, name_hint=None):
    """Kotak ikon ber-tint kategori (aturan 11): 40 px untuk kartu ringkasan, 32 px untuk baris."""
    b = box(p, x, y, size, size, bg, rad, "Tile · " + (name_hint or name))
    glyph = 20 if size >= 40 else 16
    ic(b, (size - glyph) // 2, (size - glyph) // 2, name, glyph, fg)
    return b


def btn(p, x, y, label, kind="primary", target=None, w=None, h=36, icon=None):
    tones = {"primary": (PRIMARY, SURFACE, None), "secondary": (SURFACE, INK, LINE2),
             "ghost": (SURFACE, PRIMARY_INK, None), "danger": (DANGER, SURFACE, None),
             "soft": (PRIMARY_SOFT, PRIMARY_INK, None), "disabled": ("#e9edf3", FAINT, None)}
    fill, ink, stroke = tones[kind]
    w = max(w or 0, int(est(label, 14, True) + 36 + (24 if icon else 0)))
    b = box(p, x, y, w, h, fill, 6, "Tombol · " + label, stroke)
    ty = (h - 20) // 2
    if icon:
        ic(b, 14, (h - 16) // 2, icon, 16, ink)
        t(b, 38, ty, w, label, 14, ink, True)
    else:
        tc(b, 0, ty, w, label, 14, ink, True)
    if target:
        links.append((b, target))
    return b


def icon_btn(p, x, y, name, label, tone="secondary", target=None, size=32):
    fill, ink, stroke = {"secondary": (SURFACE, "#334155", LINE2), "danger": (SURFACE, DANGER, "#f1c2bd"),
                         "primary": (PRIMARY_SOFT, PRIMARY_INK, None)}[tone]
    b = box(p, x, y, size, size, fill, 6, "Ikon · " + label, stroke)
    ic(b, (size - 16) // 2, (size - 16) // 2, name, 16, ink)
    if target:
        links.append((b, target))
    return b


BADGES = {"neutral": ("#eef1f6", MUTED), "primary": (PRIMARY_SOFT, PRIMARY_INK), "success": (SUCCESS_SOFT, SUCCESS),
          "warning": (WARNING_SOFT, WARNING), "danger": (DANGER_SOFT, DANGER), "info": (INFO_SOFT, INFO),
          "violet": (VIOLET_SOFT, VIOLET)}


def badge_w(label):
    return int(est(label, 12, True) + 22)


def badge(p, x, y, label, tone="neutral", center=None):
    """Badge status. `center` = lebar kolom, bila badge harus berada di tengah kolom."""
    fill, ink = BADGES[tone]
    w = badge_w(label)
    if center:
        x += (center - w) // 2
    b = box(p, x, y, w, 22, fill, 11, "Badge · " + label)
    tc(b, 0, 2, w, label, 12, ink, True)
    return w


def switch(p, x, y, on=True, label=None):
    s = box(p, x, y, 38, 22, PRIMARY if on else LINE2, 11, "Switch " + ("aktif" if on else "nonaktif"))
    box(s, 19 if on else 3, 3, 16, 16, SURFACE, 8, "Knob")
    if label:
        t(p, x + 48, y + 1, 300, label, 14, INK)


def field(p, x, y, w, label, value="", hint=None, error=None, h=36, required=False, placeholder=False, kind="input"):
    t(p, x, y, w, label, 14, INK, True)
    if required:
        t(p, x + est(label, 14, True) + 4, y, 12, "*", 14, DANGER, True)
    f = box(p, x, y + 26, w, h, SURFACE, 6, "Field · " + label, DANGER if error else LINE2)
    t(f, 12, 8 if h <= 44 else 10, w - 44, value, 14, FAINT if placeholder else INK, lines=max(1, (h - 12) // 20))
    if kind == "select":
        ic(f, w - 28, (h - 16) // 2, "chevron-down", 16, MUTED)
    bottom = y + 26 + h + 6
    if error:
        t(p, x, bottom, w, error, 12, DANGER)
        bottom += 18
    elif hint:
        wrap = est(hint, 12) > w
        t(p, x, bottom, w, hint, 12, MUTED, lines=2 if wrap else 1)
        bottom += 34 if wrap else 18
    return bottom + 14


def card(p, x, y, w, h, name="Kartu"):
    return box(p, x, y, w, h, SURFACE, 8, name, LINE)


def ct(p, x, y, w, value):
    """Judul kartu/dialog: text-lg 18/600."""
    return t(p, x, y, w, value, 18, INK, True)


def grp(p, x, y, w, label):
    """Judul bagian form + garis tipis (aturan 04), bukan kartu bertumpuk."""
    t(p, x, y, w, label, 14, INK, True, weight="Semi Bold")
    box(p, x, y + 26, w, 1, LINE, 0, "Garis bagian")
    return y + 42


def board(key, title, h=1000, w=W, note=""):
    index = len(boards)
    frame = box(1, (index % 4) * (W + 120), (index // 4) * 1500, w, h, BG, 0, title)
    boards[key] = frame
    notes[key] = note
    return frame


MENU = [("Beranda", "house", False), ("SPMB", "user-plus", True), ("Akademik", "graduation-cap", True),
        ("Pembelajaran", "book-open", True), ("Penilaian & Rapor", "clipboard-check", True),
        ("Kesiswaan", "users", True), ("Komunikasi", "message-square", True), ("Tata Usaha", "briefcase", True),
        ("Situs Publik", "globe", True), ("Pengaturan", "settings", True)]


menu_pos = {}
last_hidden = []
OVERFLOW_ORDER = ["Komunikasi", "Tata Usaha", "Kesiswaan", "Penilaian & Rapor"]


def shell(key, title, crumbs, heading, sub, h=1000, note="", school="SMA Nusantara", active_menu="Situs Publik",
          menu_w=W - 20):
    p = board(key, title, h, note=note)
    top = box(p, 0, 0, W, 122, SURFACE, 0, "Topbar")
    box(top, 0, 0, W, 72, DEEP, 0, "Pita identitas")
    box(top, 0, 121, W, 1, LINE, 0, "Garis")
    box(top, 28, 16, 40, 40, GOLD, 8, "Logo sekolah")
    tc(top, 28, 26, 40, "SS", 14, DEEP, weight="Bold")
    t(top, 80, 15, 220, "School Suite", 14, "#ffffff", True)
    t(top, 80, 36, 240, school or "Nama sekolah belum diisi", 12, "#a7d7c5")
    s = box(top, 330, 16, 380, 40, "#0b5a43", 6, "Cari menu", "#1f7a5c")
    ic(s, 14, 12, "search", 16, "#a7d7c5")
    t(s, 40, 10, 300, "Cari menu…", 14, "#a7d7c5")
    t(top, 740, 15, 220, "Tahun ajaran aktif", 12, "#a7d7c5")
    t(top, 740, 34, 280, "2026/2027 — Semester Ganjil", 14, "#ffffff", True)
    icon_btn(top, 1146, 20, "sun-moon", "Ganti tema terang/gelap")
    box(top, 1194, 18, 36, 36, GOLD, 18, "Avatar")
    tc(top, 1194, 27, 36, "AS", 12, DEEP, weight="Bold")
    t(top, 1240, 15, 160, "Admin Sekolah", 14, "#ffffff", True)
    t(top, 1240, 36, 160, "Administrator", 12, "#a7d7c5")
    def item_w(lab, grp_):
        return int(20 + 16 + 6 + est(lab, 14, True) + (20 if grp_ else 0))

    items = list(MENU)
    hidden = []
    while sum(item_w(l, g) for l, _, g in items) + 4 * len(items) + (item_w("Lainnya", True) if hidden else 0) > menu_w:
        victim = next(l for l in OVERFLOW_ORDER if any(i[0] == l for i in items))
        hidden.append(victim)
        items = [i for i in items if i[0] != victim]
    if hidden:
        items.append(("Lainnya", "ellipsis", True))
    widths = [item_w(l, g) for l, _, g in items]
    x = (W - (sum(widths) + 4 * (len(items) - 1))) // 2
    for (lab, icon, grp_), wi in zip(items, widths):
        on = lab == active_menu
        item = box(top, x, 72, wi, 48, SURFACE, 0, "Menu · " + lab)
        menu_pos[lab] = (x, wi)
        ic(item, 10, 16, icon, 16, PRIMARY if on else MUTED)
        t(item, 32, 14, wi - 32, lab, 14, PRIMARY_INK if on else INK, True)
        if grp_:
            ic(item, wi - 24, 17, "chevron-down", 14, PRIMARY if on else MUTED)
        if on:
            box(item, 0, 45, wi, 3, GOLD, 2, "Penanda menu aktif")
            if lab == "Situs Publik":
                links.append((item, "MENU"))
        x += wi + 4
    last_hidden[:] = hidden
    t(p, 60, 142, 1000, "  /  ".join(crumbs), 14, MUTED)
    t(p, 60, 168, 1000, heading, 24, INK, True)
    if sub:
        t(p, 60, 206, 1000, sub, 14, MUTED)
    return p


def status_bar(p, y, changes=3, revision="#12"):
    """Bar status draft: satu baris 44 px, dipasang lengket di bawah topbar."""
    bar = box(p, 60, y, 1320, 44, WARNING_SOFT if changes else SUCCESS_SOFT, 8, "Bar status draft",
              WARNING_LINE if changes else "#b9e0c8")
    if changes:
        ic(bar, 16, 14, "file-pen", 16, WARNING)
        head = f"Draft · {changes} perubahan belum terbit"
        t(bar, 40, 11, 400, head, 14, WARNING, True)
        t(bar, 40 + est(head, 14, True) + 14, 13, 520,
          f"Pengunjung masih melihat revisi terbit {revision} · 30 Nov 2026, 14.20", 12, MUTED)
    else:
        ic(bar, 16, 14, "circle-check", 16, SUCCESS)
        t(bar, 40, 11, 600, f"Semua perubahan sudah terbit · revisi {revision}", 14, SUCCESS, True)
    btn(bar, 764, 6, "Riwayat revisi", "secondary", "RIWAYAT", w=160, h=32, icon="history")
    btn(bar, 932, 6, "Pratinjau draft", "secondary", "PRATINJAU", w=164, h=32, icon="eye")
    btn(bar, 1104, 6, "Terbitkan perubahan", "primary" if changes else "disabled", "TERBIT", w=204, h=32, icon="send")


def table_head(p, x, y, w, cols):
    """Header tabel: tint primary 8%, teks 14/600 rata tengah, garis bawah 1 px (aturan 03)."""
    box(p, x, y, w, 40, TABLE_HEAD, 0, "Kepala tabel")
    box(p, x, y + 40, w, 1, LINE, 0, "Garis")
    for cx, cw, label in cols:
        tc(p, cx, y + 10, cw, label, 14, INK, weight="Semi Bold")


def cell(p, cx, cw, y, value, align="center", size=14, color=INK, bold=False):
    return t(p, cx, y, cw, value, size, color, bold, align=align)


def row_line(p, x, y, w):
    box(p, x, y, w, 1, LINE, 0, "Garis baris")


def src_line(p, x, y, src, info):
    """Baris keterangan section: label sumber berwarna kategori + info (pengganti badge sumber)."""
    fg, _, _ = SRC[src]
    t(p, x, y, 200, src, 12, fg, True)
    if info:
        t(p, x + est(src, 12, True) + 8, y, 360, "·  " + info, 12, MUTED)


def tooltip(p, x, y, label):
    w = int(est(label, 12) + 24)
    b = box(p, x, y, w, 28, OVERLAY, 6, "Tooltip · " + label)
    tc(b, 0, 5, w, label, 12, "#ffffff", True)


def dialog_frame(p, x, y, w, h, title, close_to=None):
    d = box(p, x, y, w, h, SURFACE, 8, "Dialog · " + title, LINE)
    ct(d, 24, 22, w - 80, title)
    icon_btn(d, w - 56, 18, "x", "Tutup dialog", target=close_to)
    return d


def backdrop(p, h):
    box(p, 0, 0, W, h, OVERLAY, 0, "Backdrop", alpha=0.55)


# ---------------------------------------------------------------- KP-00 menu
p = shell("MENU", "KP-00 · Navigasi Situs Publik", ["Administrator", "Situs Publik"], "Situs Publik",
          "Semua yang tampil di website sekolah dikelola dari satu menu.", 880,
          "Grup top-level 'Situs Publik' (9 item) menggantikan item konten yang tersebar di Pengaturan. Prestasi = kategori di Berita.")
dx = min(menu_pos["Situs Publik"][0], W - 360)
drop = box(p, dx, 112, 340, 640, SURFACE, 8, "Dropdown Situs Publik", LINE)
groups = [("Konten", [("Halaman & Section", "Hero, fasilitas, peminatan, footer, SEO", "HALAMAN", "layout-list"),
                      ("Berita & Prestasi", "Tabel berita; filter kategori prestasi", None, "newspaper"),
                      ("Galeri Foto", "Album dan foto", None, "images"),
                      ("Video", "Video YouTube · langsung tayang", "VIDEO", "circle-play"),
                      ("Pusat Unduh", "Dokumen PDF publik", None, "file-text")]),
          ("Layanan & integritas", [("Katalog E-Layanan", "Buka/tutup layanan · langsung tayang", "KATALOG", "list-checks"),
                                    ("Zona Integritas & IKM", "Area ZI, survei IKM", None, "badge-check")]),
          ("Organisasi & terbit", [("Struktur Organisasi", "Bagan dan anggota", None, "network"),
                                   ("Riwayat & Jadwal Terbit", "Revisi, pulihkan ke draft, jadwal", "RIWAYAT", "history")])]
y = 14
for name, items in groups:
    t(drop, 18, y, 300, name, 12, FAINT, True)
    y += 24
    for label, desc, target, icon in items:
        it = box(drop, 8, y, 324, 48, PRIMARY_SOFT if target == "HALAMAN" else SURFACE, 6, "Menu · " + label)
        ic(it, 12, 16, icon, 16, PRIMARY_INK if target == "HALAMAN" else MUTED)
        t(it, 40, 6, 270, label, 14, PRIMARY_INK if target == "HALAMAN" else INK, True)
        t(it, 40, 27, 270, desc, 12, MUTED)
        if target:
            links.append((it, target))
        y += 50
    y += 8
c = card(p, 60, 270, 700, 342, "Catatan keputusan")
ct(c, 24, 22, 650, "Kenapa satu menu")
for i, line in enumerate(["Admin tidak perlu tahu teknis: semua yang tampil di website ada di sini.",
                          "Berita, galeri, unduhan, ZI, organisasi tetap memakai modul yang sudah ada.",
                          "'Halaman & section' adalah editor baru (tabel public_sections + items).",
                          "Katalog E-Layanan pindah dari JSON settings ke tabel public_service_catalog.",
                          "Pengaturan hanya berisi akun, keamanan, pengguna, Profil Sekolah, dan integrasi.",
                          "Identitas & tema ada di Pengaturan › Profil Sekolah; SEO menjadi tab di editor halaman."]):
    box(c, 24, 74 + i * 42 + 8, 6, 6, PRIMARY, 3, "Butir")
    t(c, 42, 68 + i * 42, 630, line, 14, INK)
btn(p, 60, 640, "Buka Halaman & section", "primary", "HALAMAN", icon="layout-list")

# ---------------------------------------------------------------- KP-00b topbar 10 grup + overflow
p = shell("TOPBAR", "KP-00b · Topbar: 10 grup, overflow 'Lainnya', dropdown bersub-judul, sidebar ponsel",
          ["Administrator", "Akademik"], "Topbar admin", "", 1180,
          "Desain target aturan 02: menu rata tengah dengan ikon grup; grup yang tidak muat pindah ke 'Lainnya'. Lebar menu 1100 px mensimulasikan layar 1280. Sub-judul dropdown adalah teks, bukan tombol.",
          active_menu="Akademik", menu_w=1100)
ax, aw = menu_pos["Akademik"]
box(p, ax, 118, aw, 4, GOLD, 2, "Penanda dropdown terbuka")
dd = box(p, ax - 40, 122, 880, 350, SURFACE, 8, "Dropdown Akademik", LINE)
cols = [[("Data Induk", ["Data Siswa", "Buku Induk", "Data Guru", "Rombel / Kelas"]),
         ("Kegiatan Belajar", ["Jadwal Pelajaran", "Jurnal Guru", "Kelas Daring"])],
        [("Kehadiran", ["Absensi Guru", "Izin & Cuti Guru", "Absensi Siswa", "Rekap Absensi", "Kartu RFID / QR", "Kios Presensi"])],
        [("Siklus Siswa", ["Siklus Siswa", "Mutasi Siswa", "Kelulusan & SKL", "Alumni & Tracer"]),
         ("Konfigurasi", ["Pengaturan Akademik"])]]
for ci, col in enumerate(cols):
    yy = 14
    for head, rows in col:
        t(dd, 20 + ci * 290, yy, 260, head.upper(), 12, FAINT, True)
        yy += 24
        for lab in rows:
            hot = lab == "Data Siswa"
            r = box(dd, 10 + ci * 290, yy, 270, 36, PRIMARY_SOFT if hot else SURFACE, 6, "Menu · " + lab)
            t(r, 12, 8, 240, lab, 14, PRIMARY_INK if hot else INK, hot)
            yy += 38
        yy += 10
hidden = [h for h in OVERFLOW_ORDER if h in last_hidden]
lx, lw = menu_pos["Lainnya"]
c = card(p, 60, 520, 560, 330, "Aturan overflow")
ct(c, 24, 20, 500, "Aturan overflow 'Lainnya'")
for i, line in enumerate(["Di ≥1440 px semua 10 grup muat. Di 1280 px grup berikut pindah ke 'Lainnya':",
                          "  " + ", ".join(hidden) + ".",
                          "Urutan pindah: Komunikasi → Tata Usaha → Kesiswaan → Penilaian & Rapor.",
                          "Beranda, Akademik, Situs Publik, Pengaturan tidak pernah dipindah.",
                          "Grup aktif yang terlipat: 'Lainnya' tampil aktif (penanda emas).",
                          "Peran lain melihat lebih sedikit grup (grup kosong disembunyikan)."]):
    t(c, 24, 66 + i * 38, 520, line, 14, INK if i != 1 else PRIMARY_INK, i == 1)
ov = card(p, 660, 520, 340, 330, "Dropdown Lainnya (keadaan terbuka)")
t(ov, 18, 14, 300, "SAAT 'LAINNYA' DIBUKA", 12, FAINT, True)
oy = 42
for lab in hidden:
    icon = dict((m[0], m[1]) for m in MENU)[lab]
    r = box(ov, 8, oy, 324, 44, SURFACE, 6, "Menu · " + lab)
    ic(r, 12, 14, icon, 16, MUTED)
    t(r, 40, 12, 240, lab, 14, INK, True)
    ic(r, 296, 15, "chevron-right", 14, MUTED)
    oy += 48
t(ov, 18, oy + 8, 300, "Memilih grup membuka submenu di panel yang sama.", 12, MUTED, lines=2)
# sidebar ponsel
sb = box(p, 1040, 520, 340, 620, SURFACE, 8, "Sidebar ponsel (<1024 px)", LINE)
box(sb, 0, 0, 340, 56, DEEP, 8, "Kepala sidebar")
t(sb, 16, 17, 240, "School Suite", 14, "#ffffff", True)
ic(sb, 304, 20, "x", 16, "#a7d7c5")
ry = 66
for lab, icon, g in MENU:
    open_ = lab == "Akademik"
    r = box(sb, 8, ry, 324, 44, PRIMARY_SOFT if open_ else SURFACE, 6, "Grup · " + lab)
    ic(r, 12, 14, icon, 16, PRIMARY if open_ else MUTED)
    t(r, 40, 12, 230, lab, 14, PRIMARY_INK if open_ else INK, True)
    if g:
        ic(r, 292, 15, "chevron-down" if open_ else "chevron-right", 14, MUTED)
    ry += 46
    if open_:
        for sub in ["Data Induk", "Kegiatan Belajar", "Kehadiran", "Siklus Siswa"]:
            t(sb, 44, ry + 4, 240, sub.upper(), 12, FAINT, True)
            ry += 24
t(p, 1040, 1150, 340, "Sidebar geser; grup berupa akordeon.", 12, MUTED)

# ---------------------------------------------------------------- KP-01 daftar halaman
p = shell("HALAMAN", "KP-01 · Daftar halaman publik", ["Administrator", "Situs Publik", "Halaman & section"],
          "Halaman & section", "Pilih halaman untuk mengatur section, urutan, dan isinya.", 1160,
          "Kartu ringkasan memakai warna kategori tetap (aturan 11). Status draft global karena terbit dilakukan untuk satu situs.")
status_bar(p, 252)
stats = [("Halaman terbit", "12", "dari 14 halaman", "file-check", PRIMARY_INK, PRIMARY_SOFT, PRIMARY),
         ("Ada draft", "2", "3 perubahan belum terbit", "file-pen", WARNING, WARNING_SOFT, "#d97706"),
         ("Section tersembunyi", "1", "tidak tampil di website", "eye-off", SLATE, SLATE_SOFT, "#64748b"),
         ("Revisi aktif", "#12", "30 Nov 2026, 14.20 · Admin Sekolah", "history", INFO, INFO_SOFT, "#2563eb")]
for i, (lab, num, cap, icon, fg, bg, accent) in enumerate(stats):
    k = card(p, 60 + i * 334, 316, 318, 108, "Ringkasan · " + lab)
    box(k, 0, 0, 318, 3, accent, 0, "Garis aksen")
    tile(k, 16, 20, 40, icon, fg, bg, name_hint=lab)
    t(k, 68, 22, 230, lab, 14, MUTED, True)
    t(k, 68, 44, 230, num, 24, INK, True, weight="Bold")
    t(k, 16, 82, 290, cap, 12, MUTED)
f = box(p, 60, 444, 360, 36, SURFACE, 6, "Filter cari", LINE2)
ic(f, 12, 10, "search", 16, MUTED)
t(f, 38, 8, 300, "Cari halaman…", 14, FAINT)
for i, (lab, active) in enumerate([("Semua 14", True), ("Ada draft 2", False), ("Section tersembunyi 1", False)]):
    wd = int(est(lab, 14, True) + 36)
    b = box(p, 440 + sum(int(est(l, 14, True) + 36) + 10 for l, _ in [("Semua 14", 1), ("Ada draft 2", 1), ("Section tersembunyi 1", 1)][:i]),
            444, wd, 36, PRIMARY_SOFT if active else SURFACE, 18, "Filter " + lab, None if active else LINE2)
    tc(b, 0, 8, wd, lab, 14, PRIMARY_INK if active else MUTED, True)
c = card(p, 60, 500, 1320, 620, "Tabel halaman")
cols = [(24, 320, "Halaman"), (360, 200, "Alamat"), (570, 120, "Section"), (700, 160, "Status"),
        (880, 280, "Diubah"), (1180, 120, "Aksi")]
table_head(c, 0, 0, 1320, cols)
pages = [("Beranda", "/", "13", ("Ada draft", "warning"), "Hari ini, 09.12 · Admin", "BERANDA"),
         ("Profil sekolah", "/profil-sekolah", "5", ("Terbit", "success"), "28 Nov 2026 · Admin", None),
         ("Akademik & fasilitas", "/akademik-fasilitas", "4", ("Ada draft", "warning"), "Hari ini, 08.40 · Operator", None),
         ("Kesiswaan & prestasi", "/kesiswaan-prestasi", "3", ("Terbit", "success"), "20 Nov 2026 · Admin", None),
         ("Direktori GTK", "/direktori-gtk", "2", ("Terbit", "success"), "20 Nov 2026 · Admin", None),
         ("Kontak", "/kontak", "2", ("Terbit", "success"), "18 Nov 2026 · Admin", None),
         ("Zona Integritas", "/zona-integritas", "4", ("Terbit", "success"), "18 Nov 2026 · Admin", None),
         ("Perpustakaan", "/perpustakaan", "6", ("Terbit", "success"), "15 Nov 2026 · Pustakawan", None),
         ("Hero halaman layanan", "/layanan/*", "13 hero", ("Terbit", "success"), "15 Nov 2026 · Admin", None),
         ("Kerangka situs", "Navbar & footer", "2", ("Terbit", "success"), "12 Nov 2026 · Admin", None)]
for i, (name, path, count, st, when, target) in enumerate(pages):
    ry = 41 + i * 56
    if i:
        row_line(c, 0, ry, 1320)
    t(c, 24, ry + 8, 320, name, 14, INK, True)
    t(c, 24, ry + 30, 320, "Konten + SEO", 12, MUTED)
    cell(c, 360, 200, ry + 17, path, "left", 14, MUTED)
    cell(c, 570, 120, ry + 17, count)
    badge(c, 700, ry + 17, *st, center=160)
    cell(c, 880, 280, ry + 17, when, "center", 14, MUTED)
    icon_btn(c, 1204, ry + 12, "pencil", "Atur halaman", "secondary", target or "BERANDA")
    icon_btn(c, 1244, ry + 12, "external-link", "Lihat di website")

# ---------------------------------------------------------------- KP-02 editor beranda
p = shell("BERANDA", "KP-02 · Editor halaman Beranda", ["Administrator", "Situs Publik", "Halaman & section", "Beranda"],
          "Beranda", "Atur urutan dan tampilan section. Section 'data otomatis' mengambil isi dari modul terkait.", 1380,
          "Urutan via seret (handle) dan tombol ↑/↓ untuk keyboard. Sumber isi dibedakan warna kategori tetap; badge teks hanya untuk pengecualian.")
status_bar(p, 252)
c = card(p, 60, 316, 900, 1012, "Daftar section")
ct(c, 24, 18, 500, "Section halaman (13)")
btn(c, 760, 12, "Section", "soft", "TAMBAH-SECTION", w=116, h=32, icon="plus")
sections = [
    ("Hero utama", "Konten manual", "Judul, 3 tombol, 1 gambar", True, "HERO"),
    ("Teks berjalan", "Konten manual", "4 item pengumuman", False, None),
    ("Sambutan kepala sekolah", "Identitas sekolah", "Dari Identitas: nama & sambutan", True, "IDENTITAS"),
    ("Zona Integritas", "Konten manual", "4 komitmen · 3 dokumentasi", True, None),
    ("Layanan terpadu (PTSP)", "Data otomatis", "Katalog E-Layanan · 7 aktif", True, "KATALOG"),
    ("Jumlah GTK", "Data otomatis", "Akademik · 42 GTK aktif", True, None),
    ("Peminatan", "Konten manual", "3 item", True, None),
    ("Fasilitas", "Konten manual", "4 item · 1 tanpa foto", True, "FASILITAS"),
    ("Warta & agenda", "Data otomatis", "Berita · 6 terbaru", True, None),
    ("Prestasi", "Data otomatis", "Prestasi · 3 terbaru", True, None),
    ("Galeri", "Data otomatis", "Galeri · 8 foto terbaru", True, None),
    ("Banner PPDB", "Data otomatis", "SPMB · periode ditutup", True, "PPDB"),
    ("Kontak & peta", "Identitas sekolah", "Alamat, telepon, peta", True, "IDENTITAS"),
]
CHANGED = {3, 7}
for i, (name, src, info, visible, target) in enumerate(sections):
    ry = 64 + i * 72
    r = box(c, 16, ry, 868, 64, SURFACE if visible else "#f4f6f9", 8, "Section · " + name, PRIMARY if i == 7 else LINE)
    if i in CHANGED:
        box(r, 0, 0, 3, 64, "#d97706", 0, "Penanda diubah")
    ic(r, 14, 24, "grip-vertical", 16, FAINT)
    t(r, 38, 22, 30, f"{i + 1:02d}", 12, FAINT, True)
    fg, bg, glyph = SRC[src]
    tile(r, 72, 16, 32, glyph, fg if visible else FAINT, bg if visible else "#e9edf3", name_hint=src)
    t(r, 120, 10, 380, name, 14, INK if visible else FAINT, True)
    src_line(r, 120, 34, src, info)
    if not visible:
        badge(r, 540, 21, "Disembunyikan", "neutral")
    if i in CHANGED:
        badge(r, 540, 21, "Diubah", "warning")
    switch(r, 690, 21, visible)
    icon_btn(r, 742, 16, "arrow-up", "Naikkan")
    icon_btn(r, 782, 16, "arrow-down", "Turunkan")
    icon_btn(r, 822, 16, "pencil", "Ubah section", "secondary", target or "FASILITAS")
tooltip(c, 16 + 822 - 62, 64 + 7 * 72 + 16 - 36, "Ubah section")
side = card(p, 980, 316, 400, 524, "Ringkasan section")
ct(side, 20, 18, 300, "Ringkasan")
for i, (lab, num, icon, fg, bg) in enumerate([("Tampil di website", "12", "eye", PRIMARY_INK, PRIMARY_SOFT),
                                             ("Disembunyikan", "1", "eye-off", SLATE, SLATE_SOFT),
                                             ("Diubah di draft", "2", "file-pen", WARNING, WARNING_SOFT)]):
    tile(side, 20, 62 + i * 48, 32, icon, fg, bg, name_hint=lab)
    t(side, 64, 68 + i * 48, 240, lab, 14, INK)
    cell(side, 300, 80, 68 + i * 48, num, "right", 14, INK, True)
box(side, 20, 214, 360, 1, LINE, 0, "Garis")
t(side, 20, 230, 300, "Sumber isi section", 14, MUTED, True)
for i, (lab, count, desc) in enumerate([("Konten manual", "5", "Diisi di editor ini"),
                                       ("Data otomatis", "6", "Diambil dari modul terkait"),
                                       ("Identitas sekolah", "2", "Diambil dari Profil Sekolah")]):
    fg, bg, glyph = SRC[lab]
    tile(side, 20, 262 + i * 56, 32, glyph, fg, bg, name_hint=lab)
    t(side, 64, 260 + i * 56, 240, lab, 14, INK, True)
    t(side, 64, 281 + i * 56, 260, desc, 12, MUTED)
    cell(side, 300, 80, 268 + i * 56, count, "right", 14, INK, True)
btn(side, 20, 462, "Pratinjau draft", "secondary", "PRATINJAU", w=360, icon="eye")

# ---------------------------------------------------------------- KP-03 section fasilitas
p = shell("FASILITAS", "KP-03 · Section Fasilitas (konten manual)",
          ["Administrator", "Situs Publik", "Beranda", "Fasilitas"], "Section: Fasilitas",
          "Judul section dan daftar item yang tampil di beranda.", 960,
          "Item bisa ditambah tanpa batas slot. Kolom gambar opsional; item tanpa foto memakai placeholder tema.")
status_bar(p, 252)
c = card(p, 60, 316, 430, 540, "Form judul section")
ct(c, 24, 20, 380, "Judul section")
yy = field(c, 24, 60, 382, "Label kecil (eyebrow)", "Lingkungan belajar", hint="Opsional. Maks. 40 karakter.")
yy = field(c, 24, yy, 382, "Judul", "Sarana & Prasarana", required=True)
yy = field(c, 24, yy, 382, "Subjudul", "Fasilitas pendukung kegiatan belajar dan ibadah.", h=64)
yy = field(c, 24, yy, 382, "Jumlah kolom di desktop", "4 kolom", kind="select")
switch(c, 24, yy, True, "Tampilkan section ini")
btn(c, 24, yy + 44, "Simpan ke draft", "primary", w=150)
btn(c, 184, yy + 44, "Batal", "secondary", "BERANDA", w=84)
c = card(p, 510, 316, 870, 540, "Tabel item")
ct(c, 24, 18, 400, "Item fasilitas (4)")
btn(c, 706, 12, "Tambah item", "primary", "ITEM", w=140, h=32, icon="plus")
table_head(c, 0, 62, 870, [(56, 90, "Foto"), (156, 380, "Nama & deskripsi"), (550, 130, "Tautan"),
                           (690, 70, "Tampil"), (770, 90, "Aksi")])
items = [("Laboratorium IPA", "Fisika, kimia, dan biologi untuk praktikum rutin.", "—", 1.0, True),
         ("Perpustakaan", "Ruang baca, koleksi buku, dan katalog digital.", "/perpustakaan", 1.7, True),
         ("Masjid sekolah", "Shalat berjamaah dan kegiatan keagamaan.", "—", 2.4, True),
         ("Lab komputer", "Ruang praktik TIK dengan 36 unit komputer.", "—", None, True)]
for i, (name, desc, link, zoom, vis) in enumerate(items):
    ry = 103 + i * 88
    if i:
        row_line(c, 0, ry, 870)
    ic(c, 22, ry + 36, "grip-vertical", 16, FAINT)
    if zoom:
        box(c, 56, ry + 12, 90, 64, PRIMARY_SOFT, 6, "Foto item", image=True, zoom=zoom)
    else:
        ph = box(c, 56, ry + 12, 90, 64, PRIMARY_SOFT, 6, "Placeholder foto", LINE2)
        ic(ph, 37, 12, "image-off", 16, PRIMARY_INK)
        tc(ph, 0, 36, 90, "Tanpa foto", 12, PRIMARY_INK, True)
    t(c, 156, ry + 18, 380, name, 14, INK, True)
    t(c, 156, ry + 42, 380, desc, 12, MUTED)
    cell(c, 550, 130, ry + 34, link, "left", 14, PRIMARY_INK if link != "—" else FAINT)
    switch(c, 706, ry + 33, vis)
    icon_btn(c, 780, ry + 28, "pencil", "Ubah item", "secondary", "ITEM")
    icon_btn(c, 820, ry + 28, "trash-2", "Hapus item", "danger", "HAPUS")
ic(c, 24, 478, "grip-vertical", 16, MUTED)
t(c, 46, 478, 780, "Seret untuk mengurutkan, atau fokuskan baris lalu tekan Alt + ↑/↓.", 12, MUTED)

# ---------------------------------------------------------------- KP-04 dialog item
p = shell("ITEM", "KP-04 · Dialog tambah/ubah item", ["Administrator", "Situs Publik", "Beranda", "Fasilitas"],
          "Section: Fasilitas", "", 1000, "Dialog CRUD di tengah dengan backdrop (720 px, dua kolom). Galat inline per field.")
backdrop(p, 1000)
d = dialog_frame(p, 360, 70, 720, 800, "Ubah item fasilitas", "FASILITAS")
yy = field(d, 24, 72, 672, "Nama", "Lab komputer", required=True)
yy = field(d, 24, yy, 672, "Deskripsi singkat", "Ruang praktik TIK dengan 36 unit komputer.", h=64,
           hint="Tampil 2 baris di kartu beranda. 160 / 200 karakter.")
t(d, 24, yy, 300, "Foto", 14, INK, True)
up = box(d, 24, yy + 26, 672, 112, "#f8fafc", 8, "Area unggah", LINE2)
ic(up, 324, 22, "upload", 24, PRIMARY_INK)
tc(up, 0, 56, 672, "Seret foto ke sini atau pilih berkas", 14, INK, True)
tc(up, 0, 80, 672, "JPG, PNG, atau WebP · maks. 2 MB · rasio 4:3 disarankan", 12, MUTED)
t(d, 24, yy + 146, 672, "Berkas lab-komputer.heic tidak didukung. Gunakan JPG, PNG, atau WebP.", 12, DANGER)
yy += 184
start = yy
yy = field(d, 24, yy, 328, "Teks alternatif foto", "Siswa praktik di lab komputer", hint="Untuk pembaca layar.")
field(d, 368, start, 328, "Tautan", "https://", placeholder=True, error="Alamat tautan belum valid.")
switch(d, 24, yy, True, "Tampilkan item ini")
box(d, 0, 726, 720, 1, LINE, 0, "Garis")
btn(d, 436, 744, "Batal", "secondary", "FASILITAS", w=84)
btn(d, 528, 744, "Simpan ke draft", "primary", "FASILITAS", w=168)

# ---------------------------------------------------------------- KP-05 hero
p = shell("HERO", "KP-05 · Section Hero utama", ["Administrator", "Situs Publik", "Beranda", "Hero utama"],
          "Section: Hero utama", "Bagian pertama yang dilihat pengunjung.", 1100,
          "Tombol CTA adalah item section (bisa diurutkan). Tautan dipilih dari daftar halaman/layanan agar tidak salah ketik.")
status_bar(p, 252)
c = card(p, 60, 316, 640, 100, "Form hero")
ct(c, 24, 20, 400, "Teks")
yy = field(c, 24, 60, 592, "Label kecil", "Selamat datang")
yy = field(c, 24, yy, 592, "Judul utama", "SMA Nusantara", required=True, hint="Kosongkan untuk memakai nama sekolah dari Identitas.")
yy = field(c, 24, yy, 592, "Kalimat pendukung", "Informasi sekolah dan layanan digital dalam satu tempat.", h=64)
t(c, 24, yy, 300, "Gambar latar", 14, INK, True)
box(c, 24, yy + 26, 200, 112, PRIMARY_SOFT, 8, "Gambar hero", image=True)
btn(c, 240, yy + 36, "Ganti gambar", "secondary", icon="image-plus")
btn(c, 240, yy + 84, "Hapus gambar", "ghost", icon="trash-2")
t(c, 400, yy + 40, 210, "Tanpa gambar, hero memakai warna utama tema.", 12, MUTED, lines=2)
yy += 164
box(c, 24, yy - 8, 592, 1, LINE, 0, "Garis bagian")
ct(c, 24, yy + 8, 300, "Tombol aksi (3)")
btn(c, 496, yy + 4, "Tombol", "soft", w=120, h=32, icon="plus")
for i, (lab, dest) in enumerate([("PTSP Online", "Layanan · PTSP"), ("Lacak berkas", "Halaman · Lacak"), ("Info PPDB", "Halaman · PPDB")]):
    r = box(c, 24, yy + 48 + i * 56, 592, 48, SURFACE, 8, "CTA · " + lab, LINE)
    ic(r, 12, 16, "grip-vertical", 16, FAINT)
    t(r, 40, 13, 200, lab, 14, INK, True)
    badge(r, 250, 13, dest, "neutral")
    icon_btn(r, 508, 8, "pencil", "Ubah tombol")
    icon_btn(r, 548, 8, "trash-2", "Hapus tombol", "danger")
yy += 48 + 3 * 56 + 8
nodes[str(c)]["height"] = yy + 16
prev = card(p, 720, 316, 660, 466, "Pratinjau hero")
ct(prev, 20, 18, 400, "Pratinjau hero (draft)")
hero = box(prev, 20, 56, 620, 390, "#0f3d32", 8, "Hero preview", image=True)
box(hero, 0, 0, 620, 390, "#06231a", 0, "Lapisan gelap", alpha=0.68)
t(hero, 32, 90, 500, "SELAMAT DATANG", 12, "#f5d58a", True)
t(hero, 32, 116, 520, "SMA Nusantara", 34, SURFACE, True, weight="Bold")
t(hero, 32, 170, 480, "Informasi sekolah dan layanan digital dalam satu tempat.", 16, "#e6efec", lines=2)
for i, lab in enumerate(["PTSP Online", "Lacak berkas", "Info PPDB"]):
    b = box(hero, 32 + i * 148, 250, 136, 40, "#f5d58a" if i == 0 else "#ffffff", 6, "CTA", "#ffffff" if i else None,
            alpha=1 if i == 0 else 0.16)
    tc(b, 0, 10, 136, lab, 14, "#10392f" if i == 0 else SURFACE, True)
kont = card(p, 720, 802, 660, 150, "Pemeriksaan otomatis")
ct(kont, 20, 18, 600, "Pemeriksaan otomatis")
for i, (icon, txt, tone) in enumerate([("circle-check", "Kontras judul 9,8 : 1 · lolos AA", SUCCESS),
                                       ("circle-check", "Gambar 1920×1080 · 412 KB", SUCCESS)]):
    ic(kont, 20, 62 + i * 36, icon, 16, tone)
    t(kont, 46, 60 + i * 36, 580, txt, 14, INK)

# ---------------------------------------------------------------- KP-06 data otomatis (PPDB)
p = shell("PPDB", "KP-06 · Section data otomatis: Banner PPDB",
          ["Administrator", "Situs Publik", "Beranda", "Banner PPDB"], "Section: Banner PPDB",
          "Status buka/tutup diambil dari periode SPMB. Di sini hanya teks pendamping.", 1000,
          "Section 'data otomatis': isi domain tidak bisa diketik manual agar tidak bertentangan dengan modul SPMB.")
status_bar(p, 252, changes=0)
c = card(p, 60, 316, 640, 620, "Sumber data")
ct(c, 24, 20, 400, "Sumber: Modul SPMB")
fg, bg, glyph = SRC["Data otomatis"]
tile(c, 568, 14, 32, glyph, fg, bg, name_hint="Data otomatis")
info = box(c, 24, 64, 592, 140, "#f8fafc", 8, "Status periode", LINE)
t(info, 18, 16, 400, "Periode aktif", 12, MUTED)
t(info, 18, 36, 500, "SPMB 2027/2028 · Gelombang 1", 16, INK, True)
badge(info, 18, 68, "Ditutup", "danger")
t(info, 100, 70, 450, "Dibuka lagi 5 Jan 2027 · 3 jalur", 14, MUTED)
btn(info, 14, 96, "Atur periode di SPMB", "ghost", w=200, h=32, icon="external-link")
yy = grp(c, 24, 228, 592, "Teks per status")
yy = field(c, 24, yy, 592, "Saat pendaftaran dibuka", "Pendaftaran peserta didik baru telah dibuka.")
yy = field(c, 24, yy, 592, "Saat pendaftaran ditutup", "Terima kasih atas antusiasme calon peserta didik.")
yy = field(c, 24, yy, 592, "Saat periode belum diatur", "Informasi pendaftaran akan diumumkan.",
           hint="Tampil juga di instalasi baru yang belum punya periode.")
nodes[str(c)]["height"] = yy + 10
c2 = card(p, 720, 316, 660, 320, "Tampilan per status")
ct(c2, 20, 18, 600, "Tampilan banner per status")
for i, (st, tone, cta) in enumerate([("Dibuka", "success", "Daftar sekarang → /ppdb"), ("Ditutup", "danger", "Unduh brosur → Pusat unduh"),
                                      ("Belum diatur", "neutral", "Tanpa tombol")]):
    r = box(c2, 20, 62 + i * 82, 620, 70, "#f8fafc", 8, "Status " + st, LINE)
    badge(r, 16, 12, st, tone)
    t(r, 16, 40, 560, "Tombol: " + cta, 14, MUTED)

# ---------------------------------------------------------------- KP-07 pratinjau (desktop & ponsel)
p = board("PRATINJAU", "KP-07 · Pratinjau draft (desktop)", 1000,
          note="Halaman publik dirender dengan ?preview_draft=1. Hanya user dengan izin update sekolah. Respons diberi noindex/no-store.")
bar = box(p, 0, 0, W, 64, OVERLAY, 0, "Toolbar pratinjau")
t(bar, 28, 20, 520, "Mode pratinjau draft · 3 perubahan belum terbit", 14, SURFACE, True)
for i, (lab, active) in enumerate([("Desktop", True), ("Ponsel", False)]):
    b = box(bar, 620 + i * 96, 14, 88, 36, PRIMARY if active else "#1e293b", 6, "Viewport " + lab)
    tc(b, 0, 8, 88, lab, 14, SURFACE, True)
    if not active:
        links.append((b, "PRATINJAU-M"))
btn(bar, 1114, 14, "Kembali ke editor", "secondary", "BERANDA", w=150, h=36)
btn(bar, 1276, 14, "Terbitkan", "primary", "TERBIT", w=108, h=36)
site = box(p, 60, 90, 1320, 880, SURFACE, 8, "Situs (draft)", LINE)
box(site, 0, 0, 1320, 70, SURFACE, 0, "Navbar")
box(site, 24, 16, 38, 38, GOLD, 8, "Logo")
t(site, 74, 24, 300, "SMA Nusantara", 16, INK, True)
nx = 1296
for lab in reversed(["Profil", "E-Layanan", "Pusat unduh", "Zona Integritas", "Masuk"]):
    nx -= int(est(lab, 14, True)) + 32
    t(site, nx, 25, 120, lab, 14, INK, True)
h = box(site, 0, 70, 1320, 400, "#0f3d32", 0, "Hero", image=True)
box(h, 0, 0, 1320, 400, "#06231a", 0, "Lapisan gelap", alpha=0.62)
t(h, 60, 110, 600, "SELAMAT DATANG", 12, "#f5d58a", True)
t(h, 60, 138, 700, "SMA Nusantara", 46, SURFACE, True, weight="Bold")
t(h, 60, 210, 560, "Informasi sekolah dan layanan digital dalam satu tempat.", 18, "#e6efec")
box(site, 40, 488, 1240, 360, PRIMARY, 8, "Penanda perubahan", alpha=0.06)
t(site, 60, 500, 600, "SARANA & PRASARANA", 12, PRIMARY_INK, True)
t(site, 60, 522, 700, "Sarana & Prasarana", 24, INK, True)
badge(site, 1130, 500, "Diubah di draft", "warning")
for i, (lab, desc) in enumerate([("Laboratorium IPA", "Fisika, kimia, dan biologi untuk praktikum rutin."),
                                 ("Perpustakaan", "Ruang baca, koleksi buku, dan katalog digital."),
                                 ("Masjid sekolah", "Shalat berjamaah dan kegiatan keagamaan."),
                                 ("Lab komputer", "Ruang praktik TIK dengan 36 unit komputer.")]):
    k = box(site, 60 + i * 305, 580, 290, 240, "#f8fafc", 8, "Kartu fasilitas", LINE)
    box(k, 0, 0, 290, 140, PRIMARY_SOFT, 0, "Foto", image=i < 3, zoom=[1.0, 1.7, 2.4, 1.0][i])
    t(k, 16, 152, 260, lab, 16, INK, True)
    t(k, 16, 180, 260, desc, 12, MUTED, lines=2)

p = board("PRATINJAU-M", "KP-07b · Pratinjau draft (ponsel)", 900, w=600,
          note="Viewport 390 px di dalam bingkai. Toolbar tetap tersedia.")
bar = box(p, 0, 0, 600, 64, OVERLAY, 0, "Toolbar")
t(bar, 20, 20, 300, "Pratinjau · Ponsel", 14, SURFACE, True)
btn(bar, 452, 14, "Desktop", "secondary", "PRATINJAU", w=128, h=36)
ph = box(p, 105, 90, 390, 780, SURFACE, 24, "Bingkai ponsel", LINE2)
box(ph, 0, 0, 390, 60, SURFACE, 0, "Navbar")
t(ph, 20, 20, 260, "SMA Nusantara", 16, INK, True)
btn(ph, 292, 12, "Menu", "soft", w=80, h=36, icon="menu")
hh = box(ph, 0, 60, 390, 340, "#0f3d32", 0, "Hero", image=True)
box(hh, 0, 0, 390, 340, "#06231a", 0, "Lapisan gelap", alpha=0.62)
t(hh, 20, 90, 340, "SMA Nusantara", 30, SURFACE, True, weight="Bold")
t(hh, 20, 140, 340, "Informasi sekolah dan layanan digital dalam satu tempat.", 14, "#e6efec", lines=2)
t(ph, 20, 420, 340, "Sarana & Prasarana", 20, INK, True)
for i in range(2):
    k = box(ph, 20, 462 + i * 150, 350, 136, "#f8fafc", 8, "Kartu", LINE)
    box(k, 0, 0, 120, 136, PRIMARY_SOFT, 0, "Foto", image=True, zoom=[1.0, 1.7][i])
    t(k, 136, 20, 200, ["Laboratorium IPA", "Perpustakaan"][i], 14, INK, True)

# ---------------------------------------------------------------- KP-08 terbit (normal & konflik)
def publish_dialog(key, title_board, conflict):
    p = shell(key, title_board, ["Administrator", "Situs Publik", "Halaman & section"], "Halaman & section", "", 1000,
              "Terbit membuat snapshot revisi baru (transaksi + lock sekolah). Dijadwalkan = status scheduled, dijalankan scheduler."
              if not conflict else "Konflik: revisi aktif berubah saat admin mengedit. Draft tetap tersimpan; tombol terbit dinonaktifkan sampai dimuat ulang.")
    backdrop(p, 1000)
    dy = 96 if conflict else 0
    d = dialog_frame(p, 440, 80, 560, 586 + dy, "Terbitkan 3 perubahan?", "BERANDA")
    t(d, 24, 56, 512, "Perubahan berikut akan langsung terlihat oleh pengunjung website.", 14, MUTED)
    if conflict:
        warn = box(d, 24, 92, 512, 84, DANGER_SOFT, 8, "Galat konflik", "#f1c2bd")
        ic(warn, 16, 16, "triangle-alert", 16, DANGER)
        t(warn, 42, 14, 460, "Revisi #13 sudah diterbitkan", 14, DANGER, True)
        t(warn, 42, 36, 456, "Operator menerbitkan revisi #13 saat Anda mengedit. Muat ulang untuk melihat perubahannya, lalu terbitkan lagi. Draft Anda tetap tersimpan.",
          12, INK, lines=3)
    for i, (where, what, tone) in enumerate([("Beranda › Fasilitas", "1 item diubah: Lab komputer", "warning"),
                                             ("Beranda › Zona Integritas", "Judul section diubah", "warning"),
                                             ("Akademik & fasilitas › Peminatan", "1 item ditambah: Bahasa", "success")]):
        r = box(d, 24, 92 + dy + i * 64, 512, 56, "#f8fafc", 8, "Perubahan", LINE)
        t(r, 16, 8, 380, where, 14, INK, True)
        t(r, 16, 30, 380, what, 12, MUTED)
        badge(r, 512 - 16 - badge_w("Diubah" if tone == "warning" else "Baru"), 17, "Diubah" if tone == "warning" else "Baru", tone)
    t(d, 24, 292 + dy, 400, "Waktu terbit", 14, INK, True)
    for i, (lab, on) in enumerate([("Terbitkan sekarang", True), ("Jadwalkan", False)]):
        r = box(d, 24 + i * 260, 318 + dy, 252, 48, PRIMARY_SOFT if on else SURFACE, 8, "Opsi " + lab, PRIMARY if on else LINE2)
        box(r, 14, 15, 18, 18, SURFACE, 9, "Radio", PRIMARY if on else LINE2)
        if on:
            box(r, 19, 20, 8, 8, PRIMARY, 4, "Titik radio")
        t(r, 44, 14, 200, lab, 14, INK, True)
    field(d, 24, 388 + dy, 512, "Catatan revisi (opsional)", "Perbarui foto fasilitas dan peminatan baru", hint="Tampil di riwayat revisi.")
    box(d, 0, 520 + dy, 560, 1, LINE, 0, "Garis")
    if conflict:
        btn(d, 156, 538 + dy, "Batal", "secondary", "BERANDA", w=84)
        btn(d, 248, 538 + dy, "Muat ulang", "secondary", "TERBIT", w=124, icon="history")
        btn(d, 380, 538 + dy, "Terbitkan sekarang", "disabled", w=156)
    else:
        btn(d, 252, 538, "Batal", "secondary", "BERANDA", w=84)
        btn(d, 344, 538, "Terbitkan sekarang", "primary", "TOAST", w=192, icon="send")


publish_dialog("TERBIT", "KP-08 · Dialog terbitkan perubahan", False)
publish_dialog("TERBIT-KONFLIK", "KP-08b · Dialog terbit: konflik revisi", True)

# ---------------------------------------------------------------- KP-09 riwayat
p = shell("RIWAYAT", "KP-09 · Riwayat revisi", ["Administrator", "Situs Publik", "Riwayat & Jadwal Terbit"], "Riwayat & Jadwal Terbit",
          "15 revisi terakhir disimpan. Memulihkan membuat revisi draft baru, tidak menimpa riwayat.", 780,
          "Nomor revisi tidak pernah dipakai ulang. Restore → salin snapshot ke draft, lalu perlu diterbitkan.")
c = card(p, 60, 252, 1320, 470, "Tabel revisi")
table_head(c, 0, 0, 1320, [(24, 100, "Revisi"), (140, 170, "Status"), (330, 400, "Catatan"), (760, 180, "Oleh"),
                           (960, 230, "Waktu"), (1200, 100, "Aksi")])
revs = [("#13", ("Dijadwalkan", "warning"), "Banner libur semester", "Operator TU", "Terbit 20 Des 2026, 06.00"),
        ("#12", ("Terbit · aktif", "success"), "Perbarui kontak dan jam layanan", "Admin Sekolah", "30 Nov 2026, 14.20"),
        ("#11", ("Arsip", "neutral"), "Tambah 2 foto galeri ZI", "Admin Sekolah", "27 Nov 2026, 10.02"),
        ("#10", ("Arsip", "neutral"), "Pemulihan dari #8", "Admin Sekolah", "25 Nov 2026, 16.45"),
        ("#9", ("Arsip", "neutral"), "Ganti gambar hero", "Operator TU", "25 Nov 2026, 09.30"),
        ("#8", ("Arsip", "neutral"), "Susunan awal beranda", "Admin Sekolah", "20 Nov 2026, 08.15")]
for i, (no, st, note, who, when) in enumerate(revs):
    ry = 41 + i * 56
    if i:
        row_line(c, 0, ry, 1320)
    cell(c, 24, 100, ry + 17, no, "center", 14, INK, True)
    badge(c, 140, ry + 17, *st, center=170)
    cell(c, 330, 400, ry + 17, note, "left")
    cell(c, 760, 180, ry + 17, who, "left", 14, MUTED)
    cell(c, 960, 230, ry + 17, when, "center", 14, MUTED)
    icon_btn(c, 1194, ry + 12, "eye", "Lihat isi revisi")
    if i == 0:
        icon_btn(c, 1234, ry + 12, "calendar-x", "Batalkan jadwal", "danger")
    elif i > 1:
        icon_btn(c, 1234, ry + 12, "undo-2", "Pulihkan ke draft", "secondary", "RESTORE")
t(c, 24, 394, 500, "Menampilkan 6 dari 15 revisi tersimpan", 12, MUTED)
btn(c, 1060, 380, "Sebelumnya", "secondary", w=116, h=32)
btn(c, 1184, 380, "Berikutnya", "secondary", w=116, h=32)

# ---------------------------------------------------------------- KP-10 restore confirm
p = shell("RESTORE", "KP-10 · Konfirmasi pulihkan revisi", ["Administrator", "Situs Publik", "Riwayat & Jadwal Terbit"],
          "Riwayat & Jadwal Terbit", "", 820, "Dialog konfirmasi di tengah. Aksi menimpa draft → disebut eksplisit.")
backdrop(p, 820)
d = box(p, 470, 200, 500, 320, SURFACE, 8, "Dialog konfirmasi", LINE)
tile(d, 24, 24, 40, "triangle-alert", WARNING, WARNING_SOFT, rad=20, name_hint="peringatan")
ct(d, 80, 26, 380, "Pulihkan revisi #9 ke draft?")
t(d, 80, 58, 396, "Draft saat ini (3 perubahan belum terbit) akan diganti isi revisi #9. Website belum berubah sampai Anda menerbitkan.",
  14, MUTED, lines=3)
box(d, 80, 154, 396, 60, "#f8fafc", 8, "Ringkas", LINE)
t(d, 96, 164, 370, "Revisi #9 · Ganti gambar hero · Operator TU", 12, INK, True)
t(d, 96, 186, 370, "25 Nov 2026, 09.30", 12, MUTED)
btn(d, 196, 252, "Batal", "secondary", "RIWAYAT", w=84)
btn(d, 288, 252, "Ya, pulihkan ke draft", "primary", "BERANDA", w=188, icon="undo-2")

# ---------------------------------------------------------------- KP-11 toast & state
p = shell("TOAST", "KP-11 · Umpan balik & keadaan", ["Administrator", "Situs Publik", "Halaman & section"],
          "Umpan balik & keadaan", "Toast, kosong, memuat, dan izin terbatas untuk editor konten.", 860,
          "Lembar state wajib dari standar UI: toast 4 jenis, skeleton, empty, read-only.")
for i, (icon, fg, bg, title, msg) in enumerate([
        ("circle-check", SUCCESS, SUCCESS_SOFT, "Revisi #13 diterbitkan", "Website sudah memakai perubahan terbaru."),
        ("info", INFO, INFO_SOFT, "Disimpan ke draft", "Belum tampil di website sampai diterbitkan."),
        ("triangle-alert", WARNING, WARNING_SOFT, "Item tanpa foto", "1 item fasilitas memakai placeholder tema."),
        ("circle-x", DANGER, DANGER_SOFT, "Gagal mengunggah foto", "Ukuran 3,4 MB melebihi batas 2 MB.")]):
    tb = box(p, 60 + (i % 2) * 450, 260 + (i // 2) * 92, 430, 76, SURFACE, 8, "Toast " + title, LINE)
    tile(tb, 16, 18, 40, icon, fg, bg, rad=20, name_hint=title)
    t(tb, 72, 14, 300, title, 14, INK, True)
    t(tb, 72, 38, 320, msg, 12, MUTED)
    ic(tb, 430 - 32, 14, "x", 16, MUTED)
c = card(p, 980, 260, 400, 168, "Skeleton")
t(c, 20, 18, 300, "Memuat section", 14, INK, True)
for i in range(3):
    box(c, 20, 56 + i * 32, 360 - i * 60, 20, "#e9edf3", 6, "Skeleton baris")
c = card(p, 60, 468, 650, 340, "Keadaan kosong")
t(c, 24, 20, 400, "Keadaan kosong · instalasi baru", 14, MUTED, True)
tile(c, 281, 64, 88, "inbox", PRIMARY_INK, PRIMARY_SOFT, rad=44, name_hint="kosong")
tc(c, 24, 176, 602, "Belum ada item fasilitas", 18, INK, True)
tc(c, 24, 208, 602, "Di website, section ini tampil dengan pesan 'Informasi fasilitas belum tersedia'.", 14, MUTED)
btn(c, 235, 256, "Tambah item pertama", "primary", "ITEM", w=180, icon="plus")
c = card(p, 730, 468, 650, 340, "Izin terbatas")
t(c, 24, 20, 600, "Izin terbatas · peran Operator tanpa izin terbit", 14, MUTED, True)
ro = box(c, 24, 56, 602, 72, "#f1f4f8", 8, "Banner read-only", LINE)
ic(ro, 16, 16, "lock", 16, SLATE)
t(ro, 42, 14, 540, "Anda dapat mengubah draft, tetapi penerbitan memerlukan Admin Sekolah.", 14, INK, True)
t(ro, 42, 38, 540, "Tombol Terbitkan dinonaktifkan dan dijelaskan, bukan disembunyikan.", 12, MUTED)
btn(c, 24, 152, "Terbitkan perubahan", "disabled", w=196, icon="send")
btn(c, 232, 152, "Minta persetujuan terbit", "secondary", w=224)
t(c, 24, 212, 600, "Otorisasi ditegakkan di server (policy); antarmuka hanya mengikuti.", 12, MUTED)

# ---------------------------------------------------------------- KP-12 katalog layanan
p = shell("KATALOG", "KP-12 · Katalog E-Layanan", ["Administrator", "Situs Publik", "Katalog E-Layanan"],
          "Katalog E-Layanan", "Buka/tutup layanan publik, urutan di menu, dan pesan saat ditutup.", 1010,
          "Langsung tayang (tanpa draft): simpan = berlaku. Tabel public_service_catalog. Layanan ditutup tetap bisa dilacak.")
ro = box(p, 60, 252, 1320, 44, INFO_SOFT, 8, "Info langsung tayang", "#bcd3f5")
ic(ro, 16, 14, "zap", 16, INFO)
t(ro, 40, 11, 1200, "Perubahan di halaman ini langsung tampil di website, tidak melalui draft dan penerbitan.", 14, INFO, True)
c = card(p, 60, 316, 1320, 620, "Tabel layanan")
table_head(c, 0, 0, 1320, [(56, 380, "Layanan"), (450, 190, "Grup"), (660, 200, "Status"), (880, 300, "Pesan saat ditutup"),
                           (1190, 110, "Aksi")])
svc = [("PTSP Online", "Persuratan & tamu", True, "—"), ("Surat dinas masuk", "Persuratan & tamu", True, "—"),
       ("Buku tamu", "Persuratan & tamu", True, "—"), ("Siap Lapor", "Persuratan & tamu", True, "—"),
       ("Surat izin siswa", "Siswa & alumni", True, "—"),
       ("Mutasi siswa", "Siswa & alumni", False, "Dibuka kembali awal semester genap."),
       ("Legalisir ijazah", "Siswa & alumni", True, "—"), ("Kelulusan & SKL", "Siswa & alumni", False, "Pengumuman kelulusan belum dibuka."),
       ("Perpustakaan", "Ketertiban & sarana", True, "—"), ("Kios presensi", "Ketertiban & sarana", True, "—")]
for i, (name, grp_, on, msg) in enumerate(svc):
    ry = 41 + i * 56
    if i:
        row_line(c, 0, ry, 1320)
    ic(c, 22, ry + 20, "grip-vertical", 16, FAINT)
    t(c, 56, ry + 8, 380, name, 14, INK, True)
    t(c, 56, ry + 30, 380, "/layanan/…", 12, FAINT)
    cell(c, 450, 190, ry + 17, grp_, "center", 14, MUTED)
    lab = "Dibuka" if on else "Ditutup"
    gx = 660 + (200 - (38 + 10 + badge_w(lab))) // 2
    switch(c, gx, ry + 17, on)
    badge(c, gx + 48, ry + 17, lab, "success" if on else "danger")
    cell(c, 880, 300, ry + 17, msg, "left", 14, INK if msg != "—" else FAINT)
    icon_btn(c, 1194, ry + 12, "pencil", "Ubah layanan")
    icon_btn(c, 1234, ry + 12, "external-link", "Buka halaman layanan")

# ---------------------------------------------------------------- KP-13 video
p = shell("VIDEO", "KP-13 · Galeri video", ["Administrator", "Situs Publik", "Video"],
          "Galeri video", "Video YouTube yang tampil di /galeri/video.", 700,
          "Langsung tayang (tanpa draft). Tabel public_videos. ID YouTube divalidasi dari URL; satu video unggulan.")
for i, (lab, active) in enumerate([("Album foto", False), ("Video", True)]):
    wd = int(est(lab, 14, True) + 36)
    b = box(p, 60 + i * 124, 252, wd, 36, PRIMARY_SOFT if active else SURFACE, 18, "Tab " + lab, None if active else LINE2)
    tc(b, 0, 8, wd, lab, 14, PRIMARY_INK if active else MUTED, True)
btn(p, 1224, 252, "Tambah video", "primary", "VIDEO-FORM", w=156, icon="plus")
for i, (title, date, feat, vis) in enumerate([("Upacara Hari Guru Nasional", "25 Nov 2026", True, True),
                                              ("Pentas seni akhir semester", "12 Nov 2026", False, True),
                                              ("Profil sekolah 2026", "2 Okt 2026", False, True),
                                              ("Lomba kebersihan kelas", "18 Sep 2026", False, False)]):
    x = 60 + i * 335
    k = card(p, x, 316, 315, 322, "Kartu video")
    th = box(k, 0, 0, 315, 178, "#1e293b", 0, "Thumbnail", image=True, zoom=[1.0, 1.7, 2.4, 1.3][i])
    pl = box(th, 133, 64, 50, 50, OVERLAY, 25, "Ikon putar", alpha=0.7)
    ic(pl, 14, 14, "play", 22, "#ffffff")
    if feat:
        badge(th, 12, 12, "Unggulan", "info")
    t(k, 16, 192, 284, title, 14, INK, True)
    t(k, 16, 216, 284, date, 12, MUTED)
    box(k, 16, 250, 283, 1, LINE, 0, "Garis")
    switch(k, 16, 270, vis, "Tampil" if vis else "Disembunyikan")
    icon_btn(k, 224, 265, "pencil", "Ubah video", "secondary", "VIDEO-FORM")
    icon_btn(k, 264, 265, "trash-2", "Hapus video", "danger", "HAPUS")
p = shell("VIDEO-FORM", "KP-13b · Dialog tambah video", ["Administrator", "Situs Publik", "Video"], "Galeri video", "", 880)
backdrop(p, 880)
d = dialog_frame(p, 440, 110, 560, 540, "Tambah video", "VIDEO")
yy = field(d, 24, 72, 512, "Tautan YouTube", "https://youtu.be/dQw4w9", required=True, hint="ID terdeteksi: dQw4w9 · judul diambil otomatis bila kosong.")
yy = field(d, 24, yy, 512, "Judul", "Upacara Hari Guru Nasional", required=True)
yy = field(d, 24, yy, 512, "Tanggal kegiatan", "25/11/2026")
switch(d, 24, yy, True, "Jadikan video unggulan")
switch(d, 24, yy + 36, True, "Tampilkan di website")
box(d, 0, 464, 560, 1, LINE, 0, "Garis")
btn(d, 276, 482, "Batal", "secondary", "VIDEO", w=84)
btn(d, 368, 482, "Simpan", "primary", "VIDEO", w=120)

# ---------------------------------------------------------------- KP-14 identitas
p = shell("IDENTITAS", "KP-14 · Pengaturan › Profil Sekolah (identitas & tema)", ["Administrator", "Pengaturan", "Profil Sekolah"],
          "Profil Sekolah", "Data sekolah yang dipakai di seluruh website, kop surat, dan dokumen.", 1250,
          "Tetap di Pengaturan (dipakai juga kop surat/dokumen). Instalasi baru: nama belum diisi (galat inline). Memuat instansi induk dan lokasi jadwal sholat. SEO pindah ke tab editor halaman (KP-15).",
          school=None, active_menu="Pengaturan")
tx = 60
for lab, active in [("Identitas", True), ("Kontak & lokasi", False), ("Tema", False)]:
    wd = int(est(lab, 14, True) + 36)
    b = box(p, tx, 252, wd, 36, PRIMARY_SOFT if active else SURFACE, 18, "Tab " + lab, None if active else LINE2)
    tc(b, 0, 8, wd, lab, 14, PRIMARY_INK if active else MUTED, True)
    tx += wd + 10
c = card(p, 60, 316, 860, 900, "Form identitas")
ct(c, 24, 20, 600, "Identitas sekolah")
yy = grp(c, 24, 62, 812, "Data sekolah")
y0 = yy
yy = field(c, 24, yy, 520, "Nama sekolah", "", placeholder=True, required=True, error="Nama sekolah wajib diisi sebelum disimpan.")
field(c, 564, y0, 272, "NPSN", "Belum diisi", placeholder=True)
y1 = yy
yy = field(c, 24, yy, 400, "Jenjang", "SMA / MA", kind="select")
field(c, 444, y1, 392, "Status & akreditasi", "Negeri · A", kind="select")
yy = field(c, 24, yy, 812, "Instansi induk (opsional)", "Nama instansi induk", placeholder=True,
           hint="Kosongkan bila tidak ingin ditampilkan. Dipakai di header, footer, dan kop surat.")
yy = grp(c, 24, yy + 4, 812, "Pimpinan & profil")
yy = field(c, 24, yy, 400, "Nama kepala sekolah", "Belum diisi", placeholder=True)
yy = field(c, 24, yy, 812, "Visi", "", placeholder=True, h=64)
yy = field(c, 24, yy, 812, "Sambutan kepala sekolah", "", placeholder=True, h=88,
           hint="Tampil di section Sambutan beranda. Kosong → section menampilkan pesan netral.")
yy = grp(c, 24, yy + 4, 812, "Logo & favicon")
for i, (lab, size) in enumerate([("Logo", "PNG/SVG · min. 256 px"), ("Favicon", "PNG persegi · 512 px")]):
    lg = box(c, 24 + i * 412, yy, 400, 88, "#f8fafc", 8, "Unggah " + lab, LINE2)
    tile(lg, 16, 16, 56, "image-plus", PRIMARY_INK, PRIMARY_SOFT, rad=8, name_hint=lab)
    t(lg, 88, 18, 220, lab + " belum diunggah", 14, INK, True)
    t(lg, 88, 42, 220, size, 12, MUTED)
    btn(lg, 296, 26, "Unggah", "secondary", w=88, h=32)
yy += 108
btn(c, 24, yy, "Simpan identitas", "primary", w=172)
nodes[str(c)]["height"] = yy + 60
nodes[str(p)]["height"] = yy + 316 + 100
side = card(p, 940, 316, 440, 530, "Kelengkapan")
ct(side, 20, 18, 400, "Kelengkapan profil")
t(side, 20, 56, 200, "2 dari 7 lengkap", 14, MUTED, True)
box(side, 20, 84, 400, 8, SLATE_SOFT, 4, "Bilah progres")
box(side, 20, 84, 114, 8, PRIMARY, 4, "Progres")
for i, (lab, state, tag) in enumerate([("Nama sekolah", "wajib", "Wajib diisi"), ("Logo", "belum", "Disarankan"),
                                       ("Alamat & kontak", "belum", "Disarankan"), ("Kepala sekolah", "belum", "Disarankan"),
                                       ("Lokasi jadwal sholat", "belum", "Opsional"), ("Tema warna", "ok", "Lengkap"),
                                       ("Hero beranda", "ok", "Lengkap")]):
    ry = 112 + i * 44
    icon, color = {"wajib": ("circle-alert", DANGER), "belum": ("circle", FAINT), "ok": ("circle-check", SUCCESS)}[state]
    ic(side, 20, ry + 2, icon, 16, color)
    t(side, 46, ry, 250, lab, 14, INK, state != "ok")
    cell(side, 250, 170, ry + 1, tag, "right", 12, DANGER if state == "wajib" else MUTED, state == "wajib")
t(side, 20, 428, 400, "Nama sekolah wajib diisi. Item lainnya boleh menyusul.", 12, MUTED, lines=2)
loc = card(p, 940, 866, 440, 250, "Jadwal sholat")
ct(loc, 20, 18, 400, "Lokasi jadwal sholat")
field(loc, 20, 56, 400, "Kota / kabupaten", "Cari kota…", placeholder=True, kind="select",
      hint="Belum diatur → widget disembunyikan bagi pengunjung.")
switch(loc, 20, 196, False, "Tampilkan widget jadwal sholat")

# ---------------------------------------------------------------- KP-15 SEO
p = shell("SEO", "KP-15 · SEO per halaman (tab di editor halaman)", ["Administrator", "Situs Publik", "Halaman & section", "SEO"],
          "SEO halaman", "Judul tab dan deskripsi yang muncul di hasil pencarian & pratinjau tautan.", 1000,
          "Di aplikasi: tab 'SEO' pada editor tiap halaman (page=<slug>, key=seo, type=seo). Daftar kiri hanya pintasan antarhalaman. Ikut draft/terbit.")
c = card(p, 60, 252, 360, 700, "Daftar halaman SEO")
for i, lab in enumerate(["Beranda", "Profil sekolah", "Berita", "Galeri", "Prestasi", "E-Layanan", "PTSP Online", "Perpustakaan", "PPDB", "Kontak"]):
    r = box(c, 12, 12 + i * 56, 336, 48, PRIMARY_SOFT if i == 0 else SURFACE, 6, "SEO · " + lab)
    t(r, 14, 14, 200, lab, 14, PRIMARY_INK if i == 0 else INK, True)
    bw = badge_w("Default" if i else "Diubah")
    badge(r, 336 - 14 - bw, 13, "Default" if i else "Diubah", "neutral" if i else "warning")
c = card(p, 440, 252, 940, 700, "Form SEO")
ct(c, 24, 20, 600, "SEO · Beranda")
yy = field(c, 24, 60, 892, "Judul tab", "SMA Nusantara — Informasi & Layanan Digital", hint="44 / 60 karakter")
yy = field(c, 24, yy, 892, "Deskripsi", "Profil, berita, dan layanan digital SMA Nusantara: PTSP, legalisir, mutasi, dan pelacakan berkas.", h=64,
           hint="104 / 160 karakter")
t(c, 24, yy, 300, "Gambar pratinjau tautan", 14, INK, True)
box(c, 24, yy + 26, 240, 126, PRIMARY_SOFT, 8, "OG image", image=True)
t(c, 284, yy + 62, 400, "Kosong → memakai gambar hero.", 12, MUTED)
yy += 172
t(c, 24, yy, 300, "Pratinjau hasil pencarian", 14, INK, True)
serp = box(c, 24, yy + 26, 892, 112, "#f8fafc", 8, "Pratinjau pencarian", LINE)
t(serp, 20, 14, 800, "smanusantara.sch.id", 12, SUCCESS)
t(serp, 20, 34, 800, "SMA Nusantara — Informasi & Layanan Digital", 18, "#1a0dab")
t(serp, 20, 64, 840, "Profil, berita, dan layanan digital SMA Nusantara: PTSP, legalisir, mutasi, dan pelacakan berkas.", 12, MUTED)
btn(c, 24, yy + 162, "Simpan ke draft", "primary", w=150)

# ---------------------------------------------------------------- KP-16 hapus confirm + KP-17 tambah section
p = shell("HAPUS", "KP-16 · Konfirmasi hapus item", ["Administrator", "Situs Publik", "Beranda", "Fasilitas"],
          "Section: Fasilitas", "", 820, "Dialog destruktif. Hapus masuk draft sehingga masih bisa dibatalkan sebelum terbit.")
backdrop(p, 820)
d = box(p, 470, 220, 500, 236, SURFACE, 8, "Dialog hapus", LINE)
tile(d, 24, 24, 40, "trash-2", DANGER, DANGER_SOFT, rad=20, name_hint="bahaya")
ct(d, 80, 26, 380, "Hapus item 'Lab komputer'?")
t(d, 80, 58, 396, "Item dihapus dari draft. Pengunjung masih melihatnya sampai perubahan diterbitkan. Foto ikut dihapus setelah terbit.",
  14, MUTED, lines=3)
btn(d, 244, 170, "Batal", "secondary", "FASILITAS", w=84)
btn(d, 336, 170, "Hapus item", "danger", "FASILITAS", w=140, icon="trash-2")

p = shell("TAMBAH-SECTION", "KP-17 · Tambah section", ["Administrator", "Situs Publik", "Beranda"], "Beranda", "", 900,
          "Hanya jenis section dari katalog yang tersedia (tidak bebas HTML). Section data otomatis hanya bisa ditambah sekali.")
backdrop(p, 900)
d = dialog_frame(p, 360, 100, 720, 690, "Tambah section ke Beranda", "BERANDA")
kinds = [("Kartu dengan foto", "Fasilitas, program, ekstrakurikuler", "Konten manual", True, "image"),
         ("Daftar poin", "Komitmen, nilai, keunggulan", "Konten manual", True, "list-checks"),
         ("Teks & gambar", "Sejarah, sambutan tambahan", "Konten manual", True, "file-text"),
         ("Statistik angka", "Jumlah siswa, GTK, rombel", "Data otomatis", True, "chart-column"),
         ("Berita terbaru", "Sudah ada di halaman ini", "Data otomatis", False, "newspaper"),
         ("Galeri terbaru", "Sudah ada di halaman ini", "Data otomatis", False, "images")]
for i, (lab, desc, src, ok, glyph) in enumerate(kinds):
    x, y = 24 + (i % 2) * 344, 72 + (i // 2) * 112
    k = box(d, x, y, 328, 100, SURFACE if ok else "#f4f6f9", 8, "Jenis · " + lab, PRIMARY if i == 0 else LINE)
    fg, bg, _ = SRC[src]
    tile(k, 14, 14, 40, glyph, fg if ok else FAINT, bg if ok else "#e9edf3", name_hint=lab)
    t(k, 66, 12, 250, lab, 14, INK if ok else FAINT, True)
    t(k, 66, 36, 250, desc, 12, MUTED)
    t(k, 66, 66, 200, src, 12, fg if ok else FAINT, True)
    if not ok:
        badge(k, 328 - 14 - badge_w("Sudah dipakai"), 66, "Sudah dipakai", "neutral")
yy = field(d, 24, 424, 672, "Judul section", "Ekstrakurikuler", required=True)
box(d, 0, 596, 720, 1, LINE, 0, "Garis")
btn(d, 440, 614, "Batal", "secondary", "BERANDA", w=84)
btn(d, 532, 614, "Tambah section", "primary", "BERANDA", w=164, icon="plus")

# ---------------------------------------------------------------- KP-18/19 ponsel
p = board("M-BERANDA", "KP-18 · Editor Beranda (ponsel)", 1440, w=390,
          note="Topbar ringkas + hamburger. Baris section jadi kartu; urutan via tombol ↑/↓ (seret dinonaktifkan di sentuh kecil). Target sentuh 44 px; bar draft menempel di bawah layar.")
top = box(p, 0, 0, 390, 60, SURFACE, 0, "Topbar ponsel")
box(top, 0, 59, 390, 1, LINE, 0, "Garis")
icon_btn(top, 16, 8, "menu", "Buka menu", target="MENU", size=44)
t(top, 72, 19, 220, "Situs Publik", 16, INK, True)
box(top, 338, 13, 34, 34, GOLD, 17, "Avatar")
tc(top, 338, 21, 34, "AS", 12, DEEP, weight="Bold")
t(p, 16, 72, 360, "Halaman & section  /  Beranda", 14, MUTED)
t(p, 16, 98, 360, "Beranda", 24, INK, True)
for i, (name, src, info, visible, target) in enumerate(sections[:8]):
    ry = 148 + i * 144
    r = box(p, 16, ry, 358, 136, SURFACE if visible else "#f4f6f9", 8, "Section · " + name,
            PRIMARY if i == 7 else LINE)
    if i in CHANGED:
        box(r, 0, 0, 3, 136, "#d97706", 0, "Penanda diubah")
    fg, bg, glyph = SRC[src]
    tile(r, 14, 12, 32, glyph, fg if visible else FAINT, bg if visible else "#e9edf3", name_hint=src)
    t(r, 58, 8, 230, name, 14, INK if visible else FAINT, True)
    src_line(r, 58, 30, src, "")
    t(r, 58, 50, 290, info, 12, MUTED)
    switch(r, 306, 14, visible)
    if i in CHANGED:
        badge(r, 124, 91, "Diubah", "warning")
    elif not visible:
        badge(r, 124, 91, "Disembunyikan", "neutral")
    icon_btn(r, 14, 80, "arrow-up", "Naikkan", size=44)
    icon_btn(r, 66, 80, "arrow-down", "Turunkan", size=44)
    icon_btn(r, 300, 80, "pencil", "Ubah", "secondary", "M-ITEM", size=44)
t(p, 16, 1308, 358, "5 section lainnya di bawah…", 12, MUTED)
sb = box(p, 0, 1348, 390, 92, WARNING_SOFT, 0, "Bar draft (menempel di bawah)", WARNING_LINE)
t(sb, 16, 10, 320, "Draft · 3 perubahan belum terbit", 14, WARNING, True)
btn(sb, 16, 36, "Pratinjau", "secondary", "PRATINJAU-M", w=120, h=44, icon="eye")
btn(sb, 144, 36, "Terbitkan", "primary", "TERBIT", w=230, h=44, icon="send")

p = board("M-ITEM", "KP-19 · Ubah item (ponsel, sheet)", 900, w=390,
          note="Dialog menjadi bottom sheet penuh di ponsel. Tombol aksi menempel di bawah (44 px).")
backdrop_m = box(p, 0, 0, 390, 900, OVERLAY, 0, "Backdrop", alpha=0.55)
sh = box(p, 0, 70, 390, 830, SURFACE, 16, "Bottom sheet")
box(sh, 171, 10, 48, 5, LINE2, 3, "Handle")
ct(sh, 20, 30, 300, "Ubah item fasilitas")
icon_btn(sh, 330, 22, "x", "Tutup", target="M-BERANDA", size=40)
yy = field(sh, 20, 80, 350, "Nama", "Lab komputer", required=True, h=44)
yy = field(sh, 20, yy, 350, "Deskripsi singkat", "Ruang praktik TIK dengan 36 unit komputer.", h=74)
t(sh, 20, yy, 300, "Foto", 14, INK, True)
up = box(sh, 20, yy + 26, 350, 110, "#f8fafc", 8, "Unggah", LINE2)
ic(up, 163, 18, "upload", 24, PRIMARY_INK)
tc(up, 0, 52, 350, "Ambil foto atau pilih berkas", 14, INK, True)
tc(up, 0, 76, 350, "maks. 2 MB", 12, MUTED)
switch(sh, 20, yy + 158, True, "Tampilkan item ini")
box(sh, 0, 730, 390, 1, LINE, 0, "Garis")
btn(sh, 20, 746, "Batal", "secondary", "M-BERANDA", w=110, h=44)
btn(sh, 142, 746, "Simpan ke draft", "primary", "M-BERANDA", w=228, h=44)

# ---------------------------------------------------------------- KP-20 state interaksi
p = shell("STATE", "KP-20 · State interaksi komponen", ["Administrator", "Situs Publik", "Halaman & section"],
          "State interaksi", "Hover, fokus, ditekan, memuat, dan nonaktif untuk komponen editor konten.", 920,
          "Hover/pressed 150 ms ease-out; focus-visible ring 2 px primary offset 2 px; kartu yang bisa diklik naik 1–2 px; hormati prefers-reduced-motion.")
c = card(p, 60, 252, 640, 300, "State tombol")
ct(c, 24, 18, 400, "Tombol")
for i, (lab, fill, ink, ring, spin) in enumerate([("Default", PRIMARY, SURFACE, False, False), ("Hover", PRIMARY_HOVER, SURFACE, False, False),
                                                  ("Fokus", PRIMARY, SURFACE, True, False), ("Ditekan", PRIMARY_PRESSED, SURFACE, False, False),
                                                  ("Memuat", PRIMARY, SURFACE, False, True), ("Nonaktif", "#e9edf3", FAINT, False, False)]):
    x, y = 24 + (i % 3) * 200, 64 + (i // 3) * 112
    t(c, x, y, 160, lab, 12, MUTED, True)
    if ring:
        box(c, x - 4, y + 22, 168, 44, SURFACE, 8, "Ring fokus", PRIMARY)
    b = box(c, x, y + 26, 160, 36, fill, 6, "Tombol · " + lab)
    if spin:
        ic(b, 14, 10, "loader-circle", 16, ink)
        t(b, 38, 8, 110, "Menyimpan…", 14, ink, True)
    else:
        tc(b, 0, 8, 160, "Simpan ke draft", 14, ink, True)
c = card(p, 720, 252, 660, 300, "State tombol ikon")
ct(c, 24, 18, 400, "Tombol ikon")
for i, (lab, fill, stroke, ink, ring) in enumerate([("Default", SURFACE, LINE2, "#334155", False), ("Hover", "#f1f5f9", LINE2, INK, False),
                                                    ("Fokus", SURFACE, LINE2, "#334155", True), ("Ditekan", "#e2e8f0", LINE2, INK, False),
                                                    ("Nonaktif", "#f4f6f9", LINE, FAINT, False), ("Hapus · hover", DANGER_SOFT, "#f1c2bd", DANGER, False)]):
    x, y = 24 + (i % 3) * 200, 64 + (i // 3) * 112
    t(c, x, y, 180, lab, 12, MUTED, True)
    if ring:
        box(c, x - 4, y + 22, 44, 44, SURFACE, 8, "Ring fokus", PRIMARY)
    b = box(c, x, y + 26, 36, 36, fill, 6, "Ikon · " + lab, stroke)
    ic(b, 10, 10, "trash-2" if "Hapus" in lab else "pencil", 16, ink)
    if lab == "Default":
        tooltip(c, x + 44, y + 30, "Ubah item")
c = card(p, 60, 572, 1320, 300, "State baris section")
ct(c, 24, 18, 500, "Baris section")
for i, (lab, border, bg, lift, ring) in enumerate([("Default", LINE, SURFACE, False, False), ("Hover · naik 1–2 px + bayangan", LINE2, "#fbfdfc", True, False),
                                                   ("Fokus keyboard", LINE, SURFACE, False, True), ("Terpilih", PRIMARY, "#f3faf7", False, False)]):
    x, y = 24 + (i % 2) * 650, 64 + (i // 2) * 112
    t(c, x, y, 500, lab, 12, MUTED, True)
    if ring:
        box(c, x - 4, y + 20, 618, 72, SURFACE, 10, "Ring fokus", PRIMARY)
    if lift:
        box(c, x + 2, y + 30, 610, 64, "#cfd8e3", 8, "Bayangan", alpha=0.7)
    r = box(c, x, y + (24 if lift else 26), 610, 64, bg, 8, "Baris · " + lab, border)
    ic(r, 14, 24, "grip-vertical", 16, FAINT)
    fg, tbg, glyph = SRC["Konten manual"]
    tile(r, 40, 16, 32, glyph, fg, tbg, name_hint="manual")
    t(r, 88, 10, 300, "Fasilitas", 14, INK, True)
    src_line(r, 88, 34, "Konten manual", "4 item · 1 tanpa foto")
    switch(r, 450, 21, True)
    icon_btn(r, 506, 16, "arrow-up", "Naikkan")
    icon_btn(r, 546, 16, "pencil", "Ubah")

# ---------------------------------------------------------------- tulis dokumen
for number, key in links:
    if key not in boards:
        raise ValueError(f"tujuan tidak dikenal: {key}")
    nodes[str(number)]["interactions"] = [{"trigger": {"type": "onClick"},
                                           "actions": [{"type": "navigate", "dest": boards[key]}],
                                           "transition": {"type": "instant"}, "duration_ms": 300, "easing": "easeOut"}]
for key, name in [("MENU", "Navigasi Situs Publik"), ("HALAMAN", "Edit section → terbit"),
                  ("RIWAYAT", "Riwayat & pulihkan"), ("M-BERANDA", "Editor ponsel")]:
    page["flows"].append({"name": name, "start": boards[key], "description": ""})
document = dict(base, name="School Suite · Panel Admin Situs Publik (ADR-0012)", nodes=nodes,
                next_id=len(nodes) + 1, imageIndex=photo_index)
with ZipFile(ROOT / "school-suite-konten-publik.figcraft", "w", ZIP_DEFLATED) as out:
    out.writestr("document.json", json.dumps(document, ensure_ascii=False))
    out.writestr("images/" + photo["image"], photo_bytes)

# ---------------------------------------------------------------- pratinjau HTML (memuat PNG hasil export)
order = list(boards)
options = "".join(f'<option value="{k}">{html.escape(nodes[str(boards[k])]["name"])}</option>' for k in order)
hotspots = {}
for number, key in links:
    n = nodes[str(number)]
    x, y = n["transform"][4:]
    parent = n["parent"]
    while str(parent) in nodes and nodes[str(parent)]["parent"] != 1:
        px, py = nodes[str(parent)]["transform"][4:]
        x, y = x + px, y + py
        parent = nodes[str(parent)]["parent"]
    owner = next(k for k, v in boards.items() if v == parent)
    hotspots.setdefault(owner, []).append([x, y, n["width"], n["height"], key, n["name"]])
meta = {k: {"title": nodes[str(boards[k])]["name"], "w": nodes[str(boards[k])]["width"],
            "h": nodes[str(boards[k])]["height"], "note": notes[k], "links": hotspots.get(k, [])} for k in order}
(ROOT / "index.html").write_text("""<!doctype html><html lang="id"><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>Mockup · Panel Admin Situs Publik</title>
<style>*{box-sizing:border-box}body{margin:0;background:#e6ece9;color:#141c2b;font-family:"Plus Jakarta Sans",system-ui,sans-serif}
header{position:sticky;top:0;z-index:2;background:#0f172a;color:#fff;padding:10px 20px;display:flex;gap:16px;align-items:center;flex-wrap:wrap}
select{padding:7px;border-radius:7px;max-width:100%}#note{font-size:13px;color:#cbd5e1;flex:1 1 360px}
main{padding:20px;overflow:auto}#stage{position:relative;margin:auto;box-shadow:0 12px 40px #0f172a33}
#stage img{display:block;width:100%;height:auto}#stage a{position:absolute;border-radius:6px}
#stage a:hover,#stage a:focus-visible{outline:3px solid #f59e0b;outline-offset:1px}</style>
<header><strong>Panel Admin · Situs Publik</strong><label>Artboard <select id="pick">""" + options + """</select></label><span id="note"></span></header>
<main><div id="stage"></div></main>
<script>const M=""" + json.dumps(meta, ensure_ascii=False) + """;const pick=document.getElementById('pick'),stage=document.getElementById('stage'),note=document.getElementById('note');
function show(){const k=M[location.hash.slice(1)]?location.hash.slice(1):'MENU',m=M[k];pick.value=k;note.textContent=m.note;stage.style.width=m.w+'px';
stage.innerHTML='<img alt="'+m.title+'" src="png/'+k+'.png">'+m.links.map(l=>'<a href="#'+l[4]+'" title="'+l[5]+'" style="left:'+l[0]+'px;top:'+l[1]+'px;width:'+l[2]+'px;height:'+l[3]+'px"></a>').join('');scrollTo(0,0)}
pick.onchange=()=>location.hash=pick.value;onhashchange=show;show()</script></html>""", encoding="utf-8")
print(f"{len(boards)} artboard | {len(nodes)} layer | {len(links)} tautan")

# Peta key artboard → judul, dipakai skrip export PNG (lihat README).
(ROOT / "boards.json").write_text(json.dumps({k: nodes[str(v)]["name"] for k, v in boards.items()},
                                             ensure_ascii=False, indent=1), encoding="utf-8")
