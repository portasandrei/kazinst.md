<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A message sent through the contact form on /contacte. */
class ContactMessage extends Model
{
    public const STATUSES = ['new' => 'Nou', 'read' => 'Citit', 'replied' => 'Răspuns', 'spam' => 'Spam'];

    protected $guarded = ['id'];

    protected $casts = ['mailed_at' => 'datetime', 'read_at' => 'datetime'];

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'read_by');
    }

    /** Everything except spam. */
    public function scopeInbox(Builder $query): Builder
    {
        return $query->where('status', '!=', 'spam');
    }

    public function markRead(User $user): void
    {
        if ($this->status === 'new') {
            $this->update(['status' => 'read', 'read_at' => now(), 'read_by' => $user->id]);
        }
    }
}
