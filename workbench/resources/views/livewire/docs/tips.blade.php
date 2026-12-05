<div>
<x-docs-demo>
    <x-slot:blade>
        <ul class="list" wire:optimistic.list="tips" data-test="blade-list">
            @foreach ($this->tips as $tip)
                <li @optirow($tip) class="row" wire:optimistic.class.failed="opt-failed">
                    <span class="grow">{{ $tip->text }}</span>
                    <button class="btn small ghost" wire:click="dismiss('{{ $tip->id }}')">Dismiss</button>
                </li>
            @endforeach
        </ul>
        <p class="error" wire:optimistic.show.failed x-text="$optimistic.error()"></p>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="tip in $wire.tips" :key="tip.id">
                <li wire:optimistic.key="tip.id" class="row">
                    <span class="grow" x-text="tip.text"></span>
                    <button class="btn small ghost" @click="$wire.dismiss(tip.id)">Dismiss</button>
                </li>
            </template>
        </ul>
        <p class="error" wire:optimistic.show.failed x-text="$optimistic.error()"></p>
    </x-slot:alpine>
</x-docs-demo>
</div>
