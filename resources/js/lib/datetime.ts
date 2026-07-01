/**
 * Date/time helpers for events.
 *
 * Events are global and stored as UTC. We present every time in the *viewer's*
 * local timezone (with an explicit timezone label) so a visitor instantly sees
 * when an event happens for them, regardless of where it is hosted.
 */

export function localTimeZone(): string {
    return Intl.DateTimeFormat().resolvedOptions().timeZone;
}

function toDate(iso: string | null): Date | null {
    if (!iso) {
        return null;
    }

    const date = new Date(iso);

    return Number.isNaN(date.getTime()) ? null : date;
}

export function formatDate(iso: string | null): string {
    const date = toDate(iso);

    if (!date) {
        return 'Date to be announced';
    }

    return date.toLocaleDateString(undefined, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

export function formatTime(iso: string | null): string {
    const date = toDate(iso);

    if (!date) {
        return '';
    }

    return date.toLocaleTimeString(undefined, {
        hour: 'numeric',
        minute: '2-digit',
    });
}

export function formatDateTime(iso: string | null): string {
    const date = toDate(iso);

    if (!date) {
        return 'Date to be announced';
    }

    return date.toLocaleString(undefined, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    });
}

/** Stable local-day key (YYYY-MM-DD) used to group events on the timeline. */
export function dayKey(iso: string | null): string {
    const date = toDate(iso);

    if (!date) {
        return 'unknown';
    }

    return date.toLocaleDateString('en-CA');
}

export interface DayParts {
    weekday: string;
    day: string;
    month: string;
    year: string;
}

export function dayParts(iso: string | null): DayParts {
    const date = toDate(iso);

    if (!date) {
        return { weekday: '', day: '—', month: '', year: '' };
    }

    return {
        weekday: date.toLocaleDateString(undefined, { weekday: 'long' }),
        day: date.toLocaleDateString(undefined, { day: 'numeric' }),
        month: date.toLocaleDateString(undefined, { month: 'short' }),
        year: date.toLocaleDateString(undefined, { year: 'numeric' }),
    };
}

/** Coarse, friendly distance to the event ("in 3 days", "Today", "ended"). */
export function relativeToNow(iso: string | null): string {
    const date = toDate(iso);

    if (!date) {
        return '';
    }

    const diffMs = date.getTime() - Date.now();
    const dayMs = 86_400_000;
    const days = Math.round(diffMs / dayMs);

    if (diffMs < 0) {
        return days === 0 ? 'Happening now' : 'Past event';
    }

    if (days === 0) {
        return 'Today';
    }

    if (days === 1) {
        return 'Tomorrow';
    }

    if (days < 7) {
        return `In ${days} days`;
    }

    if (days < 30) {
        return `In ${Math.round(days / 7)} weeks`;
    }

    return `In ${Math.round(days / 30)} months`;
}

export function formatPrice(price: number | null, currency = 'USD'): string {
    if (price === null) {
        return '';
    }

    if (price === 0) {
        return 'Free';
    }

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency,
        }).format(price);
    } catch {
        return `${currency} ${price.toFixed(2)}`;
    }
}
