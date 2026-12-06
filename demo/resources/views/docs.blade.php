@php
    // The sidebar, in reading order: group => [anchor => title].
    $toc = [
        'Getting started' => [
            'introduction' => 'What is Optiwire?',
            'installation' => 'Installation',
            'quick-start' => 'Quick start',
        ],
        'Actions' => [
            'js-patches' => 'Patching properties',
            'states' => 'Pending & failed states',
            'validation' => 'Validation errors',
            'rejections' => 'Rejecting an action',
        ],
        'Lists' => [
            'lists' => 'Describing a list',
            'creating' => 'Creating items',
            'updating' => 'Updating items',
            'deleting' => 'Deleting items',
            'ordering' => 'Sort order',
            'grouping' => 'Columns & groups',
        ],
        'Workflows' => [
            'undo' => 'Undo',
            'retry' => 'Retry & discard',
            'squash' => 'Typing & debouncing',
            'cross-component' => 'Other components',
            'uploads' => 'Image previews',
        ],
        'How it works' => [
            'derived-state' => 'Derived state',
            'server-rows' => 'Server-rendered rows',
            'idempotency' => 'Idempotent retries',
            'failure-modes' => 'Failure modes',
            'events' => 'Events & JS API',
        ],
        'Reference' => [
            'ref-attributes' => 'Attributes',
            'ref-directives' => 'Directives',
            'ref-magics' => '$optimistic',
            'ref-server' => 'Server helpers',
            'ref-config' => 'Configuration',
        ],
    ];
@endphp

