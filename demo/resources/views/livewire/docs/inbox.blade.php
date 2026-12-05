<div>
<x-docs-demo :also="['docs.inbox-badge']">
    <div class="row-between">
        <livewire:docs.inbox-badge />
        <button class="btn" wire:click="markAllRead" data-test="mark-all-read">Mark all read</button>
    </div>

    <x-slot:blade>
        <ul class="list" wire:optimistic.list="alerts" data-test="blade-list">
            @foreach ($this->alerts as $alert)
                <li @optirow($alert, ['read_at']) class="row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed"
                    wire:optimistic.bind.class="$item.read_at ? '' : 'unread'">
                    <span class="grow">{{ $alert->text }}</span>
                </li>
            @endforeach
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="alert in $wire.alerts" :key="alert.id">
                <li wire:optimistic.key="alert.id" class="row" :class="! alert.read_at && 'unread'"
                    wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <span class="grow" x-text="alert.text"></span>
                </li>
            </template>
        </ul>
    </x-slot:alpine>
</x-docs-demo>
</div>
