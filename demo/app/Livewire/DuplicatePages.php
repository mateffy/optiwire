<?php

namespace App\Livewire;

use Mateffy\Optiwire\Optimistic;
use Livewire\Attributes\Computed;
use Livewire\Component;
use App\Models\Page;

class DuplicatePages extends Component
{
    use Concerns\ResetsDemo;

    #[Computed]
    #[Optimistic\Ordered(['title' => 'asc'])]
    #[Optimistic\Expose]
    public function pages()
    {
        return Page::orderBy('title')->get();
    }

    #[Optimistic\Create('pages', from: 'source', with: [
        'title' => '$wire.pages.find(p => p.id === source).title + " (copy)"',
    ])]
    public function duplicate(string $id, string $source): void
    {
        $original = Page::findOrFail($source);

        Page::create(['id' => $id, 'title' => $original->title.' (copy)']);
    }

    public function render()
    {
        return view('livewire.duplicate-pages');
    }
}
