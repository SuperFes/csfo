<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

trait WritesContentFixtures
{
    protected string $contentDir;

    protected function setUpContentDir(): void
    {
        $this->contentDir = sys_get_temp_dir().'/csfo-content-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->contentDir.'/policies');
        File::ensureDirectoryExists($this->contentDir.'/members');
        File::ensureDirectoryExists($this->contentDir.'/races');
        File::ensureDirectoryExists($this->contentDir.'/promises');
        config([
            'csfo.content_path' => $this->contentDir,
            'csfo.policies_path' => $this->contentDir.'/policies',
            'csfo.members_path' => $this->contentDir.'/members',
            'csfo.races_path' => $this->contentDir.'/races',
            'csfo.promises_path' => $this->contentDir.'/promises',
            'csfo.highlights_path' => $this->contentDir.'/highlights.yaml',
        ]);
    }

    protected function tearDownContentDir(): void
    {
        File::deleteDirectory($this->contentDir);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function entryData(string $slug = 'sample-entry', array $overrides = []): array
    {
        if (($overrides['status'] ?? null) === 'needs-review') {
            $overrides += ['review_note' => 'Waiting on a second source.'];
        }

        return array_replace([
            'slug' => $slug,
            'title' => 'Sample entry',
            'date' => '2025-03-14',
            'category' => 'shutdowns-and-funding',
            'status' => 'verified',
            'summary' => 'Something happened.',
            'could_have' => 'Something else.',
            'context' => null,
            'statement' => null,
            'people' => [],
            'sources' => [[
                'title' => 'Roll call vote',
                'outlet' => 'senate.gov',
                'url' => 'https://www.senate.gov/legislative/LIS/roll_call_votes/vote1191/vote_119_1_00133.htm',
                'date' => '2025-03-14',
                'type' => 'vote',
            ]],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function writePolicy(string $slug, array $overrides = []): string
    {
        if (($overrides['status'] ?? null) === 'needs-review') {
            $overrides += ['review_note' => 'Waiting on a second source.'];
        }

        $data = array_replace([
            'slug' => $slug,
            'title' => 'Sample policy',
            'tagline' => 'A short line.',
            'category' => 'healthcare',
            'status' => 'verified',
            'summary' => 'What it is.',
            'problem' => 'Why it matters.',
            'peers' => null,
            'record' => 'What leadership did.',
            'stats' => [['label' => 'A number', 'value' => '42%', 'as_of' => '2026', 'source_url' => 'https://example.com/data']],
            'polling' => [['pollster' => 'Pollster', 'date' => '2026-01-01', 'question' => 'Q?', 'result' => '60% support', 'url' => 'https://example.com/poll']],
            'related_entries' => [],
            'sources' => [['title' => 'Data', 'outlet' => 'Agency', 'url' => 'https://example.com/data', 'date' => '2026-01-01', 'type' => 'data']],
        ], $overrides);

        $path = "{$this->contentDir}/policies/{$slug}.yaml";
        File::put($path, Yaml::dump($data, 4));

        return $path;
    }

    /**
     * @param  array<string, mixed>|string  $data  array is dumped as YAML, string written raw
     */
    protected function writeEntry(string $slug, array|string $data = []): string
    {
        $path = "{$this->contentDir}/{$slug}.yaml";
        $yaml = is_string($data) ? $data : Yaml::dump($this->entryData($slug, $data), 4);
        File::put($path, $yaml);

        return $path;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function writeMember(string $slug, array $overrides = []): string
    {
        if (($overrides['status'] ?? null) === 'needs-review') {
            $overrides += ['review_note' => 'Waiting on a second source.'];
        }

        $data = array_replace([
            'slug' => $slug,
            'name' => 'Sample Member',
            'party' => 'D',
            'chamber' => 'senate',
            'state' => 'NY',
            'role' => 'Democratic Leader',
            'inclusion' => ['leadership'],
            'status' => 'verified',
            'summary' => 'Who they are.',
            'funding' => [['label' => 'Raised, career', 'value' => '$1M', 'as_of' => '2026', 'source_url' => 'https://example.com/fec']],
            'industries' => [['name' => 'Securities & investment', 'amount' => '$500K', 'period' => '2021-2026', 'source_url' => 'https://example.com/os']],
            'employers' => [['name' => 'Blackstone', 'amount' => '$100K', 'period' => '2021-22', 'source_url' => 'https://example.com/fec']],
            'votes' => [],
            'related_entries' => [],
            'sources' => [['title' => 'Data', 'outlet' => 'FEC', 'url' => 'https://example.com/fec', 'date' => '2026-01-01', 'type' => 'data']],
        ], $overrides);

        $path = "{$this->contentDir}/members/{$slug}.yaml";
        File::put($path, Yaml::dump($data, 4));

        return $path;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function voteData(array $overrides = []): array
    {
        return array_replace([
            'date' => '2025-03-14',
            'title' => 'Cloture on H.R. 1968',
            'position' => 'yea',
            'explanation' => 'What the vote did.',
            'url' => 'https://www.senate.gov/legislative/LIS/roll_call_votes/vote1191/vote_119_1_00133.htm',
            'policy' => null,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function writeRace(string $slug, array $overrides = []): string
    {
        if (($overrides['status'] ?? null) === 'needs-review') {
            $overrides += ['review_note' => 'Still developing.'];
        }

        $data = array_replace([
            'slug' => $slug,
            'title' => 'Senate Democratic leader',
            'election_date' => '2026-12-01',
            'updated' => '2026-11-15',
            'status' => 'verified',
            'summary' => 'Who is backing whom.',
            'seats' => 55,
            'needed' => 28,
            'candidates' => [['key' => 'schumer', 'name' => 'Schumer'], ['key' => 'van-hollen', 'name' => 'Van Hollen']],
            'commitments' => [],
            'related_entries' => [],
            'sources' => [['title' => 'Report', 'outlet' => 'Outlet', 'url' => 'https://example.com/report', 'date' => '2026-11-15', 'type' => 'article']],
        ], $overrides);

        $path = "{$this->contentDir}/races/{$slug}.yaml";
        File::put($path, Yaml::dump($data, 5));

        return $path;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function commitmentData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Sample Senator',
            'state' => 'VT',
            'party' => 'D',
            'position' => 'van-hollen',
            'date' => '2026-11-12',
            'source' => ['title' => 'Statement', 'outlet' => 'X', 'url' => 'https://example.com/post', 'date' => '2026-11-12', 'type' => 'primary'],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function writeTracker(string $slug, array $overrides = []): string
    {
        $data = array_replace([
            'slug' => $slug,
            'title' => 'First 100 days',
            'tagline' => 'Five promises, one deadline.',
            'people' => ['chuck-schumer'],
            'status' => 'verified',
            'made_on' => '2026-12-07',
            'starts' => '2027-01-03',
            'deadline' => '2027-04-12',
            'summary' => 'What he promised.',
            'measure' => 'We will put bills on the Senate floor.',
            'related_entries' => [],
            'sources' => [['title' => 'Floor remarks', 'outlet' => 'Senate Democrats', 'url' => 'https://example.com/remarks', 'date' => '2026-12-07', 'type' => 'primary']],
        ], $overrides);

        File::ensureDirectoryExists("{$this->contentDir}/promises/{$slug}");
        $path = "{$this->contentDir}/promises/{$slug}.yaml";
        File::put($path, Yaml::dump($data, 6));

        return $path;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function writePromise(string $tracker, string $slug, array $overrides = []): string
    {
        if (($overrides['status'] ?? null) === 'needs-review') {
            $overrides += ['review_note' => 'Waiting on a second source.'];
        }

        $data = array_replace([
            'slug' => $slug,
            'order' => 1,
            'title' => 'Ban stock trading',
            'status' => 'verified',
            'quote' => 'banning members of Congress and the president from trading stocks',
            'benchmarks' => [['test' => 'Covers the president', 'basis' => 'His words.', 'result' => 'pending']],
            'events' => [],
            'sources' => [['title' => 'Floor remarks', 'outlet' => 'Senate Democrats', 'url' => 'https://example.com/remarks', 'date' => '2026-12-07', 'type' => 'primary']],
        ], $overrides);

        File::ensureDirectoryExists("{$this->contentDir}/promises/{$tracker}");
        $path = "{$this->contentDir}/promises/{$tracker}/{$slug}.yaml";
        File::put($path, Yaml::dump($data, 6));

        return $path;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function promiseEvent(array $overrides = []): array
    {
        return array_replace([
            'date' => '2027-01-10',
            'kind' => 'introduced',
            'title' => 'Bill introduced',
            'sources' => [['title' => 'Bill', 'outlet' => 'Congress.gov', 'url' => 'https://example.com/bill', 'date' => '2027-01-10', 'type' => 'bill']],
        ], $overrides);
    }
}
