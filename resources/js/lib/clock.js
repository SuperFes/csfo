const DAY_MS = 86_400_000;

/** @param {string} iso YYYY-MM-DD */
function toUtc(iso) {
    return Date.parse(`${iso}T00:00:00Z`);
}

/** Today as YYYY-MM-DD in US Eastern time, where Senate days are counted. */
export function todayIso(now = new Date()) {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'America/New_York' }).format(now);
}

/** Whole days from a to b (negative when b is earlier). */
export function daysBetween(a, b) {
    return Math.round((toUtc(b) - toUtc(a)) / DAY_MS);
}

/**
 * Where today falls in a window that counts its start date as day 1 and
 * includes the deadline.
 *
 * @returns {{ phase: 'before' | 'running' | 'over', day: number, total: number, daysLeft: number, startsIn: number }}
 */
export function windowClock(starts, deadline, today) {
    const total = daysBetween(starts, deadline) + 1;
    const day = daysBetween(starts, today) + 1;
    const phase = day < 1 ? 'before' : day > total ? 'over' : 'running';

    return {
        phase,
        day: Math.min(Math.max(day, 0), total),
        total,
        daysLeft: Math.max(total - Math.max(day, 1) + (phase === 'before' ? 1 : 0), 0),
        startsIn: Math.max(1 - day, 0),
    };
}

/**
 * The one question this tracker answers per promise: did it reach a Senate
 * floor vote by the deadline Schumer set himself?
 *
 * @param {{ floor_date: string | null, floor_by_deadline: boolean }} promise
 * @returns {'floor' | 'late' | 'missed' | 'open' | 'waiting'}
 */
export function floorVerdict(promise, starts, deadline, today) {
    if (promise.floor_by_deadline) return 'floor';
    if (promise.floor_date) return 'late';
    if (today > deadline) return 'missed';
    if (today < starts) return 'waiting';
    return 'open';
}
