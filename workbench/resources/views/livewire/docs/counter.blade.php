<div>
<x-docs-demo>
    <x-slot:blade>
        <button wire:click="star" class="btn like" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed" data-test="star-blade">
            ★ <span wire:text="stars">{{ $stars }}</span>
        </button>
    </x-slot:blade>

    <x-slot:alpine>
        <button @click="$wire.star()" class="btn like" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed" data-test="star-alpine">
            ★ <span x-text="$wire.stars"></span>
        </button>
    </x-slot:alpine>
</x-docs-demo>
</div>
