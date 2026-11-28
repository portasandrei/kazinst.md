<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithLocale;
use App\Models\Product;
use App\Services\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

/** Header cart badge. Also the single handler for "add to cart" buttons on product cards. */
class CartCounter extends Component
{
    use WithLocale;

    public ?string $toast = null;

    #[On('cart-updated')]
    public function refresh(): void {}

    #[On('cart-add')]
    public function add(Cart $cart, int $id, int $qty = 1): void
    {
        $product = Product::published()->where('stock_status', '!=', 'outofstock')->find($id);
        if (! $product) {
            return;
        }
        $cart->add($product->id, $qty);
        $this->toast = $product->name;
    }

    public function render(Cart $cart)
    {
        return view('livewire.shop.cart-counter', ['count' => $cart->count()]);
    }
}
