<div>
<x-docs-demo>
    <form x-data="{ text: '' }" @submit.prevent="$wire.add(text); text = ''" class="add" data-test="add-form">
        <input x-model="text" placeholder="An idea… (over 40 characters gets rejected)" data-test="new-idea">
        <button class="btn">Add</button>
    </form>
    <div class="slot slot-line">
        <p class="error" wire:optimistic.show.failed x-text="$optimistic.error()"></p>
        <p class="slot-hint" x-show="! $optimistic.failed()">New ideas appear at the top, where the server's ORDER BY puts them.</p>
    </div>

    <x-slot:blade>
        <ul class="list" wire:optimistic.list="ideas" data-test="blade-list">
            @foreach ($this->ideas as $idea)
                <li @optirow($idea) class="row">{{ $idea->text }}</li>
            @endforeach

            {{-- New rows are copied from here. --}}
            <template wire:optimistic.create>
                <li class="row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <span class="grow" wire:optimistic.text="text"></span>
                    <span class="tag">new</span>
                </li>
            </template>
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="idea in $wire.ideas" :key="idea.id">
                <li wire:optimistic.key="idea.id" class="row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed"
                    x-text="idea.text"></li>
            </template>
        </ul>
    </x-slot:alpine>
</x-docs-demo>
</div>
