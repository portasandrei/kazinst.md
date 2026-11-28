<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithLocale;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Product grid with faceted filters, used by category, search and sale pages. Filters live in the URL. */
class ProductBrowser extends Component
{
    use WithLocale, WithPagination;

    public ?int $categoryId = null;

    public bool $saleOnly = false;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'popular')]
    public string $sort = 'popular';

    #[Url(except: '')]
    public string $min = '';

    #[Url(except: '')]
    public string $max = '';

    #[Url(as: 'stoc', except: false)]
    public bool $inStockOnly = false;

    /** Selected attribute value IDs. */
    #[Url(as: 'f', except: [])]
    public array $filters = [];

    public function updated($name): void
    {
        if ($name !== 'paginators') {
            $this->resetPage();
        }
    }

    public function toggleFilter(int $valueId): void
    {
        $this->filters = in_array($valueId, $this->filters)
            ? array_values(array_diff($this->filters, [$valueId]))
            : [...$this->filters, $valueId];
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('filters', 'min', 'max', 'inStockOnly');
        $this->resetPage();
    }

    private function baseQuery()
    {
        $q = Product::published();
        if ($this->categoryId) {
            $cat = Category::tree()[$this->categoryId] ?? Category::find($this->categoryId);
            $q->inCategories($cat->descendantIds());
        }
        if ($this->saleOnly) {
            $q->whereNotNull('sale_price')->whereColumn('price', '<', 'regular_price');
        }

        return $q->search($this->search);
    }

    public function render()
    {
        $base = $this->baseQuery();
        $productIds = (clone $base)->pluck('id');

        // Facets: attribute values present in the current product set (before attribute filters).
        $facetRows = DB::table('attribute_value_product as avp')
            ->join('attribute_values as av', 'av.id', '=', 'avp.attribute_value_id')
            ->whereIn('avp.product_id', $productIds->take(3000))
            ->groupBy('avp.attribute_value_id', 'av.attribute_id')
            ->selectRaw('avp.attribute_value_id as id, av.attribute_id, count(*) as c')
            ->get();
        $attributes = Attribute::where('is_filterable', true)->whereIn('id', $facetRows->pluck('attribute_id')->unique())
            ->with(['values' => fn ($q) => $q->whereIn('id', $facetRows->pluck('id'))])->orderBy('sort')->get()
            ->each(fn ($a) => $a->values->each(fn ($v) => $v->count = $facetRows->firstWhere('id', $v->id)->c ?? 0))
            ->filter(fn ($a) => $a->values->count() > 1 || in_array($a->values->first()?->id, $this->filters))
            ->values();

        $priceRange = (clone $base)->selectRaw('min(price) as lo, max(price) as hi')->first();

        $q = clone $base;
        // Attribute filters: AND across attributes, OR within one attribute.
        if ($this->filters) {
            $byAttr = AttributeValue::whereIn('id', $this->filters)->get()->groupBy('attribute_id');
            foreach ($byAttr as $values) {
                $q->whereHas('attributeValues', fn ($w) => $w->whereIn('attribute_values.id', $values->pluck('id')));
            }
        }
        if (is_numeric($this->min)) {
            $q->where('price', '>=', (float) $this->min);
        }
        if (is_numeric($this->max)) {
            $q->where('price', '<=', (float) $this->max);
        }
        if ($this->inStockOnly) {
            $q->where('stock_status', 'instock');
        }

        // Out-of-stock products always sink to the end.
        $q->orderByRaw("case when stock_status = 'outofstock' then 1 else 0 end");
        match ($this->sort) {
            'price_asc' => $q->orderByRaw('price is null')->orderBy('price'),
            'price_desc' => $q->orderByDesc('price'),
            'new' => $q->latest('id'),
            'name' => $q->orderBy('name->'.app()->getLocale()),
            default => $q->orderByDesc('is_featured')->orderByDesc('total_sales')->orderBy('sort')->orderByDesc('id'),
        };

        return view('livewire.shop.product-browser', [
            'products' => $q->with('categories')->paginate(config('shop.per_page')),
            'facets' => $attributes,
            'priceRange' => $priceRange,
            'activeCount' => count($this->filters) + (int) is_numeric($this->min) + (int) is_numeric($this->max) + (int) $this->inStockOnly,
        ]);
    }
}
