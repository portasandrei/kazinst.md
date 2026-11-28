<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Category extends Model
{
    use HasTranslations;

    /** Product image shown when the category has none (set by tree(); never saved). */
    public ?string $fallbackImage = null;

    public array $translatable = ['name', 'description', 'seo_title', 'seo_description'];

    protected $guarded = ['id'];

    protected $casts = ['is_visible' => 'boolean'];

    public int $product_count = 0;

    protected static function booted(): void
    {
        static::saved(fn () => self::flushTree());
        static::deleted(fn () => self::flushTree());
    }

    private static ?Collection $memo = null;

    public static function flushTree(): void
    {
        Cache::forget('category-tree');
        self::$memo = null;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /** Whole visible tree, cached: [id => Category] with children + product counts (incl. descendants). */
    public static function tree(): Collection
    {
        if (self::$memo) {
            return self::$memo;
        }
        // Cache raw rows (plain arrays) — the cache store refuses to unserialize model objects.
        $data = Cache::rememberForever('category-tree', function () {
            $rows = self::where('is_visible', true)->orderBy('sort')->orderBy('id')->get();

            return [
                'rows' => $rows->map->getAttributes()->all(),
                'counts' => self::distinctCounts($rows),
                'fallbackImages' => self::fallbackImages($rows),
            ];
        });
        $all = self::hydrate($data['rows'])->keyBy('id');
        foreach ($all as $c) {
            $c->setRelation('children', $all->where('parent_id', $c->id)->values());
            $c->product_count = (int) ($data['counts'][$c->id] ?? 0);
            // Categories without their own picture show their best-selling product (menus, tiles, /categorii).
            $c->fallbackImage = $data['fallbackImages'][$c->id] ?? null;
        }

        return self::$memo = $all;
    }

    /** Published products per category, counting descendants and each product once. */
    private static function distinctCounts(Collection $rows): array
    {
        $parent = $rows->pluck('parent_id', 'id')->all();
        $sets = [];
        DB::table('category_product')
            ->join('products', 'products.id', '=', 'category_product.product_id')
            ->where('products.status', 'published')
            ->select('category_id', 'product_id')
            ->orderBy('category_id')
            ->each(function ($row) use (&$sets, $parent) {
                // Credit the product to its category and every ancestor.
                for ($id = $row->category_id, $guard = 0; $id && $guard < 10; $id = $parent[$id] ?? null, $guard++) {
                    $sets[$id][$row->product_id] = true;
                }
            });

        return array_map('count', $sets);
    }

    /** Own image, or the fallback picked in tree(). */
    public function thumbnail(): ?string
    {
        return $this->image ?: $this->fallbackImage;
    }

    /** Image of the best-selling published product in each image-less category or its descendants. */
    private static function fallbackImages(Collection $rows): array
    {
        $images = [];
        foreach ($rows->whereNull('image') as $category) {
            $ids = [$category->id];
            for ($i = 0; $i < count($ids); $i++) {
                array_push($ids, ...$rows->where('parent_id', $ids[$i])->pluck('id')->all());
            }
            $images[$category->id] = Product::published()->whereNotNull('image')
                ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $ids))
                ->orderByDesc('total_sales')->orderByDesc('id')->value('image');
        }

        return array_filter($images);
    }

    public static function roots(): Collection
    {
        return self::tree()->whereNull('parent_id')->filter(fn ($c) => $c->product_count > 0)->values();
    }

    /** Slug path from root, e.g. "podele-calde/distribuitoare". */
    public function path(): string
    {
        $tree = self::tree();
        $parts = [];
        $c = $tree[$this->id] ?? $this;
        $guard = 0;
        while ($c && $guard++ < 10) {
            array_unshift($parts, $c->slug);
            $c = $c->parent_id ? ($tree[$c->parent_id] ?? null) : null;
        }

        return implode('/', $parts);
    }

    public function ancestors(): Collection
    {
        $tree = self::tree();
        $out = collect();
        $c = $this->parent_id ? ($tree[$this->parent_id] ?? null) : null;
        while ($c) {
            $out->prepend($c);
            $c = $c->parent_id ? ($tree[$c->parent_id] ?? null) : null;
        }

        return $out;
    }

    /** IDs of this category and all descendants. */
    public function descendantIds(): array
    {
        $tree = self::tree();
        $ids = [$this->id];
        $queue = [$this->id];
        while ($queue) {
            $id = array_shift($queue);
            foreach ($tree->where('parent_id', $id) as $child) {
                $ids[] = $child->id;
                $queue[] = $child->id;
            }
        }

        return $ids;
    }

    public function url(?string $locale = null): string
    {
        return localized_url('categorie/'.$this->path(), $locale);
    }

    public function metaTitle(): string
    {
        return $this->ownTranslation('seo_title') ?: __('shop.cat_title', ['name' => $this->name, 'site' => setting('site_name', 'Kazinst')]);
    }

    public function metaDescription(): string
    {
        return $this->ownTranslation('seo_description') ?: str(strip_tags((string) $this->ownTranslation('description')))->squish()->limit(158)->toString()
            ?: __('shop.cat_meta', ['name' => $this->name]);
    }
}
