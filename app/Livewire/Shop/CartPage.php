<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithLocale;
use App\Services\Cart;
use App\Services\OrderService;
use Livewire\Component;

/** Cart + checkout on one page (cash on delivery / pickup, like the current WooCommerce flow). */
class CartPage extends Component
{
    use WithLocale;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $city = '';

    public string $address = '';

    public string $note = '';

    public string $delivery = 'pickup';

    public ?string $placed = null;

    public ?string $placedEmail = null;

    public function mount(): void
    {
        $this->city = __('shop.city_name');
    }

    public function setQty(Cart $cart, int $productId, int $qty): void
    {
        $cart->set($productId, $qty);
        $this->dispatch('cart-updated');
    }

    public function remove(Cart $cart, int $productId): void
    {
        $cart->set($productId, 0);
        $this->dispatch('cart-updated');
    }

    public function placeOrder(OrderService $orders): void
    {
        $data = $this->validate(OrderService::rules());
        $order = $orders->placeFromCart($data, request()->ip());

        if ($order) {
            $this->placed = $order->number;
            $this->placedEmail = $order->customer_email;
            $this->dispatch('cart-updated');
        }
    }

    public function render(Cart $cart)
    {
        return view('livewire.shop.cart-page', ['lines' => $cart->lines(), 'total' => $cart->total()]);
    }
}
