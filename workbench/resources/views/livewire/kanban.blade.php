<div>
<x-demo-card n="7" title="Kanban: drag cards between columns" teaches="Each column is a container for the same list (cards), told which group it shows. groupBy: 'column' tells the client that a card's column field decides its container, and position its place in it. Dropping a card sends its new column and the position between its new neighbours, so it's hidden where it was and a copy appears where you dropped it at once. When the server confirms, Livewire's morph adopts the copy. If it fails, the copy disappears and the original comes back. The arrows move a card to the end of the next column (no drag needed on touch screens).">

    <x-slot:blade>
        <div class="board" x-data="demoKanban($wire, @js(array_keys($columns)))" @dragend.window="end()">
            @foreach ($columns as $column => $label)
                <div class="column" :class="over?.column === @js($column) && 'is-over'"
                     @dragover.prevent="hover($event, @js($column), $el.querySelector('ul'))"
                     @dragleave="leave($event, $el)"
                     @drop.prevent="drop($event, @js($column), $el.querySelector('ul'))"
                     data-column="{{ $column }}">
                    <h3>{{ $label }}</h3>
                    <ul class="list" wire:optimistic.list="cards" wire:optimistic.group="{{ $column }}" data-test="blade-column-{{ $column }}">
                        @foreach ($this->cards->where('column', $column) as $card)
                            <li @optirow($card) class="row card-item" data-id="{{ $card->id }}" draggable="true"
                                :class="dragging === $item.id && 'is-dragging'" @dragstart="start($event, $item.id)"
                                wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                                <button class="btn small ghost" :disabled="! step($item.column, -1)" @click="$wire.moveCard($item.id, step($item.column, -1))" title="Move left">←</button>
                                <span class="grow">{{ $card->title }}</span>
                                <button class="btn small ghost" :disabled="! step($item.column, 1)" @click="$wire.moveCard($item.id, step($item.column, 1))" title="Move right">→</button>
                            </li>
                        @endforeach
                    </ul>
                    <div class="drop-line" x-show="over?.column === @js($column)" :style="{ top: (over?.y ?? 0) + 'px' }"></div>
                </div>
            @endforeach
        </div>
    </x-slot:blade>

    <x-slot:alpine>
        <div class="board" x-data="Object.assign(demoKanban($wire, @js(array_keys($columns))), { labels: @js($columns) })" @dragend.window="end()">
            <template x-for="column in order" :key="column">
                <div class="column" :class="over?.column === column && 'is-over'"
                     @dragover.prevent="hover($event, column, $el.querySelector('ul'))"
                     @dragleave="leave($event, $el)"
                     @drop.prevent="drop($event, column, $el.querySelector('ul'))"
                     :data-column="column">
                    <h3 x-text="labels[column]"></h3>
                    <ul class="list" :data-test="'alpine-column-' + column">
                        <template x-for="card in $wire.cards.filter(card => card.column === column)" :key="card.id">
                            <li wire:optimistic.key="card.id" class="row card-item" :data-id="card.id" draggable="true"
                                :class="dragging === card.id && 'is-dragging'" @dragstart="start($event, card.id)"
                                wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                                <button class="btn small ghost" :disabled="! step(card.column, -1)" @click="$wire.moveCard(card.id, step(card.column, -1))" title="Move left">←</button>
                                <span class="grow" x-text="card.title"></span>
                                <button class="btn small ghost" :disabled="! step(card.column, 1)" @click="$wire.moveCard(card.id, step(card.column, 1))" title="Move right">→</button>
                            </li>
                        </template>
                    </ul>
                    <div class="drop-line" x-show="over?.column === column" :style="{ top: (over?.y ?? 0) + 'px' }"></div>
                </div>
            </template>
        </div>
    </x-slot:alpine>
</x-demo-card>
</div>