<x-layout title="Optiwire docs: optimistic UI for Laravel Livewire" class="docs-page">
    <header class="topbar">
        <a href="{{ route('demo') }}" class="logo">Opti<span>wire</span></a>
        <nav class="topbar-links" aria-label="Site">
            <a href="{{ route('demo') }}">Playground</a>
            <a href="{{ route('docs') }}" class="is-on">Docs</a>
            <a href="https://github.com/mateffy/optiwire" class="is-dark">GitHub ↗</a>
        </nav>
    </header>

    <div class="docs" x-data="{
        current: 'introduction',
        open: false,
        init() {
            // Highlight the section the reader is in.
            let observer = new IntersectionObserver(entries => {
                entries.filter(entry => entry.isIntersecting).forEach(entry => this.current = entry.target.id)
            }, { rootMargin: '-20% 0px -70% 0px' })
            document.querySelectorAll('.prose > section[id]').forEach(section => observer.observe(section))
        },
    }">
        <aside class="toc" :class="open && 'is-open'" data-test="toc">
            <button type="button" class="btn toc-toggle" @click="open = ! open" :aria-expanded="open">
                <span>Contents</span> <span x-text="open ? '▲' : '▼'">▼</span>
            </button>
            <nav class="toc-nav" @click="$event.target.closest('a') && (open = false)">
                @foreach ($toc as $group => $links)
                    <div class="toc-group">
                        <h4>{{ $group }}</h4>
                        @foreach ($links as $anchor => $title)
                            <a href="#{{ $anchor }}" :class="current === '{{ $anchor }}' && 'is-on'">{{ $title }}</a>
                        @endforeach
                    </div>
                @endforeach

                <x-static-notice />
            </nav>
        </aside>

        <article class="prose">
            {{-- ================================================================ GETTING STARTED --}}
            <section id="introduction">
                <p class="eyebrow">Getting started</p>
                <h1>Optimistic UI for Livewire</h1>
                <p class="lead">Optiwire makes Livewire actions update the page the moment the user clicks, before the server has answered. When the server confirms, its data takes over. When the request fails, times out or gets rejected, the change is rolled back by itself.</p>

                <p>Every Livewire action is a network round trip. On a fast connection you barely notice, but on a phone, or with a slow backend, every checkbox, like button and "add to cart" waits for the server. <code>wire:loading</code> can only tell people that they're waiting. Optimistic updates remove the wait for actions that almost always succeed.</p>

                <p>Click both buttons below. Each request takes as long as the 🐢 latency says, so turn it up to see the difference.</p>

                <livewire:docs.compare />

                <p>The hard part of optimistic UI isn't showing the change, it's what happens when things go wrong: a request fails, responses arrive out of order, the user clicks five times before the first answer arrives, or the response gets lost after the server already ran the action. Optiwire handles all of these, and the server always stays the source of truth.</p>

                <div class="features">
                    <div><b>⚡ Instant actions</b><span>Properties, lists, sorting, moves between columns and lists.</span></div>
                    <div><b>↩️ Automatic rollback</b><span>On network errors, 5xx, timeouts, validation errors and rejections.</span></div>
                    <div><b>🧷 Undo, retry, squash</b><span>Delayed requests, retry without duplicates, one request per burst of typing.</span></div>
                    <div><b>🧩 Stays in PHP</b><span>One attribute per action. Your validation and authorization still decide.</span></div>
                </div>
            </section>

            <section id="installation">
                <p class="eyebrow">Getting started</p>
                <h2>Installation</h2>
                <p>Optiwire needs PHP 8.3+, Laravel 12 or 13 and Livewire 4.4+. Install it with Composer:</p>
                <x-install-command class="install-wide" />
                <p>That's all. The service provider is auto-discovered, and the client script is injected automatically on every page that renders a component using Optiwire. It hooks into Livewire 4 as a plugin: its action and message interceptors, the component memo and the morph lifecycle.</p>
                <div class="callout">
                    <b>Bundling the script yourself?</b> Set <code>inject_assets</code> to <code>false</code> in the config and load <code>/optiwire/optiwire.js</code> in your layout yourself. See <a href="#ref-config">Configuration</a>.
                </div>
            </section>

            <section id="quick-start">
                <p class="eyebrow">Getting started</p>
                <h2>Quick start</h2>
                <p>Take any Livewire action and describe, in one line of JavaScript, what it will do to the component's properties. That line runs on click, against <code>$wire</code>, the same object you use in Alpine.</p>
                <ol class="steps">
                    <li><b>Mark the action.</b> <code>#[Optimistic('$wire.stars++')]</code> on the method.</li>
                    <li><b>Call it as usual.</b> <code>wire:click="star"</code> or <code>$wire.star()</code>, nothing changes in how you call it.</li>
                    <li><b>Style the waiting state</b> (optional). <code>wire:optimistic.class</code> adds classes while the server hasn't confirmed yet, <code>wire:optimistic.class.failed</code> after a rollback.</li>
                </ol>
                <livewire:docs.counter />
                <p>Click a few times quickly. Each click is an <em>entry</em>, listed below the result. The number goes up at once, the entries confirm one by one, and the server's number takes over at the end. Now press <b>💥 fail next</b> and click again: that click is rolled back, the others aren't.</p>
                <div class="callout is-tip">
                    <b>Blade or Alpine, your choice.</b> Every example shows both: a server-rendered Blade version and an Alpine version reading from <code>$wire</code>. They are the same component, and both stay in sync.
                </div>
            </section>

            {{-- ================================================================ ACTIONS --}}
            <section id="js-patches">
                <p class="eyebrow">Actions</p>
                <h2>Patching properties</h2>
                <p><code>#[Optimistic('…')]</code> takes JavaScript that changes the component's properties through <code>$wire</code>. Use it for anything that isn't a list: counters, toggles, ratings, settings. The action's parameters are in scope by name, along with:</p>
                <ul>
                    <li><code>$now</code>: the time of the click, as an ISO string.</li>
                    <li><code>$id</code>: the entry's id, unique per call.</li>
                    <li><code>$params</code>: all parameters, in order.</li>
                </ul>
                <livewire:docs.rating />
                <p>The patch is never sent to the server as a property update: your method runs exactly as it would without Optiwire, and the properties it sets are what the user ends up with. When the server's value agrees with the patch, nothing re-renders.</p>
            </section>

            <section id="states">
                <p class="eyebrow">Actions</p>
                <h2>Pending & failed states</h2>
                <p>While an action is unconfirmed, the elements involved are <em>pending</em>. After a rollback they are <em>failed</em> until the error is dismissed or the action succeeds. Optiwire gives you directives for both, so you don't hand-roll loading indicators:</p>
                <ul>
                    <li><code>wire:optimistic.class="…"</code> adds classes while pending, <code>.class.failed</code> after a failure.</li>
                    <li><code>wire:optimistic.show.pending</code> and <code>.show.failed</code> show an element only in that state.</li>
                    <li><code>$optimistic.error()</code> is the error message, <code>wire:optimistic.dismiss</code> clears it.</li>
                    <li>Every trigger also gets <code>data-optimistic="pending"</code> or <code>"failed"</code>, handy for global CSS.</li>
                </ul>
                <livewire:docs.bookmark />
                <p><b>Scoping.</b> Outside list rows, these directives look at the actions triggered closest to them. Two products with their own "+" buttons each show only their own error. Inside a row, they look at that row's actions.</p>
                <div class="callout">
                    <b>Plain <code>#[Optimistic]</code></b>, without any JavaScript, only gives you these states. Combine it with <code>wire:optimistic.remove</code> on a button to hide the row it's in until the server agrees, for actions that don't map to a list operation.
                </div>
            </section>

            <section id="validation">
                <p class="eyebrow">Actions</p>
                <h2>Validation errors</h2>
                <p>The server has the last word, and you validate the way you always do: <code>$this->validate()</code>, <code>validator(...)->validate()</code> or a form request rule. When validation fails inside an optimistic action, the change is rolled back and Livewire handles the exception as usual, so its error bag is filled and <code>@@error('name')</code> works.</p>
                <p>Optiwire also hands the messages to the browser, tied to the action that failed:</p>
                <ul>
                    <li><code>$optimistic.error()</code> is the first message.</li>
                    <li><code>$optimistic.errors()</code> is every message, by field: <code>{ name: ['…'], bio: ['…'] }</code>.</li>
                    <li><code>$optimistic.errors('name')</code> is the first message for one field. Dot notation and wildcards work like Laravel's: <code>errors('items.2.title')</code>, <code>errors('items.*.title')</code>, and <code>errors('items')</code> finds anything below <code>items</code>.</li>
                </ul>
                <livewire:docs.profile />
                <p>Try <code>admin</code>, a name with spaces, or a bio that's too long. The new profile shows up instantly, then rolls back, with each message next to its field.</p>
                <p>Because these errors belong to the action, they're scoped like everything else: in a list, <code>$optimistic.errors('text')</code> inside a row is that row's error, even though the error bag only has one <code>text</code> key.</p>
            </section>

            <section id="rejections">
                <p class="eyebrow">Actions</p>
                <h2>Rejecting an action</h2>
                <p>Not every "no" is about the input. The last seat was just booked, the user lost access, the record changed in the meantime. For those, call <code>Optimistic::reject('message')</code>: the action is rolled back and the message shows up in <code>$optimistic.error()</code>, without touching the error bag.</p>
                <livewire:docs.seats />
                <p>Book four seats. The fourth one shows up for a moment, then rolls back with the server's message.</p>
                <div class="callout">
                    <b>Want it in the error bag after all?</b> Pass a field: <code>Optimistic::reject('Taken.', field: 'name')</code> is the same as throwing <code>ValidationException::withMessages(['name' => 'Taken.'])</code>. It rolls back, fills <code>@@error('name')</code> and <code>$optimistic.errors('name')</code>.
                </div>
            </section>

            {{-- ================================================================ LISTS --}}
            <section id="lists">
                <p class="eyebrow">Lists</p>
                <h2>Describing a list</h2>
                <p>Lists get first-class support: create, update and delete items by key instead of writing JavaScript. Three things connect a list on the server to the one on the screen:</p>
                <ol class="steps">
                    <li><b>The property.</b> A public property or a <code>#[Computed]</code> method. Add <code>#[Optimistic\Expose]</code> to a computed one if Alpine renders it from <code>$wire</code>.</li>
                    <li><b>The order</b> (optional). <code>#[Optimistic\Ordered([...])]</code> repeats your <code>ORDER BY</code>, so new and edited items land where the server would put them.</li>
                    <li><b>The rows.</b> In Blade, <code>wire:optimistic.list="name"</code> on the container and <code>@@optirow($item)</code> on each row. In Alpine, <code>wire:optimistic.key</code> on the rows of your <code>x-for</code>.</li>
                </ol>
                <p><code>@@optirow($item)</code> prints the row's <code>wire:key</code> plus the fields the client needs to sort it. Pass extra fields to use them in expressions: <code>@@optirow($task, ['text'])</code>. Inside a row, <code>$item</code> is that row's data with all pending changes applied.</p>
                <p>With Alpine, the list data itself is patched, so <code>x-for</code> re-renders on its own. With Blade, Optiwire inserts, hides and moves the server-rendered rows, and Livewire's morph adopts them when the server answers. <a href="#server-rows">How that works</a>.</p>
            </section>

            <section id="creating">
                <p class="eyebrow">Lists</p>
                <h2>Creating items</h2>
                <p><code>#[Optimistic\Create('ideas')]</code> adds an item built from the action's parameters. The key parameter (<code>$id</code>) is filled with a UUIDv7 generated in the browser when the caller leaves it out, so <code>$wire.add(text)</code> calls <code>add($id, $text)</code>. Store that id: follow-up actions on the new item, sent before the create was confirmed, use it.</p>
                <ul>
                    <li><code>set: [...]</code> adds literal values: <code>set: ['done' => false]</code>.</li>
                    <li><code>with: [...]</code> adds JavaScript expressions, evaluated on click: <code>with: ['created_at' => '$now']</code>.</li>
                    <li>In Blade, new rows are copied from <code>&lt;template wire:optimistic.create&gt;</code>. <code>wire:optimistic.text="field"</code> fills in a field.</li>
                </ul>
                <livewire:docs.ideas />
                <p>If your database assigns the keys (auto increment), return the new key from the method. Optiwire maps the client id to it.</p>
            </section>

            <section id="updating">
                <p class="eyebrow">Lists</p>
                <h2>Updating items</h2>
                <p><code>#[Optimistic\Update('chores')]</code> merges the parameters, except the key, into the item with that key. Use <code>$ids</code> as the parameter to update several items, or <code>all: true</code> for every item. The same <code>set:</code> and <code>with:</code> options apply.</p>
                <livewire:docs.checklist />
                <p>In Blade, <code>wire:optimistic.bind.checked="$item.done"</code> keeps the checkbox in line with the pending value. It works for any attribute or property (<code>value</code>, <code>class</code>, <code>style</code>) and only writes when the value changes, so it never fights with what the user is typing.</p>
            </section>

            <section id="deleting">
                <p class="eyebrow">Lists</p>
                <h2>Deleting items</h2>
                <p><code>#[Optimistic\Delete('tips')]</code> hides the item with that key (or all items in <code>$ids</code>) straight away. If the request fails, the item comes back where it was.</p>
                <livewire:docs.tips />
            </section>

            <section id="ordering">
                <p class="eyebrow">Lists</p>
                <h2>Sort order</h2>
                <p><code>#[Optimistic\Ordered(['pinned' => 'desc', 'created_at' => 'asc'])]</code> is the same spec as your query's <code>ORDER BY</code>. When an update changes a sort column, the row moves where the server will put it, so nothing jumps when the response arrives.</p>
                <livewire:docs.pins />
                <div class="callout is-warning">
                    <b>End the spec with a unique column.</b> Two rows created in the same second tie on <code>created_at</code>, and the database and the browser may break that tie differently. A UUIDv7 <code>id</code> sorts by creation time, so it's a good last column.
                </div>
                <p>More options: <code>js:</code> is an expression over <code>item</code> for derived sort keys (it may return an array for tie-breakers), <code>stable: true</code> keeps edited rows in place until the server confirms, and <code>insert: 'start'</code> puts unsorted new rows at the top.</p>
            </section>

            <section id="grouping">
                <p class="eyebrow">Lists</p>
                <h2>Columns & groups</h2>
                <p>Add <code>groupBy: 'stage'</code> to <code>Ordered</code> to split one list over several containers, like the columns of a kanban board. Each container says which group it shows with <code>wire:optimistic.group</code>. Moving a ticket is an ordinary <code>Update</code> that changes its <code>stage</code>.</p>
                <livewire:docs.board />
                <p>In Blade, the ticket is hidden in its old column and a copy appears in the new one. The copy has the same <code>wire:key</code>, so when the server confirms, Livewire's morph adopts it. The buttons read <code>$item.stage</code>, so moving a ticket twice before the first answer works too. The <a href="{{ route('demo') }}#example-7">playground</a> has a drag & drop version.</p>
            </section>

            {{-- ================================================================ WORKFLOWS --}}
            <section id="undo">
                <p class="eyebrow">Workflows</p>
                <h2>Undo</h2>
                <p>Add <code>undo: 5</code> to any attribute to hold the request back for five seconds. The change is visible immediately, and <code>wire:optimistic.undo</code> cancels it before the server ever sees it. <code>wire:optimistic.show.undoable</code> shows the undo notice while there's something to undo.</p>
                <livewire:docs.trash />
                <p>Leaving the page or navigating away sends held-back requests right away, so nothing is lost.</p>
            </section>

            <section id="retry">
                <p class="eyebrow">Workflows</p>
                <h2>Retry & discard</h2>
                <p>Normally a failed item just disappears again. With <code>retry: true</code> it stays on screen, marked as failed, until the user retries or discards it. That's what you want for things the user typed, like a chat message or a comment.</p>
                <livewire:docs.comments />
                <p>Press 💥 fail next, post a comment, then retry it. A retry resends the same action id, so even if the first attempt reached the server, the comment is stored once. See <a href="#idempotency">idempotent retries</a>.</p>
            </section>

            <section id="squash">
                <p class="eyebrow">Workflows</p>
                <h2>Typing & debouncing</h2>
                <p>With <code>squash: true</code>, only the newest unsent action per item is sent. Older unsent ones are dropped, so a burst of typing turns into one request. And because pending changes are replayed on top of every response, a slow answer for "Inv" can never overwrite "Invoices" that the user has typed since.</p>
                <livewire:docs.rename />
                <p>Clear a name to see a validation error roll back just that one folder.</p>
            </section>

            <section id="cross-component">
                <p class="eyebrow">Workflows</p>
                <h2>Other components</h2>
                <p>Sometimes an action changes what another component shows: marking everything as read should also clear the badge in the navigation. Add <code>dispatch: 'inbox-read'</code> to the action, and <code>#[Optimistic\On('inbox-read', '…')]</code> to the other component, with the JavaScript to run there.</p>
                <livewire:docs.inbox />
                <p>The badge is patched together with the list. It keeps the patch until its own refresh, triggered by the real Livewire event, has arrived, so it never flickers back. If <code>markAllRead()</code> fails, the badge rolls back too. In the listener, <code>$event</code> holds the original action's parameters.</p>
            </section>

            <section id="uploads">
                <p class="eyebrow">Workflows</p>
                <h2>Image previews</h2>
                <p><code>wire:optimistic.preview="photo"</code> on an <code>&lt;img&gt;</code> shows the file picked for <code>wire:model="photo"</code> right away, before the upload has even started. Livewire's <code>temporaryUrl()</code> only works once the upload is done. If the upload fails or validation rejects the file, the old image comes back with the error.</p>
                <livewire:docs.avatar />
                <p>Try an image over 1 MB, or a text file.</p>
            </section>

            {{-- ================================================================ HOW IT WORKS --}}
            <section id="derived-state">
                <p class="eyebrow">How it works</p>
                <h2>Derived state</h2>
                <p>Optiwire never edits the "real" state and then tries to undo the edit. What you see is <em>derived</em>: the last state the server sent, with every pending action replayed on top, in the order they were made.</p>
                <ol class="steps">
                    <li><b>Click.</b> The action becomes an <em>entry</em>: an id, the parameters and the patch. The patch is applied right away.</li>
                    <li><b>Send.</b> The request goes out through Livewire as usual. Its metadata carries the entry id.</li>
                    <li><b>Answer.</b> Each response becomes the new base. Confirmed entries drop out, the rest are replayed on top.</li>
                    <li><b>Fail.</b> A failed entry simply stops being replayed. That's the whole rollback.</li>
                </ol>
                <livewire:docs.replay />
                <p>Set the latency to 2000 ms and click quickly. The server value only moves when a response arrives, and the screen is always the server value plus the entries still in flight. This is why responses that arrive out of order can't overwrite a newer change: the newer entry is replayed on top of them.</p>
                <p>Property patches are written to Livewire's own state, both the canonical copy and the reactive one, and are never sent as property updates. List operations work the same way, as data, on the list Livewire already has.</p>
            </section>

            <section id="server-rows">
                <p class="eyebrow">How it works</p>
                <h2>Server-rendered rows</h2>
                <p>Alpine lists re-render from patched data, so they need nothing special. Blade lists are HTML that came from the server, so Optiwire keeps them in line with a reconciler that runs after every change and after every Livewire morph:</p>
                <ul>
                    <li><b>Created rows</b> are inserted from the <code>&lt;template wire:optimistic.create&gt;</code>, or copied from the source row with <code>from:</code>.</li>
                    <li><b>Deleted rows</b> are hidden, not removed, so a rollback just shows them again.</li>
                    <li><b>Changed rows</b> are moved to wherever the sort order and group put them, and fields bound with <code>wire:optimistic.text</code> or <code>.bind</code> are updated.</li>
                </ul>
                <p>Optimistic rows get the <code>wire:key</code> the server will use, so when the response arrives, Livewire's morph adopts the very same element instead of replacing it. Nothing flickers, and focus and scroll position survive.</p>
            </section>

            <section id="idempotency">
                <p class="eyebrow">How it works</p>
                <h2>Idempotent retries</h2>
                <p>A request can fail after the server already did the work: the response gets lost on a flaky connection. Retrying it naively would run the action twice. Every optimistic action has an id, and the server remembers the ids it finished (in your cache, for ten minutes by default). A retry with a known id gets the remembered result, and your method doesn't run again.</p>
                <livewire:docs.idempotent />
                <p>Press ✂️ lose next response, click +1, then retry. The server ran the method once, and the counter went up once. Client keys that aren't UUIDs are refused before your method runs.</p>
                <div class="callout is-warning">
                    <b>Only the return value is remembered.</b> A retry doesn't run your method, so properties it would have set stay as the browser last saw them. Keep state that actions change in the database and read it in a <code>#[Computed]</code> property, or reload it in <code>hydrate()</code> like the example above.
                </div>
            </section>

            <section id="failure-modes">
                <p class="eyebrow">How it works</p>
                <h2>Failure modes</h2>
                <p>Everything the <a href="{{ route('demo') }}">playground</a>'s network panel can simulate, and what happens:</p>
                <div class="table">
                    <table>
                        <thead><tr><th>What happens</th><th>Result</th></tr></thead>
                        <tbody>
                            <tr><td>Network error, 5xx, request dropped</td><td>Rolled back, error shown inline. Livewire's error modal isn't shown for requests that only carry optimistic actions.</td></tr>
                            <tr><td><code>ValidationException</code></td><td>Rolled back. Livewire's error bag is filled; every message is in <code>$optimistic.errors()</code>.</td></tr>
                            <tr><td><code>Optimistic::reject()</code></td><td>Rolled back, with the message in <code>$optimistic.error()</code>.</td></tr>
                            <tr><td>No answer within <code>timeout</code></td><td>Rolled back. If a successful answer still arrives later, it wins: the server is always right.</td></tr>
                            <tr><td>Responses arrive out of order</td><td>Newer pending changes are replayed on top of each one, so nothing jumps back.</td></tr>
                            <tr><td>Response lost, then retried</td><td>Same action id. The server answers with the remembered result.</td></tr>
                            <tr><td>Action on an item that's still being created</td><td>Waits for the create, and is cancelled if the create fails.</td></tr>
                            <tr><td>419, session expired</td><td>Left to Livewire, so its usual "page expired" flow still works.</td></tr>
                            <tr><td>Leaving the page</td><td>Undo windows are sent at once. The browser warns while actions are in flight.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="events">
                <p class="eyebrow">How it works</p>
                <h2>Events & JS API</h2>
                <p>Every entry change dispatches an <code>optimistic:event</code> on <code>window</code>, with <code>detail.type</code> (<code>added</code>, <code>sent</code>, <code>confirmed</code>, <code>failed</code>, <code>retried</code>, <code>rolled-back</code>, <code>dismissed</code>) and <code>detail.entry</code>. Use it for logging, analytics or your own indicators. <code>optimistic:change</code> carries the full list of live entries.</p>
                <livewire:docs.events />
                <p><code>window.Optimistic</code> is set once the client has booted:</p>
                <x-snippet lang="javascript">
                    @verbatim
                    Optimistic.config.timeout = 10000   // also warnOnUnload, linkTimeout, failedTtl, handleErrors
                    Optimistic.store.entries            // every live entry
                    Optimistic.flushUndoWindows()       // send everything that is held back, now
                    @endverbatim
                </x-snippet>
            </section>

            {{-- ================================================================ REFERENCE --}}
            <section id="ref-attributes">
                <p class="eyebrow">Reference</p>
                <h2>Attributes</h2>
                <p>On action methods (several can be combined on one method):</p>
                <div class="table">
                    <table>
                        <thead><tr><th>Attribute</th><th>On click</th></tr></thead>
                        <tbody>
                            <tr><td><code>#[Optimistic]</code></td><td>Pending and failed state only. <a href="#states">↗</a></td></tr>
                            <tr><td><code>#[Optimistic('js')]</code></td><td>Runs the JS against <code>$wire</code>, with parameters by name, <code>$id</code>, <code>$now</code> and <code>$params</code>. <a href="#js-patches">↗</a></td></tr>
                            <tr><td><code>#[Optimistic\Create('list')]</code></td><td>Adds an item. Takes <code>set:</code>, <code>with:</code> and <code>from: 'param'</code>, which copies an existing item (and keeps its key when the param is the key). <a href="#creating">↗</a></td></tr>
                            <tr><td><code>#[Optimistic\Update('list')]</code></td><td>Merges the parameters into item <code>$id</code>, all items in <code>$ids</code>, or every item with <code>all: true</code>. Takes <code>set:</code> and <code>with:</code>. <a href="#updating">↗</a></td></tr>
                            <tr><td><code>#[Optimistic\Delete('list')]</code></td><td>Removes item <code>$id</code>, or all items in <code>$ids</code>. <a href="#deleting">↗</a></td></tr>
                        </tbody>
                    </table>
                </div>
                <p>Options, on all of them:</p>
                <div class="table">
                    <table>
                        <thead><tr><th>Option</th><th>Effect</th></tr></thead>
                        <tbody>
                            <tr><td><code>undo: 5</code></td><td>Hold the request back for 5 seconds. <a href="#undo">↗</a></td></tr>
                            <tr><td><code>retry: true</code></td><td>Failed items stay visible until retried or discarded. <a href="#retry">↗</a></td></tr>
                            <tr><td><code>squash: true</code></td><td>Only the newest unsent action per item is sent. <a href="#squash">↗</a></td></tr>
                            <tr><td><code>dispatch: 'event'</code></td><td>Also patch components listening with <code>#[Optimistic\On('event', 'js')]</code>. <a href="#cross-component">↗</a></td></tr>
                            <tr><td><code>timeout: 10000</code></td><td>Roll back after this many ms without an answer. Default 30 s.</td></tr>
                            <tr><td><code>key: 'name'</code></td><td>The key parameter, if it isn't <code>$id</code> / <code>$ids</code>. Or mark it with <code>#[Optimistic\Key]</code>.</td></tr>
                        </tbody>
                    </table>
                </div>
                <p>On list properties and components:</p>
                <div class="table">
                    <table>
                        <thead><tr><th>Attribute</th><th>Meaning</th></tr></thead>
                        <tbody>
                            <tr><td><code>#[Optimistic\Ordered([...])]</code></td><td>Sort order, as <code>column => direction</code>. Options: <code>groupBy:</code>, <code>js:</code>, <code>fields:</code>, <code>key:</code>, <code>stable:</code>, <code>insert:</code>, <code>list:</code>. <a href="#ordering">↗</a></td></tr>
                            <tr><td><code>#[Optimistic\Expose]</code></td><td>Sends a computed property to the client, for <code>x-for</code>.</td></tr>
                            <tr><td><code>#[Optimistic\Defaults('list')]</code></td><td>On a method returning server-known defaults for new items (author, avatar…).</td></tr>
                            <tr><td><code>#[Optimistic\On('event', 'js')]</code></td><td>On a component class: JS to run when another component's action dispatches <code>event</code>.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="ref-directives">
                <p class="eyebrow">Reference</p>
                <h2>Directives</h2>
                <div class="table">
                    <table>
                        <thead><tr><th>Directive</th><th>Meaning</th></tr></thead>
                        <tbody>
                            <tr><td><code>wire:optimistic.class="…"</code></td><td>Classes while pending. Also <code>.failed</code>, <code>.created</code>, <code>.removing</code>, <code>.updating</code>, <code>.undoable</code>.</td></tr>
                            <tr><td><code>wire:optimistic.show.pending</code></td><td>Show only in that state. Also <code>.failed</code> and <code>.undoable</code>. <code>wire:optimistic.show="expr"</code> shows while an expression is true.</td></tr>
                            <tr><td><code>wire:optimistic.text="field"</code></td><td>The row's pending value of a field (dot paths work), else the server's content.</td></tr>
                            <tr><td><code>wire:optimistic.bind.attr="expr"</code></td><td>Binds an attribute or property to an expression over <code>$item</code>.</td></tr>
                            <tr><td><code>wire:optimistic.remove</code></td><td>On a trigger: hide its row until the server agrees.</td></tr>
                            <tr><td><code>wire:optimistic.retry</code>, <code>.undo</code>, <code>.dismiss</code></td><td>Buttons for the failed or undoable entries of their row, or of the component.</td></tr>
                            <tr><td><code>wire:optimistic.preview="property"</code></td><td>On an <code>&lt;img&gt;</code>: preview the file picked for <code>wire:model</code>.</td></tr>
                            <tr><td><code>wire:optimistic.list="name"</code></td><td>A Blade list container. <code>.stable</code> keeps edited rows in place.</td></tr>
                            <tr><td><code>wire:optimistic.group="value"</code></td><td>Which group a container shows.</td></tr>
                            <tr><td><code>wire:optimistic.key="expr"</code></td><td>The key of an Alpine row.</td></tr>
                            <tr><td><code>&lt;template wire:optimistic.create&gt;</code></td><td>The markup for new Blade rows.</td></tr>
                            <tr><td><code>@@optirow($item, ['fields'])</code></td><td>A Blade row's <code>wire:key</code> and data.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="ref-magics">
                <p class="eyebrow">Reference</p>
                <h2><code>$optimistic</code></h2>
                <p>Available in any Alpine expression inside a component. Most methods take an optional key to look at one item.</p>
                <div class="table">
                    <table>
                        <thead><tr><th>Member</th><th>Returns / does</th></tr></thead>
                        <tbody>
                            <tr><td><code>pending(key?)</code>, <code>failed(key?)</code></td><td>Whether something is pending or failed.</td></tr>
                            <tr><td><code>error(key?)</code></td><td>The error message of the latest failure.</td></tr>
                            <tr><td><code>errors(field?)</code></td><td>Every validation message of the latest failure, by field. With a field (dot notation and <code>*</code> work): its first message. <a href="#validation">↗</a></td></tr>
                            <tr><td><code>state(key?)</code></td><td><code>'pending'</code>, <code>'failed'</code> or <code>null</code>.</td></tr>
                            <tr><td><code>retry(key?)</code>, <code>undo(key?)</code>, <code>dismiss(key?)</code></td><td>Act on the failed or undoable entries.</td></tr>
                            <tr><td><code>clear()</code></td><td>Undo everything held back and dismiss everything failed in the component.</td></tr>
                            <tr><td><code>undoable(key?)</code></td><td>The entries that can still be undone.</td></tr>
                            <tr><td><code>item(key)</code></td><td>An item with its pending changes.</td></tr>
                            <tr><td><code>server(path)</code></td><td>The last value the server sent, without patches.</td></tr>
                            <tr><td><code>entries</code></td><td>The component's live entries.</td></tr>
                        </tbody>
                    </table>
                </div>
                <p>Inside rows, <code>$item</code> is the row's data with its pending changes applied.</p>
            </section>

            <section id="ref-server">
                <p class="eyebrow">Reference</p>
                <h2>Server helpers</h2>
                <x-snippet lang="php">
                    @verbatim
                    use Mateffy\Optiwire\Optimistic;

                    Optimistic::reject('Only 3 left.');                 // roll back, with this message in $optimistic.error()
                    Optimistic::reject('Taken.', field: 'name');        // the same, as a validation error for "name"
                    Optimistic::id();                                   // the client-generated key of the item being created
                    Optimistic::active();                               // whether the current call is optimistic
                    @endverbatim
                </x-snippet>
            </section>

            <section id="ref-config">
                <p class="eyebrow">Reference</p>
                <h2>Configuration</h2>
                <p>Publish the config file if you need to change the defaults:</p>
                <x-snippet lang="bash">
                    @verbatim
                    php artisan vendor:publish --tag=optiwire-config
                    @endverbatim
                </x-snippet>
                <x-snippet lang="php" file="config/optiwire.php">
                    @verbatim
                    return [
                        'inject_assets' => true,                  // add the script to pages that need it
                        'route' => 'optiwire/optiwire.js',

                        // Finished action ids, so retries never run an action twice.
                        'idempotency' => ['enabled' => true, 'ttl' => 600, 'store' => null],

                        'client' => [
                            'timeout' => 30000,                   // roll back after this many ms
                            'warnOnUnload' => true,               // warn when leaving with actions in flight
                            'linkTimeout' => 5000,                // how long other components keep a dispatched patch
                            'failedTtl' => 0,                     // auto-dismiss failures after this many ms (0 = keep)
                        ],
                    ];
                    @endverbatim
                </x-snippet>
                <div class="docs-end">
                    <p><b>That's everything.</b> Now go break things in the playground.</p>
                    <a class="nav-link" href="{{ route('demo') }}"><b>Playground</b><small>20 examples, a network you can break</small></a>
                </div>
            </section>
        </article>
    </div>
</x-layout>
