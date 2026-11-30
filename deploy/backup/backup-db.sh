#!/usr/bin/env bash
#
# Weekly backup of the shop database (kazinst1_nou) on the hosting server.
#
#   ~/bin/backup-db.sh            run by cron every Sunday at 03:00 (see deploy/backup/README.md)
#
# - Dumps with --single-transaction (consistent copy, the shop keeps running).
# - Writes ~/backups/db/kazinst1_nou-YYYY-MM-DD.sql.gz, readable only by this account.
# - Checks the file (gzip test + "Dump completed" footer) and keeps the newest KEEP copies.
# - Database login comes from ~/.my-backup.cnf (mode 600), never from this script.
# - On failure, emails ALERT_TO and exits non-zero.
set -uo pipefail

DB=kazinst1_nou
KEEP=8                                   # weeks
DIR="$HOME/backups/db"
CNF="$HOME/.my-backup.cnf"
ALERT_TO=${ALERT_TO:-portasandrei@kazinst.md}
FILE="$DIR/$DB-$(date +%F).sql.gz"
LOG="$DIR/backup.log"

umask 077
mkdir -p "$DIR"

fail() {
    echo "$(date '+%F %T') FAILED: $1" >> "$LOG"
    rm -f "$FILE.part"
    printf 'To: %s\nSubject: [kazinst.md] Database backup FAILED\n\nThe weekly backup of %s failed on %s:\n\n%s\n\nLog: %s\n' \
        "$ALERT_TO" "$DB" "$(date '+%F %T')" "$1" "$LOG" | /usr/sbin/sendmail -t 2>/dev/null
    exit 1
}

[ -r "$CNF" ] || fail "missing $CNF"

mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --routines --triggers \
    --no-tablespaces --default-character-set=utf8mb4 "$DB" 2> "$DIR/.err" | gzip -9 > "$FILE.part"
STATUS=${PIPESTATUS[0]}
ERR=$(grep -iv warning "$DIR/.err" | head -5); rm -f "$DIR/.err"
[ "$STATUS" -eq 0 ] || fail "mysqldump exited with $STATUS: $ERR"

gzip -t "$FILE.part" 2>/dev/null || fail "gzip test failed"
zcat "$FILE.part" | tail -1 | grep -q "Dump completed" || fail "dump is incomplete (no 'Dump completed' line)"

mv "$FILE.part" "$FILE"
SIZE=$(du -h "$FILE" | cut -f1)

# Keep the newest $KEEP backups.
ls -1t "$DIR"/"$DB"-*.sql.gz 2>/dev/null | tail -n +$((KEEP + 1)) | xargs -r rm -f

echo "$(date '+%F %T') OK $FILE ($SIZE)" >> "$LOG"
