#!/usr/bin/env bash
# Fábrica MD5TO — sube un plugin APROBADO a wordpress.org por SVN (versión gratis, sin pro/).
# Uso: wp-svn-deploy.sh <carpeta>   Env: SVN_USERNAME, SVN_PASSWORD. No borra archivos de trunk (solo avisa).
set -euo pipefail
src="$(cd "${1%/}" && pwd)"; slug=$(basename "$src")
: "${SVN_USERNAME:?Falta el secret SVN_USERNAME}"; : "${SVN_PASSWORD:?Falta el secret SVN_PASSWORD}"
ver=$(grep -m1 -iE '^ *Stable tag:' "$src/readme.txt" | sed -E 's/.*: *//; s/\r//')
URL="https://plugins.svn.wordpress.org/$slug"; W=$(mktemp -d)
svn checkout -q --depth immediates "$URL" "$W/svn" || { echo "::error::$slug no existe en wordpress.org (¿aún no aprobado?)"; exit 1; }
svn update -q --set-depth infinity "$W/svn/trunk" "$W/svn/assets" 2>/dev/null || svn update -q --set-depth infinity "$W/svn/trunk"
mkdir -p "$W/svn/assets"
rsync -a --exclude '.wordpress-org' --exclude '*.zip' --exclude 'README.md' --exclude 'SALES.md' --exclude 'LEEME.md' \
      --exclude '.git*' --exclude '.DS_Store' --exclude 'pro' --exclude '.svn' "$src/" "$W/svn/trunk/"
[ -d "$src/.wordpress-org" ] && rsync -a --exclude '.svn' "$src/.wordpress-org/" "$W/svn/assets/"
# Avisar (sin borrar) de archivos viejos en trunk que ya no están en el repo
old=$(cd "$W/svn/trunk" && find . -type f -not -path '*/.svn/*' | while read -r f; do [ -e "$src/$f" ] || echo "$f"; done)
[ -z "$old" ] || { echo "::warning::$slug: en trunk hay archivos que ya no están en el repo (no se borraron):"; echo "$old"; }
cd "$W/svn"
svn add --force trunk assets -q
[ -n "$(svn status)" ] || { echo "Sin cambios para $slug"; exit 0; }
if svn ls "$URL/tags/$ver" >/dev/null 2>&1; then echo "::warning::El tag $ver ya existe: solo se actualiza trunk (sube el Stable tag para publicar versión nueva)"; else svn cp -q trunk "tags/$ver"; fi
for f in assets/*.png assets/*.jpg; do [ -e "$f" ] && svn propset -q svn:mime-type "image/${f##*.}" "$f" ; done 2>/dev/null || true
svn commit -q -m "Fábrica MD5TO: $slug $ver" --username "$SVN_USERNAME" --password "$SVN_PASSWORD" --non-interactive --no-auth-cache
echo "✅ $slug $ver publicado en wordpress.org"
