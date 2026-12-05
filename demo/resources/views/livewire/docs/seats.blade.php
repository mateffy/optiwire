<div>
<x-docs-demo>
    <x-slot:blade>
        <div class="stack">
            <button wire:click="book" class="btn" wire:optimistic.class.failed="opt-failed" data-test="book-blade">🎟 Book a seat</button>
            <span class="count-big"><b wire:text="left">{{ $left }}</b> left</span>
            <span class="error" wire:optimistic.show.failed x-text="$optimistic.error()"></span>
        </div>
    </x-slot:blade>

    <x-slot:alpine>
        <div class="stack">
            <button @click="$wire.book()" class="btn" wire:optimistic.class.failed="opt-failed" data-test="book-alpine">🎟 Book a seat</button>
            <span class="count-big"><b x-text="$wire.left"></b> left</span>
            <span class="error" x-show="$optimistic.failed()" x-text="$optimistic.error()"></span>
        </div>
    </x-slot:alpine>
</x-docs-demo>
</div>
