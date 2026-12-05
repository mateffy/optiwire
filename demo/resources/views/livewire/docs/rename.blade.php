<div>
<x-docs-demo>
    <x-slot:blade>
        <ul class="list" wire:optimistic.list="folders" data-test="blade-list">
            @foreach ($this->folders as $folder)
                <li @optirow($folder, ['text']) class="row column-row">
                    📁
                    <input class="input" value="{{ $folder->text }}" wire:optimistic.bind.value="$item.text"
                              @input.debounce.300ms="$wire.rename('{{ $folder->id }}', $el.value)"
                              wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <span class="status" wire:optimistic.show.pending>saving…</span>
                    <span class="status error" wire:optimistic.show.failed x-text="$optimistic.error('{{ $folder->id }}')"></span>
                </li>
            @endforeach
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="folder in $wire.folders" :key="folder.id">
                <li wire:optimistic.key="folder.id" class="row column-row">
                    📁
                    <input class="input" :value="folder.text" @input.debounce.300ms="$wire.rename(folder.id, $el.value)"
                              wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <span class="status" wire:optimistic.show.pending>saving…</span>
                    <span class="status error" wire:optimistic.show.failed x-text="$optimistic.error(folder.id)"></span>
                </li>
            </template>
        </ul>
    </x-slot:alpine>
</x-docs-demo>
</div>
