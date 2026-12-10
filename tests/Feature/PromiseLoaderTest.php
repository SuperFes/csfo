<?php

namespace Tests\Feature;

use App\Content\InvalidContentException;
use App\Content\PromiseLoader;
use Tests\Concerns\WritesContentFixtures;
use Tests\TestCase;

class PromiseLoaderTest extends TestCase
{
    use WritesContentFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpContentDir();
    }

    protected function tearDown(): void
    {
        $this->tearDownContentDir();
        parent::tearDown();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function load(?array $entries = null): array
    {
        return app(PromiseLoader::class)->load($this->contentDir.'/promises', $entries);
    }

    /**
     * @return list<string>
     */
    private function errorsFor(string $file, ?array $entries = null): array
    {
        try {
            $this->load($entries);
            $this->fail('Expected InvalidContentException');
        } catch (InvalidContentException $e) {
            return $e->errors[$file] ?? [];
        }
    }

    public function test_loads_tracker_with_promises_in_order(): void
    {
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'tariffs', ['order' => 2, 'title' => 'End the tariffs']);
        $this->writePromise('first-100-days', 'minimum-wage', ['order' => 1, 'title' => 'Raise the minimum wage']);

        $tracker = $this->load()['first-100-days'];

        $this->assertSame('2027-04-12', $tracker['deadline']);
        $this->assertSame(['minimum-wage', 'tariffs'], array_column($tracker['promises'], 'slug'));
        $this->assertSame('Waiting', $tracker['promises'][0]['benchmarks'][0]['result_label']);
    }

    public function test_events_are_sorted_by_date_and_labeled(): void
    {
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'stock-ban', ['events' => [
            $this->promiseEvent(['date' => '2027-02-01', 'kind' => 'floor-vote', 'title' => 'Cloture vote', 'result' => 'Failed, 52-48']),
            $this->promiseEvent(['date' => '2027-01-10']),
        ]]);

        $events = $this->load()['first-100-days']['promises'][0]['events'];

        $this->assertSame(['2027-01-10', '2027-02-01'], array_column($events, 'date'));
        $this->assertSame(['Bill introduced', 'Senate floor vote'], array_column($events, 'kind_label'));
        $this->assertSame('Failed, 52-48', $events[1]['result']);
    }

    public function test_tracker_without_promise_directory_has_no_promises(): void
    {
        $this->writeTracker('first-100-days');

        $this->assertSame([], $this->load()['first-100-days']['promises']);
    }

    public function test_deadline_must_follow_start(): void
    {
        $this->writeTracker('first-100-days', ['deadline' => '2027-01-03']);

        $this->assertContains('deadline must be after starts.', $this->errorsFor('first-100-days.yaml'));
    }

    public function test_start_must_not_precede_the_promise(): void
    {
        $this->writeTracker('first-100-days', ['made_on' => '2027-01-04']);

        $this->assertContains('starts must not be before made_on.', $this->errorsFor('first-100-days.yaml'));
    }

    public function test_related_entries_must_exist(): void
    {
        $this->writeTracker('first-100-days', ['related_entries' => ['nope']]);

        $this->assertContains('Unknown related entries: nope', $this->errorsFor('first-100-days.yaml', ['real-entry']));
    }

    public function test_called_benchmark_needs_a_source(): void
    {
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'stock-ban', ['benchmarks' => [
            ['test' => 'Covers the president', 'basis' => 'His words.', 'result' => 'met'],
        ]]);

        $this->assertContains(
            'benchmarks.0: a result other than pending needs a source_url.',
            $this->errorsFor('first-100-days/stock-ban.yaml'),
        );
    }

    public function test_every_event_needs_a_source(): void
    {
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'stock-ban', ['events' => [
            $this->promiseEvent(['sources' => []]),
        ]]);

        $this->assertNotEmpty($this->errorsFor('first-100-days/stock-ban.yaml'));
    }

    public function test_unknown_event_kind_is_rejected(): void
    {
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'stock-ban', ['events' => [
            $this->promiseEvent(['kind' => 'vibes']),
        ]]);

        $this->assertNotEmpty($this->errorsFor('first-100-days/stock-ban.yaml'));
    }

    public function test_promise_slug_must_match_file_name(): void
    {
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'stock-ban', ['slug' => 'other']);

        $this->assertContains('Slug must match file name "stock-ban".', $this->errorsFor('first-100-days/stock-ban.yaml'));
    }

    public function test_promise_orders_must_be_unique(): void
    {
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'a', ['order' => 1]);
        $this->writePromise('first-100-days', 'b', ['order' => 1]);

        $this->assertSame(['Two promises share the same order.'], $this->errorsFor('first-100-days'));
    }
}
