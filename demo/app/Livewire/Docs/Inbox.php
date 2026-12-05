<?php

namespace App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use App\Livewire\Concerns\ResetsDemo;
use App\Models\Docs\Alert;

class Inbox extends Component
{
    use ResetsDemo;
    #[Computed, Optimistic\Expose]
    public function alerts()
    {
        return Alert::orderBy('created_at')->get();
    }

    // all: patch every item.
    // dispatch: also patch the components listening for 'inbox-read'.
    #[Optimistic\Update(
        'alerts',
        all: true,
        with: ['read_at' => '$now'],
        dispatch: 'inbox-read',
    )]
    public function markAllRead(): void
    {
        Alert::whereNull('read_at')->update(['read_at' => now()]);

        $this->dispatch('inbox-read');
    }

    public function render()
    {
        return view('livewire.docs.inbox');
    }
}
