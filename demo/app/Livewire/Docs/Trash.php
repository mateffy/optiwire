<?php

namespace App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use App\Livewire\Concerns\ResetsDemo;
use App\Models\Docs\Draft;

class Trash extends Component
{
    use ResetsDemo;
    #[Computed, Optimistic\Expose]
    public function drafts()
    {
        return Draft::orderBy('created_at')->get();
    }

    // Hidden at once, but the request waits 5 seconds. Undo cancels it.
    #[Optimistic\Delete('drafts', undo: 5)]
    public function delete(string $id): void
    {
        Draft::findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.docs.trash');
    }
}
