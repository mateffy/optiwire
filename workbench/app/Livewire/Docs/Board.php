<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Docs\Ticket;

class Board extends Component
{
    use ResetsDemo;

    const STAGES = ['todo' => 'To do', 'doing' => 'Doing', 'done' => 'Done'];

    // groupBy: a ticket's stage decides which column (container) it lives in.
    #[Computed, Optimistic\Ordered(['updated_at' => 'asc', 'id' => 'asc'], groupBy: 'stage'), Optimistic\Expose]
    public function tickets()
    {
        return Ticket::orderBy('updated_at')->orderBy('id')->get();
    }

    // Moved tickets go to the bottom of their new column.
    #[Optimistic\Update('tickets', with: ['updated_at' => '$now'])]
    public function move(string $id, string $stage): void
    {
        abort_unless(isset(self::STAGES[$stage]), 422);

        Ticket::findOrFail($id)->update(['stage' => $stage]);
    }

    public function render()
    {
        return view('livewire.docs.board');
    }
}
