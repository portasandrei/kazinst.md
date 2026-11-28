<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['total' => 'decimal:2', 'admin_mailed_at' => 'datetime', 'customer_mailed_at' => 'datetime'];

    public const STATUSES = [
        'new' => 'Nouă', 'confirmed' => 'Confirmată', 'shipped' => 'Expediată',
        'completed' => 'Finalizată', 'cancelled' => 'Anulată',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
