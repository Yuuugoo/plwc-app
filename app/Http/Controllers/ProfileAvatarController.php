<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A signed-in user's own profile picture. */
class ProfileAvatarController extends Controller
{
    public const MAX_KB = 4096;

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_KB],
        ], [
            'avatar.mimes' => 'Use a JPG, PNG or WebP photo.',
            'avatar.max' => 'The photo must be 4 MB or smaller.',
        ]);

        $request->user()->replaceAvatar($request->file('avatar'));
        Activity::log('accounts', 'avatar_changed', 'Changed their profile picture', $request->user());

        return back()->with('success', 'Profile picture updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->replaceAvatar(null);
        Activity::log('accounts', 'avatar_removed', 'Removed their profile picture', $request->user());

        return back()->with('success', 'Profile picture removed.');
    }
}
