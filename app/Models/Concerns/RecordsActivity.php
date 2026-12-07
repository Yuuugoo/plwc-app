<?php

namespace App\Models\Concerns;

use App\Support\Activity;

/**
 * Logs when a record is added, edited, approved or deleted from the admin.
 *
 * A model using this declares:
 *   - activityArea(): the log area, e.g. "announcements" (see ActivityLog::AREAS)
 *   - activityNoun(): what it is called, e.g. "announcement"
 *   - activityLabel(): which one, e.g. its title
 *
 * Only actions taken by a signed-in person are logged (not seeders or the
 * command line). Edits that only move things around are skipped.
 */
trait RecordsActivity
{
    /** Columns whose changes are not worth a log entry on their own. */
    protected static array $activityIgnored = [
        'created_at', 'updated_at', 'created_by', 'updated_by', 'user_id', 'position',
        'approved_by', 'approved_at',
    ];

    public static function bootRecordsActivity(): void
    {
        static::created(fn ($model) => $model->recordActivity('created', 'Added'));
        static::deleted(fn ($model) => $model->recordActivity('deleted', 'Deleted'));

        static::updated(function ($model) {
            // Follow-up saves while creating (e.g. setting the author) are part of "Added".
            if ($model->wasRecentlyCreated) {
                return;
            }

            if ($model->wasChanged('status') && $model->status === 'approved') {
                $model->recordActivity('approved', 'Approved');

                return;
            }

            $fields = array_values(array_diff(array_keys($model->getChanges()), static::$activityIgnored, ['status']));
            if ($fields) {
                $model->recordActivity('updated', 'Edited', ['fields' => $fields]);
            }
        });
    }

    protected function recordActivity(string $action, string $verb, array $properties = []): void
    {
        if (! auth()->check()) {
            return;
        }

        $label = trim((string) $this->activityLabel());
        $description = $verb.' '.$this->activityNoun().($label !== '' ? ' “'.$label.'”' : '');
        if (isset($properties['fields'])) {
            $description .= ' ('.Activity::fieldList($properties['fields']).')';
        }

        Activity::log($this->activityArea(), $action, $description, $this, $properties);
    }
}
