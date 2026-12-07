<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Writes the activity log (who did what, and when).
 *
 * Logging must never stop the actual work, so failures are reported and
 * swallowed. Only field NAMES are stored for edits, never the values, so the
 * log does not become a second copy of members' or newcomers' details.
 */
final class Activity
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function log(
        string $area,
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $by = null,
    ): void {
        try {
            $by ??= auth()->user();

            ActivityLog::create([
                'user_id' => $by?->getKey(),
                'user_name' => $by?->name,
                'area' => $area,
                'action' => $action,
                'description' => mb_strimwidth($description, 0, 255, '…'),
                'subject_type' => $subject ? $subject->getMorphClass() : null,
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** "title, body and start time" from changed column names. */
    public static function fieldList(array $fields): string
    {
        $labels = array_map(fn ($f) => str_replace('_', ' ', preg_replace('/_(at|id)$/', '', $f)), $fields);

        return count($labels) > 1
            ? implode(', ', array_slice($labels, 0, -1)).' and '.end($labels)
            : (string) reset($labels);
    }
}
