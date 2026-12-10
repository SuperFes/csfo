<?php

namespace App\Http\Controllers;

use App\Content\PromiseCatalog;
use App\Models\Entry;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PromiseController extends Controller
{
    public function __construct(private PromiseCatalog $catalog) {}

    public function index(): Response
    {
        return Inertia::render('Promises', [
            'trackers' => $this->catalog->cards(),
        ])->withViewData(['meta' => [
            'title' => 'Promises on the clock — '.config('app.name'),
            'description' => 'What Democratic leaders promised, the deadline they set, and every step since, with sources.',
        ]]);
    }

    public function show(string $slug): Response
    {
        $tracker = $this->catalog->find($slug) ?? abort(404);

        $related = Entry::published()
            ->whereIn('slug', $tracker['related_entries'])
            ->orderByDesc('date')
            ->get()
            ->map->toCard()
            ->values();

        return Inertia::render('PromiseTracker', [
            'tracker' => $tracker,
            'related' => $related,
        ])->withViewData(['meta' => [
            'title' => $tracker['title'].' — '.config('app.name'),
            'description' => Str::limit($tracker['tagline'].' '.$tracker['summary'], 200),
        ]]);
    }
}
