#!/bin/sh
# Copia diaria de la base y los archivos subidos. Conserva 14 días.
# ponytail: se guarda en el mismo servidor; llevar una copia fuera cuando haya dónde.
set -eu
cd "$(dirname "$0")/.."
dest=${1:-/var/backups/cgp}
umask 077
mkdir -p "$dest"
f=$(date +%F-%H%M)
docker compose -f compose.prod.yml exec -T db pg_dump -U cgp -Fc cgp > "$dest/base-$f.dump.tmp"
docker compose -f compose.prod.yml exec -T app tar -C /app/storage -cz app > "$dest/archivos-$f.tar.gz.tmp"
mv "$dest/base-$f.dump.tmp" "$dest/base-$f.dump"
mv "$dest/archivos-$f.tar.gz.tmp" "$dest/archivos-$f.tar.gz"
find "$dest" -type f -mtime +14 -delete
