<?php

namespace App\Support;

/**
 * Single source of truth for roles and permissions.
 *
 * Features check PERMISSIONS (never role names), so what each church office
 * can do is decided here and can be changed without touching feature code.
 * Run `php artisan db:seed --class=RolesAndPermissionsSeeder` after editing.
 */
final class Access
{
    // Roles (church offices)
    public const SUPER_ADMIN = 'super-admin';
    public const ADMIN = 'admin';
    public const PRESIDENT = 'president';
    public const VICE_PRESIDENT = 'vice-president';
    public const SECRETARY = 'secretary';
    public const TREASURER = 'treasurer';
    public const MEMBER = 'member';

    // Permissions
    public const ACCESS_MEMBERS = 'access members area';
    public const ACCESS_ADMIN = 'access admin';
    public const MANAGE_ANNOUNCEMENTS = 'manage announcements';
    public const MANAGE_EVENTS = 'manage events';
    public const MANAGE_WORSHIP = 'manage worship';
    public const MANAGE_GALLERY = 'manage gallery';
    public const MANAGE_NEWCOMERS = 'manage newcomers';
    public const APPROVE_MEMBERS = 'approve members';
    public const WRITE_NOTES = 'write notes';
    public const REVIEW_NOTES = 'review notes';
    public const EDIT_BUDGET = 'edit budget';
    public const REVIEW_BUDGET = 'review budget';
    public const MANAGE_CONTENT = 'manage content';
    public const MANAGE_USERS = 'manage users';
    // Given to no office: only the super-admin (allowed everything) sees the activity log.
    public const VIEW_ACTIVITY = 'view activity log';

    /**
     * What each role may do. Super-admin is allowed everything through a
     * Gate::before check (see AuthServiceProvider), so it needs no list.
     *
     * @return array<string, array<int, string>>
     */
    public static function rolePermissions(): array
    {
        $officer = [self::ACCESS_MEMBERS, self::ACCESS_ADMIN];

        return [
            self::SUPER_ADMIN => [],
            self::ADMIN => [...$officer,
                self::MANAGE_ANNOUNCEMENTS, self::MANAGE_EVENTS, self::MANAGE_WORSHIP,
                self::MANAGE_GALLERY, self::MANAGE_NEWCOMERS,
                self::APPROVE_MEMBERS, self::MANAGE_CONTENT,
            ],
            self::PRESIDENT => [...$officer,
                self::MANAGE_ANNOUNCEMENTS, self::MANAGE_EVENTS, self::MANAGE_WORSHIP,
                self::APPROVE_MEMBERS, self::REVIEW_NOTES, self::REVIEW_BUDGET,
            ],
            self::VICE_PRESIDENT => [...$officer,
                self::MANAGE_ANNOUNCEMENTS, self::MANAGE_EVENTS, self::MANAGE_WORSHIP,
                self::APPROVE_MEMBERS, self::REVIEW_NOTES, self::REVIEW_BUDGET,
            ],
            self::SECRETARY => [...$officer,
                self::MANAGE_ANNOUNCEMENTS, self::MANAGE_EVENTS, self::MANAGE_WORSHIP,
                self::MANAGE_GALLERY, self::MANAGE_NEWCOMERS, self::WRITE_NOTES,
                self::MANAGE_CONTENT,
            ],
            self::TREASURER => [...$officer, self::EDIT_BUDGET],
            self::MEMBER => [self::ACCESS_MEMBERS],
        ];
    }

    /** @return array<int, string> */
    public static function permissions(): array
    {
        return [
            self::ACCESS_MEMBERS, self::ACCESS_ADMIN,
            self::MANAGE_ANNOUNCEMENTS, self::MANAGE_EVENTS, self::MANAGE_WORSHIP,
            self::MANAGE_GALLERY, self::MANAGE_NEWCOMERS,
            self::APPROVE_MEMBERS, self::WRITE_NOTES, self::REVIEW_NOTES,
            self::EDIT_BUDGET, self::REVIEW_BUDGET,
            self::MANAGE_CONTENT, self::MANAGE_USERS, self::VIEW_ACTIVITY,
        ];
    }

    /** Human-friendly role labels for the admin UI. @return array<string, string> */
    public static function roleLabels(): array
    {
        return [
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::PRESIDENT => 'President',
            self::VICE_PRESIDENT => 'Vice President',
            self::SECRETARY => 'Secretary',
            self::TREASURER => 'Treasurer',
            self::MEMBER => 'Member',
        ];
    }
}
