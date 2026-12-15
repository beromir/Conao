export function parseLocalDate(isoDate: string | null | undefined): Date | null {
    if (!isoDate) {
        return null;
    }

    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(isoDate);
    if (!match) {
        return null;
    }

    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    const date = new Date(year, month, day);

    if (date.getFullYear() !== year || date.getMonth() !== month || date.getDate() !== day) {
        return null;
    }

    return date;
}

export function toIsoDate(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export function startOfToday(): Date {
    const now = new Date();

    return new Date(now.getFullYear(), now.getMonth(), now.getDate());
}

export function addDays(date: Date, days: number): Date {
    const next = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    next.setDate(next.getDate() + days);

    return next;
}

export function isTodayOrPast(isoDate: string | null | undefined): boolean {
    const parsed = parseLocalDate(isoDate);
    if (!parsed) {
        return false;
    }

    return parsed.getTime() <= startOfToday().getTime();
}

export function formatChipDate(isoDate: string): string {
    const parsed = parseLocalDate(isoDate);
    if (!parsed) {
        return isoDate;
    }

    const today = startOfToday();
    if (parsed.getTime() === today.getTime()) {
        return 'Today';
    }

    const sameYear = parsed.getFullYear() === today.getFullYear();
    const parts = new Intl.DateTimeFormat('en-GB', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        ...(sameYear ? {} : { year: 'numeric' }),
    }).formatToParts(parsed);

    const weekday = parts.find((p) => p.type === 'weekday')?.value ?? '';
    const day = parts.find((p) => p.type === 'day')?.value ?? '';
    const month = parts.find((p) => p.type === 'month')?.value ?? '';
    const year = parts.find((p) => p.type === 'year')?.value;

    return year ? `${weekday} ${day} ${month} ${year}` : `${weekday} ${day} ${month}`;
}
