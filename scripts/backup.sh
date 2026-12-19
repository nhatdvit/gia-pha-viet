#!/usr/bin/env sh
# Sao lưu hằng ngày: CSDL (mysqldump) + tệp tải lên (storage/app/private). Giữ 14 bản gần nhất.
# Cron ví dụ (chạy 02:30): 30 2 * * * /srv/nha-ho/scripts/backup.sh >> /var/log/nha-ho-backup.log 2>&1
set -eu
cd "$(dirname "$0")/.."
OUT="${BACKUP_DIR:-./backups}"; STAMP="$(date +%Y%m%d-%H%M%S)"
mkdir -p "$OUT"
docker compose exec -T db sh -c 'mysqldump --single-transaction --routines --triggers -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' | gzip > "$OUT/db-$STAMP.sql.gz"
tar -czf "$OUT/files-$STAMP.tar.gz" -C storage/app private
ls -1t "$OUT"/db-*.sql.gz | tail -n +15 | xargs -r rm --
ls -1t "$OUT"/files-*.tar.gz | tail -n +15 | xargs -r rm --
echo "OK $STAMP"
