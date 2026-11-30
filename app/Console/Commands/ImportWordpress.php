<?php

namespace App\Console\Commands;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpec;
use App\Models\Setting;
use App\Services\HtmlSanitizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Imports the JSON export of the WordPress/WooCommerce site (kz-export.json) plus the
 * downloaded uploads folder into this application's own database. Safe to re-run:
 * records are matched on wp_id and updated in place.
 */
class ImportWordpress extends Command
{
    protected $signature = 'kazinst:import {--path= : Folder with kz-export.json and uploads/} {--skip-images}';

    protected $description = 'Import products, categories, attributes, pages and menus from the WordPress export';

    private array $catMap = [];

    private array $valueMap = [];

    private array $wpPageSlugs = [];

    private HtmlSanitizer $sanitizer;

    public function handle(HtmlSanitizer $sanitizer): int
    {
        $this->sanitizer = $sanitizer;
        $dir = rtrim($this->option('path') ?: env('KAZINST_DATA_PATH', base_path('../kazinst-data')), '/\\');
        $file = $dir.'/kz-export.json';
        if (! is_file($file)) {
            $this->error("Missing {$file}");

            return self::FAILURE;
        }
        $data = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

        DB::disableQueryLog();
        DB::transaction(function () use ($data) {
            $this->importCategories($data['categories']);
            $this->importAttributes($data['attributes']);
            $this->importProducts($data['products']);
            $this->importPages($data['pages']);
            $this->importMenus($data['menus'], $data['categories']);
            $this->importSettings($data['options']);
        });

        if (! $this->option('skip-images')) {
            $this->copyImages($dir.'/uploads');
        }

        // WooCommerce had wrong brand tags (e.g. E.C.A boilers tagged Viessmann): correct them from the names.
        $this->call('kazinst:fix-brands');
        $this->call('kazinst:fix-spec-tables');

        Cache::flush();
        $this->info('Done: '.Product::count().' products, '.Category::count().' categories, '.Page::count().' pages.');

        return self::SUCCESS;
    }

    /** ['ro'=>..,'ru'=>..] with empty values dropped so the Romanian fallback kicks in. */
    private function tr(?array $v, bool $html = false): array
    {
        $out = [];
        foreach ((array) $v as $locale => $text) {
            $text = trim((string) $text);
            if ($text === '') {
                continue;
            }
            $out[$locale] = $html ? $this->cleanHtml($text) : html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);
        }
        if (! isset($out['ro']) && isset($out['ru'])) {
            $out['ro'] = $out['ru'];
        }

