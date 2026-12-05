<div>
<x-docs-demo>
    <x-slot:blade>
        <div class="stack">
            <button wire:click="toggle" class="btn" wire:bind:class="saved ? 'is-on' : ''"
                    wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed" data-test="bookmark-blade">
                🔖
                <span wire:text="saved ? 'Saved' : 'Save for later'">
                    {{ $saved ? 'Saved' : 'Save for later' }}
                </span>
            </button>
            <span class="status" wire:optimistic.show.pending>Saving…</span>
            <span class="error" wire:optimistic.show.failed>
                Couldn't save: <span x-text="$optimistic.error()"></span>
                <button class="link" wire:optimistic.dismiss>OK</button>
            </span>
        </div>
    </x-slot:blade>

    <x-slot:alpine>
        <div class="stack">
            <button @click="$wire.toggle()" class="btn" :class="$wire.saved && 'is-on'"
                    wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed" data-test="bookmark-alpine">
                🔖
                <span x-text="$wire.saved ? 'Saved' : 'Save for later'"></span>
            </button>
            <span class="status" x-show="$optimistic.pending()">Saving…</span>
            <span class="error" x-show="$optimistic.failed()">
                Couldn't save: <span x-text="$optimistic.error()"></span>
                <button class="link" @click="$optimistic.dismiss()">OK</button>
            </span>
        </div>
    </x-slot:alpine>
</x-docs-demo>
</div>
