<script>
    import SiteLayout from '../layouts/SiteLayout.svelte';
    import { floorVerdict, todayIso, windowClock } from '../lib/clock.js';
    import { formatDate, formatShortDate, reportErrorUrl } from '../lib/format.js';

    let { tracker, related } = $props();

    // Pages are cached at the edge, so anything that depends on today is worked out here.
    const today = todayIso();
    const clock = $derived(windowClock(tracker.starts, tracker.deadline, today));
    const verdicts = $derived(
        Object.fromEntries(tracker.promises.map((p) => [p.slug, floorVerdict(p, tracker.starts, tracker.deadline, today)])),
    );

    const verdictLabels = {
        floor: 'Got a Senate floor vote in time',
        late: 'Senate floor vote came after the deadline',
        missed: 'No Senate floor vote by the deadline',
        open: 'No Senate floor vote yet',
        waiting: 'Clock not started',
    };

    const periodNotes = {
        before: 'Said or done before the deadline window opened.',
        after: 'Anything here came too late to count toward the deadline.',
    };

    const sourceTypes = {
        article: 'Reporting',
        vote: 'Roll call vote',
        bill: 'Bill record',
        video: 'Video',
        primary: 'Primary document',
        poll: 'Poll',
        data: 'Data',
        'court-filing': 'Court filing',
    };

    /** @param {string} kind */
    function kindTone(kind) {
        if (kind === 'statement' || kind === 'related') return 'quiet';
        if (kind === 'introduced' || kind === 'committee') return 'step';
        if (kind === 'vetoed') return 'stop';
        if (kind === 'signed') return 'win';
        return 'floor';
    }

    /** @param {{ key: string }} period */
    function windowEmptyNote(period) {
        if (period.key !== 'window') return null;
        if (clock.phase === 'before') return `The window opens ${formatDate(tracker.starts)}. Nothing can count yet.`;
        if (clock.phase === 'over') return 'Nothing happened on this promise during the window.';
        return 'Nothing has happened on this promise yet.';
    }
</script>