        return $out;
    }

    private function cleanHtml(string $html): string
    {
        $html = preg_replace('/\[\/?[a-z_\-]+[^\]]*\]/i', '', $html);           // shortcodes
        $html = preg_replace('/<!--.*?-->/s', '', $html);                      // comments / Gutenberg markers
        $html = preg_replace('#<(script|style|noscript|svg|form|iframe)[^>]*>.*?</\1>#si', '', $html);
        // WordPress lazy-load placeholders and images hotlinked from other websites.
        $html = preg_replace('#<img[^>]+src=["\'](?:[^"\']*/lazy\.svg|https?://(?!(?:www\.)?kazinst\.md/)[^"\']+)["\'][^>]*>#i', '', $html);
        $html = preg_replace('#<a\b[^>]*>\s*</a>#i', '', $html);
        $html = strip_tags($html, '<h2><h3><h4><p><br><ul><ol><li><a><strong><b><em><i><table><thead><tbody><tr><th><td><img><blockquote>');
        // Drop all attributes except href/src/alt.
        $html = preg_replace_callback('/<([a-z0-9]+)(\s[^>]*)?>/i', function ($m) {
            $keep = '';
            if (! empty($m[2]) && preg_match_all('/\s(href|src|alt)=("[^"]*"|\'[^\']*\')/i', $m[2], $a, PREG_SET_ORDER)) {
                foreach ($a as $attr) {
                    $keep .= ' '.strtolower($attr[1]).'='.$attr[2];
                }
            }

            return '<'.strtolower($m[1]).$keep.'>';
        }, $html);
        $html = str_replace(['https://kazinst.md/wp-content/uploads/', 'http://kazinst.md/wp-content/uploads/'], '/storage/media/', $html);
        $html = preg_replace('#https?://(www\.)?kazinst\.md/#', '/', $html);
        // Paragraphs for plain text with line breaks (WordPress wpautop equivalent).
        if (! preg_match('/<(p|ul|ol|h[2-4]|table)\b/i', $html)) {
            $paras = preg_split('/\n\s*\n/', trim($html));
            $html = implode("\n", array_map(fn ($p) => '<p>'.nl2br(trim($p), false).'</p>', array_filter($paras, 'strlen')));
        }
        $html = preg_replace('#<(p|li|h[2-4]|strong|b|em|a)>\s*(&nbsp;)?\s*</\1>#i', '', $html);
        $html = preg_replace("/\n{2,}/", "\n", $html);

        return (string) $this->sanitizer->clean($html);
    }

    private function importCategories(array $cats): void
    {
        $this->info('Categories…');
        $cats = array_filter($cats, fn ($c) => $c['slug'] !== 'fara-categorie');
        // WordPress has stray duplicates like "boilere-2" next to "boilere": merge them into the original.
        $aliases = [];
        foreach ($cats as $i => $c) {
            if (! str_ends_with($c['slug'], '-2')) {
                continue;
            }
            $orig = collect($cats)->first(fn ($o) => $o['slug'] === substr($c['slug'], 0, -2) && $o['parent'] === $c['parent']);
            if ($orig) {
                $aliases[$c['id']] = $orig['id'];
                unset($cats[$i]);
            }
        }
        // Insert parents before children.
        usort($cats, fn ($a, $b) => $a['parent'] <=> $b['parent']);
        $pending = $cats;
        $guard = 0;
        while ($pending && $guard++ < 10) {
            foreach ($pending as $i => $c) {
                if ($c['parent'] && ! isset($this->catMap[$c['parent']])) {
                    continue;
                }
                $slug = preg_replace('/-2$/', '', $c['slug']);
                $parentId = $c['parent'] ? $this->catMap[$c['parent']] : null;
                if (Category::where('parent_id', $parentId)->where('slug', $slug)->where('wp_id', '!=', $c['id'])->exists()) {
                    $slug = $c['slug'];
                }
                $model = Category::updateOrCreate(['wp_id' => $c['id']], [
                    'parent_id' => $parentId,
                    'slug' => $slug,
                    'name' => $this->tr($c['name']),
                    'description' => $this->tr($c['description'], true) ?: null,
                    'image' => $c['image']['file'] ?? null,
                    'seo_title' => $this->tr($c['seo_title']) ?: null,
                    'seo_description' => $this->tr($c['seo_desc']) ?: null,
                    // Categories never ordered in WordPress go after the ordered ones.
                    'sort' => $c['order'] ?: 100 + $c['id'],
                ]);
                $this->catMap[$c['id']] = $model->id;
                unset($pending[$i]);
            }
        }
        foreach ($aliases as $dup => $orig) {
            $this->catMap[$dup] = $this->catMap[$orig] ?? null;
        }
        Category::whereNotIn('id', array_filter($this->catMap))->delete();
    }

    private function importAttributes(array $attrs): void
    {
        $this->info('Attributes…');
        foreach ($attrs as $i => $a) {
            $attr = Attribute::updateOrCreate(['slug' => $a['name']], ['name' => $this->tr($a['label']) ?: ['ro' => Str::headline($a['name'])], 'sort' => $i]);
            foreach ($a['terms'] as $t) {
                $v = AttributeValue::updateOrCreate(['wp_id' => $t['id']], [
                    'attribute_id' => $attr->id, 'slug' => Str::limit($t['slug'], 180, ''), 'value' => $this->tr($t['name']) ?: ['ro' => $t['slug']],
                ]);
                $this->valueMap[$t['id']] = $v->id;
            }
        }
    }

    private function importProducts(array $products): void
    {
        $this->info('Products…');
        $bar = $this->output->createProgressBar(count($products));
        $usedSlugs = [];
        foreach ($products as $p) {
            $slug = $p['slug'] ?: Str::slug($p['title']['ro'] ?? 'produs-'.$p['id']);
            if (isset($usedSlugs[$slug])) {
                $slug .= '-'.$p['id'];
            }
            $usedSlugs[$slug] = true;
            $toDate = fn ($ts) => $ts ? date('Y-m-d H:i:s', (int) $ts) : null;
            $num = fn ($v) => ($v === null || $v === '') ? null : (float) str_replace(',', '.', $v);

            $product = Product::updateOrCreate(['wp_id' => $p['id']], [
                'slug' => $slug,
                'sku' => $p['sku'] ?: null,
                'name' => $this->tr($p['title']),
                'short_description' => $this->tr($p['excerpt'], true) ?: null,
                'description' => $this->tr($p['content'], true) ?: null,
                'regular_price' => $num($p['regular_price']),
                'sale_price' => $num($p['sale_price']),
                'sale_starts_at' => $toDate($p['sale_from']),
                'sale_ends_at' => $toDate($p['sale_to']),
                'manage_stock' => (bool) $p['manage_stock'],
                'stock_qty' => $p['stock'] !== null && $p['stock'] !== '' ? (int) $p['stock'] : null,
                'stock_status' => $p['stock_status'] ?: 'instock',
                'status' => $p['status'] === 'publish' ? 'published' : 'draft',
                'is_featured' => (bool) $p['featured'],
                'primary_category_id' => $this->catMap[$p['primary_cat']] ?? null,
                'image' => $p['image']['file'] ?? null,
                'image_alt' => $this->tr($p['image']['alt'] ?? []) ?: null,
                'weight' => $num($p['weight']),
                'seo_title' => $this->tr($p['seo_title']) ?: null,
                'seo_description' => $this->tr($p['seo_desc']) ?: null,
                'seo_keyword' => $p['seo_focuskw'] ?: null,
                'total_sales' => $p['total_sales'],
                'sort' => $p['menu_order'],
                'created_at' => $p['date'],
                'updated_at' => $p['modified'],
            ]);

            $product->categories()->sync(array_values(array_filter(array_map(fn ($id) => $this->catMap[$id] ?? null, $p['categories']))));

            $valueIds = [];
            $product->specs()->delete();
            foreach ($p['attributes'] as $i => $a) {
                if (isset($a['taxonomy'])) {
                    foreach ($a['term_ids'] as $tid) {
                        if (isset($this->valueMap[$tid])) {
                            $valueIds[] = $this->valueMap[$tid];
                        }
                    }
                } elseif ($this->tr($a['name']) && $this->tr($a['value'])) {
                    ProductSpec::create(['product_id' => $product->id, 'name' => $this->tr($a['name']), 'value' => $this->tr($a['value']), 'sort' => $i]);
                }
            }
            $product->attributeValues()->sync(array_unique($valueIds));

            $product->images()->delete();
            foreach ($p['gallery'] as $i => $g) {
                if ($g['file'] !== ($p['image']['file'] ?? null)) {
                    ProductImage::create(['product_id' => $product->id, 'path' => $g['file'], 'alt' => $this->tr($g['alt']) ?: null, 'sort' => $i]);
                }
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();

        // Manual upsell / cross-sell links (second pass, ids now known).
        $map = Product::pluck('id', 'wp_id');
        DB::table('product_links')->delete();
        foreach ($products as $p) {
            foreach (['upsells' => 'upsell', 'cross_sells' => 'cross_sell'] as $key => $type) {
                foreach (array_filter($p[$key]) as $i => $wpId) {
                    if (isset($map[$wpId], $map[$p['id']])) {
                        DB::table('product_links')->insertOrIgnore(['product_id' => $map[$p['id']], 'linked_id' => $map[$wpId], 'type' => $type, 'sort' => $i]);
                    }
                }
            }
        }
    }

    private function importPages(array $pages): void
    {
        $this->info('Pages…');
        $homeSeo = [
            'title' => ['ro' => 'KAZINST Cazane și centrale termice în Moldova – Kazinst.md'],
            'desc' => ['ro' => 'Kazinst.md oferă cazane și centrale termice de calitate în Moldova. Descoperă produse pirolitice și accesorii eficiente de încălzire.'],
        ];
        foreach ($pages as $i => $p) {
            $isHome = (bool) $p['is_front'];
            $slug = $isHome ? 'acasa' : $p['slug'];
            $this->wpPageSlugs[$p['id']] = $slug;
            $content = $this->tr($p['content'], true);
            if (! $content && $p['elementor_html']) {
                $content = ['ro' => $this->cleanHtml(implode("\n", array_map(
                    fn ($s) => $s, // Elementor markup holds the Romanian copy only.
                    [preg_replace('/\[:ru\].*?\[:\]/s', '', str_replace('[:ro]', '', $p['elementor_html']))]
                )))];
            }
            Page::updateOrCreate(['wp_id' => $p['id']], [
                'slug' => $slug,
                'title' => $this->tr($p['title']),
                'content' => $content ?: null,
                'status' => in_array($p['slug'], ['blog', 'cazane-pe-gaz'], true) ? 'draft' : 'published',
                'is_home' => $isHome,
                'show_in_menu' => false,
                'seo_title' => $isHome ? $homeSeo['title'] : ($this->tr($p['seo_title']) ?: null),
                'seo_description' => $isHome ? $homeSeo['desc'] : ($this->tr($p['seo_desc']) ?: null),
                'sort' => $i,
            ]);
        }
    }

    private function importMenus(array $menus, array $cats): void
    {
        $this->info('Menus…');
        MenuItem::query()->delete();
        $main = collect($menus)->firstWhere('name', 'Main navigation');
        foreach (($main['items'] ?? []) as $i => $item) {
            $url = $item['object'] === 'page' && isset($this->wpPageSlugs[$item['object_id']])
                ? '/'.$this->wpPageSlugs[$item['object_id']]
                : parse_url($item['url'], PHP_URL_PATH) ?? '/';
            if (in_array(trim($url, '/'), ['blog'], true)) {
                continue;
            }
            MenuItem::create(['location' => 'main', 'label' => $this->tr($item['title']), 'url' => rtrim($url, '/') ?: '/', 'sort' => $i]);
        }
        foreach ([['Contacte', 'contacte'], ['Politica de confidențialitate', 'privacy-policy'], ['Reduceri', 'reduceri']] as $i => [$label, $slug]) {
            MenuItem::create(['location' => 'footer', 'label' => ['ro' => $label], 'url' => '/'.$slug, 'sort' => $i]);
        }
    }

    /** Persist the configured defaults once, so they show up (and can be edited) in Admin → Setări. */
    private function importSettings(array $o): void
    {
        $defaults = config('shop.defaults');
        if (! empty($o['admin_email_domain'])) {
            $defaults['email'] = 'info@'.$o['admin_email_domain'];
        }
        foreach ($defaults as $k => $v) {
            if (! Setting::find($k)) {
                Setting::put($k, $v);
            }
        }
    }

    private function copyImages(string $src): void
    {
        if (! is_dir($src)) {
            $this->warn("No uploads folder at {$src}, skipping images.");

            return;
        }
        $dest = storage_path('app/public/media');
        $this->info("Copying images to {$dest}…");
        File::ensureDirectoryExists($dest);
        File::copyDirectory($src, $dest);
    }
}
