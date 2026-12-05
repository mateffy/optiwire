<?php

namespace App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use App\Livewire\Concerns\ResetsDemo;
use App\Models\Docs\Idea;

class Ideas extends Component
{
    use ResetsDemo;

    // Newest first. The id (a UUIDv7) breaks ties within the same second.
    #[Computed]
    #[Optimistic\Ordered(['created_at' => 'desc', 'id' => 'desc'])]
    #[Optimistic\Expose]
    public function ideas()
    {
        return Idea::orderByDesc('created_at')->orderByDesc('id')->get();
    }

    // $id is filled in by the client, so the view calls $wire.add(text).
    #[Optimistic\Create('ideas', with: ['created_at' => '$now'])]
    public function add(string $id, string $text): void
    {
        validator(
            ['text' => $text],
            ['text' => 'required|max:40'],
            attributes: ['text' => 'idea'],
        )->validate();

        Idea::create(['id' => $id, 'text' => $text]);
    }

    public function render()
    {
        return view('livewire.docs.ideas');
    }
}
