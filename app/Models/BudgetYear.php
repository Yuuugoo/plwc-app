<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\HasApproval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetYear extends Model
{
    use HasApproval, RecordsActivity;

    public function activityArea(): string
    {
        return 'budget';
    }

    public function activityNoun(): string
    {
        return 'budget';
    }

    public function activityLabel(): ?string
    {
        return (string) $this->year;
    }

    protected $fillable = ['year', 'notes'];

    protected $casts = ['approved_at' => 'datetime'];

    /** URLs use the year: /admin/budget/2027 */
    public function getRouteKeyName(): string
    {
        return 'year';
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BudgetLine::class)->orderBy('position');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Totals per kind: ['income' => [budgeted, actual], 'expense' => [...]]. */
    public function totals(): array
    {
        $totals = ['income' => ['budgeted' => 0.0, 'actual' => 0.0], 'expense' => ['budgeted' => 0.0, 'actual' => 0.0]];
        foreach ($this->lines as $line) {
            $totals[$line->kind]['budgeted'] += (float) $line->budgeted;
            $totals[$line->kind]['actual'] += $line->actualTotal();
        }

        return $totals;
    }
}
