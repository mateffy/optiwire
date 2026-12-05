<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Kv;

class Events extends Component
{
    use ResetsDemo;

    public int $claps = 0;

    public function mount(): void
    {
        $this->claps = Kv::get('docs-events', 0);
    }

    #[Optimistic('$wire.claps++')]
    public function clap(): void
    {
        Kv::put('docs-events', $this->claps = Kv::get('docs-events', 0) + 1);
    }

    public function render()
    {
        return view('livewire.docs.events');
    }
}
