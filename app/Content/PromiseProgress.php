<?php

namespace App\Content;

use App\Enums\BenchmarkResult;
use App\Enums\PromiseEventKind;

/**
 * Derives each promise's progress from its event timeline alone, so status
 * is never an editorial call. Anything that depends on today's date (days
 * left, a missed deadline) is left to the browser because pages are cached.
 */
class PromiseProgress
{
    /**
     * @param  array<string, mixed>  $tracker  as returned by PromiseLoader
     * @return array<string, mixed>
     */
    public static function annotate(array $tracker): array
    {
        $tracker['promises'] = array_map(
            fn (array $p) => self::promise($p, $tracker),
            $tracker['promises'],
        );

        $promises = $tracker['promises'];
        $tracker['tally'] = [
            'total' => count($promises),
            'introduced' => count(array_filter($promises, fn ($p) => $p['steps'][0]['date'] !== null)),
            'floor' => count(array_filter($promises, fn ($p) => $p['floor_date'] !== null)),
            'floor_by_deadline' => count(array_filter($promises, fn ($p) => $p['floor_by_deadline'])),
        ];

        return $tracker;
    }

    /**
     * @param  array<string, mixed>  $promise
     * @param  array<string, mixed>  $tracker
     * @return array<string, mixed>
     */
    private static function promise(array $promise, array $tracker): array
    {
        $events = $promise['events'];
        $floorDate = self::firstDate($events, fn (PromiseEventKind $k) => $k->reachesSenateFloor());
        $outcome = self::first($events, fn (PromiseEventKind $k) => $k === PromiseEventKind::Signed || $k === PromiseEventKind::Vetoed);

        $promise['steps'] = [
            ['key' => 'introduced', 'label' => 'Bill introduced', 'date' => self::firstDate($events, fn ($k) => $k === PromiseEventKind::Introduced)],
            ['key' => 'senate-floor', 'label' => 'Senate floor vote', 'date' => $floorDate],
            ['key' => 'passed-senate', 'label' => 'Passed the Senate', 'date' => self::firstDate($events, fn ($k) => $k === PromiseEventKind::PassedSenate)],
            ['key' => 'passed-house', 'label' => 'Passed the House', 'date' => self::firstDate($events, fn ($k) => $k === PromiseEventKind::PassedHouse)],
            ['key' => 'outcome', 'label' => $outcome['kind_label'] ?? 'Signed or vetoed', 'date' => $outcome['date'] ?? null, 'kind' => $outcome['kind'] ?? null],
        ];

        $promise['floor_date'] = $floorDate;
        $promise['floor_by_deadline'] = $floorDate !== null && $floorDate <= $tracker['deadline'];

        $results = array_column($promise['benchmarks'], 'result');
        $promise['benchmark_tally'] = [
            'met' => count(array_keys($results, BenchmarkResult::Met->value, true)),
            'not_met' => count(array_keys($results, BenchmarkResult::NotMet->value, true)),
            'pending' => count(array_keys($results, BenchmarkResult::Pending->value, true)),
        ];

        $promise['periods'] = self::periods($events, $tracker);

        return $promise;
    }

    /**
     * Splits the timeline at the tracker's start and deadline. The window
     * period is always present, even when empty, because an empty window is
     * the finding.
     *
     * @param  list<array<string, mixed>>  $events
     * @param  array<string, mixed>  $tracker
     * @return list<array<string, mixed>>
     */
    private static function periods(array $events, array $tracker): array
    {
        $periods = [
            ['key' => 'before', 'label' => 'Before the clock started', 'from' => null, 'to' => $tracker['starts'], 'events' => []],
            ['key' => 'window', 'label' => $tracker['window_label'], 'from' => $tracker['starts'], 'to' => $tracker['deadline'], 'events' => []],
            ['key' => 'after', 'label' => 'After the deadline', 'from' => $tracker['deadline'], 'to' => null, 'events' => []],
        ];

        foreach ($events as $event) {
            $i = match (true) {
                $event['date'] < $tracker['starts'] => 0,
                $event['date'] <= $tracker['deadline'] => 1,
                default => 2,
            };
            $periods[$i]['events'][] = $event;
        }

        return array_values(array_filter($periods, fn ($p) => $p['key'] === 'window' || $p['events']));
    }

    /**
     * @param  list<array<string, mixed>>  $events  sorted by date
     * @param  callable(PromiseEventKind): bool  $match
     * @return array<string, mixed>|null
     */
    private static function first(array $events, callable $match): ?array
    {
        foreach ($events as $event) {
            if ($match(PromiseEventKind::from($event['kind']))) {
                return $event;
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $events
     * @param  callable(PromiseEventKind): bool  $match
     */
    private static function firstDate(array $events, callable $match): ?string
    {
        return self::first($events, $match)['date'] ?? null;
    }
}
