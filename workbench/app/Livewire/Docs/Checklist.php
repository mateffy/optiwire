<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Docs\Chore;

class Checklist extends Component
{
    use ResetsDemo;

    // Open chores first, so ticking one moves it to the bottom.
    #[Computed, Optimistic\Ordered(['done' => 'asc', 'created_at' => 'asc', 'id' => 'asc']), Optimistic\Expose]
    public function chores()
    {
        return Chore::orderBy('done')->orderBy('created_at')->orderBy('id')->get();
    }

    // Merges every parameter except the key into chore $id.
    #[Optimistic\Update('chores')]
    public function setDone(string $id, bool $done): void
    {
        Chore::findOrFail($id)->update(['done' => $done]);
    }

    public function render()
    {
        return view('livewire.docs.checklist');
    }
}
