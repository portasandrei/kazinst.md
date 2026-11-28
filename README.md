# Kazinst — Laravel + Livewire webshop

Replica of the WordPress/WooCommerce shop at kazinst.md (heating, climate and plumbing equipment), rebuilt on
**Laravel 13 + Livewire 4 + Tailwind 4**, with its own database, a WordPress-like admin panel, 3 roles,
SEO tools, stock/price management, and an OpenAI shop assistant that captures leads.

## Stack

| Layer | Choice |
|---|---|
| Backend | Laravel 13, PHP 8.5 (Flock), SQLite locally (MySQL/MariaDB in production) |
| UI | Livewire 4 + Alpine, Tailwind 4, self-hosted fonts (Onest, Unbounded) |
| Translations | `ro` (default, no URL prefix) and `ru` (`/ru/...`), JSON columns via `spatie/laravel-translatable` |
| Rich text | Trix, sanitised server-side with `symfony/html-sanitizer` |
| AI chat | OpenAI Chat Completions with function calling (`app/Services/ChatAssistant.php`) |

## Run locally

```powershell
composer install
npm install
npm run build
php artisan migrate --seed
php artisan kazinst:import --path=D:/Projects/claude/kazinst-data
```

The dev server is configured in `.claude/launch.json`. It uses Flock's PHP 8.5 through
`kazinst-data/bin/serve.bat`, because the Flock daemon was not responding.
When Flock works again, run `flock link` in this folder to serve it at `https://kazinst.md.test`.

### Accounts (one per role)

Seeded from `SEED_*` values in `.env` (local only, not committed). Change them in **Admin → Utilizatori**.

| Role | Can do |
|---|---|
| `admin` | Everything: users, settings, redirects, deletes |
| `manager` | Products, prices, stock, categories, attributes, orders, leads, chats, SEO |
| `editor` | Pages, menus, product texts + SEO (no prices/stock), leads |

The role matrix lives in `App\Enums\Role::can()`. It is enforced by the route middleware (`ability:*`)
**and** on every Livewire request (`App\Livewire\Admin\AdminComponent::boot()`).

## Data import (WordPress → Laravel)

`php artisan kazinst:import` reads `kz-export.json` and `uploads/` from `KAZINST_DATA_PATH`.
The JSON was produced by a read-only WP-CLI script run on the live server. The import is idempotent:
records are matched on `wp_id`, so it can be re-run.

It imports products (RO/RU, prices, sale prices and schedule, stock, SKU, attributes, gallery, SEO),
categories (tree, descriptions, SEO), attributes/filters, pages, menus and contact settings.
URLs keep the WooCommerce scheme (`/produs/{category-path}/{slug}`, `/categorie/{path}`), so the
existing Google rankings carry over. Wrong-path product URLs return a 301 to the canonical URL.

## Features

**Storefront:** faceted filters (attribute values with counts, price, in stock; state kept in the URL),
instant search (RO/RU, SKU), cart and checkout (pickup or courier, cash), and three related-product rails:
similar, "completează sistemul" (complementary categories from `config/shop.php`) and upsells.
Product pages include JSON-LD for Product, BreadcrumbList and Organization, plus hreflang, canonical,
`sitemap.xml` with image entries, and `robots.txt`. Images are served as WebP thumbnails, generated on
first request into `public/thumbs`.

**Admin:** dashboard with KPIs, lead chart, low-stock list and SEO health. Also:
- products: list, filters, bulk actions, duplicate, and a tabbed editor (content, price and stock, categories with primary, attributes, gallery, linked products, SEO with Google preview)
- spreadsheet-style stock and price editor with a ±% price tool and a stock movement log
- categories tree, attributes, pages, menus, orders, leads (assign, status, notes, CSV export)
- chat transcripts, users, settings and 301/302 redirects

**AI chat and leads:** set `OPENAI_API_KEY` (and optionally `OPENAI_MODEL`) in `.env`.
The assistant only recommends real products (`search_products` / `get_product` tools) and opens the
callback form in the chat (`show_contact_form`) for service/repair/quote requests. Without a key, `CHAT_DRIVER=auto` uses
`App\Services\Chat\SimulatedChatClient`: an offline stand-in that speaks the same tool-calling protocol
(sizing advice, product search, lead form), so the whole pipeline runs as in production. If the real API
is down, the assistant falls back to keyword search plus the form. Drivers: `auto`, `openai`, `simulate`, `keyword`. Every lead (form, product page, chat) goes through
`App\Services\LeadService` (validation, phone normalisation, rate limit).

## Security

- Every rich-text field is sanitised on save (whitelist). Plain-text fields are stripped of tags.
- Livewire state that must not be tampered with (`#[Locked]`) includes the chat session ID and the lead form context.
- Rate limits apply to leads, orders, chat and login. CSV export is protected against formula injection.
- Security headers come from `App\Http\Middleware\SecurityHeaders`. Admin pages are `noindex`/`no-store`.
- Uploads are restricted to JPG/PNG/WebP, 8 MB, and stored under random names.
- The OpenAI key lives only in `.env`, never in the DB or the browser.

## Quality

```powershell
php artisan test        # feature tests: storefront/SEO, roles, leads, checkout, sanitizer
vendor/bin/pint         # PSR-12 / Laravel code style
```
