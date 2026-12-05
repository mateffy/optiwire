<?php

namespace Workbench\App\Livewire\Docs;

use Illuminate\Validation\Rule;
use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use Workbench\App\Livewire\Concerns\ResetsDemo;
use Workbench\App\Models\Kv;

class Profile extends Component
{
    use ResetsDemo;

    public string $name = '';

    public string $bio = '';

    public function mount(): void
    {
        ['name' => $this->name, 'bio' => $this->bio] = Kv::get('docs-profile');
    }

    #[Optimistic('$wire.name = name; $wire.bio = bio')]
    public function save(string $name, string $bio): void
    {
        // Plain Laravel validation. A failure rolls the change back, every message reaches
        // $optimistic.errors(), and Livewire's error bag (@error) is filled as usual.
        validator(['name' => $name, 'bio' => $bio], [
            'name' => ['required', 'alpha_dash', 'max:20', Rule::notIn(['admin', 'root', 'taylor'])],
            'bio' => ['max:60'],
        ], ['name.not_in' => '@:input is already taken.'])->validate();

        Kv::put('docs-profile', ['name' => $this->name = $name, 'bio' => $this->bio = $bio]);
    }

    public function render()
    {
        return view('livewire.docs.profile');
    }
}
