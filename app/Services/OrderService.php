<?php

namespace App\Services;

use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Rules\EmailList;
use App\Rules\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Turns the session cart into an order, keeps managed stock in sync and emails the shop and the customer. */
final class OrderService
{
    public function __construct(private readonly Cart $cart) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', new Phone],
            'email' => ['nullable', 'string', 'max:190', 'email:rfc,filter'],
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
                'customer_email' => filled($customer['email'] ?? null) ? mb_strtolower(trim($customer['email'])) : null,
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
        $this->notify($order);

        return $order;
    }

    /**
     * Emails the order to the shop (addresses from Admin → Setări) and a confirmation to the customer.
     * A failed email never loses the order: the error is stored on it and shown in Admin → Comenzi.
     */
    public function notify(Order $order): void
    {
        $errors = [];
        $shop = EmailList::parse(setting('order_email') ?: (setting('contact_email') ?: setting('email')));

        $send = function (array $to, bool $forShop, string $column, ?string $locale) use ($order, &$errors) {
            try {
                Mail::to($to)->locale($locale)->send(new OrderPlaced($order, $forShop));
                $order->forceFill([$column => now()]);
            } catch (Throwable $e) {
                report($e);
                $errors[] = ($forShop ? 'magazin' : 'client').': '.$e->getMessage();
            }
        };

        $shop ? $send($shop, true, 'admin_mailed_at', config('shop.default_locale')) : $errors[] = 'magazin: nicio adresă în Setări';
        if ($order->customer_email) {
            $send([$order->customer_email], false, 'customer_mailed_at', $order->locale);
        }

        $order->forceFill(['mail_error' => $errors ? mb_substr(implode(' | ', $errors), 0, 255) : null])->save();
    }

    private function nextNumber(): string
    {
        do {
            $number = 'KZ-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        } while (Order::where('number', $number)->exists());

        return $number;
    }
}
