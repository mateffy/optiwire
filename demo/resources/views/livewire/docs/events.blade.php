<div>
<x-docs-demo :entries="false">
    <div>
        <button wire:click="clap" class="btn like" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed" data-test="clap">
            👏 <span wire:text="claps">{{ $claps }}</span>
        </button>
    </div>

    {{-- Any script can listen. This log only shows this component's entries. --}}
    <ol class="log" x-data="{
        rows: [],
        log({ type, entry }) {
            if (entry.componentId !== this.$wire.$id) return
            this.rows.unshift({ type, method: entry.method, id: this.rows.length })
        },
    }" @optimistic:event.window="log($event.detail)">
        <template x-for="row in rows" :key="row.id">
            <li class="log-row" :data-type="row.type">
                <span class="log-type" x-text="row.type"></span>
                <code x-text="row.method + '()'"></code>
            </li>
        </template>
        <li class="muted" x-show="! rows.length">Clap, then try 💥 fail next.</li>
    </ol>
</x-docs-demo>
</div>
