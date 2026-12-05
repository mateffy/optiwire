<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Docs\Memo;

class Pins extends Component
{
    use ResetsDemo;

    const ORDER = ['pinned' => 'desc', 'created_at' => 'asc', 'id' => 'asc'];

    // The same spec as the ORDER BY, so the client knows where a pinned memo goes.
    #[Computed, Optimistic\Ordered(self::ORDER), Optimistic\Expose]
    public function memos()
    {
        $query = Memo::query();

        foreach (self::ORDER as $column => $direction) {
            $query->orderBy($column, $direction);
        }

        return $query->get();
    }

    #[Optimistic\Update('memos')]
    public function pin(string $id, bool $pinned): void
    {
        Memo::findOrFail($id)->update(['pinned' => $pinned]);
    }

    public function render()
    {
        return view('livewire.docs.pins');
    }
}
