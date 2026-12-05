<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Docs\Comment;

class Comments extends Component
{
    use ResetsDemo;

    #[Computed, Optimistic\Ordered(['created_at' => 'asc', 'id' => 'asc']), Optimistic\Expose]
    public function comments()
    {
        return Comment::orderBy('created_at')->orderBy('id')->get();
    }

    // retry: a failed comment stays on screen, marked as failed, until it's retried or discarded.
    #[Optimistic\Create('comments', retry: true, with: ['created_at' => '$now'])]
    public function post(string $id, string $text): void
    {
        Comment::create(['id' => $id, 'text' => $text]);
    }

    public function render()
    {
        return view('livewire.docs.comments');
    }
}
