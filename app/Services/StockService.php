<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** All manual stock changes go through here so every change is logged with who/why. */
final class StockService
{
    public function setQuantity(Product $product, int $qty, ?User $user, string $reason = 'manual', ?string $note = null): void
    {
        DB::transaction(function () use ($product, $qty, $user, $reason, $note) {
            $before = (int) ($product->stock_qty ?? 0);
            $product->manage_stock = true;
            $product->stock_qty = $qty;
            $product->save();

            if ($qty !== $before) {
                StockMovement::create([
                    'product_id' => $product->id, 'user_id' => $user?->id, 'change' => $qty - $before,
                    'qty_after' => $qty, 'reason' => $reason, 'note' => $note,
                ]);
            }
        });
    }

    public function adjust(Product $product, int $delta, ?User $user, string $reason = 'manual', ?string $note = null): void
    {
        $this->setQuantity($product, (int) ($product->stock_qty ?? 0) + $delta, $user, $reason, $note);
    }
}
