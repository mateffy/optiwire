<?php

namespace App\Livewire\Docs;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Livewire\Concerns\ResetsDemo;
use App\Livewire\AvatarUpload;
use App\Models\Kv;

class Avatar extends Component
{
    use ResetsDemo;
    use WithFileUploads;

    public $photo;

    // No attribute needed: wire:optimistic.preview opts the upload in.
    public function updatedPhoto(): void
    {
        $this->validate(
            ['photo' => 'image|max:1024'],
            ['photo.max' => 'Images must be smaller than 1 MB.'],
        );

        Kv::put('docs-avatar', basename($this->photo->store('avatars', 'local')));
        $this->photo = null;
    }

    public function render()
    {
        $file = Kv::get('docs-avatar');

        return view('livewire.docs.avatar', [
            'url' => $file
                ? url('/demo/avatars/'.$file)
                : AvatarUpload::PLACEHOLDER,
        ]);
    }
}
