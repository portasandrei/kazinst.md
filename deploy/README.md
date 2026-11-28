# Deploy: kazinst.md/nou

The new shop runs as a staging copy at https://kazinst.md/nou, next to the live WordPress site.
Search engines are blocked (`SHOP_NOINDEX=true`, `X-Robots-Tag`, `robots.txt: Disallow: /`).

## Server layout (cPanel, SSH alias `kazinst.md`)

| Path | What |
| --- | --- |
| `~/kazinst-nou` | Laravel app, outside the web root. `public` is a symlink to `../public_html/nou`. |
| `~/kazinst-nou/.env` | Production config (DB credentials, APP_KEY). Mode 600. Never committed. |
| `~/kazinst-nou/storage` | Uploaded media (`app/public/media`), logs, sessions. Kept between deploys. |
| `~/public_html/nou` | Web root: `index.php` + `.htaccess` from `deploy/nou/`, `build/`, `images/`, `thumbs/` (generated). |
| `~/public_html/nou/storage` | Symlink to `~/kazinst-nou/storage/app/public`. |

- PHP 8.4 (`/opt/cpanel/ea-php84/root/usr/bin/php`); the `.htaccess` selects `ea-php84` for the folder,
  because the account default (8.3) is too old for the dependencies.
- Database: MySQL `kazinst1_nou`, user `kazinst1_nou` (password only in the server `.env`).
- Mail: `sendmail` from `noreply@kazinst.md`.
- The root WordPress `.htaccess` is not touched; `/nou/.htaccess` has its own rewrite rules.

## Redeploy

Commit first (only committed code is deployed), then:

```bash
bash deploy/deploy-nou.sh
```

It builds HEAD in a temp folder (npm build, `composer install --no-dev`), uploads it, puts the app in
maintenance mode, replaces the code (keeping `.env` and `storage/`), runs migrations and rebuilds the caches.

## Copy content from the local database

Replaces products, categories, pages, menus, settings, users etc. on the server with the local SQLite data
(not orders, leads, chats, contact messages, sessions):

```bash
scp database/database.sqlite kazinst.md:kazinst-nou/storage/tmp-import.sqlite
ssh kazinst.md 'cd ~/kazinst-nou && /opt/cpanel/ea-php84/root/usr/bin/php deploy/import-sqlite.php storage/tmp-import.sqlite && rm storage/tmp-import.sqlite'
```

Media files are not part of the database: upload new files in `storage/app/public/media` separately.
