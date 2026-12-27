#!/usr/bin/env python3
"""Rakit sumber.html menjadi index.html mandiri (fon dan foto disematkan). Perlu ImageMagick."""
import base64
import pathlib
import subprocess

SINI = pathlib.Path(__file__).resolve().parent
AKAR = SINI.parents[2]


def data(jenis: str, isi: bytes) -> str:
    return f"data:{jenis};base64,{base64.b64encode(isi).decode()}"


def foto(nama: str, lebar: int) -> str:
    berkas = AKAR / "public/images/landing" / nama
    hasil = subprocess.run(
        ["magick", str(berkas), "-resize", f"{lebar}x", "-strip", "-quality", "76", "jpg:-"],
        check=True, capture_output=True,
    )
    return data("image/jpeg", hasil.stdout)


fon = (AKAR / "resources/fonts/plus-jakarta-sans-latin-wght-normal.woff2").read_bytes()
ganti = {
    "{{FONT}}": data("font/woff2", fon),
    "{{FOTO_HERO}}": foto("tree-planting.png", 1200),
    "{{FOTO_LAB}}": foto("science-lab.png", 900),
}
html = (SINI / "sumber.html").read_text()
for kunci, nilai in ganti.items():
    html = html.replace(kunci, nilai)
(SINI / "index.html").write_text(html)
print(f"index.html {len(html) // 1024} KB")
