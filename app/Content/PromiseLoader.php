<?php

namespace App\Content;

use App\Enums\BenchmarkResult;
use App\Enums\EntryStatus;
use App\Enums\PromiseEventKind;
use App\Enums\SourceType;
use Illuminate\Validation\Rule;

/**
 * Loads content/promises/*.yaml. Each file is a tracker (a dated set of
 * public promises with a deadline); its promises live one per file in the
 * directory of the same name, e.g. promises/first-100-days/stock-ban.yaml.
 */
class PromiseLoader
{
    use ReadsYamlContent;

    /**
     * @param  list<string>|null  $entrySlugs  when given, related_entries must all exist
     * @return array<string, array<string, mixed>> keyed by slug, in file-name order
     *
     * @throws InvalidContentException
     */
    public function load(string $directory, ?array $entrySlugs = null): array
    {
        $directory = rtrim($directory, '/');
        $errors = [];
        $trackers = [];

        foreach (glob($directory.'/*.yaml') ?: [] as $path) {
            $file = basename($path);

            try {
                $data = $this->readValidated($path, $this->trackerRules());
            } catch (InvalidContentException $e) {
                $errors += $e->errors;

                continue;
            }

            if ($problems = $this->checkTracker($data, $entrySlugs)) {
                $errors[$file] = $problems;

                continue;
            }

            $promises = $this->loadPromises($directory.'/'.$data['slug'], $errors);
            $trackers[$data['slug']] = $this->normalizeTracker($data, $promises);
        }

        if ($errors) {
            throw new InvalidContentException($errors);
        }

        return $trackers;
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @return list<array<string, mixed>> in display order
     */
    private function loadPromises(string $directory, array &$errors): array
    {
        $promises = [];
        $prefix = basename($directory).'/';

        foreach (glob($directory.'/*.yaml') ?: [] as $path) {
            $file = $prefix.basename($path);

            try {
                $data = $this->readValidated($path, $this->promiseRules());
            } catch (InvalidContentException $e) {
                foreach ($e->errors as $messages) {
                    $errors[$file] = $messages;
                }

                continue;
            }

            if ($problems = $this->checkPromise($data)) {
                $errors[$file] = $problems;

                continue;
            }

            $promises[] = $this->normalizePromise($data);
        }

        $orders = array_column($promises, 'order');
        if (count($orders) !== count(array_unique($orders))) {
            $errors[rtrim($prefix, '/')] = ['Two promises share the same order.'];
        }

        usort($promises, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return $promises;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function checkTracker(array $data, ?array $entrySlugs): array
    {
        $problems = [];

        if ($data['starts'] < $data['made_on']) {
            $problems[] = 'starts must not be before made_on.';
        }
        if ($data['deadline'] <= $data['starts']) {
            $problems[] = 'deadline must be after starts.';
        }
        if ($entrySlugs !== null && $missing = array_diff($data['related_entries'] ?? [], $entrySlugs)) {
            $problems[] = 'Unknown related entries: '.implode(', ', $missing);
        }

        return $problems;
    }

    /**
     * A benchmark can only be called met or not met with a source to show for it.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function checkPromise(array $data): array
    {
        $problems = [];

        foreach ($data['benchmarks'] as $i => $b) {
            if ($b['result'] !== BenchmarkResult::Pending->value && empty($b['source_url'])) {
                $problems[] = "benchmarks.{$i}: a result other than pending needs a source_url.";
            }
        }

        return $problems;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $promises
     * @return array<string, mixed>
     */
    private function normalizeTracker(array $data, array $promises): array
    {
        return [
            'slug' => $data['slug'],
            'title' => trim($data['title']),
            'tagline' => trim($data['tagline']),
            'people' => array_values(array_unique($data['people'])),
            'status' => $data['status'],
            'review_note' => $this->optionalText($data['review_note'] ?? null),
            'made_on' => $data['made_on'],
            'starts' => $data['starts'],
            'deadline' => $data['deadline'],
            'window_label' => $this->optionalText($data['window_label'] ?? null) ?? 'Before the deadline',
            'summary' => trim($data['summary']),
            'measure' => trim($data['measure']),
            'caveat' => $this->optionalText($data['caveat'] ?? null),
            'related_entries' => array_values(array_unique($data['related_entries'] ?? [])),
            'sources' => $this->normalizeSources($data['sources']),
            'promises' => $promises,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePromise(array $data): array
    {
        $events = array_map(fn (array $e) => [
            'date' => $e['date'],
            'kind' => $e['kind'],
            'kind_label' => PromiseEventKind::from($e['kind'])->label(),
            'title' => trim($e['title']),
            'detail' => $this->optionalText($e['detail'] ?? null),
            'bill' => $this->optionalText($e['bill'] ?? null),
            'result' => $this->optionalText($e['result'] ?? null),
            'sources' => $this->normalizeSources($e['sources']),
        ], $data['events'] ?? []);

        // Stable: same-day events keep their file order.
        usort($events, fn (array $a, array $b) => $a['date'] <=> $b['date']);

        return [
            'slug' => $data['slug'],
            'order' => (int) $data['order'],
            'title' => trim($data['title']),
            'status' => $data['status'],
            'review_note' => $this->optionalText($data['review_note'] ?? null),
            'quote' => trim($data['quote']),
            'benchmarks' => array_map(fn (array $b) => [
                'test' => trim($b['test']),
                'basis' => trim($b['basis']),
                'result' => $b['result'],
                'result_label' => BenchmarkResult::from($b['result'])->label(),
                'note' => $this->optionalText($b['note'] ?? null),
                'source_url' => $b['source_url'] ?? null,
            ], $data['benchmarks']),
            'events' => $events,
            'sources' => $this->normalizeSources($data['sources']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function trackerRules(): array
    {
        return [
            'slug' => ['required', 'string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:120'],
            'title' => ['required', 'string', 'max:120'],
            'tagline' => ['required', 'string', 'max:200'],
            'people' => ['required', 'array', 'min:1'],
            'people.*' => ['string'],
            'status' => ['required', Rule::enum(EntryStatus::class)],
            'review_note' => ['required_if:status,needs-review', 'nullable', 'string'],
            'made_on' => ['required', 'date_format:Y-m-d'],
            'starts' => ['required', 'date_format:Y-m-d'],
            'deadline' => ['required', 'date_format:Y-m-d'],
            'window_label' => ['nullable', 'string', 'max:60'],
            'summary' => ['required', 'string'],
            'measure' => ['required', 'string'],
            'caveat' => ['nullable', 'string'],
            'related_entries' => ['nullable', 'array'],
            'related_entries.*' => ['string'],
            ...$this->sourceRules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function promiseRules(): array
    {
        return [
            'slug' => ['required', 'string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:120'],
            'order' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::enum(EntryStatus::class)],
            'review_note' => ['required_if:status,needs-review', 'nullable', 'string'],
            'quote' => ['required', 'string'],
            'benchmarks' => ['required', 'array', 'min:1'],
            'benchmarks.*.test' => ['required', 'string'],
            'benchmarks.*.basis' => ['required', 'string'],
            'benchmarks.*.result' => ['required', Rule::enum(BenchmarkResult::class)],
            'benchmarks.*.note' => ['nullable', 'string'],
            'benchmarks.*.source_url' => ['nullable', 'url:https,http'],
            'events' => ['nullable', 'array'],
            'events.*.date' => ['required', 'date_format:Y-m-d'],
            'events.*.kind' => ['required', Rule::enum(PromiseEventKind::class)],
            'events.*.title' => ['required', 'string', 'max:160'],
            'events.*.detail' => ['nullable', 'string'],
            'events.*.bill' => ['nullable', 'string', 'max:40'],
            'events.*.result' => ['nullable', 'string', 'max:120'],
            'events.*.sources' => ['required', 'array', 'min:1'],
            'events.*.sources.*.title' => ['required', 'string'],
            'events.*.sources.*.outlet' => ['required', 'string'],
            'events.*.sources.*.url' => ['required', 'url:https,http'],
            'events.*.sources.*.date' => ['nullable', 'date_format:Y-m-d'],
            'events.*.sources.*.type' => ['required', Rule::enum(SourceType::class)],
            'events.*.sources.*.archive' => ['nullable', 'url:https'],
            ...$this->sourceRules(),
        ];
    }
}
