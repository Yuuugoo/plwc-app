<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out any account that is not (or no longer) approved, e.g. one an
 * admin rejected while the person was still signed in.
 */
class EnsureAccountIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isApproved()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', $user->status === 'rejected'
                ? __('Your account request was not approved. Please contact a church leader.')
                : __('Your account is waiting for approval by a church leader.'));
        }

        return $next($request);
    }
}
