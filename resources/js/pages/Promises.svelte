<script>
    import SiteLayout from '../layouts/SiteLayout.svelte';
    import { floorVerdict, todayIso, windowClock } from '../lib/clock.js';
    import { formatDate } from '../lib/format.js';

    let { trackers } = $props();

    const today = todayIso();
</script>

<SiteLayout>
    <div class="wrap">
        <h1>Promises on the clock</h1>
        <p class="lede">
            What Democratic leaders promised, in their own words, and the deadline they set. What counts as keeping
            each promise is written down before any bill is filed, and every step after that is dated and sourced.
        </p>

        <ul class="trackers">
            {#each trackers as t (t.slug)}
                {@const clock = windowClock(t.starts, t.deadline, today)}
                <li>
                    <a href="/promises/{t.slug}">
                        <span class="title">{t.title}</span>
                        <span class="tagline">{t.tagline}</span>
                        <span class="meta">
                            {#if clock.phase === 'before'}
                                Clock starts {formatDate(t.starts)}. Deadline {formatDate(t.deadline)}.
                            {:else if clock.phase === 'running'}
                                Day {clock.day} of {clock.total}. {clock.daysLeft} days left.
                            {:else}
                                Deadline passed {formatDate(t.deadline)}.
                            {/if}
                            <strong>{t.tally.floor_by_deadline} of {t.tally.total}</strong> had a Senate floor vote in time.
                        </span>
                        <span class="dots" aria-hidden="true">
                            {#each t.promises as p (p.slug)}
                                <span class="dot d-{floorVerdict(p, t.starts, t.deadline, today)}" title={p.title}></span>
                            {/each}
                        </span>
                    </a>
                </li>
            {/each}
        </ul>
    </div>
</SiteLayout>

<style>
    .wrap {
        max-width: 48rem;
        margin: 0 auto;
        padding: clamp(2rem, 6vw, 4rem) 1rem 0;
    }

    @media (min-width: 40rem) {
        .wrap {
            padding-left: 2rem;
            padding-right: 2rem;
        }
    }

    h1 {
        margin: 0;
        font-family: var(--font-display);
        font-size: clamp(2.5rem, 7vw, 4rem);
        font-weight: 800;
        line-height: 1;
    }

    .lede {
        margin: 1rem 0 0;
        font-size: clamp(1.125rem, 2.5vw, 1.25rem);
        color: var(--ink-secondary);
    }

    .trackers {
        margin: 2.5rem 0 0;
        padding: 0;
        list-style: none;
        border-top: 2px solid var(--ink);
    }

    .trackers li {
        border-bottom: 1px solid var(--rule);
    }

    .trackers a {
        display: flex;
        flex-direction: column;
        gap: 0.375rem;
        padding: 1.25rem 0;
        text-decoration: none;
    }

    .title {
        font-family: var(--font-display);
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.1;
    }

    .trackers a:hover .title {
        color: var(--blue);
        text-decoration: underline;
        text-underline-offset: 4px;
    }

    .tagline {
        font-size: 1.125rem;
        color: var(--ink-secondary);
    }

    .meta {
        font-family: var(--font-ui);
        font-size: 0.9375rem;
        color: var(--ink-muted);
    }

    .meta strong {
        color: var(--ink);
    }

    .dots {
        display: flex;
        gap: 0.375rem;
    }

    .dot {
        width: 1rem;
        height: 1rem;
        border: 2px solid var(--ink-muted);
        border-radius: 50%;
    }

    .d-floor {
        border-color: var(--blue);
        background: var(--blue);
    }

    .d-missed {
        border-color: #b3261e;
        background: #b3261e;
    }

    .d-late {
        border-color: var(--ink);
        background: linear-gradient(90deg, var(--ink) 50%, transparent 50%);
    }
</style>
