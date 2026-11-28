<?php

namespace App\Livewire\Shop;

use App\Services\Cart;
use Livewire\Component;

class AddToCart extends Component
{
    public int $productId;

    public int $qty = 1;

    public bool $compact = false;

    public bool $added = false;

    public function add(Cart $cart): void
    {
        $cart->add($this->productId, max(1, $this->qty));
        $this->added = true;
        $this->dispatch('cart-updated');
    }

    public function render()
    {
        return view('livewire.shop.add-to-cart');
    }
}
