# Backups (hosting server)

## Database — weekly (set up 01.12.2026)

| What | Where |
| --- | --- |
| Script | `~/bin/backup-db.sh` (copy of `deploy/backup/backup-db.sh`) |
| Schedule | cron, every Sunday at 03:00 server time (EET, same as Chișinău) |
| Backups | `~/backups/db/kazinst1_nou-YYYY-MM-DD.sql.gz` — last 8 weeks kept, mode 600 |
| Log | `~/backups/db/backup.log` (one line per run: OK or FAILED) |
| Login | `~/.my-backup.cnf` (mode 600), written from the app's `.env`. Recreate it if the DB password changes. |
| Alerts | on failure an email goes to portasandrei@kazinst.md (`ALERT_TO` in the script) |

Each run checks the file (`gzip -t` and the `-- Dump completed` footer) before keeping it.

Run it by hand:

```bash
ssh kazinst.md '~/bin/backup-db.sh && tail -1 ~/backups/db/backup.log'
```

Restore (overwrites the live data — put the site in maintenance mode first):

```bash
ssh kazinst.md
cd ~/kazinst-nou && /opt/cpanel/ea-php85/root/usr/bin/php artisan down
zcat ~/backups/db/kazinst1_nou-YYYY-MM-DD.sql.gz | mysql --defaults-extra-file=$HOME/.my-backup.cnf kazinst1_nou
/opt/cpanel/ea-php85/root/usr/bin/php artisan cache:clear && /opt/cpanel/ea-php85/root/usr/bin/php artisan up
```

## Images — weekly (set up 01.12.2026)

| What | Where |
| --- | --- |
| Script | `~/bin/backup-media.sh` (copy of `deploy/backup/backup-media.sh`) |
| Schedule | cron, every Sunday at 03:30, after the database backup |
| Source | `~/kazinst-nou/storage/app/public` (product images and uploads: 91 MB, 746 files on 01.12.2026) |
| Backups | `~/backups/media/media-YYYY-MM-DD.tar.gz` — last 4 weeks kept (~85 MB each), mode 600 |
| Log | `~/backups/media/backup.log` |
| Alerts | on failure an email goes to portasandrei@kazinst.md |

Each run checks that the archive can be read and holds as many files as the folder. Not backed up:
`~/public_html/thumbs` (resized copies, recreated automatically) and `build/` (comes from the code).

Restore (puts back the files from that week; newer uploads in the folder are kept):

```bash
ssh kazinst.md 'tar -xzf ~/backups/media/media-YYYY-MM-DD.tar.gz -C ~/kazinst-nou/storage/app'
```

## Off-server copy (both)

Backups that live only on the hosting are lost with the hosting. Copy `~/backups/` somewhere else weekly:
- to a PC: a Windows scheduled task on Sunday morning,
  `scp -r kazinst.md:backups/db kazinst.md:backups/media D:\Backups\kazinst\` (runs only when the PC is on);
- or to Google Drive with `rclone` installed in the hosting account (works without the PC; needs a one-time
  Google sign-in).
