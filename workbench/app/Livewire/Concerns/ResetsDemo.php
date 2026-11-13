<?php

namespace Workbench\App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;
use Workbench\Database\Seeders\DatabaseSeeder;

/** The ↺ button on every demo card: put this example's data back to how it started. */
trait ResetsDemo
{
    public function resetDemo(int $example): void
    {
        DB::transaction(fn () => (new DatabaseSeeder)->example($example));

        if (method_exists($this, 'mount')) {
            $this->mount();
        }

        // Other components showing the same data (the notification badge) refresh too.
        $this->dispatch('demo-reset', example: $example);
    }
}
