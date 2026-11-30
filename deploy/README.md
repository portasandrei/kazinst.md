# Deploy: kazinst.md

The shop is live at https://kazinst.md (it replaced the WordPress site on 30.11.2026).
The old WordPress files and a dump of its database are archived in `~/archive/wordpress-2026-11-30/`;
the WordPress database `kazinst1_kazin` itself is kept, unchanged.

## Server layout (cPanel, SSH alias `kazinst.md`)

| Path | What |
| --- | --- |
| `~/kazinst-nou` | Laravel app, outside the web root. `public` is a symlink to `../public_html`. |
| `~/kazinst-nou/.env` | Production config (DB credentials, APP_KEY). Mode 600. Never committed. |
| `~/kazinst-nou/storage` | Uploaded media (`app/public/media`), logs, sessions. Kept between deploys. |
| `~/public_html` | Web root: `index.php` + `.htaccess` from `deploy/public/`, `build/`, `images/`, `thumbs/` (generated). |
| `~/public_html/storage` | Symlink to `~/kazinst-nou/storage/app/public`. |
| `~/public_html/nou` | Only a `.htaccess` (from `deploy/nou-redirect/`) that sends old `/nou/…` links to the root. |
| `~/public_html/beretta.md` | A separate site (addon domain). Not part of this app: never delete it. |
| `~/archive/wordpress-2026-11-30` | The old WordPress files (`public_html/`) and `kazinst1_kazin.sql.gz`. |

- PHP 8.5 (`/opt/cpanel/ea-php85/root/usr/bin/php`); the `.htaccess` keeps cPanel's `ea-php85` handler block.
  If the PHP version is changed in cPanel, update that block in `deploy/public/.htaccess` too.
- Database: MySQL `kazinst1_nou`, user `kazinst1_nou` (password only in the server `.env`).
- Mail: `sendmail` from `noreply@kazinst.md`.
- Old WordPress URLs: products and categories use the same paths; others are 301s in the `redirects` table
  (Admin → Redirects, plus the migration `add_wordpress_legacy_redirects`). `/wp-content/uploads/…` redirects
  to `/storage/media/…`.

## Redeploy

Commit first (only committed code is deployed), then:

```bash
bash deploy/deploy.sh
```

It builds HEAD in a temp folder (npm build, `composer install --no-dev`), uploads it, puts the app in
maintenance mode, replaces the code (keeping `.env` and `storage/`), runs migrations and rebuilds the caches.

## Copy content from the local database

Replaces products, categories, pages, menus, settings, users etc. on the server with the local SQLite data
(not orders, leads, chats, contact messages, sessions). Only before launch: on the live site this overwrites
what was edited in the admin.

```bash
scp database/database.sqlite kazinst.md:kazinst-nou/storage/tmp-import.sqlite
ssh kazinst.md 'cd ~/kazinst-nou && /opt/cpanel/ea-php85/root/usr/bin/php deploy/import-sqlite.php storage/tmp-import.sqlite && rm storage/tmp-import.sqlite'
```

Media files are not part of the database: upload new files in `storage/app/public/media` separately.
