<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saving uploaded photos on the "public" disk.
 *
 * With PHP's GD extension enabled, photos are scaled down to a sensible size,
 * re-encoded (which also strips camera metadata such as GPS location) and get
 * a small thumbnail in "thumbs/<same path>" for grids. Without GD the
 * original file is stored as-is and pages simply use the full image.
 */
class Images
{
    public const THUMB_DIRECTORY = 'thumbs';
    public const THUMB_SIZE = 640;

    public static function canProcess(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    /** Store an upload in $directory; returns its path on the public disk. */
    public static function store(UploadedFile $file, string $directory, int $maxDimension = 2560, bool $thumbnail = true): string
    {
        $image = self::canProcess() ? self::load($file->getRealPath()) : null;

        if (! $image) {
            return $file->store($directory, 'public');
        }

        [$format, $extension] = self::outputFormat($file->getMimeType());
        $path = trim($directory, '/').'/'.Str::random(40).'.'.$extension;

        $resized = self::fit($image, $maxDimension);
        Storage::disk('public')->put($path, self::encode($resized, $format, 85));

        if ($thumbnail) {
            Storage::disk('public')->put(self::thumbPath($path), self::encode(self::fit($resized, self::THUMB_SIZE), $format, 78));
        }

        return $path;
    }

    /** Create the thumbnail for an existing stored image (used by images:optimize). */
    public static function makeThumbnail(string $path): bool
    {
        $disk = Storage::disk('public');
        if (! self::canProcess() || ! $disk->exists($path) || $disk->exists(self::thumbPath($path))) {
            return false;
        }

        $image = self::load($disk->path($path));
        if (! $image) {
            return false;
        }

        [$format] = self::outputFormat($disk->mimeType($path) ?: 'image/jpeg');
        $disk->put(self::thumbPath($path), self::encode(self::fit($image, self::THUMB_SIZE), $format, 78));

        return true;
    }

    public static function thumbPath(string $path): string
    {
        return self::THUMB_DIRECTORY.'/'.ltrim($path, '/');
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** Thumbnail URL when one exists, otherwise the full image. */
    public static function thumbUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $thumb = self::thumbPath($path);

        return Storage::disk('public')->exists($thumb) ? Storage::disk('public')->url($thumb) : self::url($path);
    }

    /** Delete images and their thumbnails. */
    public static function delete(array $paths): void
    {
        $paths = array_values(array_filter($paths, 'is_string'));
        if ($paths) {
            Storage::disk('public')->delete([...$paths, ...array_map(self::thumbPath(...), $paths)]);
        }
    }

    // ---------------------------------------------------------------------

    /** @return \GdImage|null */
    private static function load(string $file)
    {
        $data = @file_get_contents($file);
        $image = $data !== false ? @imagecreatefromstring($data) : false;
        if (! $image) {
            return null;
        }

        // Apply the camera's rotation, since re-encoding drops the EXIF tag.
        if (function_exists('exif_read_data')) {
            $orientation = (@exif_read_data($file) ?: [])['Orientation'] ?? 1;
            $rotated = match ((int) $orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => null,
            };
            $image = $rotated ?: $image;
        }

        return $image;
    }

    /** Scale down (never up) so the longest side is at most $max. */
    private static function fit($image, int $max)
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $max / max($width, $height));
        if ($scale >= 1) {
            return $image;
        }

        $resized = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)), IMG_BICUBIC);
        if ($resized) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
        }

        return $resized ?: $image;
    }

    /** @return array{0: string, 1: string} format and file extension */
    private static function outputFormat(?string $mime): array
    {
        if ($mime === 'image/jpeg') {
            return ['jpeg', 'jpg'];
        }

        // PNG / WebP may have transparency: keep it, as WebP when available.
        return function_exists('imagewebp') ? ['webp', 'webp'] : ['png', 'png'];
    }

    private static function encode($image, string $format, int $quality): string
    {
        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($image, null, $quality),
            'webp' => imagewebp($image, null, $quality),
            default => imagepng($image, null, 6),
        };

        return (string) ob_get_clean();
    }
}
