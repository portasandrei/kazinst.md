<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithLocale;
use App\Models\Category;
use App\Models\Product;
use Livewire\Component;

class SearchBox extends Component
{
    use WithLocale;

    public string $q = '';

    public function render()
    {
        $term = trim($this->q);
        $products = collect();
        $categories = collect();
        if (mb_strlen($term) >= 2) {
            $products = Product::published()->search($term)->with('categories')
                ->orderByRaw("case when stock_status = 'outofstock' then 1 else 0 end")
                ->orderByDesc('total_sales')->limit(6)->get();
            $needle = mb_strtolower($term);
            $categories = Category::tree()->filter(fn ($c) => $c->product_count > 0 && str_contains(mb_strtolower($c->name), $needle))->take(4);
        }

        return view('livewire.shop.search-box', compact('products', 'categories', 'term'));
    }
}
