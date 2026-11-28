<?php

namespace App\Livewire\Admin\Forms;

use App\Livewire\Admin\Forms\Concerns\HandlesTranslations;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Form;

class ProductForm extends Form
{
    use HandlesTranslations;

    public ?Product $product = null;

    public array $name = [];

    public array $short_description = [];

    public array $description = [];

    public array $image_alt = [];

    public string $slug = '';

    public string $sku = '';

    public string $status = 'published';

    public bool $is_featured = false;

    public ?string $regular_price = null;

    public ?string $sale_price = null;

    public ?string $sale_starts_at = null;

    public ?string $sale_ends_at = null;

    public bool $manage_stock = false;

    public ?int $stock_qty = null;

    public ?int $low_stock_threshold = null;

    public string $stock_status = 'instock';

    public ?string $weight = null;

    public array $categories = [];

    public ?int $primary_category_id = null;

    public array $attribute_values = [];

    /** @var array<int, array{name: array, value: array}> */
    public array $specs = [];

    public array $related = [];

    public array $upsell = [];

    public array $cross_sell = [];

    public array $seo_title = [];

    public array $seo_description = [];

    public string $seo_keyword = '';

    public bool $seo_noindex = false;

    public ?string $image = null;

    /** @var array<int, array{path: string, alt: array}> */
    public array $gallery = [];

    public function setProduct(?Product $product): void
    {
        $this->product = $product;
        foreach (['name', 'short_description', 'description', 'image_alt', 'seo_title', 'seo_description'] as $f) {
            $this->{$f} = $this->translations($product, $f);
        }
        if (! $product) {
            return;
        }
        $this->slug = (string) $product->slug;
        $this->status = $product->status ?? 'published';
        $this->is_featured = (bool) $product->is_featured;
        $this->manage_stock = (bool) $product->manage_stock;
        $this->stock_qty = $product->stock_qty;
        $this->low_stock_threshold = $product->low_stock_threshold;
        $this->stock_status = $product->stock_status ?? 'instock';
        $this->primary_category_id = $product->primary_category_id;
        $this->seo_noindex = (bool) $product->seo_noindex;
        $this->image = $product->image;
        $this->sku = (string) $product->sku;
        $this->seo_keyword = (string) $product->seo_keyword;
        $this->regular_price = $product->regular_price !== null ? (string) (float) $product->regular_price : null;
        $this->sale_price = $product->sale_price !== null ? (string) (float) $product->sale_price : null;
        $this->sale_starts_at = $product->sale_starts_at?->format('Y-m-d');
        $this->sale_ends_at = $product->sale_ends_at?->format('Y-m-d');
        $this->weight = $product->weight !== null ? (string) (float) $product->weight : null;
        $this->categories = $product->categories()->pluck('categories.id')->map(fn ($id) => (int) $id)->all();
        $this->attribute_values = $product->attributeValues()->pluck('attribute_values.id')->map(fn ($id) => (int) $id)->all();
        $this->specs = $product->specs->map(fn ($s) => ['name' => $this->translations($s, 'name'), 'value' => $this->translations($s, 'value')])->all();
        $this->gallery = $product->images->map(fn ($i) => ['path' => $i->path, 'alt' => $this->translations($i, 'alt')])->all();
        foreach (['related', 'upsell', 'cross_sell'] as $type) {
            $this->{$type} = $product->links($type)->pluck('products.id')->map(fn ($id) => (int) $id)->all();
        }
    }

