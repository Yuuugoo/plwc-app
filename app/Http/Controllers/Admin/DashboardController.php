<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\BudgetYear;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\MeetingMinute;
use App\Models\NewFriend;
use App\Models\User;
use App\Models\WorshipService;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin dashboard. Each card is only loaded for people allowed to see it;
 * people without admin access are sent to the members area instead.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->can(Access::ACCESS_ADMIN)) {
            return redirect()->route('members.home');
        }
        $stats = [];

        if ($user->can(Access::APPROVE_MEMBERS) || $user->can(Access::MANAGE_USERS)) {
            $stats['pendingUsers'] = User::pending()->count();
            $stats['approvedUsers'] = User::where('status', User::STATUS_APPROVED)->count();
            $stats['recentRequests'] = User::pending()->latest()->take(5)
                ->get(['id', 'name', 'email', 'avatar', 'request_note', 'created_at'])
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'avatar_url' => $u->avatarUrl(),
                    'request_note' => $u->request_note,
                    'created_at' => $u->created_at?->diffForHumans(),
                ]);
        }

        if ($user->can(Access::MANAGE_GALLERY)) {
            $albums = Gallery::all(['id', 'event_images']);
            $stats['albums'] = $albums->count();
            $stats['photos'] = $albums->sum(fn (Gallery $g) => count($g->imagePaths()));
        }

        if ($user->can(Access::MANAGE_NEWCOMERS)) {
            $stats['newcomers'] = NewFriend::count();
        }

        if ($user->can(Access::MANAGE_ANNOUNCEMENTS)) {
            $stats['liveAnnouncements'] = Announcement::visible()->count();
        }

        if ($user->can(Access::MANAGE_EVENTS)) {
            $stats['upcomingEvents'] = Event::upcoming()->count();
        }

        if ($user->can(Access::MANAGE_WORSHIP)) {
            $next = WorshipService::whereDate('service_date', '>=', today())->orderBy('service_date')->first();
            $stats['nextWorship'] = $next ? ['id' => $next->id, 'date' => $next->service_date->toDateString()] : null;
        }

        if ($user->can(Access::WRITE_NOTES) || $user->can(Access::REVIEW_NOTES)) {
            $stats['minutesToReview'] = MeetingMinute::needsReview()->count();
        }

        if ($user->can(Access::EDIT_BUDGET) || $user->can(Access::REVIEW_BUDGET)) {
            $current = BudgetYear::where('year', now()->year)->first();
            $stats['budget'] = ['year' => now()->year, 'exists' => (bool) $current, 'status' => $current?->status];
        }

        return Inertia::render('Dashboard', ['stats' => $stats]);
    }
}
