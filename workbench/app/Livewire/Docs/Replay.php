<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Kv;

class Replay extends Component
{
    use ResetsDemo;

    public int $count = 0;

    public function mount(): void
    {
        $this->count = Kv::get('docs-replay', 0);
    }

    #[Optimistic('$wire.count += amount')]
    public function add(int $amount): void
    {
        Kv::put('docs-replay', $this->count = Kv::get('docs-replay', 0) + $amount);
    }

    public function render()
    {
        return view('livewire.docs.replay');
    }
}
