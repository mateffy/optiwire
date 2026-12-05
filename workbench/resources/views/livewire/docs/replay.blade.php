<div>
<x-docs-demo :entries="false">
    <div class="add">
        <button class="btn" wire:click="add(1)" data-test="add-1">+1</button>
        <button class="btn" wire:click="add(10)" data-test="add-10">+10</button>
    </div>

    {{-- What you see = the last server state + every pending entry, replayed in order. --}}
    <div class="equation">
        <div class="term is-server">
            <small>server</small>
            <b x-text="$optimistic.server('count')" data-test="server">{{ $count }}</b>
        </div>
        <span class="op">+</span>
        <div class="term is-idle" x-show="! $optimistic.entries.length"><b>nothing in flight</b></div>
        <template x-for="entry in $optimistic.entries" :key="entry.id">
            <div class="term is-entry" :data-phase="demoPhase(entry)">
                <small x-text="demoPhase(entry)"></small>
                <b x-text="'+' + entry.params[0]"></b>
            </div>
        </template>
        <span class="op">=</span>
        <div class="term is-screen">
            <small>screen</small>
            <b x-text="$wire.count" data-test="screen"></b>
        </div>
    </div>
</x-docs-demo>
</div>
