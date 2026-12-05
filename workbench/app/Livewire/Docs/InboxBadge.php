<?php

namespace Workbench\App\Livewire\Docs;

use Livewire\Attributes\On;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Models\Docs\Alert;

// Patched together with the inbox, rolled back with it if markAllRead() fails.
#[Optimistic\On('inbox-read', '$wire.unread = 0')]
class InboxBadge extends Component
{
    public int $unread = 0;

    public function mount(): void
    {
        $this->refresh();
    }

    #[On('inbox-read'), On('demo-reset')]
    public function refresh(): void
    {
        $this->unread = Alert::whereNull('read_at')->count();
    }

    public function render()
    {
        return view('livewire.docs.inbox-badge');
    }
}
