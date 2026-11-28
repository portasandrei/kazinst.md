<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['total' => 'decimal:2', 'admin_mailed_at' => 'datetime', 'customer_mailed_at' => 'datetime'];

    public const STATUSES = [
        'new' => 'New', 'confirmed' => 'Confirmed', 'shipped' => 'Shipped',
        'completed' => 'Completed', 'cancelled' => 'Cancelled',
    ];

    /** Status labels in the admin language. */
    public static function statuses(): array
    {
        return array_map(fn (string $label) => __($label), self::STATUSES);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
