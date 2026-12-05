<?php

namespace App\Livewire\Docs;

use Livewire\Component;
use Mateffy\Optiwire\Optimistic;
use App\Livewire\Concerns\ResetsDemo;
use App\Models\Kv;

class Rating extends Component
{
    use ResetsDemo;

    public int $rating = 0;

    public ?string $ratedAt = null;

    public function mount(): void
    {
        $state = Kv::get('docs-rating');

        $this->rating = $state['rating'];
        $this->ratedAt = $state['rated_at'];
    }

    // Parameters are in scope by name.
    // $now is the time of the click (ISO, UTC).
    #[Optimistic('$wire.rating = stars; $wire.ratedAt = $now.slice(11, 19)')]
    public function rate(int $stars): void
    {
        $this->rating = max(1, min(5, $stars));
        $this->ratedAt = now('UTC')->format('H:i:s');

        Kv::put('docs-rating', [
            'rating' => $this->rating,
            'rated_at' => $this->ratedAt,
        ]);
    }

    public function render()
    {
        return view('livewire.docs.rating');
    }
}
