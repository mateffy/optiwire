<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Kv;

class Seats extends Component
{
    use ResetsDemo;

    public int $left = 0;

    public function mount(): void
    {
        $this->left = Kv::get('docs-seats', 0);
    }

    #[Optimistic('$wire.left--')]
    public function book(): void
    {
        // Not about the input: the seats are simply gone. A rejection rolls back with this message.
        if (Kv::get('docs-seats', 0) < 1) {
            Optimistic::reject('Sold out, sorry.');
        }

        Kv::put('docs-seats', $this->left = Kv::get('docs-seats') - 1);
    }

    public function render()
    {
        return view('livewire.docs.seats');
    }
}
