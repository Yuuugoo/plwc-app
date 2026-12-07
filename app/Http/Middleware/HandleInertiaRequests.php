<?php

namespace App\Http\Middleware;

use App\Models\BudgetYear;
use App\Models\MeetingMinute;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * Only the fields the UI needs are shared (not the whole user model), plus
     * a `can` map so pages can show/hide features by permission.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_url' => $user->avatarUrl(),
                    'email_verified_at' => $user->email_verified_at,
                    'roles' => $user->getRoleNames(),
                ] : null,
                'can' => $user
                    ? collect(Access::permissions())->mapWithKeys(fn ($p) => [$p => $user->can($p)])
                    : (object) [],
                'pendingUsers' => fn () => $user?->can(Access::APPROVE_MEMBERS)
                    ? User::pending()->count()
                    : 0,
                // Items waiting for this reviewer's approval (sidebar badges).
                'toReview' => fn () => [
                    'minutes' => $user?->can(Access::REVIEW_NOTES) ? MeetingMinute::needsReview()->count() : 0,
                    'budget' => $user?->can(Access::REVIEW_BUDGET) ? BudgetYear::needsReview()->count() : 0,
                ],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
