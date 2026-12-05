@props(['sources'])

{{-- wire:ignore: Livewire's morph would otherwise undo the syntax highlighting. --}}
<div {{ $attributes->class('code-panel') }} wire:ignore x-data="{ tab: 0 }">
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
