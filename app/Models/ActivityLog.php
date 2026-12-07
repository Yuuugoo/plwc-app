<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line in the activity log. Written through App\Support\Activity. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'properties' => 'array',
        'created_at' => 'datetime',
    ];

    /** Areas used to filter the log, with their labels. */
    public const AREAS = [
        'sign-in' => 'Sign-ins',
        'accounts' => 'Accounts',
        'announcements' => 'Announcements',
        'events' => 'Events',
        'worship' => 'Worship flow',
        'newcomers' => 'Newcomers',
        'minutes' => 'Meeting minutes',
        'budget' => 'Budget',
        'gallery' => 'Gallery',
        'history' => 'Church history',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
