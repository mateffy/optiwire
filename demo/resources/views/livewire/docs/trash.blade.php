<div>
<x-docs-demo>
    <x-slot:blade>
        <ul class="list" wire:optimistic.list="drafts" data-test="blade-list">
            @foreach ($this->drafts as $draft)
                <li @optirow($draft) class="row">
                    <span class="grow">{{ $draft->text }}</span>
                    <button class="btn small ghost" wire:click="delete('{{ $draft->id }}')" title="Delete">×</button>
                </li>
            @endforeach
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="draft in $wire.drafts" :key="draft.id">
                <li wire:optimistic.key="draft.id" class="row">
                    <span class="grow" x-text="draft.text"></span>
                    <button class="btn small ghost" @click="$wire.delete(draft.id)" title="Delete">×</button>
                </li>
            </template>
        </ul>
    </x-slot:alpine>

    <x-slot:footer>
        <div class="slot">
            <div class="toast" wire:optimistic.show.undoable data-test="undo-toast">
                <span>
                    Deleted <b x-text="$optimistic.undoable().length"></b>.
                    The request goes out in 5 seconds.
                </span>
                <button class="btn small" wire:optimistic.undo data-test="undo">Undo</button>
            </div>
            <div class="slot-hint" x-show="! $optimistic.undoable().length">Deleted drafts wait here for 5 seconds before the request is sent.</div>
        </div>
    </x-slot:footer>
</x-docs-demo>
</div>
