<?php

namespace App\Livewire;

use Mateffy\Optiwire\Optimistic;
use Livewire\Attributes\Computed;
use Livewire\Component;
use App\Models\Issue;
use App\Models\Person;

class AssignIssue extends Component
{
    use Concerns\ResetsDemo;
    #[Computed, Optimistic\Expose]
    public function issues()
    {
        return Issue::with('assignee')->orderBy('title')->get();
    }
    #[Computed, Optimistic\Expose]
    public function people()
    {
        return Person::orderBy('name')->get(['id', 'name', 'color']);
    }

    #[Optimistic\Update('issues', with: [
        'assignee' => '$wire.people.find(p => p.id === assignee_id) ?? null',
    ])]
    public function assign(string $id, int $assignee_id): void
    {
        $person = Person::findOrFail($assignee_id);

        Issue::findOrFail($id)->update(['assignee_id' => $person->id]);
    }

    public function render()
    {
        return view('livewire.assign-issue');
    }
}
