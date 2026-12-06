<?php

namespace App\Http\Controllers;

use App\Models\NewFriend;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Members-only page listing newcomers. Admin management lives in
 * App\Http\Controllers\Admin\NewcomerController.
 */
class NewFriendController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('CRUD/NewFriendsShow', [
            'friends' => NewFriend::latest()->get()->map(fn (NewFriend $friend) => [
                'id' => $friend->id,
                'name' => $friend->name,
                'introduction_content' => $friend->introduction_content,
                'grade_level' => $friend->grade_level,
                'friend_avatar' => $friend->avatarUrl(),
            ]),
            'canLogin' => Route::has('login'),
        ]);
    }
}
