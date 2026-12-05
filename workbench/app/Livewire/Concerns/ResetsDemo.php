<?php

namespace Workbench\App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Workbench\Database\Seeders\DatabaseSeeder;
use Workbench\Database\Seeders\DocsSeeder;

/** The ↺ button on every demo card and docs example: put its data back to how it started. */
trait ResetsDemo
{
    public function resetDemo(int $example = 0): void
    {
        $docs = Str::startsWith($this->getName(), 'docs.');

        DB::transaction(fn () => $docs
            ? (new DocsSeeder)->example(Str::after($this->getName(), 'docs.'))
            : (new DatabaseSeeder)->example($example));

        $this->reset();

        if (method_exists($this, 'mount')) {
            $this->mount();
        }

        // Other components showing the same data (the notification badge) refresh too.
        $this->dispatch('demo-reset', example: $example);
    }
}
