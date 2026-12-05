<div>
<x-docs-demo>
    <x-slot:blade>
        <div class="stars" wire:optimistic.class="opt-pending-text">
            @foreach (range(1, 5) as $star)
                <button wire:click="rate({{ $star }})" wire:bind:class="rating >= {{ $star }} ? 'is-on' : ''" data-test="star-{{ $star }}">★</button>
            @endforeach
        </div>
        <small>
            Last rated at <span wire:text="ratedAt">{{ $ratedAt ?? '–' }}</span> UTC
        </small>
    </x-slot:blade>

    <x-slot:alpine>
        <div class="stars" wire:optimistic.class="opt-pending-text">
            <template x-for="star in [1, 2, 3, 4, 5]">
                <button @click="$wire.rate(star)" :class="$wire.rating >= star && 'is-on'">★</button>
            </template>
        </div>
        <small>
            Last rated at <span x-text="$wire.ratedAt ?? '–'"></span> UTC
        </small>
    </x-slot:alpine>
</x-docs-demo>
</div>
