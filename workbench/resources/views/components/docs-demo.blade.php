@props(['also' => [], 'lose' => false, 'entries' => true])

@php
    // The code panel shows the real source of the component rendering this example.
    $component = (\Livewire\Livewire::current() ?: null)?->getName();
    $sources = $component ? \Workbench\App\DemoSource::sources($component, $also) : [];

    // The pane labels only name @foreach / x-for when that version actually loops.
    $loops = \Workbench\App\DemoSource::loops($component);
@endphp

<figure class="example" data-docs-example="{{ \Illuminate\Support\Str::after($component, 'docs.') }}">
    @if ($sources)
        <x-code-panel :sources="$sources" />
    @endif

    <div class="result">
        <div class="result-bar" x-data="{
            settings: { ...demoNetwork.settings },
            cycle() { let steps = [300, 800, 2000]; demoNetwork.set({ latency: steps[(steps.indexOf(this.settings.latency) + 1) % steps.length] }) },
            arm(mode) { demoNetwork.set({ mode: this.settings.mode === mode ? 'normal' : mode, once: true }) },
        }" @demo-network:change.window="settings = { ...demoNetwork.settings }">
            <span class="result-label">Live result</span>
            <button type="button" class="chip" @click="cycle()" title="Simulated latency (click to change)" data-test="latency-chip">
                🐢 <span x-text="settings.latency + ' ms'"></span>
            </button>
            <button type="button" class="chip" :class="settings.mode === 'error' && 'is-armed'" @click="arm('error')" data-test="fail-next"
                    title="The next request gets a simulated HTTP 500">💥 <span x-text="settings.mode === 'error' ? 'next request fails' : 'fail next'"></span></button>
            @if ($lose)
                <button type="button" class="chip" :class="settings.mode === 'lost' && 'is-armed'" @click="arm('lost')" data-test="lose-next"
                        title="The server runs the next request, but its response never arrives">✂️ <span x-text="settings.mode === 'lost' ? 'next response is lost' : 'lose next response'"></span></button>
            @endif
            <button type="button" class="chip reset" title="Reset this example" data-test="reset"
                    @click="$optimistic.clear(); $wire.resetDemo()">↺ reset</button>
        </div>

        <div class="result-body">
            {{ $slot }}

            @if (isset($blade) || isset($alpine))
                <div class="panes">
                    @isset($blade)
                        <div class="pane" data-pane="blade">
                            <div class="pane-label">Blade @if ($loops['blade'])<code>@@foreach</code>@endif</div>
                            {{ $blade }}
                        </div>
                    @endisset
                    @isset($alpine)
                        <div class="pane" data-pane="alpine">
                            <div class="pane-label">Alpine @if ($loops['alpine'])<code>x-for</code>@endif</div>
                            {{ $alpine }}
                        </div>
                    @endisset
                </div>
            @endif

            @isset($footer)
                {{ $footer }}
            @endisset

            @if ($entries)
                <x-entries />
            @endif
        </div>
    </div>
</figure>
