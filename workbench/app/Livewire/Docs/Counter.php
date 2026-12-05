<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Kv;

class Counter extends Component
{
    use ResetsDemo;

    public int $stars = 0;

    public function mount(): void
    {
        $this->stars = Kv::get('docs-stars', 0);
    }

    #[Optimistic('$wire.stars++')]
    public function star(): void
    {
        Kv::put('docs-stars', $this->stars = Kv::get('docs-stars', 0) + 1);
    }

    public function render()
    {
        return view('livewire.docs.counter');
    }
}
