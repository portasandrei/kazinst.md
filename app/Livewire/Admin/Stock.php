<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithTable;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/** Spreadsheet-style quick editor for prices and stock; every cell saves on change. */
#[Title('Stock & prices')]
class Stock extends AdminComponent
{
    use WithTable;

    protected string $ability = 'stock';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $filter = '';

    public string $bulkPercent = '';

    protected function sortable(): array
    {
        return ['name' => 'search_text', 'price' => 'regular_price', 'stock' => 'stock_qty', 'sku' => 'sku'];
    }

    public function updateCell(StockService $stock, int $id, string $field, mixed $value): void
    {
        $product = Product::findOrFail($id);
        $rules = [
            'regular_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'stock_qty' => ['nullable', 'integer', 'min:-9999', 'max:999999'],
            'stock_status' => ['required', 'in:'.implode(',', array_keys(Product::STOCK_STATUSES))],
        ];
        abort_unless(isset($rules[$field]), 422);
        $value = $value === '' ? null : $value;
        $v = Validator::make([$field => $value], [$field => $rules[$field]]);
        if ($v->fails()) {
            $this->toast($v->errors()->first(), 'error');

            return;
        }
        if ($field === 'sale_price' && $value !== null && $product->regular_price !== null && (float) $value >= (float) $product->regular_price) {
            $this->toast(__('The sale price must be lower than the regular price.'), 'error');

            return;
        }

        if ($field === 'stock_qty') {
            $value === null
                ? $product->forceFill(['manage_stock' => false, 'stock_qty' => null])->save()
                : $stock->setQuantity($product, (int) $value, $this->user(), 'inventory');
        } else {
            $product->{$field} = $value;
            $product->save();
        }
        $this->toast(__('Saved: :name', ['name' => $product->getTranslation('name', 'ro')]));
    }

    /** Raise/lower regular prices of the filtered products by a percentage. */
    public function applyPercent(): void
    {
        $this->authorizeAbility('products');
        $pct = (float) str_replace(',', '.', $this->bulkPercent);
        if ($pct === 0.0 || abs($pct) > 90) {
            $this->toast(__('Enter a percentage between -90 and 90.'), 'error');

            return;
        }
        $count = 0;
        $this->query()->whereNotNull('regular_price')->chunkById(200, function ($chunk) use ($pct, &$count) {
            foreach ($chunk as $p) {
                $p->regular_price = round((float) $p->regular_price * (1 + $pct / 100), 2);
                if ($p->sale_price !== null && (float) $p->sale_price >= (float) $p->regular_price) {
                    $p->sale_price = null;
                }
                $p->save();
                $count++;
            }
        });
        $this->bulkPercent = '';
        $this->toast(__('Prices updated for :count products.', ['count' => $count]));
    }

    private function query()
    {
        $q = Product::query()->search($this->search);
        if ($this->category && $cat = Category::find((int) $this->category)) {
            $q->inCategories($cat->descendantIds() ?: [$cat->id]);
        }
        match ($this->filter) {
            'low' => $q->where('manage_stock', true)->whereRaw('stock_qty <= coalesce(low_stock_threshold, 3)'),
            'out' => $q->where('stock_status', 'outofstock'),
            'sale' => $q->whereNotNull('sale_price'),
            'noprice' => $q->whereNull('regular_price'),
            default => null,
        };

        return $q;
    }

    public function render()
    {
        return view('livewire.admin.stock', [
            'products' => $this->applySort($this->query(), 'search_text')->paginate(50),
            'categories' => Category::orderBy('parent_id')->orderBy('sort')->get(),
        ]);
    }
}
