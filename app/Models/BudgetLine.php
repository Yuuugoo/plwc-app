<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetLine extends Model
{
    public const KINDS = ['income', 'expense'];

    protected $fillable = ['kind', 'category', 'name', 'budgeted', 'actuals', 'position'];

    protected $casts = [
        'budgeted' => 'decimal:2',
        'actuals' => 'array',
    ];

    public function budgetYear(): BelongsTo
    {
        return $this->belongsTo(BudgetYear::class);
    }

    public function actualTotal(): float
    {
        return array_sum(array_map('floatval', $this->actuals ?? []));
    }
}
