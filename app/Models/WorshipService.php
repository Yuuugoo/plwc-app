<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorshipService extends Model
{
    use HasFactory;

    /** Kinds of items in a worship flow, in the order they are offered in forms. */
    public const ITEM_TYPES = [
        'song' => 'Song',
        'prayer' => 'Prayer',
        'scripture' => 'Scripture reading',
        'sermon' => 'Sermon',
        'offering' => 'Offering',
        'announcements' => 'Announcements',
        'other' => 'Other',
    ];

    protected $fillable = ['service_date', 'title', 'leader', 'notes', 'items'];

    /**
     * items: ordered list of
     *   { type, title, detail?, link? }
     * e.g. { type: "song", title: "Way Maker", detail: "Key of E", link: "https://youtu.be/..." }
     */
    protected $casts = [
        'service_date' => 'date',
        'items' => 'array',
    ];

    /** The next service from today, or failing that the most recent one. */
    public static function current(): ?self
    {
        return static::whereDate('service_date', '>=', today())->orderBy('service_date')->first()
            ?? static::orderByDesc('service_date')->first();
    }

    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('service_date');
    }
}
