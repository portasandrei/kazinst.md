<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Slide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ShopController extends Controller
{
    public function home()
    {
        $page = Page::where('is_home', true)->first();
        $data = Cache::remember('home:'.app()->getLocale(), now()->addMinutes(30), fn () => [
            'featured' => Product::published()->where('stock_status', '!=', 'outofstock')->whereNotNull('image')
                ->orderByDesc('is_featured')->orderByDesc('id')->limit(10)->pluck('id')->all(),
            'sale' => Product::published()->whereNotNull('sale_price')->whereColumn('price', '<', 'regular_price')->limit(8)->pluck('id')->all(),
            'bestsellers' => Product::published()->where('stock_status', '!=', 'outofstock')->where('total_sales', '>', 0)
                ->orderByDesc('total_sales')->limit(10)->pluck('id')->all(),
            'boilers' => $this->idsIn('centrale', 8),
        ]);
        $load = fn ($ids) => Product::with('categories')->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values();

        return view('shop.home', [
            'page' => $page,
            // Main product line first (big tile), then the admin-defined order.
            'roots' => Category::roots()->sortBy(fn ($c) => $c->slug === 'centrale' ? -1 : $c->sort)->values(),
            'featured' => $load($data['featured']),
            'sale' => $load($data['sale']),
            'bestsellers' => $load($data['bestsellers'] ?? []),
            'slides' => Slide::forHome(),
            'boilers' => $load($data['boilers']),
            'productCount' => Product::published()->count(),
        ]);
    }

    /** Every visible category, as a two-level directory (the "all categories" page). */
    public function categories()
    {
        return view('shop.categories', ['roots' => Category::roots()]);
    }

    public function blog()
    {
        $posts = Page::posts()->paginate(12);
        abort_if($posts->isEmpty() && $posts->currentPage() > 1, 404);

        return view('shop.blog', ['posts' => $posts]);
    }

    private function idsIn(string $slug, int $limit): array
    {
        $cat = Category::tree()->first(fn ($c) => $c->slug === $slug && ! $c->parent_id);

        return $cat ? Product::published()->inCategories($cat->descendantIds())->where('stock_status', 'instock')
            ->whereNotNull('image')->orderByDesc('total_sales')->orderByDesc('id')->limit($limit)->pluck('id')->all() : [];
    }

    public function category(string $path)
    {
        $slugs = explode('/', trim($path, '/'));
        $tree = Category::tree();
        $cat = null;
        foreach ($slugs as $slug) {
            $cat = $tree->first(fn ($c) => $c->slug === $slug && $c->parent_id === $cat?->id);
            abort_unless($cat, 404);
        }

        return view('shop.category', ['category' => $cat, 'children' => $cat->children->filter(fn ($c) => $c->product_count > 0)]);
    }

    public function product(string $path)
    {
        $slug = basename($path);
        $product = Product::published()->where('slug', $slug)
            ->with(['categories', 'images', 'specs', 'attributeValues.attribute'])->firstOrFail();

        // Old/alternate category paths 301 to the canonical URL (keeps link equity from WordPress URLs).
        $canonical = $product->url();
        if (rtrim(request()->url(), '/') !== rtrim($canonical, '/')) {
            return redirect($canonical, 301);
        }
        Product::whereKey($product->id)->increment('views');

        return view('shop.product', [
            'product' => $product,
            'category' => $product->canonicalCategory(),
            'similar' => $product->similar(8),
            'complementary' => $product->complementary(8),
            'upsells' => $product->upsells(4),
        ]);
    }

    public function search(Request $request)
    {
        return view('shop.search', ['q' => (string) $request->query('q', '')]);
    }

    public function cart()
    {
        return view('shop.cart');
    }

    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('status', 'published')->first();
        if (! $page) {
            // WooCommerce-era URLs.
            return match ($slug) {
                'cos-de-cumparaturi', 'finalizare' => redirect(localized_url('cos'), 301),
                'shop', 'magazin' => redirect(localized_url(''), 301),
                default => abort(404),
            };
        }
        if ($page->is_home) {
            return redirect(localized_url(''), 301);
        }
        if ($slug === 'contacte') {
            return view('shop.contact', ['page' => $page]);
        }

        return view('shop.page', [
            'page' => $page,
            'saleProducts' => $slug === 'reduceri' ? true : null,
            'related' => $page->isPost() ? Page::posts()->whereKeyNot($page->id)->limit(3)->get() : collect(),
            'service' => in_array($slug, ['kazinst-service', 'punere-in-functiune', 'deservire-tehnica', 'reparatii'], true),
        ]);
    }

    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(6), function () {
            $urls = [];
            $alt = function (callable $url) {
                return collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => $url($l)])->all();
            };
            $urls[] = ['loc' => $alt(fn ($l) => localized_url('', $l)), 'lastmod' => now()->toDateString(), 'priority' => '1.0'];
            if (Page::posts()->exists()) {
                $urls[] = ['loc' => $alt(fn ($l) => localized_url('blog', $l)), 'lastmod' => Page::posts()->first()->updated_at?->toDateString(), 'priority' => '0.5'];
            }
            foreach (Category::tree()->filter(fn ($c) => $c->product_count > 0) as $c) {
                $urls[] = ['loc' => $alt(fn ($l) => $c->url($l)), 'lastmod' => $c->updated_at?->toDateString(), 'priority' => '0.8'];
            }
            foreach (Page::where('status', 'published')->where('is_home', false)->where('seo_noindex', false)->get() as $p) {
                $urls[] = ['loc' => $alt(fn ($l) => $p->url($l)), 'lastmod' => $p->updated_at?->toDateString(), 'priority' => '0.5'];
            }
            Product::published()->where('seo_noindex', false)->with('categories')->chunkById(500, function ($chunk) use (&$urls, $alt) {
                foreach ($chunk as $p) {
                    $urls[] = ['loc' => $alt(fn ($l) => $p->url($l)), 'lastmod' => $p->updated_at?->toDateString(), 'priority' => '0.7',
                        'image' => $p->image ? media_url($p->image, 1200) : null];
                }
            });

            return view('shop.sitemap', compact('urls'))->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $body = config('shop.noindex') ? "User-agent: *\nDisallow: /\n" : "User-agent: *\nDisallow: /admin\nDisallow: /cos\nDisallow: /ru/cos\nDisallow: /livewire\nDisallow: /*?*sort=\nDisallow: /*?*f[\n\nSitemap: ".url('sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }
}
