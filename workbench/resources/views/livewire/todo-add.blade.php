<div>
<x-demo-card n="3" title="Add todo (create, sorted)" teaches="The client fills in $id with a UUIDv7, so $wire.addTask(text) takes one argument. New tasks are inserted where the server's ORDER BY (done asc, created_at desc) would put them. Ticking one moves it down, × deletes it (even before the create was confirmed: the delete waits for it).">

    <form x-data="{ text: '' }" @submit.prevent="$wire.addTask(text); text = ''" class="add" data-test="add-form">
        <input x-model="text" placeholder="New task… (longer than 60 chars gets rejected)" data-test="new-task">
        <button class="btn">Add</button>
    </form>
    <div class="slot slot-line">
        <p class="error" wire:optimistic.show.failed x-text="$optimistic.error()" data-test="add-error"></p>
        <p class="slot-hint" x-show="! $optimistic.failed()">Enter adds a task. Over 60 characters gets rejected by the server.</p>
    </div>

    <x-slot:blade>
        <ul class="list" wire:optimistic.list="tasks" data-test="blade-list">
            @foreach ($this->tasks as $task)
                <li @optirow($task) class="row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed"
                    wire:optimistic.bind.class="$item.done ? 'is-done' : ''">
                    <input type="checkbox" @checked($task->done) wire:optimistic.bind.checked="$item.done"
                           wire:click="setDone('{{ $task->id }}', $event.target.checked)">
                    <span class="grow">{{ $task->text }}</span>
                    <button class="btn small ghost" wire:click="deleteTask('{{ $task->id }}')" title="Delete" data-test="delete">×</button>
                </li>
            @endforeach

            <template wire:optimistic.create>
                <li class="row" wire:optimistic.class="opt-pending">
                    <input type="checkbox" wire:optimistic.bind.checked="$item.done" @click="$wire.setDone($item.id, $el.checked)">
                    <span class="grow" wire:optimistic.text="text"></span>
                    <span class="tag">new</span>
                    <button class="btn small ghost" @click="$wire.deleteTask($item.id)" title="Delete" data-test="delete">×</button>
                </li>
            </template>
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="task in $wire.tasks" :key="task.id">
                <li wire:optimistic.key="task.id" class="row" :class="task.done && 'is-done'" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <input type="checkbox" :checked="task.done" @click="$wire.setDone(task.id, $el.checked)">
                    <span class="grow" x-text="task.text"></span>
                    <button class="btn small ghost" @click="$wire.deleteTask(task.id)" title="Delete" data-test="delete">×</button>
                </li>
            </template>
        </ul>
    </x-slot:alpine>
</x-demo-card>
</div>
