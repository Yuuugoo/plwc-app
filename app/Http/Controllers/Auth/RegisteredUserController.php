<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Account requests. A new account is created as "pending": the person is NOT
 * signed in and cannot sign in until a church leader approves the request.
 */
class RegisteredUserController extends Controller
{
    /**
     * Display the account request form.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming account request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'request_note' => 'nullable|string|max:500',
        ]);

        // status defaults to "pending" in the database and is not fillable.
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'request_note' => $request->request_note,
        ]);

        event(new Registered($user));

        return redirect()->route('register.pending');
    }

    /**
     * "Request received" page shown after signing up.
     */
    public function pending(): Response
    {
        return Inertia::render('Auth/RegisterPending');
    }
}
