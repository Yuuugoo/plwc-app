<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HistoryPhotoGroup extends Model
{
    use RecordsActivity;

    public function activityArea(): string
    {
        return 'history';
    }

    public function activityNoun(): string
    {
        return 'history photo group';
    }

    public function activityLabel(): ?string
    {
        return $this->title;
    }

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
