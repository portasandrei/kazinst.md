<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One chat line. role: user (visitor) | assistant (AI) | operator (a person in the admin). */
class ChatMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['products' => 'array'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
