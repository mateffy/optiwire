<?php

namespace Workbench\App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Workbench\App\Models\Kv;

class AvatarUpload extends Component
{
    const PLACEHOLDER = 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 64 64%22%3E'
        .'%3Crect width=%2264%22 height=%2264%22 fill=%22%23e2e8f0%22/%3E%3Ccircle cx=%2232%22 cy=%2225%22 r=%2211%22 fill=%22%2394a3b8%22/%3E'
        .'%3Cpath d=%22M12 56c3-11 11-16 20-16s17 5 20 16%22 fill=%22%2394a3b8%22/%3E%3C/svg%3E';

    use Concerns\ResetsDemo;

    use WithFileUploads;

    public $avatar;

    public function updatedAvatar(): void
    {
        $this->validate(
            ['avatar' => 'image|max:1024'],
            ['avatar.max' => 'Images must be smaller than 1 MB.'],
        );

        $path = $this->avatar->store('avatars', 'local');
        Kv::put('avatar', basename($path));
        $this->avatar = null;
    }

    public function getAvatarUrlProperty(): string
    {
        $file = Kv::get('avatar');

        return $file ? url('/demo/avatars/'.$file) : static::PLACEHOLDER;
    }

    public function render()
    {
        return view('livewire.avatar-upload', ['avatarUrl' => $this->avatarUrl]);
    }
}
