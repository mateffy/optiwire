<?php

namespace Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Docs;
use App\Models\Kv;

/**
 * Data for the live examples on the docs page. run() seeds all of them (on
 * every docs page load), example($name) puts one back to its initial state.
 */
class DocsSeeder extends Seeder
{
    const EXAMPLES = [
        'compare', 'counter', 'rating', 'bookmark', 'profile', 'seats', 'ideas', 'checklist', 'tips',
        'pins', 'board', 'trash', 'comments', 'rename', 'inbox', 'avatar', 'replay', 'idempotent', 'events',
    ];

    public function run(): void
    {
        foreach (self::EXAMPLES as $example) {
            $this->example($example);
        }
    }

    public function example(string $name): void
    {
        match ($name) {
            'counter' => Kv::put('docs-stars', 128),
            'rating' => Kv::put('docs-rating', ['rating' => 3, 'rated_at' => '09:41:00']),
            'bookmark' => Kv::put('docs-bookmark', false),
            'profile' => Kv::put('docs-profile', ['name' => 'livewire-fan', 'bio' => 'Ships on Fridays.']),
            'seats' => Kv::put('docs-seats', 3),
            'ideas' => $this->rows(Docs\Idea::class, ['Dark mode for the dashboard', 'Export to CSV', 'Keyboard shortcuts']),
            'checklist' => $this->rows(Docs\Chore::class, ['Install Optiwire' => true, 'Add #[Optimistic] to an action' => false, 'Style the pending state' => false, 'Break the network on purpose' => false]),
            'tips' => $this->rows(Docs\Tip::class, ['Rows hide at once, the request follows', 'Failed deletes put the row back', 'Try it with “Fail next request”']),
            'pins' => $this->rows(Docs\Memo::class, ['Standup notes', 'Release checklist', 'Ideas for the offsite', 'Dentist on Thursday']),
            'board' => $this->board(),
            'trash' => $this->rows(Docs\Draft::class, ['Untitled draft', 'Old meeting notes', 'Copy of copy of plan', 'test test test']),
            'comments' => $this->rows(Docs\Comment::class, ['Looks great, ship it!', 'Can we add a dark mode?']),
            'rename' => $this->rows(Docs\Folder::class, ['Invoices', 'Holiday photos', 'Side projects']),
            'inbox' => $this->rows(Docs\Alert::class, ['Sam commented on your PR', 'Deploy finished', 'New sign-up: Ada', 'Weekly report is ready']),
            'avatar' => Kv::put('docs-avatar', null),
            'replay' => Kv::put('docs-replay', 3),
            'idempotent' => Kv::put('docs-idempotent', ['count' => 0, 'runs' => 0]),
            'events' => Kv::put('docs-events', 7),
            'compare' => null,
        };
    }

    /**
     * Rows one minute apart. A list ([text, …]) or [text => done, …].
     *
     * @param  class-string<Model>  $model
     */
    protected function rows(string $model, array $rows, array $extra = []): void
    {
        $model::query()->delete();
        $time = now()->subDay();

        foreach ($rows as $key => $value) {
            [$text, $done] = is_string($key) ? [$key, $value] : [$value, false];
            $time = $time->copy()->addMinute();

            $model::create([
                'id' => (string) Str::uuid7($time),
                'text' => $text,
                'done' => $done,
                'created_at' => $time,
                'updated_at' => $time,
                ...($extra[$text] ?? []),
            ]);
        }
    }

    protected function board(): void
    {
        $this->rows(Docs\Ticket::class, ['Write the docs', 'Record a demo video', 'Fix the flaky test', 'Tag v2.0'], [
            'Write the docs' => ['stage' => 'doing'],
            'Record a demo video' => ['stage' => 'todo'],
            'Fix the flaky test' => ['stage' => 'todo'],
            'Tag v2.0' => ['stage' => 'done'],
        ]);
    }
}
