<?php

namespace App\Livewire\Docs;

use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use App\Livewire\Concerns\ResetsDemo;
use App\Models\Kv;

class Idempotent extends Component
{
    use ResetsDemo;

    public int $count = 0;

    public int $runs = 0;

    public function mount(): void
    {
        $state = Kv::get('docs-idempotent');

        $this->count = $state['count'];
        $this->runs = $state['runs'];
    }

    // A retried action doesn't run again, so it can't set properties.
    // Reading them fresh on every request shows what the lost run did.
    public function hydrate(): void
    {
        $this->mount();
    }

    // A retry resends the same action id. If the server already ran it,
    // it answers with the remembered result instead of running it again.
    #[Optimistic('$wire.count++', retry: true)]
    public function increment(): void
    {
        $state = Kv::get('docs-idempotent');
        Kv::put('docs-idempotent', [
            'count' => $state['count'] + 1,
            'runs' => $state['runs'] + 1,
        ]);

        $this->mount();
    }

    public function render()
    {
        return view('livewire.docs.idempotent');
    }
}
