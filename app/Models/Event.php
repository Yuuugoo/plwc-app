<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Support\Images;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory, RecordsActivity;

    public function activityArea(): string
    {
        return 'events';
    }

    public function activityNoun(): string
    {
        return 'event';
    }

    public function activityLabel(): ?string
    {
        return $this->title;
    }

    public const IMAGE_DIRECTORY = 'event_covers';

    protected $fillable = ['title', 'description', 'location', 'starts_at', 'ends_at', 'is_public'];

    protected static function booted(): void
    {
        static::deleted(fn (Event $event) => $event->image && Images::delete([$event->image]));
    }

    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true);
    }

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_public' => 'boolean',
    ];

    /** Events that have not finished yet, soonest first. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn ($q) => $q
            ->where('starts_at', '>=', now()->startOfDay())
            ->orWhere('ends_at', '>=', now()))
            ->orderBy('starts_at');
    }

    /** Shape used by the members area and admin lists. */
    public function present(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'is_public' => $this->is_public,
            'image' => Images::url($this->image),
            'thumb' => Images::thumbUrl($this->image),
        ];
    }
}
