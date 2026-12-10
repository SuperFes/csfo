<?php

namespace Tests\Unit;

use App\Content\PromiseProgress;
use PHPUnit\Framework\TestCase;

class PromiseProgressTest extends TestCase
{
    /**
     * @param  list<array<string, mixed>>  $promises
     * @return array<string, mixed>
     */
    private function tracker(array $promises): array
    {
        return [
            'starts' => '2027-01-03',
            'deadline' => '2027-04-12',
            'window_label' => 'First 100 days',
            'promises' => $promises,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $events
     * @param  list<string>  $results
     * @return array<string, mixed>
     */
    private function promise(array $events = [], array $results = ['pending']): array
    {
        return [
            'slug' => 'p',
            'events' => $events,
            'benchmarks' => array_map(fn ($r) => ['result' => $r], $results),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function event(string $date, string $kind): array
    {
        $labels = ['signed' => 'Signed into law', 'vetoed' => 'Vetoed'];

        return ['date' => $date, 'kind' => $kind, 'kind_label' => $labels[$kind] ?? $kind];
    }

    public function test_no_events_means_no_steps_reached(): void
    {
        $p = PromiseProgress::annotate($this->tracker([$this->promise()]))['promises'][0];

        $this->assertSame([null, null, null, null, null], array_column($p['steps'], 'date'));
        $this->assertNull($p['floor_date']);
        $this->assertFalse($p['floor_by_deadline']);
        $this->assertSame('Signed or vetoed', $p['steps'][4]['label']);
    }

    public function test_floor_vote_on_deadline_day_counts(): void
    {
        $p = PromiseProgress::annotate($this->tracker([$this->promise([
            $this->event('2027-01-10', 'introduced'),
            $this->event('2027-04-12', 'floor-vote'),
        ])]))['promises'][0];

        $this->assertSame('2027-04-12', $p['floor_date']);
        $this->assertTrue($p['floor_by_deadline']);
    }

    public function test_floor_vote_after_deadline_is_late(): void
    {
        $p = PromiseProgress::annotate($this->tracker([$this->promise([
            $this->event('2027-04-13', 'floor-vote'),
        ])]))['promises'][0];

        $this->assertSame('2027-04-13', $p['floor_date']);
        $this->assertFalse($p['floor_by_deadline']);
    }

    public function test_passing_the_senate_counts_as_reaching_the_floor(): void
    {
        $p = PromiseProgress::annotate($this->tracker([$this->promise([
            $this->event('2027-02-01', 'passed-senate'),
        ])]))['promises'][0];

        $this->assertSame('2027-02-01', $p['floor_date']);
        $this->assertSame('2027-02-01', $p['steps'][2]['date']);
    }

    public function test_house_passage_alone_does_not_reach_the_senate_floor(): void
    {
        $p = PromiseProgress::annotate($this->tracker([$this->promise([
            $this->event('2027-02-01', 'passed-house'),
        ])]))['promises'][0];

        $this->assertNull($p['floor_date']);
        $this->assertSame('2027-02-01', $p['steps'][3]['date']);
    }

    public function test_related_actions_reach_no_step(): void
    {
        $p = PromiseProgress::annotate($this->tracker([$this->promise([
            $this->event('2027-02-01', 'related'),
        ])]))['promises'][0];

        $this->assertSame([null, null, null, null, null], array_column($p['steps'], 'date'));
        $this->assertCount(1, $p['periods'][0]['events']);
    }

    public function test_outcome_step_takes_the_label_of_what_happened(): void
    {
        $p = PromiseProgress::annotate($this->tracker([$this->promise([
            $this->event('2027-03-01', 'vetoed'),
        ])]))['promises'][0];

        $this->assertSame('Vetoed', $p['steps'][4]['label']);
        $this->assertSame('vetoed', $p['steps'][4]['kind']);
        $this->assertSame('2027-03-01', $p['steps'][4]['date']);
    }

    public function test_events_fall_into_periods_and_window_is_always_shown(): void
    {
        $empty = PromiseProgress::annotate($this->tracker([$this->promise()]))['promises'][0];
        $this->assertSame(['window'], array_column($empty['periods'], 'key'));
        $this->assertSame('First 100 days', $empty['periods'][0]['label']);

        $p = PromiseProgress::annotate($this->tracker([$this->promise([
            $this->event('2026-12-09', 'statement'),
            $this->event('2027-01-03', 'introduced'),
            $this->event('2027-04-12', 'floor-vote'),
            $this->event('2027-04-13', 'passed-house'),
        ])]))['promises'][0];

        $this->assertSame(['before', 'window', 'after'], array_column($p['periods'], 'key'));
        $this->assertSame([1, 2, 1], array_map(fn ($period) => count($period['events']), $p['periods']));
    }

    public function test_benchmarks_and_tracker_are_tallied(): void
    {
        $tracker = PromiseProgress::annotate($this->tracker([
            $this->promise([$this->event('2027-01-05', 'introduced'), $this->event('2027-02-01', 'floor-vote')], ['met', 'not-met', 'pending']),
            $this->promise([$this->event('2027-05-01', 'floor-vote')]),
            $this->promise(),
        ]));

        $this->assertSame(['met' => 1, 'not_met' => 1, 'pending' => 1], $tracker['promises'][0]['benchmark_tally']);
        $this->assertSame(['total' => 3, 'introduced' => 1, 'floor' => 2, 'floor_by_deadline' => 1], $tracker['tally']);
    }
}
