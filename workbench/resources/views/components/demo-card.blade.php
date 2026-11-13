@props(['n', 'title', 'teaches' => null, 'blade' => null, 'alpine' => null])

@php
    // Every card gets its own loud colour; the cards that need room span the whole row.
    $colors = ['#FFD23F', '#FF7AB6', '#6FE3FF', '#B6F36A', '#B9A4FF', '#FF9F5A'];
    $color = $colors[($n - 1) % count($colors)];
    $wide = in_array((int) $n, [7, 19]);
    $tilt = [-2.5, 1.5, -1, 2, -1.8, 1][($n - 1) % 6];

    // The code panel shows the real source of the component rendering this card.
    $component = (\Livewire\Livewire::current() ?: null)?->getName();
    $sources = $component ? array_filter([
        'Backend' => ['php', \Workbench\App\DemoSource::backend($component)],
        'Frontend · Blade' => ['blade', \Workbench\App\DemoSource::frontend($component, 'blade')],
        'Frontend · Alpine' => ['blade', \Workbench\App\DemoSource::frontend($component, 'alpine')],
    ], fn ($source) => $source[1] !== null) : [];
@endphp

<section class="card {{ $wide ? 'is-wide' : '' }}" id="example-{{ $n }}" data-example="{{ $n }}" style="--accent: {{ $color }}; --tilt: {{ $tilt }}deg">
    <header class="card-head">
        <span class="num">{{ $n }}</span>
        <h2>{{ $title }}</h2>
        {{-- Throw away this card's failed and held-back entries, then reseed just this example. --}}
        <button type="button" class="btn small reset" title="Reset this demo" data-test="reset"
                @click="$optimistic.clear(); $wire.resetDemo({{ $n }})">↺ <span>reset</span></button>
    </header>

    <div class="card-body">
        @if ($teaches)
            <p class="teaches">{{ $teaches }}</p>
        @endif

        @if ($sources)
            {{-- wire:ignore: Livewire's morph would otherwise undo the syntax highlighting. --}}
            <div class="code-panel" wire:ignore x-data="{ tab: 0 }">
                <div class="code-tabs" role="tablist">
                    @foreach (array_keys($sources) as $index => $label)
                        <button type="button" role="tab" class="code-tab" :class="tab === {{ $index }} && 'is-on'"
                                :aria-selected="tab === {{ $index }}" @click="tab = {{ $index }}">{{ $label }}</button>
                    @endforeach
                </div>
                @foreach (array_values($sources) as $index => [$language, $source])
                    <pre class="code" x-show="tab === {{ $index }}" @if ($index) style="display: none" @endif><code data-lang="{{ $language }}">{{ $source }}</code></pre>
                @endforeach
            </div>
        @endif

        {{ $slot }}

        <div class="panes">
            @isset($blade)
                <div class="pane" data-pane="blade">
                    <div class="pane-label">Blade <code>@@foreach</code></div>
                    {{ $blade }}
                </div>
            @endisset

            @isset($alpine)
                <div class="pane" data-pane="alpine">
                    <div class="pane-label">Alpine <code>x-for</code></div>
                    {{ $alpine }}
                </div>
            @endisset
        </div>

        @isset($footer)
            {{ $footer }}
        @endisset

        <x-entries />
    </div>
</section>
