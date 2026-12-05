<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Docs\Tip;

class Tips extends Component
{
    use ResetsDemo;

    #[Computed, Optimistic\Expose]
    public function tips()
    {
        return Tip::orderBy('created_at')->get();
    }

    #[Optimistic\Delete('tips')]
    public function dismiss(string $id): void
    {
        Tip::findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.docs.tips');
    }
}
