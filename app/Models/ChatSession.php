<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatSession extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = ['operator_active' => 'boolean', 'last_visitor_at' => 'datetime', 'admin_read_at' => 'datetime'];

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }

    public function lead(): HasOne
    {
        return $this->hasOne(Lead::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /** Conversations with visitor messages the admin has not opened yet. */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNotNull('last_visitor_at')
            ->where(fn ($q) => $q->whereNull('admin_read_at')->orWhereColumn('last_visitor_at', '>', 'admin_read_at'));
    }

    public function isUnread(): bool
    {
        return $this->last_visitor_at && (! $this->admin_read_at || $this->last_visitor_at->gt($this->admin_read_at));
    }

    /** Name shown in the admin: what the visitor typed, the lead's name, or "Anonymous visitor". */
    public function displayName(): string
    {
        return $this->visitor_name ?: ($this->lead?->name ?? __('Anonymous visitor'));
    }
}