    protected function rules(): array
    {
        return [
            ...self::trRules('name', true, 255),
            ...self::trRules('short_description', false, 5000),
            ...self::trRules('description', false, 100000),
            ...self::trRules('image_alt', false, 255),
            ...self::seoRules(),
            'slug' => ['required', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($this->product?->id)],
            'sku' => ['nullable', 'string', 'max:64'],
            'status' => ['required', Rule::in(['published', 'draft'])],
            'is_featured' => ['boolean'],
            'regular_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:regular_price'],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', 'after_or_equal:sale_starts_at'],
            'manage_stock' => ['boolean'],
            'stock_qty' => ['nullable', 'integer', 'min:-9999', 'max:999999'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'stock_status' => ['required', Rule::in(array_keys(Product::STOCK_STATUSES))],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'categories' => ['array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'primary_category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'attribute_values' => ['array'],
            'attribute_values.*' => ['integer', 'exists:attribute_values,id'],
            'specs' => ['array', 'max:60'],
            'specs.*.name.ro' => ['required', 'string', 'max:120'],
            'specs.*.value.ro' => ['required', 'string', 'max:500'],
            'related' => ['array', 'max:24'], 'upsell' => ['array', 'max:24'], 'cross_sell' => ['array', 'max:24'],
            'related.*' => ['integer'], 'upsell.*' => ['integer'], 'cross_sell.*' => ['integer'],
            'seo_keyword' => ['nullable', 'string', 'max:120'],
            'image' => ['nullable', 'string', 'max:255'],
            'gallery' => ['array', 'max:30'],
            'gallery.*.path' => ['required', 'string', 'max:255'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['name.ro' => __('name (RO)'), 'regular_price' => __('price'), 'sale_price' => __('sale price'), 'slug' => 'slug'];
    }

    /** Only the content fields an editor may change. */
    private const CONTENT_FIELDS = ['name', 'short_description', 'description', 'image_alt', 'seo_title', 'seo_description', 'seo_keyword', 'seo_noindex', 'slug'];

    public function save(User $user, StockService $stock): Product
    {
        if (! $this->slug) {
            $this->slug = Str::slug($this->name['ro'] ?? '');
        }
        $this->validate();
        $full = $user->hasAbility('products');

        return DB::transaction(function () use ($user, $stock, $full) {
            $product = $this->product ?? new Product;
            $wasStock = $product->exists ? $product->stock_qty : null;

            $attributes = [
                'name' => $this->plain($this->name),
                'short_description' => $this->rich($this->short_description) ?: null,
                'description' => $this->rich($this->description) ?: null,
                'image_alt' => $this->plain($this->image_alt) ?: null,
                'slug' => $this->slug,
                'seo_keyword' => $this->seo_keyword ?: null,
                ...$this->seoAttributes(),
            ];
            if ($full) {
                $attributes += [
                    'sku' => $this->sku ?: null,
                    'status' => $this->status,
                    'is_featured' => $this->is_featured,
                    'regular_price' => $this->regular_price === '' ? null : $this->regular_price,
                    'sale_price' => $this->sale_price === '' ? null : $this->sale_price,
                    'sale_starts_at' => $this->sale_starts_at ?: null,
                    'sale_ends_at' => $this->sale_ends_at ? $this->sale_ends_at.' 23:59:59' : null,
                    'manage_stock' => $this->manage_stock,
                    'low_stock_threshold' => $this->low_stock_threshold,
                    'stock_status' => $this->stock_status,
                    'weight' => $this->weight === '' ? null : $this->weight,
                    'primary_category_id' => in_array($this->primary_category_id, $this->categories, true) ? $this->primary_category_id : null,
                    'image' => $this->image,
                ];
            } else {
                $attributes = array_intersect_key($attributes, array_flip(self::CONTENT_FIELDS));
            }
            $product->fill($attributes)->save();

            if ($full) {
                // Stock quantity changes are logged.
                if ($this->manage_stock && $this->stock_qty !== null && $this->stock_qty !== $wasStock) {
                    $stock->setQuantity($product, $this->stock_qty, $user, $wasStock === null ? 'initial' : 'manual');
                }
                $product->categories()->sync($this->categories);
                $product->attributeValues()->sync($this->attribute_values);
                $product->specs()->delete();
                foreach (array_values($this->specs) as $i => $spec) {
                    $product->specs()->create(['name' => $this->plain($spec['name']), 'value' => $this->plain($spec['value']), 'sort' => $i]);
                }
                $product->images()->delete();
                foreach (array_values($this->gallery) as $i => $img) {
                    $product->images()->create(['path' => $img['path'], 'alt' => $this->plain($img['alt'] ?? []) ?: null, 'sort' => $i]);
                }
                DB::table('product_links')->where('product_id', $product->id)->delete();
                foreach (['related', 'upsell', 'cross_sell'] as $type) {
                    $ids = Product::whereIn('id', $this->{$type})->whereKeyNot($product->id)->pluck('id');
                    foreach ($ids as $i => $id) {
                        DB::table('product_links')->insert(['product_id' => $product->id, 'linked_id' => $id, 'type' => $type, 'sort' => $i]);
                    }
                }
            }

            foreach (['similar:8', 'complementary:8'] as $key) {
                Cache::forget("product:{$product->id}:{$key}");
            }
            Cache::forget('sitemap.xml');
            $this->product = $product;

            return $product;
        });
    }
}
