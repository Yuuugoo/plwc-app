import { CalendarDays, HeartHandshake, History, Images, Landmark, LayoutDashboard, Megaphone, Music, NotebookPen, UserCog, Wallet } from 'lucide-vue-next';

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
                {
                    label: 'Activity log',
                    route: 'admin.activity.index',
                    icon: History,
                    show: can['view activity log'],
                },
            ],
        },
        {
            label: 'Members area',
            items: [
                { label: 'Announcements', route: 'admin.announcements.index', match: 'admin.announcements.*', icon: Megaphone, show: can['manage announcements'] },
                { label: 'Worship flow', route: 'admin.worship.index', match: 'admin.worship.*', icon: Music, show: can['manage worship'] },
                { label: 'Events', route: 'admin.events.index', match: 'admin.events.*', icon: CalendarDays, show: can['manage events'] },
            ],
        },
        {
            label: 'Officer tools',
            items: [
                {
                    label: 'Meeting minutes',
                    route: 'admin.minutes.index',
                    match: 'admin.minutes.*',
                    icon: NotebookPen,
                    show: can['write notes'] || can['review notes'],
                    badge: auth?.toReview?.minutes || null,
                },
                {
                    label: 'Budget',
                    route: 'admin.budget.index',
                    match: 'admin.budget.*',
                    icon: Wallet,
                    show: can['edit budget'] || can['review budget'],
                    badge: auth?.toReview?.budget || null,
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
                {
                    label: 'Church history',
                    route: 'admin.history.edit',
                    match: 'admin.history.*',
                    icon: Landmark,
                    show: can['manage content'],
                },
            ],
        },
    ];

    return groups
        .map((group) => ({ ...group, items: group.items.filter((item) => !('show' in item) || Boolean(item.show)) }))
        .filter((group) => group.items.length);
}
