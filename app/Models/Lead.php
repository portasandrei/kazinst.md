<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $guarded = ['id'];

    public const TYPES = [
        'consultation' => 'Consultație produs',
        'installation' => 'Punere în funcțiune',
        'service' => 'Deservire tehnică',
        'repair' => 'Reparație',
        'quote' => 'Ofertă de preț',
    ];

    public const STATUSES = ['new' => 'Nou', 'contacted' => 'Contactat', 'won' => 'Câștigat', 'lost' => 'Pierdut'];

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
