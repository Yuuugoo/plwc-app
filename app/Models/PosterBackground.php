<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Support\Images;
use Illuminate\Database\Eloquent\Model;

/** A background design for the worship flow / ministry posters ("Save as PNG"). */
class PosterBackground extends Model
{
    use RecordsActivity;

    public const IMAGE_DIRECTORY = 'poster_backgrounds';

    protected $fillable = ['name', 'path'];

    protected static function booted(): void
    {
        static::deleted(fn (self $bg) => Images::delete([$bg->path]));
    }

    public function activityArea(): string
    {
        return 'worship';
    }

    public function activityNoun(): string
    {
        return 'poster background';
    }

    public function activityLabel(): ?string
    {
        return $this->name;
    }

    /** @return array<string, mixed> */
    public function present(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'url' => Images::url($this->path)];
    }
}
