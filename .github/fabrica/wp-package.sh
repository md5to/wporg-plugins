#!/usr/bin/env bash
# Fábrica MD5TO — empaqueta un plugin (o theme) de WordPress: php -l + zip gratis (sin pro/) + zip Pro.
# Uso: wp-package.sh <carpeta> <salida>   → <salida>/<slug>-v<ver>.zip y <slug>-pro-v<ver>.zip (si hay pro/)
set -euo pipefail
src="${1%/}"; out="$2"; slug=$(basename "$src"); mkdir -p "$out"; out=$(cd "$out" && pwd)
ver=$(grep -m1 -iE '^ *Stable tag:' "$src/readme.txt" 2>/dev/null | sed -E 's/.*: *//; s/\r//') || true
[ -n "${ver:-}" ] || ver=$(grep -m1 -iE '^[ *]*Version:' "$src"/*.php "$src/style.css" 2>/dev/null | head -1 | sed -E 's/.*Version: *//; s/\r//')
[ -n "${ver:-}" ] || { echo "::error::$slug: no encontré la versión (Stable tag en readme.txt o Version: en el encabezado)"; exit 1; }
# 1) Sintaxis PHP
bad=0; while IFS= read -r f; do php -l "$f" >/dev/null 2>&1 || { php -l "$f"; bad=1; }; done < <(find "$src" -name '*.php')
[ $bad -eq 0 ] || { echo "::error::$slug: errores de PHP"; exit 1; }
# 2) Zips
tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT
EXC=(--exclude '.wordpress-org' --exclude '*.zip' --exclude 'README.md' --exclude 'SALES.md' --exclude 'LEEME.md' --exclude '.git*' --exclude '.DS_Store' --exclude 'node_modules' --exclude 'tests' --exclude 'phpcs.xml*')
mkdir -p "$tmp/free/$slug" "$tmp/pro/$slug"
rsync -a "${EXC[@]}" --exclude 'pro' "$src/" "$tmp/free/$slug/"
(cd "$tmp/free" && zip -qr9 "$out/$slug-v$ver.zip" "$slug")
echo "📦 $out/$slug-v$ver.zip"
if [ -d "$src/pro" ]; then
  rsync -a "${EXC[@]}" "$src/" "$tmp/pro/$slug/"
  (cd "$tmp/pro" && zip -qr9 "$out/$slug-pro-v$ver.zip" "$slug")
  echo "📦 $out/$slug-pro-v$ver.zip"
fi
echo "$ver" > "$out/$slug.version"
