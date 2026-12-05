<?php

namespace App\Livewire\Docs;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use App\Livewire\Concerns\ResetsDemo;
use App\Models\Docs\Folder;

class Rename extends Component
{
    use ResetsDemo;
    #[Computed, Optimistic\Expose]
    public function folders()
    {
        return Folder::orderBy('created_at')->get();
    }

    // squash: of several unsent renames of one folder, only the newest is sent.
    #[Optimistic\Update('folders', squash: true)]
    public function rename(string $id, string $text): void
    {
        // Plain Laravel validation: a failure rolls just this folder back.
        validator(
            ['text' => $text],
            ['text' => 'required|max:40'],
            attributes: ['text' => 'name'],
        )->validate();

        Folder::findOrFail($id)->update(['text' => $text]);
    }

    public function render()
    {
        return view('livewire.docs.rename');
    }
}
