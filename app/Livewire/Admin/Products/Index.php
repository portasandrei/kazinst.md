<?php

namespace App\Livewire\Admin\Products;

use App\Livewire\Admin\AdminComponent;
use App\Livewire\Admin\Concerns\WithTable;
use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Title('Products')]
class Index extends AdminComponent
{
    use WithTable;

    protected string $ability = 'products.content';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $stock = '';

    #[Url(except: '')]
    public string $seo = '';

    protected function sortable(): array
    {
        return ['name' => 'search_text', 'price' => 'price', 'sku' => 'sku', 'updated' => 'updated_at', 'sales' => 'total_sales', 'stock' => 'stock_qty'];
    }

    public function updating($name): void
    {
        if (in_array($name, ['category', 'status', 'stock', 'seo'], true)) {
            $this->resetPage();
        }
    }

    public function bulk(string $action): void
    {
        $this->authorizeAbility('products');
        $ids = array_map('intval', $this->selected);
        if (! $ids) {
            return;
        }
        match ($action) {
            'publish' => Product::whereIn('id', $ids)->update(['status' => 'published']),
            'draft' => Product::whereIn('id', $ids)->update(['status' => 'draft']),
            'instock' => Product::whereIn('id', $ids)->update(['stock_status' => 'instock']),
            'outofstock' => Product::whereIn('id', $ids)->update(['stock_status' => 'outofstock']),
            'delete' => $this->deleteMany($ids),
            default => null,
        };
        Category::flushTree();
        $this->selected = [];
        $this->toast(__('Action applied to :count products.', ['count' => count($ids)]));
    }

    private function deleteMany(array $ids): void
    {
        $this->authorizeAbility('admin');
        Product::whereIn('id', $ids)->get()->each->delete();
    }

    public function duplicate(int $id)
    {
        $this->authorizeAbility('products');
        $src = Product::with(['categories', 'attributeValues', 'specs', 'images'])->findOrFail($id);
        $copy = $src->replicate(['wp_id', 'total_sales', 'views']);
        $copy->slug = $src->slug.'-copie-'.substr(uniqid(), -4);
        $copy->status = 'draft';
        $copy->save();
        $copy->categories()->sync($src->categories->pluck('id'));
        $copy->attributeValues()->sync($src->attributeValues->pluck('id'));
        $src->specs->each(fn ($s) => $copy->specs()->create($s->only(['name', 'value', 'sort'])));
        $src->images->each(fn ($i) => $copy->images()->create($i->only(['path', 'alt', 'sort'])));

        return $this->redirectRoute('admin.products.edit', $copy, navigate: true);
    }

    public function render()
    {
        $q = Product::query()->with('categories')->search($this->search);
        if ($this->category) {
            $cat = Category::find((int) $this->category);
            $cat && $q->inCategories($cat->descendantIds() ?: [$cat->id]);
        }
        $this->status && $q->where('status', $this->status);
        match ($this->stock) {
            'low' => $q->where('manage_stock', true)->whereRaw('stock_qty <= coalesce(low_stock_threshold, 3)'),
            'instock', 'outofstock', 'onbackorder' => $q->where('stock_status', $this->stock),
            default => null,
        };
        match ($this->seo) {
            'missing_title' => $q->whereNull('seo_title'),
            'missing_desc' => $q->whereNull('seo_description'),
            'no_description' => $q->whereNull('description'),
            'no_image' => $q->whereNull('image'),
            'sale' => $q->whereNotNull('sale_price')->whereColumn('price', '<', 'regular_price'),
            default => null,
        };

        return view('livewire.admin.products.index', [
            'products' => $this->applySort($q)->paginate($this->perPage),
            'categories' => Category::orderBy('parent_id')->orderBy('sort')->get(),
            'canCommerce' => $this->user()->hasAbility('products'),
        ]);
    }
}
