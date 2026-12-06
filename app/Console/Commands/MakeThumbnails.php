<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Gallery;
use App\Models\HistoryPhoto;
use App\Support\Images;
use Illuminate\Console\Command;

/**
 * Create grid thumbnails for photos uploaded before thumbnails existed
 * (or while GD was turned off). Safe to run more than once.
 */
class MakeThumbnails extends Command
{
    protected $signature = 'images:thumbnails';

    protected $description = 'Create missing thumbnails for gallery, event and church history photos';

    public function handle(): int
    {
        if (! Images::canProcess()) {
            $this->error('PHP\'s GD extension is not enabled. Enable "extension=gd" in php.ini, then run this again.');

            return self::FAILURE;
        }

        $paths = collect()
            ->merge(Gallery::all()->flatMap->imagePaths())
            ->merge(Event::whereNotNull('image')->pluck('image'))
            ->merge(HistoryPhoto::pluck('path'))
            ->unique()
            ->values();

        $made = 0;
        $this->withProgressBar($paths, function (string $path) use (&$made) {
            $made += Images::makeThumbnail($path) ? 1 : 0;
        });
        $this->newLine();
        $this->info("Created {$made} thumbnail(s); ".($paths->count() - $made).' already had one or could not be read.');

        return self::SUCCESS;
    }
}
