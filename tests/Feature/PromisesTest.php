<?php

namespace Tests\Feature;

use App\Content\ContentSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\WritesContentFixtures;
use Tests\TestCase;

class PromisesTest extends TestCase
{
    use RefreshDatabase;
    use WritesContentFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpContentDir();
        config(['responsecache.enabled' => false]);

        $this->writeEntry('stock-ban-stalled', ['title' => 'Stock ban stalled']);
        app(ContentSync::class)->sync($this->contentDir);
    }

    protected function tearDown(): void
    {
        $this->tearDownContentDir();
        parent::tearDown();
    }

    public function test_tracker_page_shows_promises_progress_and_related_entries(): void
    {
        $this->writeTracker('first-100-days', ['title' => 'Schumer’s first 100 days', 'related_entries' => ['stock-ban-stalled']]);
        $this->writePromise('first-100-days', 'stock-ban', ['events' => [
            $this->promiseEvent(['date' => '2027-02-01', 'kind' => 'floor-vote', 'result' => 'Failed, 52-48']),
        ]]);

        $this->get('/promises/first-100-days')
            ->assertOk()
            ->assertSee('<title>Schumer’s first 100 days — ', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('PromiseTracker', false)
                ->where('tracker.promises.0.slug', 'stock-ban')
                ->where('tracker.promises.0.floor_by_deadline', true)
                ->where('tracker.promises.0.periods.0.events.0.result', 'Failed, 52-48')
                ->where('tracker.tally.floor_by_deadline', 1)
                ->where('related.0.slug', 'stock-ban-stalled'));
    }

    public function test_index_lists_trackers(): void
    {
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'stock-ban');

        $this->get('/promises')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Promises', false)
                ->where('trackers.0.slug', 'first-100-days')
                ->where('trackers.0.promises.0.slug', 'stock-ban')
                ->where('trackers.0.tally.total', 1));
    }

    public function test_unknown_tracker_is_404(): void
    {
        $this->get('/promises/nope')->assertNotFound();
    }

    public function test_unverified_promises_hidden_when_disabled(): void
    {
        config(['csfo.show_unverified' => false]);
        $this->writeTracker('first-100-days');
        $this->writePromise('first-100-days', 'shown', ['order' => 1]);
        $this->writePromise('first-100-days', 'hidden', ['order' => 2, 'status' => 'needs-review']);

        $this->get('/promises/first-100-days')
            ->assertInertia(fn (Assert $page) => $page
                ->has('tracker.promises', 1)
                ->where('tracker.promises.0.slug', 'shown'));
    }
}
