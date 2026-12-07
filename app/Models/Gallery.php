<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\Images;
use Illuminate\Support\Facades\Storage;

class Gallery extends Model
{
    use HasFactory, RecordsActivity;

    public function activityArea(): string
    {
        return 'gallery';
    }

    public function activityNoun(): string
    {
        return 'gallery album';
    }

    public function activityLabel(): ?string
    {
        return $this->event_name;
    }

    /** Uploaded photos are stored on the "public" disk in this folder. */
    public const IMAGE_DIRECTORY = 'event_images';

    protected $fillable = [
        'event_name',
        'event_description',
        'event_images',
        'event_type',
    ];

    /** event_images holds a JSON array of paths relative to the public disk. */
    protected $casts = [
        'event_images' => 'array',
    ];

    /** @return array<int, string> */
    public function imagePaths(): array
    {
        return array_values(array_filter((array) $this->event_images, 'is_string'));
    }

    /** @return array<int, string> Public URLs of the photos. */
    public function imageUrls(): array
    {
        return array_map(fn ($path) => Storage::disk('public')->url($path), $this->imagePaths());
    }

    /** @return array<int, string> Thumbnail URLs (the full photo when no thumbnail exists). */
    public function thumbUrls(): array
    {
        return array_map(Images::thumbUrl(...), $this->imagePaths());
    }

    /** Delete photo files and thumbnails (only files inside the gallery folder). */
    public static function deleteImageFiles(array $paths): void
    {
        $paths = array_filter($paths, fn ($p) => is_string($p) && str_starts_with($p, self::IMAGE_DIRECTORY.'/'));
        if ($paths) {
            Images::delete(array_values($paths));
        }
    }

    protected static function booted(): void
    {
        // Removing an album removes its photos from disk as well.
        static::deleted(fn (Gallery $gallery) => self::deleteImageFiles($gallery->imagePaths()));
    }
}
