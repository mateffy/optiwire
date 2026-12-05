<div>
<x-docs-demo :entries="false">
    <div>
        <button wire:click="clap" class="btn like" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed" data-test="clap">
            👏 <span wire:text="claps">{{ $claps }}</span>
        </button>
    </div>

    {{-- Any script can listen. This log only shows this component's entries. --}}
    <ol class="log" x-data="{ rows: [] }"
        @optimistic:event.window="$event.detail.entry.componentId === $wire.$id && rows.unshift({ type: $event.detail.type, method: $event.detail.entry.method, id: rows.length })">
        <template x-for="row in rows" :key="row.id">
            <li class="log-row" :data-type="row.type"><span class="log-type" x-text="row.type"></span> <code x-text="row.method + '()'"></code></li>
        </template>
        <li class="muted" x-show="! rows.length">Clap, then try 💥 fail next.</li>
    </ol>
</x-docs-demo>
</div>
