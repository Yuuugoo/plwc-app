<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Gallery extends Model
{
    use HasFactory;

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

    /** Delete photo files from disk (only files inside the gallery folder). */
    public static function deleteImageFiles(array $paths): void
    {
        $paths = array_filter($paths, fn ($p) => is_string($p) && str_starts_with($p, self::IMAGE_DIRECTORY.'/'));
        if ($paths) {
            Storage::disk('public')->delete(array_values($paths));
        }
    }

    protected static function booted(): void
    {
        // Removing an album removes its photos from disk as well.
        static::deleted(fn (Gallery $gallery) => self::deleteImageFiles($gallery->imagePaths()));
    }
}
