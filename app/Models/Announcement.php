<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use HasFactory, RecordsActivity;

    public function activityArea(): string
    {
        return 'announcements';
    }

    public function activityNoun(): string
    {
        return 'announcement';
    }

    public function activityLabel(): ?string
    {
        return $this->title;
    }

    protected $fillable = ['title', 'body', 'is_pinned', 'published_at', 'expires_at'];

    protected $casts = [
        'is_pinned' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Published and not yet expired, pinned first, newest first. */
    public function scopeVisible(Builder $query): void
    {
        $query->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at');
    }

    /** draft | scheduled | live | expired */
    public function status(): string
    {
        return match (true) {
            $this->published_at === null => 'draft',
            $this->published_at->isFuture() => 'scheduled',
            $this->expires_at?->isPast() ?? false => 'expired',
            default => 'live',
        };
    }
}
