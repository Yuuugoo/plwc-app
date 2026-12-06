<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'location', 'starts_at', 'ends_at', 'is_public'];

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
        ];
    }
}
