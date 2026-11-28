<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Rules\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Turns the session cart into an order and keeps managed stock in sync. */
final class OrderService
{
    public function __construct(private readonly Cart $cart) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', new Phone],
            'email' => ['nullable', 'email', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['required_if:delivery,courier', 'nullable', 'string', 'max:255'],
            'delivery' => ['required', 'in:pickup,courier'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @throws ValidationException */
    public function placeFromCart(array $customer, string $ip): ?Order
    {
        $key = 'order:'.sha1($ip);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['phone' => __('shop.too_many')]);
        }

        $lines = $this->cart->lines();
        if ($lines->isEmpty()) {
            return null;
        }
        RateLimiter::hit($key, 3600);

        $order = DB::transaction(function () use ($lines, $customer) {
            $order = Order::create([
                'number' => $this->nextNumber(),
                'customer_name' => strip_tags($customer['name']),
                'customer_phone' => Phone::normalize($customer['phone']),
                'customer_email' => $customer['email'] ?: null,
                'city' => strip_tags((string) ($customer['city'] ?? '')) ?: null,
                'address' => strip_tags((string) ($customer['address'] ?? '')) ?: null,
                'note' => strip_tags((string) ($customer['note'] ?? '')) ?: null,
                'delivery' => $customer['delivery'],
                'total' => $lines->sum('total'),
                'locale' => app()->getLocale(),
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = Product::lockForUpdate()->find($line['product']->id);
                $order->items()->create([
                    'product_id' => $product->id, 'name' => $product->name, 'sku' => $product->sku,
                    'price' => $product->price ?? 0, 'qty' => $line['qty'], 'total' => (float) $product->price * $line['qty'],
                ]);
                if ($product->manage_stock && $product->stock_qty !== null) {
                    $product->stock_qty -= $line['qty'];
                    $product->save();
                    StockMovement::create([
                        'product_id' => $product->id, 'change' => -$line['qty'], 'qty_after' => $product->stock_qty,
                        'reason' => 'order', 'note' => $order->number,
                    ]);
                }
                $product->increment('total_sales', $line['qty']);
            }

            return $order;
        });

        $this->cart->clear();

        return $order;
    }

    private function nextNumber(): string
    {
        do {
            $number = 'KZ-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        } while (Order::where('number', $number)->exists());

        return $number;
    }
}
