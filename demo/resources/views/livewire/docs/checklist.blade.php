<div>
<x-docs-demo>
    <x-slot:blade>
        <ul class="list" wire:optimistic.list="chores" data-test="blade-list">
            @foreach ($this->chores as $chore)
                <li @optirow($chore) class="row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed"
                    wire:optimistic.bind.class="$item.done ? 'is-done' : ''">
                    <input type="checkbox" @checked($chore->done) wire:optimistic.bind.checked="$item.done"
                           wire:click="setDone('{{ $chore->id }}', $event.target.checked)">
                    <span class="grow">{{ $chore->text }}</span>
                </li>
            @endforeach
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="chore in $wire.chores" :key="chore.id">
                <li wire:optimistic.key="chore.id" class="row" :class="chore.done && 'is-done'"
                    wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <input type="checkbox" :checked="chore.done" @click="$wire.setDone(chore.id, $el.checked)">
                    <span class="grow" x-text="chore.text"></span>
                </li>
            </template>
        </ul>
    </x-slot:alpine>
</x-docs-demo>
</div>
