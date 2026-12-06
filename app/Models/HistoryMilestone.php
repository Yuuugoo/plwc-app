<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoryMilestone extends Model
{
    protected $fillable = ['period', 'title', 'description', 'details', 'position'];

    /** details: list of { year, text } key events. */
    protected $casts = ['details' => 'array'];

    public function present(): array
    {
        return [
            'id' => $this->id,
            'period' => $this->period,
            'title' => $this->title,
            'description' => $this->description,
            'details' => $this->details ?? [],
        ];
    }
}
