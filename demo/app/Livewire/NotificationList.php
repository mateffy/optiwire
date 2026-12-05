<?php

namespace App\Livewire;

use Mateffy\Optiwire\Optimistic;
use Livewire\Attributes\Computed;
use Livewire\Component;
use App\Models\DemoNotification;

class NotificationList extends Component
{
    use Concerns\ResetsDemo;
    #[Computed, Optimistic\Expose]
    public function notifications()
    {
        return DemoNotification::orderBy('id')->get();
    }

    #[Optimistic\Update(
        'notifications',
        all: true,
        dispatch: 'notifications-read',
        with: ['read_at' => 'new Date().toISOString()'],
    )]
    public function markAllRead(): void
    {
        DemoNotification::whereNull('read_at')->update(['read_at' => now()]);

        $this->dispatch('notifications-read');
    }

    #[Optimistic\Update(
        'notifications',
        dispatch: 'notifications-read',
        with: ['read_at' => 'new Date().toISOString()'],
    )]
    public function markRead(int $id): void
    {
        DemoNotification::findOrFail($id)->update(['read_at' => now()]);

        $this->dispatch('notifications-read');
    }

    public function render()
    {
        return view('livewire.notification-list');
    }
}