<SiteLayout>
    <article class="wrap">
        <a class="back" href="/promises">All promise trackers</a>

        <p class="when">Promised <time datetime={tracker.made_on}>{formatDate(tracker.made_on)}</time></p>
        <h1>{tracker.title}</h1>
        <p class="tagline">{tracker.tagline}</p>

        {#if tracker.status === 'needs-review'}
            <p class="under-review">
                <strong>Under review.</strong>
                {tracker.review_note}
                Know a better source? <a href={reportErrorUrl(tracker.title)} rel="noopener noreferrer">Send it in</a>.
            </p>
        {/if}

        <p class="summary">{tracker.summary}</p>

        <section class="clock" aria-labelledby="clock-heading">
            <h2 id="clock-heading" class="visually-hidden">The clock</h2>
            <p class="clock-status">
                {#if clock.phase === 'before'}
                    <strong>{clock.startsIn}</strong> {clock.startsIn === 1 ? 'day' : 'days'} until the clock starts
                {:else if clock.phase === 'running'}
                    Day <strong>{clock.day}</strong> of {clock.total}
                    <span class="left">{clock.daysLeft} {clock.daysLeft === 1 ? 'day' : 'days'} left</span>
                {:else}
                    <strong>Time's up.</strong> The deadline was {formatDate(tracker.deadline)}.
                {/if}
            </p>
            <div
                class="track"
                role="progressbar"
                aria-label="{tracker.window_label}: day {clock.day} of {clock.total}"
                aria-valuemin="0"
                aria-valuemax={clock.total}
                aria-valuenow={clock.day}
            >
                <span class="fill" style:width="{(clock.day / clock.total) * 100}%"></span>
            </div>
            <p class="track-ends">
                <span><time datetime={tracker.starts}>{formatDate(tracker.starts)}</time></span>
                <span>Deadline <time datetime={tracker.deadline}>{formatDate(tracker.deadline)}</time></span>
            </p>

            <p class="score">
                <strong class="score-num">{tracker.tally.floor_by_deadline} of {tracker.tally.total}</strong>
                promises have had a Senate floor vote in time.
            </p>
            <blockquote class="measure">{tracker.measure}</blockquote>
        </section>

        <nav class="board" aria-label="Promises">
            <ol>
                {#each tracker.promises as p, i (p.slug)}
                    <li>
                        <a href="#{p.slug}">
                            <span class="board-num">{i + 1}</span>
                            <span class="board-title">{p.title}</span>
                            <span class="steps-mini" aria-hidden="true">
                                {#each p.steps as s (s.key)}<span class:on={s.date}></span>{/each}
                            </span>
                            <span class="verdict v-{verdicts[p.slug]}">{verdictLabels[verdicts[p.slug]]}</span>
                        </a>
                    </li>
                {/each}
            </ol>
        </nav>

        {#each tracker.promises as p, i (p.slug)}
            <section class="promise" id={p.slug} aria-labelledby="{p.slug}-heading">
                <header class="promise-head">
                    <span class="promise-num" aria-hidden="true">{i + 1}</span>
                    <h2 id="{p.slug}-heading">{p.title}</h2>
                    <span class="verdict v-{verdicts[p.slug]}">
                        {verdictLabels[verdicts[p.slug]]}{#if p.floor_date}, {formatShortDate(p.floor_date)}{/if}
                    </span>
                </header>

                {#if p.status === 'needs-review'}
                    <p class="under-review"><strong>Under review.</strong> {p.review_note}</p>
                {/if}

                <blockquote class="quote"><span class="hl">“{p.quote}”</span></blockquote>

                <ol class="steps" aria-label="How far it got">
                    {#each p.steps as s (s.key)}
                        <li class:on={s.date} class:stop={s.kind === 'vetoed'}>
                            <span class="dot" aria-hidden="true"></span>
                            <span class="step-label">{s.label}</span>
                            <span class="step-date">
                                {#if s.date}<time datetime={s.date}>{formatShortDate(s.date)}</time>{:else}Not yet{/if}
                            </span>
                        </li>
                    {/each}
                </ol>

                <h3>What counts</h3>
                <p class="sub">Set before any bill was filed, from his own words unless noted.</p>
                <ul class="benchmarks">
                    {#each p.benchmarks as b}
                        <li>
                            <span class="pill r-{b.result}">{b.result_label}</span>
                            <div>
                                <p class="test">{b.test}</p>
                                <p class="basis">{b.basis}</p>
                                {#if b.note}<p class="note">{b.note}</p>{/if}
                                {#if b.source_url}<a class="b-source" href={b.source_url} rel="noopener noreferrer">Source</a>{/if}
                            </div>
                        </li>
                    {/each}
                </ul>

                <h3>Timeline</h3>
                {#each p.periods as period (period.key)}
                    <div class="period p-{period.key}" class:empty={!period.events.length}>
                        <p class="period-head">
                            <span class="period-label">{period.label}</span>
                            <span class="period-range">
                                {#if period.key === 'window'}
                                    {formatShortDate(period.from)} to {formatDate(period.to)}
                                {:else if period.key === 'before'}
                                    Before {formatDate(period.to)}
                                {:else}
                                    After {formatDate(period.from)}
                                {/if}
                            </span>
                        </p>
                        {#if periodNotes[period.key]}<p class="period-note">{periodNotes[period.key]}</p>{/if}

                        {#if period.events.length}
                            <ol class="events">
                                {#each period.events as e, j (`${e.date}-${j}`)}
                                    <li class="t-{kindTone(e.kind)}">
                                        <p class="event-meta">
                                            <time datetime={e.date}>{formatDate(e.date)}</time>
                                            <span class="kind">{e.kind_label}</span>
                                            {#if e.bill}<span class="bill">{e.bill}</span>{/if}
                                        </p>
                                        <p class="event-title">{e.title}</p>
                                        {#if e.result}<p class="event-result">{e.result}</p>{/if}
                                        {#if e.detail}<p class="event-detail">{e.detail}</p>{/if}
                                        <p class="event-sources">
                                            {#each e.sources as s, k}
                                                {#if k > 0}{'; '}{/if}<a href={s.url} rel="noopener noreferrer">{s.outlet}</a>
                                            {/each}
                                        </p>
                                    </li>
                                {/each}
                            </ol>
                        {:else}
                            <p class="period-empty">{windowEmptyNote(period)}</p>
                        {/if}
                    </div>
                {/each}
            </section>
        {/each}

        {#if tracker.caveat}
            <section class="caveat" aria-labelledby="caveat-heading">
                <h2 id="caveat-heading">The fine print</h2>
                <p>{tracker.caveat}</p>
            </section>
        {/if}

        {#if related.length}
            <section aria-labelledby="related-heading">
                <h2 id="related-heading">In the record</h2>
                <ul class="related">
                    {#each related as e (e.slug)}
                        <li>
                            <a href="/entries/{e.slug}">
                                <time datetime={e.date}>{formatDate(e.date)}</time>
                                <span>{e.title}</span>
                            </a>
                        </li>
                    {/each}
                </ul>
            </section>
        {/if}

        <section aria-labelledby="sources-heading">
            <h2 id="sources-heading">Sources</h2>
            <ul class="sources">
                {#each tracker.sources as source}
                    <li>
                        <span class="source-meta">
                            <span class="outlet">{source.outlet}</span>
                            <span>{sourceTypes[source.type] ?? source.type}</span>
                            {#if source.date}<time datetime={source.date}>{formatDate(source.date)}</time>{/if}
                        </span>
                        <a href={source.url} rel="noopener noreferrer">{source.title}</a>
                    </li>
                {/each}
            </ul>
        </section>

        <p class="report">
            <a href={reportErrorUrl(tracker.title)} rel="noopener noreferrer">Report an error on this page</a>
        </p>
    </article>
</SiteLayout>

<style>
    .wrap {
        --floor: var(--blue);
        --miss: #b3261e;
        --late: #8a5a00;
        max-width: 48rem;
        margin: 0 auto;
        padding: clamp(2rem, 6vw, 4rem) 1rem 0;
    }

    @media (prefers-color-scheme: dark) {
        :global(:root:not([data-theme='light'])) .wrap {
            --miss: #ff8a80;
            --late: #ffc266;
        }
    }

    :global(:root[data-theme='dark']) .wrap {
        --miss: #ff8a80;
        --late: #ffc266;
    }

    @media (min-width: 40rem) {
        .wrap {
            padding-left: 2rem;
            padding-right: 2rem;
        }
    }

    .visually-hidden {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip: rect(0 0 0 0);
        white-space: nowrap;
    }

    .back,
    .report a {
        font-family: var(--font-ui);
        font-size: 0.9375rem;
        font-weight: 600;
        color: var(--blue);
    }

    .when {
        margin: 2rem 0 0;
        font-family: var(--font-ui);
        font-size: 0.9375rem;
        font-weight: 600;
        color: var(--ink-muted);
    }

    h1 {
        margin: 0.5rem 0 0;
        font-family: var(--font-display);
        font-size: clamp(2.5rem, 7vw, 4rem);
        font-weight: 800;
        line-height: 1;
        text-wrap: balance;
    }

    .tagline {
        margin: 1rem 0 0;
        font-size: clamp(1.25rem, 3vw, 1.5rem);
        line-height: 1.4;
        color: var(--ink-secondary);
    }

    .under-review {
        margin: 1.5rem 0 0;
        padding: 0.875rem 1.125rem;
        border-radius: 0.25rem;
        background: var(--highlight);
        color: var(--on-highlight);
        font-family: var(--font-ui);
        line-height: 1.5;
    }

    .under-review a {
        color: inherit;
        font-weight: 600;
    }

    .summary {
        margin: 1.5rem 0 0;
        font-size: clamp(1.125rem, 2.5vw, 1.25rem);
    }

    section {
        margin-top: 2.5rem;
    }

    h2 {
        margin: 0 0 0.5rem;
        font-family: var(--font-display);
        font-size: 1.75rem;
        font-weight: 700;
        line-height: 1.15;
    }

    h3 {
        margin: 2rem 0 0.25rem;
        font-family: var(--font-display);
        font-size: 1.375rem;
        font-weight: 700;
    }

    /* The clock */

    .clock {
        padding: 1.5rem;
        background: var(--band);
        color: var(--on-band);
        font-family: var(--font-ui);
    }

    .clock-status {
        margin: 0;
        font-size: 1.25rem;
    }

    .clock-status strong {
        font-family: var(--font-display);
        font-size: 2.5rem;
        line-height: 1;
        color: var(--highlight);
    }

    .left {
        margin-left: 0.75rem;
        opacity: 0.85;
    }

    .track {
        position: relative;
        height: 0.875rem;
        margin-top: 1rem;
        border: 2px solid var(--on-band);
    }

    .fill {
        position: absolute;
        inset: 0 auto 0 0;
        background: var(--highlight);
    }

    .track-ends {
        display: flex;
        justify-content: space-between;
        margin: 0.375rem 0 0;
        font-size: 0.875rem;
        opacity: 0.85;
    }

    .score {
        margin: 1.5rem 0 0;
        font-size: 1.125rem;
    }

    .score-num {
        display: block;
        font-family: var(--font-display);
        font-size: 3rem;
        line-height: 1;
        color: var(--highlight);
    }

    .measure {
        margin: 1.25rem 0 0;
        padding-left: 1rem;
        border-left: 3px solid var(--highlight);
        font-family: var(--font-serif);
        font-style: italic;
    }

    /* Scoreboard */

    .board ol {
        margin: 2rem 0 0;
        padding: 0;
        list-style: none;
        border-top: 2px solid var(--ink);
    }

    .board li {
        border-bottom: 1px solid var(--rule);
    }

    .board a {
        display: grid;
        grid-template-columns: 2rem 1fr auto;
        grid-template-areas: 'num title steps' 'num verdict verdict';
        gap: 0.25rem 0.75rem;
        align-items: center;
        padding: 0.875rem 0;
        text-decoration: none;
    }

    .board-num {
        grid-area: num;
        font-family: var(--font-display);
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--ink-muted);
    }

    .board-title {
        grid-area: title;
        font-family: var(--font-display);
        font-size: 1.375rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .board a:hover .board-title {
        color: var(--blue);
        text-decoration: underline;
        text-underline-offset: 4px;
    }

    .board .verdict {
        grid-area: verdict;
        justify-self: start;
    }

    .steps-mini {
        grid-area: steps;
        display: flex;
        gap: 0.25rem;
    }

    .steps-mini span {
        width: 0.75rem;
        height: 0.75rem;
        border: 2px solid var(--ink-muted);
        border-radius: 50%;
    }

    .steps-mini span.on {
        border-color: var(--floor);
        background: var(--floor);
    }

    .verdict {
        display: inline-block;
        padding: 0.125rem 0.5rem;
        border: 2px solid currentColor;
        border-radius: 0.25rem;
        font-family: var(--font-ui);
        font-size: 0.8125rem;
        font-weight: 700;
        line-height: 1.4;
        color: var(--ink-muted);
    }

    .v-floor {
        color: var(--paper);
        background: var(--floor);
        border-color: var(--floor);
    }

    .v-late {
        color: var(--late);
    }

    .v-missed {
        color: var(--paper);
        background: var(--miss);
        border-color: var(--miss);
    }

    .v-open {
        color: var(--ink);
    }

    /* Each promise */

    .promise {
        margin-top: 4rem;
        padding-top: 1.25rem;
        border-top: 6px solid var(--ink);
        scroll-margin-top: 1rem;
    }

    .promise-head {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 0.25rem 0.75rem;
        align-items: baseline;
    }

    .promise-num {
        grid-row: span 2;
        font-family: var(--font-display);
        font-size: 3.5rem;
        font-weight: 800;
        line-height: 0.9;
        color: var(--ink-muted);
    }

    .promise-head h2 {
        margin: 0;
        font-size: clamp(1.75rem, 4.5vw, 2.25rem);
    }

    .promise-head .verdict {
        justify-self: start;
    }

    .quote {
        margin: 1.25rem 0 0;
        font-size: clamp(1.25rem, 3vw, 1.5rem);
        line-height: 1.45;
    }

    .steps {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        margin: 1.75rem 0 0;
        padding: 0;
        list-style: none;
        font-family: var(--font-ui);
    }

    .steps li {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.25rem;
        text-align: center;
    }

    /* Connector to the previous step. */
    .steps li + li::before {
        content: '';
        position: absolute;
        top: 0.5rem;
        right: 50%;
        width: 100%;
        height: 3px;
        background: var(--rule);
        z-index: 0;
    }

    .steps li.on + li.on::before {
        background: var(--floor);
    }

    .dot {
        position: relative;
        z-index: 1;
        width: 1.25rem;
        height: 1.25rem;
        border: 3px solid var(--rule);
        border-radius: 50%;
        background: var(--paper);
    }

    .on .dot {
        border-color: var(--floor);
        background: var(--floor);
    }

    .stop .dot {
        border-color: var(--miss);
        background: var(--miss);
    }

    .step-label {
        font-size: 0.8125rem;
        font-weight: 600;
        line-height: 1.25;
    }

    .step-date {
        font-size: 0.75rem;
        color: var(--ink-muted);
    }

    .sub {
        margin: 0 0 0.75rem;
        font-family: var(--font-ui);
        font-size: 0.875rem;
        color: var(--ink-muted);
    }

    .benchmarks {
        margin: 0;
        padding: 0;
        list-style: none;
        border-top: 2px solid var(--ink);
    }

    .benchmarks li {
        display: grid;
        grid-template-columns: 5.5rem 1fr;
        gap: 0.75rem;
        padding: 0.875rem 0;
        border-bottom: 1px solid var(--rule);
    }

    .benchmarks p {
        margin: 0;
    }

    .pill {
        align-self: start;
        padding: 0.125rem 0.5rem;
        border: 2px solid var(--ink-muted);
        border-radius: 999px;
        font-family: var(--font-ui);
        font-size: 0.8125rem;
        font-weight: 700;
        text-align: center;
        color: var(--ink-muted);
    }

    .r-met {
        border-color: var(--floor);
        background: var(--floor);
        color: var(--paper);
    }

    .r-not-met {
        border-color: var(--miss);
        background: var(--miss);
        color: var(--paper);
    }

    .test {
        font-weight: 600;
    }

    .basis,
    .note {
        font-size: 0.9375rem;
        color: var(--ink-secondary);
    }

    .b-source {
        font-family: var(--font-ui);
        font-size: 0.875rem;
        color: var(--blue);
    }

    /* Timeline areas: each period gets its own rail and header band. */

    .period {
        margin-top: 1rem;
        border-left: 6px solid var(--rule);
        background: var(--paper-raised);
    }

    .period-head {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 0.25rem 1rem;
        margin: 0;
        padding: 0.5rem 1rem;
        font-family: var(--font-ui);
        background: var(--rule);
        color: var(--ink);
    }

    .period-label {
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-size: 0.875rem;
    }

    .period-range {
        font-size: 0.875rem;
    }

    .period-note,
    .period-empty {
        margin: 0;
        padding: 0.75rem 1rem 0;
        font-family: var(--font-ui);
        font-size: 0.875rem;
        color: var(--ink-muted);
    }

    .period-empty {
        padding-bottom: 1rem;
        font-size: 1rem;
        font-weight: 600;
        color: var(--ink-secondary);
    }

    .p-window {
        border-left-color: var(--highlight);
    }

    .p-window .period-head {
        background: var(--highlight);
        color: var(--on-highlight);
    }

    .p-after {
        border-left-color: var(--miss);
    }

    .p-after .period-head {
        background: var(--miss);
        color: var(--paper);
    }

    .events {
        margin: 0;
        padding: 0.25rem 1rem 0.5rem;
        list-style: none;
    }

    .events li {
        padding: 0.75rem 0 0.75rem 0.875rem;
        border-left: 4px solid var(--rule);
        margin: 0.5rem 0;
    }

    .events li.t-step {
        border-left-color: var(--ink-muted);
    }

    .events li.t-floor,
    .events li.t-win {
        border-left-color: var(--floor);
    }

    .events li.t-stop {
        border-left-color: var(--miss);
    }

    .events p {
        margin: 0;
    }

    .event-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.25rem 0.75rem;
        font-family: var(--font-ui);
        font-size: 0.875rem;
        color: var(--ink-muted);
    }

    .kind {
        font-weight: 700;
        color: var(--ink);
    }

    .t-floor .kind,
    .t-win .kind {
        color: var(--floor);
    }

    .t-stop .kind {
        color: var(--miss);
    }

    .bill {
        font-weight: 600;
    }

    .event-title {
        font-family: var(--font-display);
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.25;
    }

    .event-result {
        font-family: var(--font-ui);
        font-weight: 700;
    }

    .event-detail {
        color: var(--ink-secondary);
    }

    .event-sources {
        font-family: var(--font-ui);
        font-size: 0.875rem;
    }

    .event-sources a {
        color: var(--blue);
    }

    /* Closing sections */

    .caveat {
        padding: 1.5rem;
        background: var(--band);
        color: var(--on-band);
    }

    .caveat h2 {
        color: var(--highlight);
    }

    .caveat p {
        margin: 0;
    }

    .related,
    .sources {
        margin: 0;
        padding: 0;
        list-style: none;
        border-top: 2px solid var(--ink);
    }

    .sources li {
        display: flex;
        flex-direction: column;
        gap: 0.125rem;
        padding: 0.875rem 0;
        border-bottom: 1px solid var(--rule);
    }

    .source-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.25rem 1rem;
        font-family: var(--font-ui);
        font-size: 0.875rem;
        color: var(--ink-muted);
    }

    .sources a {
        color: var(--blue);
        text-underline-offset: 3px;
    }

    .outlet {
        font-weight: 600;
        color: var(--ink);
    }

    .related li {
        border-bottom: 1px solid var(--rule);
    }

    .related a {
        display: flex;
        flex-direction: column;
        gap: 0.125rem;
        padding: 0.875rem 0;
        text-decoration: none;
    }

    .related time {
        font-family: var(--font-ui);
        font-size: 0.875rem;
        color: var(--ink-muted);
    }

    .related span {
        font-family: var(--font-display);
        font-size: 1.375rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .related a:hover span {
        color: var(--blue);
        text-decoration: underline;
        text-underline-offset: 4px;
    }

    .report {
        margin-top: 3rem;
    }

    @media (max-width: 30rem) {
        .steps {
            grid-template-columns: 1fr;
            gap: 0.5rem;
        }

        .steps li {
            flex-direction: row;
            text-align: left;
        }

        .steps li + li::before {
            display: none;
        }

        .step-date {
            margin-left: auto;
        }
    }
</style>
