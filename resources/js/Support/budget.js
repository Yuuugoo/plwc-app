import { colName } from '@/lib/xlsx';

export const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
export const KINDS = [
    { key: 'income', label: 'Income', totalLabel: 'Total income', addLabel: 'Add income line' },
    { key: 'expense', label: 'Expenses', totalLabel: 'Total expenses', addLabel: 'Add expense line' },
];

/** "1,234.50" → 1234.5; blank → 0; anything else → NaN. */
export function parseAmount(value) {
    if (typeof value === 'number') return value;
    const cleaned = String(value ?? '').replace(/[,\s₱]/g, '');
    if (cleaned === '' || cleaned === '-') return 0;
    return /^-?\d*\.?\d*$/.test(cleaned) ? Math.round(Number(cleaned) * 100) / 100 : NaN;
}

const money = new Intl.NumberFormat('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
export const formatMoney = (n) => (Number.isFinite(n) ? money.format(n) : '—');
/** Blank for zero, so the sheet isn't a wall of 0.00. */
export const formatCell = (n) => (n ? formatMoney(n) : '');

const round = (n) => Math.round(n * 100) / 100;

/** Numbers for one line: { budgeted, actuals[12], total, remaining } (NaN-safe). */
export function lineNumbers(line) {
    const budgeted = parseAmount(line.budgeted);
    const actuals = line.actuals.map(parseAmount);
    const total = round(actuals.reduce((sum, n) => sum + (Number.isFinite(n) ? n : 0), 0));
    return { budgeted, actuals, total, remaining: round((Number.isFinite(budgeted) ? budgeted : 0) - total) };
}

/** Column totals for a list of lines: { budgeted, actuals[12], total, remaining }. */
export function sumLines(lines) {
    const out = { budgeted: 0, actuals: Array(12).fill(0), total: 0, remaining: 0 };
    for (const line of lines) {
        const n = lineNumbers(line);
        out.budgeted += Number.isFinite(n.budgeted) ? n.budgeted : 0;
        n.actuals.forEach((v, i) => (out.actuals[i] += Number.isFinite(v) ? v : 0));
        out.total += n.total;
        out.remaining += n.remaining;
    }
    out.budgeted = round(out.budgeted);
    out.actuals = out.actuals.map(round);
    out.total = round(out.total);
    out.remaining = round(out.remaining);
    return out;
}

export function netOf(income, expense) {
    return {
        budgeted: round(income.budgeted - expense.budgeted),
        actuals: income.actuals.map((v, i) => round(v - expense.actuals[i])),
        total: round(income.total - expense.total),
        remaining: round(income.remaining - expense.remaining),
    };
}

/**
 * Spreadsheet layout for the Excel export. Totals are real formulas, so the
 * file keeps working if the treasurer edits it in Excel.
 * Columns: A Category, B Item, C Budget, D–O Jan–Dec, P Total, Q Remaining.
 */
export function budgetSheet({ year, lines, statusText = '' }) {
    const FIRST_MONTH = 3; // column D
    const TOTAL = 15; // column P
    const rows = [
        [{ v: `PLWC budget ${year}`, style: 'title' }],
        [{ v: statusText, style: 'muted' }],
        [],
        ['Category', 'Item', 'Budget', ...MONTHS, 'Total', 'Remaining'].map((v, i) => ({ v, style: i >= 2 ? 'headerMoney' : 'header' })),
    ];
    const totalRows = {};
    const sums = {};

    for (const kind of KINDS) {
        const kindLines = lines.filter((l) => l.kind === kind.key);
        rows.push([{ v: kind.label.toUpperCase(), style: 'bold' }]);
        const first = rows.length + 1;
        for (const line of kindLines) {
            const r = rows.length + 1;
            const n = lineNumbers(line);
            rows.push([
                line.category || '',
                line.name,
                n.budgeted,
                ...n.actuals,
                { v: n.total, f: `SUM(${colName(FIRST_MONTH)}${r}:${colName(FIRST_MONTH + 11)}${r})` },
                { v: n.remaining, f: `C${r}-${colName(TOTAL)}${r}` },
            ]);
        }
        const last = rows.length;
        const s = sums[kind.key] = sumLines(kindLines);
        const values = [s.budgeted, ...s.actuals, s.total, s.remaining];
        const r = rows.length + 1;
        rows.push([
            { v: kind.totalLabel, style: 'bold' },
            null,
            ...values.map((v, i) => {
                const col = colName(2 + i);
                return kindLines.length
                    ? { v, f: `SUM(${col}${first}:${col}${last})`, style: 'moneyBold' }
                    : { v: 0, style: 'moneyBold' };
            }),
        ]);
        totalRows[kind.key] = r;
        rows.push([]);
    }

    const net = netOf(sums.income, sums.expense);
    rows.push([
        { v: 'Net (income − expenses)', style: 'bold' },
        null,
        ...[net.budgeted, ...net.actuals, net.total, net.remaining].map((v, i) => {
            const col = colName(2 + i);
            return { v, f: `${col}${totalRows.income}-${col}${totalRows.expense}`, style: 'moneyBold' };
        }),
    ]);

    return {
        sheetName: `Budget ${year}`,
        rows,
        widths: [18, 30, 13, ...Array(12).fill(12), 14, 14],
        freeze: { rows: 4, cols: 2 },
    };
}
