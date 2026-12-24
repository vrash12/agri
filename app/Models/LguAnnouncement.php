<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A notice from one LGU agriculture office to every farmer registered in that municipality. */
class LguAnnouncement extends Model
{
    // Municipality, author and publication time are set by the service, never from input.
    protected $fillable = ['title', 'body', 'expires_at'];

    protected function casts(): array
    {
        return [
            'municipality_id' => 'integer', 'author_user_id' => 'integer',
            'published_at' => 'datetime', 'expires_at' => 'datetime', 'withdrawn_at' => 'datetime',
        ];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    /** Published, not withdrawn and not past its show-until time. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('withdrawn_at')->where('published_at', '<=', now())
            ->where(fn (Builder $active) => $active->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isVisible(): bool
    {
        return $this->withdrawn_at === null && $this->published_at?->lte(now()) && ($this->expires_at === null || $this->expires_at->gt(now()));
    }
}
