<?php

namespace Tests\Feature;

use App\Models\Product;

class StorefrontTest extends ShopTestCase
{
    public function test_home_category_and_product_pages_render_with_seo_tags(): void
    {
        $root = $this->category('centrale');
        $child = $this->category('cazane-pe-gaz', $root);
        $p = $this->product(['slug' => 'beretta-ciao'], $child);

        $this->get('/')->assertOk()->assertSee('rel="canonical"', false);
        $this->get('/categorie/centrale')->assertOk()->assertSee('Centrala Test');
        $this->get('/produs/centrale/cazane-pe-gaz/beretta-ciao')
            ->assertOk()
            ->assertSee('"@type":"Product"', false)
            ->assertSee('hreflang="ru"', false);
    }

    public function test_russian_locale_uses_prefix_and_translation(): void
    {
        $cat = $this->category('centrale');
        $this->product(['slug' => 'beretta-ciao'], $cat);

        $this->get('/ru/produs/centrale/beretta-ciao')->assertOk()->assertSee('Котёл Тест')->assertSee('lang="ru"', false);
    }

    public function test_old_product_url_redirects_permanently_to_canonical(): void
    {
        $cat = $this->category('centrale');
        $this->product(['slug' => 'beretta-ciao'], $cat);

        $this->get('/produs/alta-categorie/beretta-ciao')->assertRedirect('/produs/centrale/beretta-ciao')->assertStatus(301);
    }

    public function test_draft_products_are_hidden(): void
    {
        $cat = $this->category('centrale');
        $this->product(['slug' => 'ascuns', 'status' => 'draft'], $cat);

        $this->get('/produs/centrale/ascuns')->assertNotFound();
    }

    public function test_sale_price_sets_effective_price_only_inside_schedule(): void
    {
        $p = $this->product(['regular_price' => 1000, 'sale_price' => 800]);
        $this->assertSame('800.00', (string) $p->price);

        $p->update(['sale_ends_at' => now()->subDay()]);
        $this->assertSame('1000.00', (string) $p->fresh()->price);
    }

    public function test_sitemap_and_robots(): void
    {
        $cat = $this->category('centrale');
        $this->product(['slug' => 'beretta-ciao'], $cat);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee('/produs/centrale/beretta-ciao');
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin');
    }

    public function test_security_headers_present(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_search_matches_romanian_diacritics_and_sku(): void
    {
        $this->product(['name' => ['ro' => 'Centrală în condensare'], 'sku' => 'KZ-777']);

        $this->assertSame(1, Product::search('centrală')->count());
        $this->assertSame(1, Product::search('kz-777')->count());
    }
}
