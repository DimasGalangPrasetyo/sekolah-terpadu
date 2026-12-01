#!/usr/bin/env bash
# Memulihkan cadangan terenkripsi ke basis data TUJUAN. Untuk uji pemulihan bulanan gunakan basis data uji,
# BUKAN basis data produksi. Lihat docs/guides/BACKUP_PEMULIHAN.md.
#
# Pemakaian:  restore-db.sh <berkas-cadangan.sql.gz.gpg> <nama_db_tujuan> [--izinkan-timpa]
set -Eeuo pipefail
umask 077

FILE="${1:-}"; TARGET="${2:-}"; FORCE="${3:-}"
[ -n "$FILE" ] && [ -n "$TARGET" ] || { echo "Pemakaian: $0 <cadangan.sql.gz.gpg> <db_tujuan> [--izinkan-timpa]" >&2; exit 2; }
[ -r "$FILE" ] || { echo "Berkas tidak terbaca: $FILE" >&2; exit 1; }

CONFIG="${BACKUP_CONFIG:-/etc/sekolah-terpadu/backup.env}"
# shellcheck disable=SC1090
source "$CONFIG"
: "${DB_NAME:?}" "${MYSQL_DEFAULTS_FILE:?}" "${PASSPHRASE_FILE:?}"
DB_HOST="${DB_HOST:-127.0.0.1}"

# Pengaman: jangan menimpa basis data produksi tanpa sengaja.
if [ "$TARGET" = "$DB_NAME" ] && [ "$FORCE" != "--izinkan-timpa" ]; then
  echo "Tujuan sama dengan basis data produksi ($DB_NAME). Gunakan basis data uji, atau tambahkan --izinkan-timpa" >&2
  echo "bila memang sedang memulihkan produksi (setelah aplikasi dimatikan dan cadangan terbaru diambil)." >&2
  exit 3
fi

if [ -r "$FILE.sha256" ]; then
  ( cd "$(dirname "$FILE")" && sha256sum -c "$(basename "$FILE").sha256" ) || { echo "Checksum tidak cocok, cadangan rusak" >&2; exit 4; }
else
  echo "PERINGATAN: berkas checksum tidak ditemukan, integritas tidak diperiksa" >&2
fi

MYSQL=(mysql --defaults-extra-file="$MYSQL_DEFAULTS_FILE" --host="$DB_HOST")
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

if ! gpg --batch --yes --quiet --pinentry-mode loopback --decrypt --passphrase-file "$PASSPHRASE_FILE" -o "$WORK/dump.sql.gz" "$FILE" 2>/dev/null; then
  echo "Gagal mendekripsi: frasa sandi salah atau berkas cadangan rusak. Basis data tujuan tidak diubah." >&2
  exit 5
fi
gunzip -t "$WORK/dump.sql.gz" || { echo "Hasil dekripsi bukan arsip gzip yang utuh. Basis data tujuan tidak diubah." >&2; exit 6; }

"${MYSQL[@]}" -e "CREATE DATABASE IF NOT EXISTS \`$TARGET\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
gunzip -c "$WORK/dump.sql.gz" | "${MYSQL[@]}" "$TARGET"

echo "Selesai memulihkan ke basis data: $TARGET"
echo "Langkah berikut: jalankan verify-restore.sql pada basis data itu dan bandingkan angkanya dengan produksi."
