<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorshipService extends Model
{
    use HasFactory, RecordsActivity;

    public function activityArea(): string
    {
        return 'worship';
    }

    public function activityNoun(): string
    {
        return 'worship flow';
    }

    public function activityLabel(): ?string
    {
        return trim(($this->service_date?->format('M j, Y') ?? '').' '.($this->title ?? ''));
    }

    /** How an item's value is shown (keys of each item's "type"). */
    public const ITEM_TYPES = [
        'song' => 'Song(s)',
        'scripture' => 'Bible passage',
        'text' => 'Name or text',
        // value holds a ministry role; the name comes from the ministry announcement.
        'ministry' => 'Name from ministry',
        // Fixed items with their own layout (no type choice in the form):
        'plain' => 'Name only',                       // e.g. Apostle's Creed
        'opening' => 'Opening prayer',                // passage, then the emcee prays (note)
        'performance' => 'Performance',               // value: group, note: song
    ];

    /** Types offered in the form's dropdown; the others are fixed items. */
    public const CHOOSABLE_TYPES = ['song', 'scripture', 'text', 'ministry'];

    /** Parts of the flow: a short list before the service, then the lettered order of service. */
    public const SECTIONS = ['before', 'main'];

    protected $fillable = ['service_date', 'title', 'leader', 'notes', 'items', 'ministries', 'ministry_blocks'];

    /**
     * items: ordered list of
     *   { section: before|main, label, type, value?, note?, link?, songs? }
     * songs (song items): [{ title, link? }]; value then holds the titles joined by ", ".
     * e.g. { section: "main", label: "Praise", type: "song", value: "Dakila ang Panginoon" }
     *
     * ministries: [{ role, people }], e.g. { role: "Emcee", people: "Angeline" }
     * ministry_blocks: [{ title, body?, note? }], e.g. { title: "Cleaners", body: "College 3 & 4" }
     */
    protected $casts = [
        'service_date' => 'date',
        'items' => 'array',
        'ministries' => 'array',
        'ministry_blocks' => 'array',
    ];

    /** Song titles in the flow (for short summaries). @return array<int, string> */
    public function songTitles(): array
    {
        return collect($this->items)->where('type', 'song')->pluck('value')->filter()->values()->all();
    }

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
