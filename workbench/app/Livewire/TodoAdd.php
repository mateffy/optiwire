<?php

namespace Workbench\App\Livewire;

use Mateffy\Optiwire\Optimistic;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Workbench\App\Models\Task;

class TodoAdd extends Component
{
    use Concerns\ResetsDemo;

    // id is a UUIDv7 (time ordered), so it breaks ties between tasks created in the same second
    // the same way on the server and on the client.
    const ORDER = ['done' => 'asc', 'created_at' => 'desc', 'id' => 'desc'];

    #[Computed, Optimistic\Ordered(self::ORDER), Optimistic\Expose]
    public function tasks()
    {
        $query = Task::where('bucket', 'add');

        foreach (self::ORDER as $column => $direction) {
            $query->orderBy($column, $direction);
        }

        return $query->get();
    }

    #[Optimistic\Create('tasks', set: ['done' => false], with: [
        'created_at' => 'new Date().toISOString()',
    ])]
    public function addTask(string $id, string $text): void
    {
        Validator::make(
            ['text' => $text],
            ['text' => 'required|max:60'],
            attributes: ['text' => 'task'],
        )->validate();

        Task::create(['id' => $id, 'text' => $text, 'bucket' => 'add']);
    }

    #[Optimistic\Update('tasks')]
    public function setDone(string $id, bool $done): void
    {
        Task::where('bucket', 'add')->findOrFail($id)->update(['done' => $done]);
    }

    #[Optimistic\Delete('tasks')]
    public function deleteTask(string $id): void
    {
        Task::where('bucket', 'add')->findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.todo-add');
    }
}
