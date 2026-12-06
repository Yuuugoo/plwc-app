import { HeartHandshake, Images, LayoutDashboard, UserCog } from 'lucide-vue-next';

/**
 * Admin navigation grouped into sections and filtered by the permissions
 * shared from HandleInertiaRequests (`auth.can`). Hiding links is only a
 * convenience: the server enforces the same permissions on every route.
 */
export function adminNavGroups(auth) {
    const can = auth?.can ?? {};

    const groups = [
        {
            label: 'Overview',
            items: [{ label: 'Dashboard', route: 'dashboard', icon: LayoutDashboard }],
        },
        {
            label: 'People',
            items: [
                {
                    label: 'Users',
                    route: 'admin.users.index',
                    match: 'admin.users.*',
                    icon: UserCog,
                    show: can['approve members'] || can['manage users'],
                    badge: auth?.pendingUsers || null,
                },
                {
                    label: 'Newcomers',
                    route: 'admin.newcomers.index',
                    match: 'admin.newcomers.*',
                    icon: HeartHandshake,
                    show: can['manage newcomers'],
                },
            ],
        },
        {
            label: 'Website',
            items: [
                {
                    label: 'Gallery',
                    route: 'admin.gallery.index',
                    match: 'admin.gallery.*',
                    icon: Images,
                    show: can['manage gallery'],
                },
            ],
        },
    ];

    return groups
        .map((group) => ({ ...group, items: group.items.filter((item) => !('show' in item) || Boolean(item.show)) }))
        .filter((group) => group.items.length);
}
