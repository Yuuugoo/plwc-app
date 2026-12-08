/**
 * Worship flow helpers. Items look like
 *   { section: 'before' | 'main', label, type: 'song' | 'scripture' | 'text', value, note, link }
 * and are shown in the church's usual format: "Praise / song titles 🎶".
 */

/** A, B, C … Z, AA, AB … */
export const letter = (index) => {
    let s = '';
    for (let n = index; n >= 0; n = Math.floor(n / 26) - 1) s = String.fromCharCode(65 + (n % 26)) + s;
    return s;
};

export const splitFlow = (items = []) => ({
    before: items.filter((i) => i.section === 'before'),
    main: items.filter((i) => i.section !== 'before'),
});

/** Text colour of an item's value, matching the printed flow (songs gold, passages purple). */
export const valueClass = {
    song: 'text-amber-600',
    scripture: 'text-fuchsia-700 underline underline-offset-2',
    text: 'text-foreground',
};

/**
 * For "Name from ministry" items the value is a role (e.g. "Sermon"); show the
 * people given that role in the ministry announcement instead.
 */
export const resolveItem = (item, ministries = []) => {
    // Fixed items shown like the others: the opening prayer is a passage,
    // a performance is "group" followed by its song.
    if (item.type === 'opening') return { ...item, type: 'scripture' };
    if (item.type === 'performance') return { ...item, type: 'text', note: null, song: item.note || null };
    if (item.type === 'plain') return { ...item, value: null, note: null };
    if (item.type !== 'ministry') return item;
    const role = (item.value ?? '').trim().toLowerCase();
    const people = ministries.find((m) => (m.role ?? '').trim().toLowerCase() === role)?.people ?? '';
    return { ...item, type: 'text', value: people.trim() || null };
};

export const ministryText = (people) => (people ?? '').trim();

/** Songs of a song item, each with its own link. Older items have one title and one link. */
export const songList = (item) => (item.songs?.length
    ? item.songs
    : (item.value ? [{ title: item.value, link: item.link || null }] : []));
