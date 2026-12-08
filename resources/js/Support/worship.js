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

export const ministryText = (people) => (people ?? '').trim();
