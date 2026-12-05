<div>
<x-docs-demo>
    <x-slot:blade>
        <ul class="list" wire:optimistic.list="memos" data-test="blade-list">
            @foreach ($this->memos as $memo)
                <li @optirow($memo) class="row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <span class="pin" wire:optimistic.show="$item.pinned">📌</span>
                    <span class="grow">{{ $memo->text }}</span>
                    <button class="btn small ghost" @click="$wire.pin($item.id, ! $item.pinned)"
                            x-text="$item.pinned ? 'Unpin' : 'Pin'">{{ $memo->pinned ? 'Unpin' : 'Pin' }}</button>
                </li>
            @endforeach
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="memo in $wire.memos" :key="memo.id">
                <li wire:optimistic.key="memo.id" class="row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <span class="pin" x-show="memo.pinned">📌</span>
                    <span class="grow" x-text="memo.text"></span>
                    <button class="btn small ghost" @click="$wire.pin(memo.id, ! memo.pinned)" x-text="memo.pinned ? 'Unpin' : 'Pin'"></button>
                </li>
            </template>
        </ul>
    </x-slot:alpine>
</x-docs-demo>
</div>
