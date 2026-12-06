<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Access;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates/updates every role and permission from App\Support\Access.
 * Safe to run again after changing the access matrix.
 *
 * Optionally creates the first super-admin from the environment:
 *   SUPER_ADMIN_EMAIL, SUPER_ADMIN_PASSWORD, SUPER_ADMIN_NAME
 * (an existing user with that email is promoted instead, keeping their password).
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Access::permissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (Access::rolePermissions() as $roleName => $permissions) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $email = env('SUPER_ADMIN_EMAIL');
        if (! $email) {
            $this->command?->warn('SUPER_ADMIN_EMAIL not set: no super-admin account created.');
            return;
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            $password = env('SUPER_ADMIN_PASSWORD');
            if (! $password) {
                $this->command?->error('SUPER_ADMIN_PASSWORD is required to create a new super-admin.');
                return;
            }
            $user = User::create([
                'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
                'email' => $email,
                'password' => Hash::make($password),
            ]);
        }

        $user->forceFill(['status' => User::STATUS_APPROVED, 'approved_at' => $user->approved_at ?? now()])->save();
        $user->assignRole(Access::SUPER_ADMIN);
        $this->command?->info("Super-admin ready: {$email}");
    }
}
