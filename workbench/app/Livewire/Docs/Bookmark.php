<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Kv;

class Bookmark extends Component
{
    use ResetsDemo;

    public bool $saved = false;

    public function mount(): void
    {
        $this->saved = Kv::get('docs-bookmark', false);
    }

    #[Optimistic('$wire.saved = ! $wire.saved')]
    public function toggle(): void
    {
        Kv::put('docs-bookmark', $this->saved = ! Kv::get('docs-bookmark', false));
    }

    public function render()
    {
        return view('livewire.docs.bookmark');
    }
}
