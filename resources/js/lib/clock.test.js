import assert from 'node:assert/strict';
import { test } from 'node:test';
import { daysBetween, floorVerdict, todayIso, windowClock } from './clock.js';

const starts = '2027-01-03';
const deadline = '2027-04-12';

test('the first 100 days run Jan. 3 through Apr. 12, 2027', () => {
    assert.equal(daysBetween(starts, deadline) + 1, 100);
});

test('before the window opens', () => {
    assert.deepEqual(windowClock(starts, deadline, '2026-12-10'), { phase: 'before', day: 0, total: 100, daysLeft: 100, startsIn: 24 });
});

test('first and last days of the window', () => {
    assert.deepEqual(windowClock(starts, deadline, starts), { phase: 'running', day: 1, total: 100, daysLeft: 99, startsIn: 0 });
    assert.deepEqual(windowClock(starts, deadline, deadline), { phase: 'running', day: 100, total: 100, daysLeft: 0, startsIn: 0 });
});

test('after the deadline', () => {
    assert.deepEqual(windowClock(starts, deadline, '2027-04-13'), { phase: 'over', day: 100, total: 100, daysLeft: 0, startsIn: 0 });
});

test('floor verdicts', () => {
    const none = { floor_date: null, floor_by_deadline: false };
    assert.equal(floorVerdict({ floor_date: '2027-02-01', floor_by_deadline: true }, starts, deadline, '2027-05-01'), 'floor');
    assert.equal(floorVerdict({ floor_date: '2027-04-20', floor_by_deadline: false }, starts, deadline, '2027-05-01'), 'late');
    assert.equal(floorVerdict(none, starts, deadline, '2026-12-10'), 'waiting');
    assert.equal(floorVerdict(none, starts, deadline, '2027-02-01'), 'open');
    assert.equal(floorVerdict(none, starts, deadline, deadline), 'open');
    assert.equal(floorVerdict(none, starts, deadline, '2027-04-13'), 'missed');
});

test('today is counted in Eastern time', () => {
    // 03:00 UTC on Jan. 3 is still Jan. 2 in Washington.
    assert.equal(todayIso(new Date('2027-01-03T03:00:00Z')), '2027-01-02');
});
