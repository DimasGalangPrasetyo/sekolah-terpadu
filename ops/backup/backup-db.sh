#!/usr/bin/env bash
# Cadangan harian terenkripsi: basis data + berkas unggahan, dengan rotasi harian/mingguan/bulanan.
# Jalankan dari cron sebagai user khusus (contoh: 15 1 * * * /opt/sekolah-terpadu/ops/backup/backup-db.sh).
# Lihat docs/guides/BACKUP_PEMULIHAN.md.
set -Eeuo pipefail
umask 077

CONFIG="${BACKUP_CONFIG:-/etc/sekolah-terpadu/backup.env}"
[ -r "$CONFIG" ] || { echo "Konfigurasi tidak terbaca: $CONFIG" >&2; exit 1; }
# shellcheck disable=SC1090
source "$CONFIG"

: "${DB_NAME:?}" "${MYSQL_DEFAULTS_FILE:?}" "${PASSPHRASE_FILE:?}" "${BACKUP_DIR:?}"
KEEP_DAILY="${KEEP_DAILY:-14}"; KEEP_WEEKLY="${KEEP_WEEKLY:-8}"; KEEP_MONTHLY="${KEEP_MONTHLY:-6}"
DB_HOST="${DB_HOST:-127.0.0.1}"

mkdir -p "$BACKUP_DIR"/{daily,weekly,monthly}
LOG="$BACKUP_DIR/backup.log"
log() { printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" | tee -a "$LOG" >&2; }
trap 'log "GAGAL pada baris $LINENO"' ERR

STAMP="$(date '+%Y%m%d-%H%M%S')"
DAY="$(date '+%Y%m%d')"
TMP="$(mktemp -d "$BACKUP_DIR/.tmp.XXXXXX")"
trap 'rm -rf "$TMP"' EXIT

encrypt() { gpg --batch --yes --quiet --pinentry-mode loopback --symmetric --cipher-algo AES256 \
  --passphrase-file "$PASSPHRASE_FILE" -o "$2" "$1"; }

# 1. Basis data (konsisten tanpa mengunci tabel)
DB_FILE="$BACKUP_DIR/daily/db-$STAMP.sql.gz.gpg"
mysqldump --defaults-extra-file="$MYSQL_DEFAULTS_FILE" --host="$DB_HOST" \
  --single-transaction --quick --routines --triggers --no-tablespaces --hex-blob "$DB_NAME" \
  | gzip -9 > "$TMP/db.sql.gz"
# Berkas yang terlalu kecil hampir pasti dump gagal.
[ "$(stat -c %s "$TMP/db.sql.gz")" -gt 1024 ] || { log "Dump basis data terlalu kecil, dibatalkan"; exit 1; }
encrypt "$TMP/db.sql.gz" "$DB_FILE"

# 2. Berkas unggahan (bila ada)
if [ -n "${UPLOADS_DIR:-}" ] && [ -d "$UPLOADS_DIR" ]; then
  tar -C "$UPLOADS_DIR" -czf "$TMP/uploads.tar.gz" .
  encrypt "$TMP/uploads.tar.gz" "$BACKUP_DIR/daily/uploads-$STAMP.tar.gz.gpg"
fi

# 3. Checksum
( cd "$BACKUP_DIR/daily" && sha256sum "db-$STAMP.sql.gz.gpg" > "db-$STAMP.sql.gz.gpg.sha256" )
log "Cadangan harian selesai: db-$STAMP.sql.gz.gpg ($(du -h "$DB_FILE" | cut -f1))"

# 4. Salinan mingguan (hari Minggu) dan bulanan (tanggal 1)
if [ "$(date '+%u')" = "7" ]; then cp "$DB_FILE" "$BACKUP_DIR/weekly/db-$DAY.sql.gz.gpg"; fi
if [ "$(date '+%d')" = "01" ]; then cp "$DB_FILE" "$BACKUP_DIR/monthly/db-$DAY.sql.gz.gpg"; fi

# 5. Rotasi (simpan N terbaru per kategori)
prune() { # folder pola jumlah
  local dir="$1" pattern="$2" keep="$3" f i
  local -a files=()
  # shellcheck disable=SC2012
  while IFS= read -r f; do files+=("$f"); done < <(ls -1t "$dir"/$pattern 2>/dev/null || true)
  for ((i = keep; i < ${#files[@]}; i++)); do rm -f -- "${files[$i]}" "${files[$i]}.sha256"; done
}
prune "$BACKUP_DIR/daily"   'db-*.sql.gz.gpg'      "$KEEP_DAILY"
prune "$BACKUP_DIR/daily"   'uploads-*.tar.gz.gpg' "$KEEP_DAILY"
prune "$BACKUP_DIR/weekly"  'db-*.sql.gz.gpg'      "$KEEP_WEEKLY"
prune "$BACKUP_DIR/monthly" 'db-*.sql.gz.gpg'      "$KEEP_MONTHLY"

# 6. Salinan di luar server
if [ -n "${OFFSITE_CMD:-}" ]; then
  CMD="${OFFSITE_CMD//\{DIR\}/$BACKUP_DIR}"
  log "Menyalin ke luar server"
  bash -c "$CMD" >>"$LOG" 2>&1 || { log "GAGAL menyalin ke luar server"; exit 1; }
  log "Salinan luar server selesai"
else
  log "PERINGATAN: OFFSITE_CMD belum diisi, belum ada salinan di luar server"
fi
