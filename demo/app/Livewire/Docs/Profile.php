<?php

namespace App\Livewire\Docs;

use Illuminate\Validation\Rule;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use App\Livewire\Concerns\ResetsDemo;
use App\Models\Kv;

class Profile extends Component
{
    use ResetsDemo;

    public string $name = '';

    public string $bio = '';

    public function mount(): void
    {
        $profile = Kv::get('docs-profile');

        $this->name = $profile['name'];
        $this->bio = $profile['bio'];
    }

    #[Optimistic('$wire.name = name; $wire.bio = bio')]
    public function save(string $name, string $bio): void
    {
        // Plain Laravel validation. A failure rolls the change back, every
        // message reaches $optimistic.errors(), and Livewire's error bag
        // (@error) is filled as usual.
        validator(
            ['name' => $name, 'bio' => $bio],
            [
                'name' => [
                    'required',
                    'alpha_dash',
                    'max:20',
                    Rule::notIn(['admin', 'root', 'taylor']),
                ],
                'bio' => ['max:60'],
            ],
            ['name.not_in' => '@:input is already taken.'],
        )->validate();

        $this->name = $name;
        $this->bio = $bio;

        Kv::put('docs-profile', ['name' => $name, 'bio' => $bio]);
    }

    public function render()
    {
        return view('livewire.docs.profile');
    }
}
