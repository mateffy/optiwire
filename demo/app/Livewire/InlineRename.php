<?php

namespace App\Livewire;

use Mateffy\Optiwire\Optimistic;
use Livewire\Attributes\Computed;
use Livewire\Component;
use App\Models\Task;

class InlineRename extends Component
{
    use Concerns\ResetsDemo;
    #[Computed, Optimistic\Expose]
    public function tasks()
    {
        return Task::where('bucket', 'rename')->orderBy('created_at')->get();
    }

    #[Optimistic\Update('tasks', squash: true)]
    public function rename(string $id, string $text): void
    {
        // A validation error rolls the rename back, with its message.
        validator(
            ['text' => $text],
            ['text' => 'required|max:40'],
            attributes: ['text' => 'name'],
        )->validate();

        Task::where('bucket', 'rename')->findOrFail($id)->update(['text' => $text]);
    }

    public function render()
    {
        return view('livewire.inline-rename');
    }
}
