<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HistoryPhotoGroup extends Model
{
    protected $fillable = ['title', 'position'];

    public function photos(): HasMany
    {
        return $this->hasMany(HistoryPhoto::class)->orderBy('position')->orderBy('id');
    }

    protected static function booted(): void
    {
        // Delete photo files too (the rows go with the foreign key cascade).
        static::deleting(function (HistoryPhotoGroup $group) {
            $group->photos->each->delete();
        });
    }

    public function present(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'photos' => $this->photos->map->present()->values(),
        ];
    }
}
