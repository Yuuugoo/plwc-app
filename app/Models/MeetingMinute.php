<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\HasApproval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingMinute extends Model
{
    use HasApproval, RecordsActivity;

    public function activityArea(): string
    {
        return 'minutes';
    }

    public function activityNoun(): string
    {
        return 'meeting minutes';
    }

    public function activityLabel(): ?string
    {
        return $this->title;
    }

    protected $fillable = ['meeting_date', 'title', 'location', 'attendees', 'discussion', 'decisions', 'action_items'];

    /**
     * action_items: list of { task, owner?, due_date? (Y-m-d), done (bool) }
     */
    protected $casts = [
        'meeting_date' => 'date',
        'action_items' => 'array',
        'approved_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
