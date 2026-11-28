<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $guarded = ['id'];

    public const TYPES = [
        'consultation' => 'Product consultation',
        'installation' => 'Commissioning',
        'service' => 'Maintenance',
        'repair' => 'Repair',
        'quote' => 'Price quote',
    ];

    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'won' => 'Won', 'lost' => 'Lost'];

    /** Type labels in the admin language. */
    public static function types(): array
    {
        return array_map(fn (string $label) => __($label), self::TYPES);
    }

    /** Status labels in the admin language. */
    public static function statuses(): array
    {
        return array_map(fn (string $label) => __($label), self::STATUSES);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'chat_session_id', 'chat_session_id')->orderBy('id');
    }
}
