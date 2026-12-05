<div>
<x-docs-demo :entries="false">
    <div class="compare">
        <div class="compare-side">
            <span class="compare-title">Plain Livewire</span>
            <button wire:click="likePlain" class="btn like" wire:loading.class="is-waiting" wire:target="likePlain" data-test="like-plain">
                ♥ <span wire:text="plain">{{ $plain }}</span>
            </button>
            <small wire:loading wire:target="likePlain">waiting for the server…</small>
        </div>
        <div class="compare-side">
            <span class="compare-title">With Optiwire</span>
            <button wire:click="likeOptimistic" class="btn like is-on" wire:optimistic.class="opt-pending" data-test="like-optimistic">
                ♥ <span wire:text="optimistic">{{ $optimistic }}</span>
            </button>
            <small wire:optimistic.show.pending>shown already, confirming…</small>
        </div>
    </div>
</x-docs-demo>
</div>
