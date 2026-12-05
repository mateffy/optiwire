<?php

namespace App\Livewire;

use Mateffy\Optiwire\Optimistic;
use Livewire\Attributes\Computed;
use Livewire\Component;
use App\Models\Card;

class Kanban extends Component
{
    use Concerns\ResetsDemo;

    const COLUMNS = ['todo' => 'To do', 'doing' => 'Doing', 'done' => 'Done'];

    #[Computed]
    #[Optimistic\Ordered(['position' => 'asc'], groupBy: 'column')]
    #[Optimistic\Expose]
    public function cards()
    {
        return Card::orderBy('position')->get();
    }

    // Drag and drop sends the position between the two neighbouring cards.
    // The arrow buttons leave it out, which means "the end of the column":
    // max + 1, computed the same way on both sides, so the prediction
    // matches what the server stores.
    #[Optimistic\Update('cards', with: [
        'position' => 'position ?? Math.max(0, ...$wire.cards.map(c => c.position)) + 1',
    ])]
    public function moveCard(
        string $id,
        string $column,
        ?float $position = null,
    ): void
    {
        abort_unless(array_key_exists($column, self::COLUMNS), 422);

        Card::findOrFail($id)->update([
            'column' => $column,
            'position' => $position ?? Card::max('position') + 1,
        ]);
    }

    public function render()
    {
        return view('livewire.kanban', ['columns' => self::COLUMNS]);
    }
}
