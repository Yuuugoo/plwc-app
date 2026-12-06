<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Needs review" → "Approved" workflow shared by meeting minutes and budgets.
 * Any change to an approved record sends it back to "Needs review".
 */
trait HasApproval
{
    public const STATUS_NEEDS_REVIEW = 'needs_review';
    public const STATUS_APPROVED = 'approved';

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function approve(User $user): void
    {
        $this->forceFill([
            'status' => self::STATUS_APPROVED,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ])->save();
    }

    /** Call after the content changed. */
    public function markNeedsReview(): void
    {
        $this->forceFill([
            'status' => self::STATUS_NEEDS_REVIEW,
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }

    public function scopeNeedsReview(Builder $query): void
    {
        $query->where('status', self::STATUS_NEEDS_REVIEW);
    }

    /** @return array<string, mixed> */
    public function approvalInfo(): array
    {
        return [
            'status' => $this->status,
            'approved_by' => $this->approver?->name,
            'approved_at' => $this->approved_at?->toIso8601String(),
        ];
    }
}
