/**
 * Admin navigation, filtered by the permissions shared from
 * HandleInertiaRequests (`auth.can`). Hiding links is only a convenience:
 * the server enforces the same permissions on every route.
 */
export function adminNavItems(auth) {
    const can = auth?.can ?? {};

    return [
        { label: 'Dashboard', route: 'dashboard' },
        {
            label: 'Users',
            route: 'admin.users.index',
            match: 'admin.users.*',
            show: can['approve members'] || can['manage users'],
            badge: auth?.pendingUsers || null,
        },
        { label: 'Gallery', route: 'gallery.index', match: 'gallery.*', show: can['manage gallery'] },
        { label: 'New Friends', route: 'new-friends', match: 'new-friends*', show: can['manage newcomers'] },
        { label: 'Settings', route: 'settings' },
    ].filter((item) => !('show' in item) || Boolean(item.show));
}
