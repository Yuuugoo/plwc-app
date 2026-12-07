<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Access;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Account requests and user management.
 *
 * - Approving / rejecting requests: "approve members" permission.
 * - Creating accounts, changing roles, deleting accounts: "manage users".
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->with(['roles:id,name', 'approver:id,name'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderByRaw("status = 'pending' desc")
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->avatarUrl(),
                'status' => $user->status,
                'request_note' => $user->request_note,
                'roles' => $user->roles->pluck('name'),
                'approved_at' => $user->approved_at?->toDateString(),
                'approved_by' => $user->approver?->name,
                'created_at' => $user->created_at?->toDateString(),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => ['status' => $status, 'search' => $search],
            'counts' => User::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'roles' => collect(Access::roleLabels())
                ->map(fn ($label, $name) => ['name' => $name, 'label' => $label])
                ->values(),
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
        ])->save();

        if ($user->roles()->doesntExist()) {
            $user->assignRole(Access::MEMBER);
        }

        Activity::log('accounts', 'approved', "Approved the account request of {$user->name}", $user);

        return back()->with('success', "{$user->name} can now sign in.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        $this->guardAgainstSelfOrSuperAdmin($request, $user);

        $user->forceFill([
            'status' => User::STATUS_REJECTED,
            'approved_at' => null,
            'approved_by' => null,
        ])->save();

        Activity::log('accounts', 'rejected', "Rejected the account of {$user->name}", $user);

        return back()->with('success', "{$user->name}'s account request was rejected.");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', Rules\Password::defaults()],
            'role' => ['required', Rule::in(array_keys(Access::roleLabels()))],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->forceFill([
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
        ])->save();
        $user->syncRoles([$validated['role']]);

        Activity::log('accounts', 'created', "Created an account for {$user->name} as ".Access::roleLabels()[$validated['role']], $user);

        return back()->with('success', "Account created for {$user->name}.");
    }

    public function updateRoles(Request $request, User $user): RedirectResponse
    {
        // Prevents an admin from accidentally removing their own access.
        abort_if($request->user()->is($user), 403, 'You cannot change your own roles.');

        $validated = $request->validate([
            'roles' => 'array',
            'roles.*' => ['string', Rule::in(array_keys(Access::roleLabels()))],
        ]);

        $before = $user->getRoleNames()->all();
        $user->syncRoles($validated['roles'] ?? []);
        $after = $user->getRoleNames()->all();

        if ($before != $after) {
            $labels = fn (array $roles) => $roles
                ? implode(', ', array_map(fn ($r) => Access::roleLabels()[$r] ?? $r, $roles))
                : 'no role';
            Activity::log('accounts', 'roles_changed',
                "Changed {$user->name}'s role from {$labels($before)} to {$labels($after)}", $user,
                ['from' => $before, 'to' => $after]);
        }

        return back()->with('success', "Roles updated for {$user->name}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guardAgainstSelfOrSuperAdmin($request, $user);

        $user->delete();

        Activity::log('accounts', 'deleted', "Deleted the account of {$user->name} ({$user->email})");

        return back()->with('success', "{$user->name}'s account was deleted.");
    }

    /**
     * Nobody can reject/delete themselves, and only someone who manages
     * users can act on a super-admin.
     */
    /** Remove someone's profile picture, e.g. if it is not suitable. */
    public function removeAvatar(Request $request, User $user): RedirectResponse
    {
        $this->guardAgainstSelfOrSuperAdmin($request, $user);

        $user->replaceAvatar(null);

        Activity::log('accounts', 'avatar_removed', "Removed {$user->name}'s profile picture", $user);

        return back()->with('success', "{$user->name}'s profile picture was removed.");
    }

    private function guardAgainstSelfOrSuperAdmin(Request $request, User $user): void
    {
        abort_if($request->user()->is($user), 403, 'You cannot do this to your own account.');
        abort_if(
            $user->hasRole(Access::SUPER_ADMIN) && ! $request->user()->can(Access::MANAGE_USERS),
            403,
            'Only a super-admin can change another super-admin.'
        );
    }
}
