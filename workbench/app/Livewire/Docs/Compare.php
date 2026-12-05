<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;

class Compare extends Component
{
    use ResetsDemo;

    public int $plain = 12;

    public int $optimistic = 12;

    // Plain Livewire: the number changes when the response arrives.
    public function likePlain(): void
    {
        $this->plain++;
    }

    // Optiwire: the number changes on click; the response confirms it.
    #[Optimistic('$wire.optimistic++')]
    public function likeOptimistic(): void
    {
        $this->optimistic++;
    }

    public function render()
    {
        return view('livewire.docs.compare');
    }
}
