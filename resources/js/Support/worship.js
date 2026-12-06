import { BookOpen, HandCoins, HandHeart, Megaphone, Mic, Music, Sparkles } from 'lucide-vue-next';

/** Icon and colour per worship flow item type (keys match WorshipService::ITEM_TYPES). */
export const worshipItemStyle = {
    song: { icon: Music, tone: 'bg-indigo-100 text-indigo-700' },
    prayer: { icon: HandHeart, tone: 'bg-rose-100 text-rose-700' },
    scripture: { icon: BookOpen, tone: 'bg-amber-100 text-amber-700' },
    sermon: { icon: Mic, tone: 'bg-sky-100 text-sky-700' },
    offering: { icon: HandCoins, tone: 'bg-emerald-100 text-emerald-700' },
    announcements: { icon: Megaphone, tone: 'bg-violet-100 text-violet-700' },
    other: { icon: Sparkles, tone: 'bg-slate-100 text-slate-700' },
};

export const itemStyle = (type) => worshipItemStyle[type] ?? worshipItemStyle.other;
