<?php

namespace App\Models;

use App\Support\Images;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoryPhoto extends Model
{
    public const IMAGE_DIRECTORY = 'history';

    protected $fillable = ['path', 'caption', 'position'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(HistoryPhotoGroup::class, 'history_photo_group_id');
    }

    protected static function booted(): void
    {
        static::deleted(fn (HistoryPhoto $photo) => Images::delete([$photo->path]));
    }

    public function present(): array
    {
        return [
            'id' => $this->id,
            'caption' => $this->caption,
            'url' => Images::url($this->path),
            'thumb' => Images::thumbUrl($this->path),
        ];
    }
}
