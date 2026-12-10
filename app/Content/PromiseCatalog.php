<?php

namespace App\Content;

/**
 * The promise trackers visible on the site, soonest deadline first, with
 * progress derived from each promise's timeline.
 */
class PromiseCatalog
{
    public function __construct(private PromiseLoader $loader) {}

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        $showUnverified = config('csfo.show_unverified');
        $visible = fn (array $item) => $item['status'] === 'verified' || $showUnverified;

        $trackers = array_filter($this->loader->load(config('csfo.promises_path')), $visible);

        $trackers = array_map(function (array $tracker) use ($visible) {
            $tracker['promises'] = array_values(array_filter($tracker['promises'], $visible));

            return PromiseProgress::annotate($tracker);
        }, $trackers);

        uasort($trackers, fn (array $a, array $b) => $a['deadline'] <=> $b['deadline']);

        return $trackers;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $slug): ?array
    {
        return $this->all()[$slug] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cards(): array
    {
        return array_values(array_map(fn (array $t) => [
            'slug' => $t['slug'],
            'title' => $t['title'],
            'tagline' => $t['tagline'],
            'status' => $t['status'],
            'starts' => $t['starts'],
            'deadline' => $t['deadline'],
            'tally' => $t['tally'],
            'promises' => array_map(fn (array $p) => [
                'slug' => $p['slug'],
                'title' => $p['title'],
                'floor_date' => $p['floor_date'],
                'floor_by_deadline' => $p['floor_by_deadline'],
            ], $t['promises']),
        ], $this->all()));
    }
}
