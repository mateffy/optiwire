<x-layout title="Optiwire: optimistic UI for Livewire" x-data="{ highlight: false }" ::class="highlight && 'highlight'">
    <div class="layout">
        <header class="hero">
            <span class="sticker">live demo!</span>
            <div>
                <h1>Opti<span>wire</span></h1>
                <p class="tagline"><b>Optimistic UI for Livewire.</b> Optiwire makes Livewire actions update the page the moment you click, before the server has answered. Put <code>#[Optimistic]</code> on a method and the change shows up instantly. If the request fails, times out or your validation says no, it rolls back by itself, with the error right where the user clicked. You keep writing your app in PHP and Blade: your validation, authorization and database stay the source of truth.</p>
                <p class="tagline small">Every card below is a real Livewire component, rendered once with Blade <code>@@foreach</code> and once with Alpine <code>x-for</code>. Slow down or break the network in the panel on the right and watch things roll back.</p>
            </div>
            <nav class="hero-nav" aria-label="Optiwire">
                <a class="nav-link" href="{{ route('docs') }}#installation" data-test="nav-install"><b>Install</b><small>composer require</small></a>
                <a class="nav-link" href="{{ route('docs') }}#quick-start" data-test="nav-quick-start"><b>Quick start</b><small>first action in 2 minutes</small></a>
                <a class="nav-link" href="{{ route('docs') }}" data-test="nav-docs"><b>Docs</b><small>guides, internals, reference</small></a>
                <a class="nav-link is-dark" href="https://github.com/mateffy/optiwire" data-test="nav-github"><b>GitHub</b><small>mateffy/optiwire</small></a>
                <x-install-command />
            </nav>
        </header>

        <div class="marquee" aria-hidden="true">
            <div class="marquee-track">
                @foreach (range(1, 2) as $copy)
                    <span>&nbsp;✦ click fast ✦ break the network ✦ watch it roll back ✦ the server is always right ✦ instant on slow connections ✦ just #[Optimistic]</span>
                @endforeach
            </div>
        </div>

        <main class="cards">
            <livewire:demo.like-button />
            <livewire:demo.todo-checklist />
            <livewire:demo.todo-add />
            <livewire:demo.undo-delete />
            <livewire:demo.inline-rename />
            <livewire:demo.pin-notes />
            <livewire:demo.kanban />
            <livewire:demo.chat />
            <livewire:demo.cart />
            <livewire:demo.poll />
            <livewire:demo.notification-list />
            <livewire:demo.bulk-archive />
            <livewire:demo.dismiss-suggestions />
            <livewire:demo.duplicate-pages />
            <livewire:demo.follow-button />
            <livewire:demo.avatar-upload />
            <livewire:demo.assign-issue />
            <livewire:demo.settings-toggles />
            <livewire:demo.restore-trash />
            <livewire:demo.timer />
        </main>

        <aside class="sidebar">
            <x-static-notice />

            <section class="panel" x-data="{
                settings: { ...demoNetwork.settings },
                modes: [
                    ['normal', 'Normal', 'requests succeed'],
                    ['offline', 'Request dropped', 'never reaches the server'],
                    ['lost', 'Lost response', 'server ran it, answer lost'],
                    ['error', 'Server error', 'HTTP 500'],
                    ['hang', 'Hang', 'no answer until released'],
                ],
                update(patch) { demoNetwork.set(patch); this.settings = { ...demoNetwork.settings } },
            }" @demo-network:change.window="settings = { ...demoNetwork.settings }" data-test="network-panel">
                <div class="panel-head"><h3>📡 Simulated network</h3></div>
                <div class="field">
                    <label>Latency <b x-text="settings.latency + ' ms'"></b></label>
                    <input type="range" min="0" max="5000" step="100" :value="settings.latency" @input="update({ latency: +$el.value })" data-test="latency">
                </div>
                <div class="field">
                    <label>Jitter (random extra) <b x-text="settings.jitter + ' ms'"></b></label>
                    <input type="range" min="0" max="3000" step="100" :value="settings.jitter" @input="update({ jitter: +$el.value })">
                </div>
                <div class="field">
                    <label>Random failures <b x-text="settings.failRate + '%'"></b></label>
                    <input type="range" min="0" max="100" step="5" :value="settings.failRate" @input="update({ failRate: +$el.value })">
                </div>
                <div class="modes">
                    <template x-for="[mode, label, hint] in modes" :key="mode">
                        <button class="btn" :class="settings.mode === mode && 'is-on'" @click="update({ mode })" :data-test="'mode-' + mode">
                            <span x-text="label"></span><small x-text="hint"></small>
                        </button>
                    </template>
                </div>
                <label class="check"><input type="checkbox" :checked="settings.once" @change="update({ once: $el.checked })"> Only break the next request</label>
                <label class="check"><input type="checkbox" x-model="highlight"> <span>Outline elements with <code>data-optimistic</code></span></label>
                <div class="panel-actions">
                    <button class="btn small" @click="demoNetwork.releaseHung()">Release hung requests</button>
                    <button class="btn small danger" @click="location.reload()" title="The demo data is reset on every page load">Reset demo (reload)</button>
                </div>
            </section>

            <section class="panel panel-log" x-data="{
                rows: [],
                push(row) { this.rows.unshift({ ...row, id: Math.random(), at: new Date().toLocaleTimeString([], { minute: '2-digit', second: '2-digit' }) }); this.rows = this.rows.slice(0, 80) },
            }"
                @optimistic:event.window="push({ type: $event.detail.type, text: $event.detail.entry.component + ' · ' + demoCall($event.detail.entry) + ($event.detail.error ? ' · ' + $event.detail.error : '') })"
                @demo-network:request.window="$event.detail.status !== 'sending' && push({ type: 'request', text: '#' + $event.detail.id + ' ' + $event.detail.status + ($event.detail.mode !== 'normal' ? ' (' + $event.detail.mode + ')' : '') })"
                data-test="event-log">
                <div class="panel-head"><h3>🧾 Event log</h3><button class="btn small" @click="rows = []">Clear</button></div>
                <div class="log">
                    <template x-for="row in rows" :key="row.id">
                        <div class="log-row" :data-type="row.type">
                            <time x-text="row.at"></time>
                            <span class="log-type" x-text="row.type"></span>
                            <code x-text="row.text" :title="row.text"></code>
                        </div>
                    </template>
                    <span class="muted" x-show="! rows.length">$ waiting for you to click something…</span>
                </div>
            </section>
        </aside>
    </div>
</x-layout>
