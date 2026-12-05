<div>
<x-demo-card n="4" title="Delete with undo" teaches="The row disappears at once, but the request only goes out after 5 seconds. Undo cancels it, so the server never sees it. Leaving the page sends pending deletes right away.">

    <x-slot:blade>
        <ul class="list" wire:optimistic.list="tasks" data-test="blade-list">
            @foreach ($this->tasks as $task)
                <li @optirow($task) class="row">
                    <span class="grow">{{ $task->text }}</span>
                    <button class="btn small ghost" wire:click="deleteTask('{{ $task->id }}')">×</button>
                </li>
            @endforeach
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="task in $wire.tasks" :key="task.id">
                <li wire:optimistic.key="task.id" class="row">
                    <span class="grow" x-text="task.text"></span>
                    <button class="btn small ghost" @click="$wire.deleteTask(task.id)">×</button>
                </li>
            </template>
        </ul>
    </x-slot:alpine>
    <x-slot:footer>
        <div class="slot">
            <div class="toast" wire:optimistic.show.undoable x-data="{
                now: Date.now(),
                get seconds() {
                    let until = this.$optimistic.undoable()[0]?.undoUntil ?? this.now
                    return Math.max(0, Math.ceil((until - this.now) / 1000))
                },
            }" x-init="setInterval(() => now = Date.now(), 200)" data-test="undo-toast">
                <span>
                    Deleted <b x-text="$optimistic.undoable().length"></b>.
                    Sending in <span x-text="seconds"></span>s
                </span>
                <button class="btn small" wire:optimistic.undo data-test="undo">Undo</button>
            </div>
            <div class="slot-hint" x-show="! $optimistic.undoable().length">
                Deleted rows wait here for 5 seconds before the request goes out.
            </div>
        </div>
    </x-slot:footer>
</x-demo-card>
</div>
