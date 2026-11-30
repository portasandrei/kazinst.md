<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'short_description', 'description', 'seo_title', 'seo_description', 'image_alt'];

    protected $guarded = ['id'];

    protected $casts = [
        'seo_generated' => 'array',
        'regular_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'price' => 'decimal:2',
        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',
        'manage_stock' => 'boolean',
        'is_featured' => 'boolean',
        'seo_noindex' => 'boolean',
    ];

    public const STOCK_STATUSES = ['instock' => 'În stoc', 'onbackorder' => 'La comandă', 'outofstock' => 'Lipsă în stoc'];

    protected static function booted(): void
    {
        static::saving(function (Product $p) {
            $p->price = $p->computeEffectivePrice();
            $p->search_text = mb_strtolower(implode(' ', array_filter([
                ...array_values($p->getTranslations('name')), $p->sku,
            ])));
            if ($p->manage_stock && $p->stock_qty !== null) {
                if ($p->stock_qty <= 0 && $p->stock_status === 'instock') {
                    $p->stock_status = 'outofstock';
                } elseif ($p->stock_qty > 0 && $p->stock_status === 'outofstock') {
                    $p->stock_status = 'instock';
                }
            }
        });
        static::saved(fn () => Category::flushTree());
        static::updated(function (Product $p) {
            if ($p->wasChanged('slug') && $p->getOriginal('slug')) {
                $p->redirectOldSlug((string) $p->getOriginal('slug'));
            }
        });
    }

    // ---------- Relations ----------

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class);
    }

    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class)->orderBy('sort');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort');
    }

    public function links(string $type): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_links', 'product_id', 'linked_id')
            ->wherePivot('type', $type)->withPivot('sort')->orderByPivot('sort');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    // ---------- Scopes ----------

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    public function scopeInCategories(Builder $q, array $ids): Builder
    {
        return $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $ids));
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function ($w) use ($term) {
            foreach (preg_split('/\s+/', mb_strtolower($term)) as $word) {
                $w->where('search_text', 'like', '%'.addcslashes($word, '%_').'%');
            }
        });
    }

    // ---------- Pricing ----------

    public function isOnSale(): bool
    {
        if ($this->sale_price === null || (float) $this->sale_price <= 0) {
            return false;
        }
        if ($this->regular_price !== null && (float) $this->sale_price >= (float) $this->regular_price) {
            return false;
        }
        $now = now();
        if ($this->sale_starts_at && $now->lt($this->sale_starts_at)) {
            return false;
        }
        if ($this->sale_ends_at && $now->gt($this->sale_ends_at)) {
            return false;
        }

        return true;
    }

    public function computeEffectivePrice(): ?string
    {
        return $this->isOnSale() ? $this->sale_price : $this->regular_price;
    }

    public function discountPercent(): ?int
    {
        if (! $this->isOnSale() || ! (float) $this->regular_price) {
            return null;
        }

        return (int) round(100 - ((float) $this->sale_price / (float) $this->regular_price) * 100);
    }

    public function inStock(): bool
    {
        return $this->stock_status !== 'outofstock';
    }

    // ---------- URLs / SEO ----------

    public function canonicalCategory(): ?Category
    {
        $tree = Category::tree();
        if ($this->primary_category_id && isset($tree[$this->primary_category_id])) {
            return $tree[$this->primary_category_id];
        }
        // Deepest assigned category wins (matches WooCommerce permalink behaviour).
        $cats = $this->relationLoaded('categories') ? $this->categories : $this->categories()->get();

        return $cats->map(fn ($c) => $tree[$c->id] ?? null)->filter()
            ->sortByDesc(fn ($c) => substr_count($c->path(), '/'))->first();
    }

    public function url(?string $locale = null): string
    {
        $cat = $this->canonicalCategory();

        return localized_url('produs/'.($cat ? $cat->path().'/' : '').$this->slug, $locale);
    }

    /** 301 from the old URL (every locale) to the new one after a slug change, so links and Google keep working. */
    public function redirectOldSlug(string $old): void
    {
        $root = rtrim(url('/'), '/');
        foreach (config('shop.locales') as $locale) {
            $to = '/'.ltrim(substr($this->url($locale), strlen($root)), '/');
            $from = preg_replace('#/[^/]+$#', '/'.$old, $to);
            if ($from === $to) {
                continue;
            }
            Redirect::where('from', $to)->delete(); // the new URL must not redirect away
            Redirect::updateOrCreate(['from' => $from], ['to' => $to, 'code' => 301]);
            Redirect::where('to', $from)->update(['to' => $to]); // older redirects: no chains
        }
        Cache::forget('redirects');
    }

    public function imageUrl(int $width = 600): string
    {
        return $this->image ? media_url($this->image, $width) : asset('images/placeholder.svg');
    }

    public function metaTitle(): string
    {
        if ($own = $this->ownTranslation('seo_title')) {
            return $own;
        }
        $site = setting('site_name', 'Kazinst');

        // Products sold on request have no price: leave it out of the title.
        return (float) $this->price > 0
            ? __('shop.product_title', ['name' => $this->name, 'price' => format_price($this->price), 'site' => $site])
            : __('shop.product_title_no_price', ['name' => $this->name, 'site' => $site]);
    }

    public function metaDescription(): string
    {
        if ($own = $this->ownTranslation('seo_description')) {
            return $own;
        }
        $text = str(strip_tags((string) ($this->ownTranslation('short_description') ?: $this->ownTranslation('description'))))->squish()->limit(150)->toString();

        return $text ?: __('shop.product_meta', ['name' => $this->name, 'price' => format_price($this->price)]);
    }

    /** schema.org Product JSON-LD. */
    public function jsonLd(): array
    {
        $availability = match ($this->stock_status) {
            'outofstock' => 'https://schema.org/OutOfStock',
            'onbackorder' => 'https://schema.org/BackOrder',
            default => 'https://schema.org/InStock',
        };
        $brand = $this->attributeValues->first(fn ($v) => \App\Support\SeoContent::isBrandAttribute($v->attribute?->slug)
            && ! in_array(mb_strtolower((string) $v->value), ['altele', 'other', 'другие'], true));
        $images = collect([$this->image])->filter()->concat($this->images->pluck('path'))->unique()
            ->take(6)->map(fn ($path) => media_url($path, 1200))->values()->all();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $this->name,
            'sku' => $this->sku,
            'url' => $this->url(),
            'image' => $images ?: null,
            'description' => $this->metaDescription(),
            'brand' => $brand ? ['@type' => 'Brand', 'name' => $brand->value] : null,
            'category' => $this->canonicalCategory()?->name,
            'offers' => $this->price ? [
                '@type' => 'Offer',
                'url' => $this->url(),
                'priceCurrency' => 'MDL',
                'price' => (string) $this->price,
                'availability' => $availability,
                'itemCondition' => 'https://schema.org/NewCondition',
                'priceValidUntil' => $this->sale_ends_at?->toDateString(),
                'seller' => ['@type' => 'Organization', 'name' => setting('site_name', 'Kazinst')],
            ] : null,
        ]);
    }

    // ---------- Related products ----------

    /** Cache a list of product IDs, return the products in that order (models can't be cached). */
    private function cachedProducts(string $key, \Closure $resolve): Collection
    {
        $ids = Cache::remember("product:{$this->id}:{$key}", now()->addHours(6), fn () => $resolve()->pluck('id')->all());
        if (! $ids) {
            return collect();
        }
        $models = self::with('categories')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $models[$id] ?? null)->filter()->values();
    }

    /** Similar products: manual links first, then same category ranked by shared attributes and price proximity. */
    public function similar(int $limit = 8): Collection
    {
        return $this->cachedProducts("similar:{$limit}", function () use ($limit) {
            $manual = $this->links('related')->published()->get();
            if ($manual->count() >= $limit) {
                return $manual->take($limit);
            }
            $cat = $this->canonicalCategory();
            if (! $cat) {
                return $manual;
            }
            $valueIds = $this->attributeValues()->pluck('attribute_values.id')->all();
            $price = (float) $this->price;
            $candidates = self::published()->with('categories')
                ->whereKeyNot($this->id)->whereNotIn('id', $manual->pluck('id'))
                ->inCategories([$cat->id])
                ->withCount(['attributeValues as shared' => fn ($q) => $q->whereIn('attribute_values.id', $valueIds ?: [0])])
                ->limit(60)->get()
                ->sortBy(fn ($p) => [(int) ! $p->inStock(), -$p->shared, abs((float) $p->price - $price)]);

            return $manual->concat($candidates)->take($limit)->values();
        });
    }

    /** Complementary products from other categories ("complete your system"), see config/shop.php. */
    public function complementary(int $limit = 8): Collection
    {
        return $this->cachedProducts("complementary:{$limit}", function () use ($limit) {
            $manual = $this->links('cross_sell')->published()->get();
            $root = $this->canonicalCategory()?->ancestors()->first() ?? $this->canonicalCategory();
            $slugs = config('shop.complementary.'.($root?->slug ?? ''), []);
            if (! $slugs) {
                return $manual->take($limit);
            }
            $tree = Category::tree();
            $picked = collect();
            foreach ($slugs as $slug) {
                $c = $tree->first(fn ($c) => $c->slug === $slug);
                if (! $c) {
                    continue;
                }
                $picked = $picked->concat(
                    self::published()->with('categories')->where('stock_status', '!=', 'outofstock')
                        ->inCategories($c->descendantIds())->orderByDesc('total_sales')->orderByDesc('is_featured')
                        ->limit(max(2, intdiv($limit, max(1, count($slugs))) + 1))->get()
                );
            }

            return $manual->concat($picked)->unique('id')->take($limit)->values();
        });
    }

    public function upsells(int $limit = 4): Collection
    {
        $manual = $this->links('upsell')->published()->get();
        if ($manual->isNotEmpty()) {
            return $manual->take($limit);
        }
        $cat = $this->canonicalCategory();
        if (! $cat || ! $this->price) {
            return collect();
        }

        return self::published()->with('categories')->whereKeyNot($this->id)->inCategories([$cat->id])
            ->whereBetween('price', [(float) $this->price * 1.05, (float) $this->price * 1.8])
            ->where('stock_status', 'instock')->orderBy('price')->limit($limit)->get();
    }
}
