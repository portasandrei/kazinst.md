<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/** Session cart: [product_id => qty]. */
class Cart
{
    private const KEY = 'cart';

    public function items(): array
    {
        return session(self::KEY, []);
    }

    public function add(int $productId, int $qty = 1): void
    {
        $items = $this->items();
        $items[$productId] = min(999, ($items[$productId] ?? 0) + max(1, $qty));
        session([self::KEY => $items]);
    }

    public function set(int $productId, int $qty): void
    {
        $items = $this->items();
        if ($qty <= 0) {
            unset($items[$productId]);
        } else {
            $items[$productId] = min(999, $qty);
        }
        session([self::KEY => $items]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return array_sum($this->items());
    }

    /** @return Collection<int, array{product: Product, qty: int, total: float}> */
    public function lines(): Collection
    {
        $items = $this->items();
        if (! $items) {
            return collect();
        }
        $products = Product::published()->with('categories')->whereIn('id', array_keys($items))->get()->keyBy('id');

        return collect($items)->map(fn ($qty, $id) => isset($products[$id]) ? [
            'product' => $products[$id], 'qty' => $qty, 'total' => (float) $products[$id]->price * $qty,
        ] : null)->filter()->values();
    }

    public function total(): float
    {
        return $this->lines()->sum('total');
    }
}
