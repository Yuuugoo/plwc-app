<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\Activity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Events\Dispatcher;

/** Sign-ins, sign-outs, failed attempts, sign-up requests and password resets. */
class LogAuthActivity
{
    public function login(Login $event): void
    {
        // Unapproved accounts are signed straight out again; LoginRequest logs those.
        if ($event->user instanceof User && $event->user->isApproved()) {
            Activity::log('sign-in', 'signed_in', 'Signed in', $event->user, by: $event->user);
        }
    }

    public function logout(Logout $event): void
    {
        if ($event->user instanceof User && $event->user->isApproved()) {
            Activity::log('sign-in', 'signed_out', 'Signed out', $event->user, by: $event->user);
        }
    }

    public function failed(Failed $event): void
    {
        $email = mb_strimwidth((string) ($event->credentials['email'] ?? ''), 0, 120, '…');
        $user = $event->user instanceof User ? $event->user : null;

        Activity::log('sign-in', 'sign_in_failed', $user
            ? 'Failed sign-in: wrong password'
            : "Failed sign-in with unknown email {$email}", $user, by: $user);
    }

    public function lockout(Lockout $event): void
    {
        $email = mb_strimwidth((string) $event->request->input('email'), 0, 120, '…');

        Activity::log('sign-in', 'locked_out', "Too many failed sign-ins for {$email}: blocked for a minute",
            by: User::where('email', $event->request->input('email'))->first());
    }

    public function registered(Registered $event): void
    {
        if ($event->user instanceof User) {
            Activity::log('accounts', 'requested', 'Requested an account', $event->user, by: $event->user);
        }
    }

    public function passwordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            Activity::log('accounts', 'password_reset', 'Reset their password with an email link', $event->user, by: $event->user);
        }
    }

    /** @return array<class-string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'login',
            Logout::class => 'logout',
            Failed::class => 'failed',
            Lockout::class => 'lockout',
            Registered::class => 'registered',
            PasswordReset::class => 'passwordReset',
        ];
    }
}
