<div>
<x-docs-demo>
    <x-slot:blade>
        <div class="board" x-data="{ stages: @js(array_keys($this::STAGES)) }">
            @foreach ($this::STAGES as $stage => $label)
                <div class="column">
                    <h3>{{ $label }}</h3>
                    {{-- Every column is a container of the same list. --}}
                    <ul class="list" wire:optimistic.list="tickets" wire:optimistic.group="{{ $stage }}" data-test="blade-column-{{ $stage }}">
                        @foreach ($this->tickets->where('stage', $stage) as $ticket)
                            <li @optirow($ticket) class="row card-item" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                                {{-- $item is the ticket with pending moves applied, so moving twice works. --}}
                                <button class="btn small ghost" :disabled="$item.stage === stages[0]"
                                        @click="$wire.move($item.id, stages[stages.indexOf($item.stage) - 1])">←</button>
                                <span class="grow">{{ $ticket->text }}</span>
                                <button class="btn small ghost" :disabled="$item.stage === stages.at(-1)"
                                        @click="$wire.move($item.id, stages[stages.indexOf($item.stage) + 1])">→</button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </x-slot:blade>

    <x-slot:alpine>
        <div class="board" x-data="{ stages: @js(array_keys($this::STAGES)), labels: @js($this::STAGES) }">
            <template x-for="stage in stages" :key="stage">
                <div class="column">
                    <h3 x-text="labels[stage]"></h3>
                    <ul class="list" data-test="alpine-list">
                        <template x-for="ticket in $wire.tickets.filter(ticket => ticket.stage === stage)" :key="ticket.id">
                            <li wire:optimistic.key="ticket.id" class="row card-item" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                                <button class="btn small ghost" :disabled="stage === stages[0]"
                                        @click="$wire.move(ticket.id, stages[stages.indexOf(stage) - 1])">←</button>
                                <span class="grow" x-text="ticket.text"></span>
                                <button class="btn small ghost" :disabled="stage === stages.at(-1)"
                                        @click="$wire.move(ticket.id, stages[stages.indexOf(stage) + 1])">→</button>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>
        </div>
    </x-slot:alpine>
</x-docs-demo>
</div>
