<div>
<x-docs-demo lose>
    <div class="stack">
        <button wire:click="increment" class="btn like" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed" data-test="increment">
            +1
        </button>
        <span class="count-big">count <b wire:text="count">{{ $count }}</b></span>
        <span class="error" wire:optimistic.show.failed>
            No answer. <button class="link" wire:optimistic.retry data-test="retry">Retry</button>
        </span>
    </div>
    <p class="muted">
        The server ran <code>increment()</code>
        <b wire:text="runs" data-test="runs">{{ $runs }}</b> times.
    </p>
</x-docs-demo>
</div>
