<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\NewFriend;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Landing page after sign-in. Each card is only loaded for people who are
 * allowed to see it.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $stats = [];

        if ($user->can(Access::APPROVE_MEMBERS) || $user->can(Access::MANAGE_USERS)) {
            $stats['pendingUsers'] = User::pending()->count();
            $stats['approvedUsers'] = User::where('status', User::STATUS_APPROVED)->count();
            $stats['recentRequests'] = User::pending()->latest()->take(5)
                ->get(['id', 'name', 'email', 'request_note', 'created_at'])
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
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

        return Inertia::render('Dashboard', ['stats' => $stats]);
    }
}
