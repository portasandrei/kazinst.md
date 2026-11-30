#!/usr/bin/env bash
#
# Weekly backup of the shop's uploaded files (product images etc.) on the hosting server.
#
#   ~/bin/backup-media.sh         run by cron every Sunday at 03:30 (see deploy/backup/README.md)
#
# - Archives ~/kazinst-nou/storage/app/public (not the generated thumbs/, they are recreated on demand).
# - Writes ~/backups/media/media-YYYY-MM-DD.tar.gz, readable only by this account.
# - Checks the archive (tar listing, file count matches the source) and keeps the newest KEEP copies.
# - On failure, emails ALERT_TO and exits non-zero.
set -uo pipefail

SRC_PARENT="$HOME/kazinst-nou/storage/app"
SRC=public
KEEP=4                                   # weeks
DIR="$HOME/backups/media"
ALERT_TO=${ALERT_TO:-portasandrei@kazinst.md}
FILE="$DIR/media-$(date +%F).tar.gz"
LOG="$DIR/backup.log"

umask 077
mkdir -p "$DIR"

fail() {
    echo "$(date '+%F %T') FAILED: $1" >> "$LOG"
    rm -f "$FILE.part"
    printf 'To: %s\nSubject: [kazinst.md] Images backup FAILED\n\nThe weekly backup of the shop images failed on %s:\n\n%s\n\nLog: %s\n' \
        "$ALERT_TO" "$(date '+%F %T')" "$1" "$LOG" | /usr/sbin/sendmail -t 2>/dev/null
    exit 1
}

[ -d "$SRC_PARENT/$SRC" ] || fail "missing $SRC_PARENT/$SRC"

ERR=$(tar -czf "$FILE.part" -C "$SRC_PARENT" "$SRC" 2>&1) || fail "tar: $ERR"

WANT=$(find "$SRC_PARENT/$SRC" -type f | wc -l)
GOT=$(tar -tzf "$FILE.part" 2>/dev/null | grep -cv '/$') || fail "archive cannot be read"
[ "$GOT" -ge "$WANT" ] || fail "archive has $GOT files, the folder has $WANT"

mv "$FILE.part" "$FILE"
SIZE=$(du -h "$FILE" | cut -f1)

# Keep the newest $KEEP backups.
ls -1t "$DIR"/media-*.tar.gz 2>/dev/null | tail -n +$((KEEP + 1)) | xargs -r rm -f

echo "$(date '+%F %T') OK $FILE ($SIZE, $GOT files)" >> "$LOG"
