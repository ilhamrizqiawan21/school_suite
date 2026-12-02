#!/usr/bin/env bash
# Export setiap artboard ke png/<KEY>.png untuk pratinjau index.html.
set -euo pipefail
cd "$(dirname "$0")"
rm -rf png .export && figcraft-cli export --out .export school-suite-konten-publik.figcraft >/dev/null
mkdir -p png
python3 -I - <<'PY'
import json, pathlib, re
boards = json.loads(pathlib.Path("boards.json").read_text())
for key, title in boards.items():
    name = re.sub(r'[/:]', '_', title) + ".png"
    pathlib.Path(".export", name).rename(pathlib.Path("png", key + ".png"))
PY
rm -rf .export
ls png | wc -l
