<?php

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Workbench\App\Models;

/**
 * Demo data. run() seeds everything from scratch (on every page load);
 * example($n) puts a single demo card back to its initial state.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['tasks', 'notes', 'cards', 'messages', 'products', 'poll_options', 'notifications_demo', 'emails', 'suggestions', 'pages', 'people', 'issues', 'files', 'kv'] as $table) {
            DB::table($table)->delete();
        }

        $this->people();

        foreach (range(1, 20) as $example) {
            $this->example($example);
        }
    }

    public function example(int $example): void
    {
        // Each example gets its own hour, so timestamps never collide across examples.
        $time = now()->subHours(21 - $example);
        $at = function () use (&$time) {
            return $time = $time->copy()->addMinute();
        };

        match ($example) {
            1 => Models\Kv::put('post', ['likes' => 41, 'liked' => false]),
            2 => $this->tasks('checklist', ['Water the plants' => false, 'Reply to Sam' => false, 'Book flights' => false], $at),
            3 => $this->tasks('add', ['Write the changelog' => false, 'Fix the flaky test' => false, 'Review PR #42' => true], $at),
            4 => $this->tasks('undo', ['Old draft' => false, 'Duplicate invoice' => false, 'Spam signup' => false, 'Stale branch' => false], $at),
            5 => $this->tasks('rename', ['Groceries' => false, 'Quarterly report' => false], $at),
            6 => $this->notes(),
            7 => $this->cards(),
            8 => $this->messages($at),
            9 => $this->products(),
            10 => $this->poll(),
            11 => $this->notifications(),
            12 => $this->emails(),
            13 => $this->suggestions(),
            14 => $this->pages(),
            15 => Models\Person::orderBy('id')->first()?->update(['following' => false, 'followers' => 1203]),
            16 => Models\Kv::put('avatar', null),
            17 => $this->issues(),
            18 => Models\Kv::put('settings', ['email' => true, 'digest' => false, 'beta' => false]),
            19 => $this->files(),
            20 => Models\Kv::put('timer', null),
        };
    }

    protected function tasks(string $bucket, array $tasks, callable $at): void
    {
        Models\Task::where('bucket', $bucket)->delete();

        foreach ($tasks as $text => $done) {
            Models\Task::create(['bucket' => $bucket, 'text' => $text, 'done' => $done, 'created_at' => $at()]);
        }
    }

    protected function notes(): void
    {
        Models\Note::query()->delete();

        foreach (['Meeting notes' => false, 'Ideas' => true, 'Packing list' => false, 'Recipes' => false] as $title => $pinned) {
            Models\Note::create(['title' => $title, 'pinned' => $pinned]);
        }
    }

    protected function cards(): void
    {
        Models\Card::query()->delete();

        $position = 0;
        foreach (['todo' => ['Design the API', 'Write docs'], 'doing' => ['Build the plugin'], 'done' => ['Read the Livewire source']] as $column => $titles) {
            foreach ($titles as $title) {
                Models\Card::create(['title' => $title, 'column' => $column, 'position' => ++$position]);
            }
        }
    }

    protected function messages(callable $at): void
    {
        Models\Message::query()->delete();

        Models\Message::create(['body' => 'Hey! Did the deploy go out?', 'author' => 'Sam', 'avatar' => '#f59e0b', 'sent_at' => $at()]);
        Models\Message::create(['body' => 'Yes, ten minutes ago.', 'author' => 'You', 'avatar' => '#6366f1', 'sent_at' => $at()]);
    }

    protected function products(): void
    {
        Models\Product::query()->delete();

        Models\Product::create(['name' => 'Coffee beans', 'stock' => 3]);
        Models\Product::create(['name' => 'Mugs', 'stock' => 10]);
        Models\Kv::put('cart', []);
    }

    protected function poll(): void
    {
        Models\PollOption::query()->delete();

        foreach (['Tabs' => 12, 'Spaces' => 9, 'Whatever the formatter does' => 17] as $label => $votes) {
            Models\PollOption::create(['label' => $label, 'votes' => $votes]);
        }

        Models\Kv::put('poll-vote', null);
    }

    protected function notifications(): void
    {
        Models\DemoNotification::query()->delete();

        foreach (['New comment on your post', 'Deploy finished', 'Sam mentioned you'] as $title) {
            Models\DemoNotification::create(['title' => $title]);
        }
    }

    protected function emails(): void
    {
        Models\Email::query()->delete();

        foreach (['Your invoice', 'Weekly newsletter', 'Meeting moved', 'Password reset', 'Lunch?'] as $subject) {
            Models\Email::create(['subject' => $subject]);
        }
    }

    protected function suggestions(): void
    {
        Models\Suggestion::query()->delete();

        foreach (['Connect your calendar', 'Invite a teammate', 'Try dark mode'] as $title) {
            Models\Suggestion::create(['title' => $title]);
        }
    }

    protected function pages(): void
    {
        Models\Page::query()->delete();

        foreach (['Pricing', 'About us', 'Changelog'] as $title) {
            Models\Page::create(['title' => $title]);
        }
    }

    // Shared by example 15 (follow) and 17 (assign), so it's only created once.
    protected function people(): void
    {
        foreach ([['Ada', '#ec4899', 1203], ['Grace', '#14b8a6', 87], ['Linus', '#f97316', 4]] as [$name, $color, $followers]) {
            Models\Person::create(['name' => $name, 'color' => $color, 'followers' => $followers]);
        }
    }

    protected function issues(): void
    {
        Models\Issue::query()->delete();

        $people = Models\Person::orderBy('id')->pluck('id');

        Models\Issue::create(['title' => 'Login is slow', 'assignee_id' => $people[0]]);
        Models\Issue::create(['title' => 'Typo on pricing page', 'assignee_id' => $people[1]]);
    }

    protected function files(): void
    {
        Models\File::withTrashed()->forceDelete();

        foreach (['budget.xlsx', 'logo.svg'] as $name) {
            Models\File::create(['name' => $name]);
        }

        foreach (['old-notes.txt', 'draft-v1.docx'] as $name) {
            Models\File::create(['name' => $name])->delete();
        }
    }
}
