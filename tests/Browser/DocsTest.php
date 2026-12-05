<?php

// The docs page: every code sample comes with a live example, and the examples do
// what the text around them says.

use Workbench\App\Models\Docs;
use Workbench\App\Models\Kv;

function docs(array $network = [])
{
    return demo($network, '/docs');
}

/** Visible texts inside one docs example. */
function inExample(string $name, string $selector): string
{
    return "T.texts('[data-docs-example=\"{$name}\"] {$selector}')";
}

it('renders every example with its source, and the contents link to every section', function () {
    $page = docs();

    $page->assertSee('Optimistic UI for Livewire')->assertNoJavaScriptErrors();

    expect(js($page, "return document.querySelectorAll('[data-docs-example]').length"))->toBe(19)
        ->and(js($page, "return [...document.querySelectorAll('[data-docs-example]')].filter(ex => ! ex.querySelector('.code-tab') || ! ex.querySelector('.code .hljs-keyword')).length"))->toBe(0)
        ->and(js($page, "return [...document.querySelectorAll('.toc a')].filter(a => ! document.querySelector(a.getAttribute('href'))).map(a => a.href)"))->toBe([])
        // Demo plumbing never shows up in the code panels.
        ->and(js($page, "return [...document.querySelectorAll('.code')].filter(code => /ResetsDemo|data-test/.test(code.textContent)).length"))->toBe(0);
});

it('patches properties, and rolls back what the server rejects', function () {
    $page = docs(['latency' => 100]);

    $page->click('[data-test=star-blade]');
    $page->click('[data-test=star-alpine]');
    js($page, 'await T.idle()');
    expect(Kv::get('docs-stars'))->toBe(130)
        ->and(js($page, 'return '.inExample('counter', '[data-test^=star-]')))->toBe(['★ 130', '★ 130']);

    // Validation: rolled back, every message next to its field, and Livewire's error bag is filled.
    $page->fill('[data-test=profile-name]', 'admin')->fill('[data-test=profile-bio]', str_repeat('x', 61));
    $page->click('[data-docs-example=profile] form .btn');
    js($page, "await T.until(() => T.entries().some(entry => entry.method === 'save' && entry.status === 'failed'))");
    expect(js($page, 'return '.inExample('profile', '.profile-card b')))->toBe(['@livewire-fan', '@livewire-fan'])
        ->and(js($page, "return [T.texts('[data-test=name-error]'), T.texts('[data-test=bio-error]')]"))
        ->toBe([['@admin is already taken.'], ['The bio field must not be greater than 60 characters.']])
        ->and(js($page, "return Object.keys(document.querySelector('[data-docs-example=profile]').closest('[wire\\\\:id]').__livewire.snapshot.memo.errors)"))
        ->toBe(['name', 'bio']);

    // A rejection: the fourth seat rolls back with the server's message.
    foreach (range(1, 4) as $seat) {
        $page->click('[data-test=book-blade]');
        js($page, 'await T.idle()');
    }
    expect(Kv::get('docs-seats'))->toBe(0)
        ->and(js($page, 'return '.inExample('seats', '[data-pane=blade] .count-big')))->toBe(['0 left'])
        ->and(js($page, 'return '.inExample('seats', '[data-pane=blade] .error')))->toBe(['Sold out, sorry.']);

    // An error with its own dismiss button shows next to the action that failed.
    js($page, "T.net({ mode: 'error', latency: 100 })");
    $page->click('[data-test=bookmark-blade]');
    js($page, "await T.until(() => T.entries().some(entry => entry.method === 'toggle' && entry.status === 'failed'))");
    expect(js($page, 'return '.inExample('bookmark', '[data-pane=blade] .error')))->toBe(["Couldn't save: Request failed (500) OK"])
        ->and(js($page, 'return '.inExample('bookmark', '[data-pane=alpine] .error')))->toBe([])
        ->and(Kv::get('docs-bookmark'))->toBeFalse();
});

it('creates, updates, sorts and groups list items', function () {
    $page = docs(['latency' => 100]);

    $page->fill('[data-test=new-idea]', 'Fresh idea')->keys('[data-test=new-idea]', 'Enter');
    expect(js($page, 'return '.inExample('ideas', '[data-test=alpine-list] li')))->toBe(['Fresh idea', 'Keyboard shortcuts', 'Export to CSV', 'Dark mode for the dashboard']);
    js($page, 'await T.idle()');
    expect(Docs\Idea::count())->toBe(4)
        ->and(js($page, 'return '.inExample('ideas', '[data-test=blade-list] li')))->toBe(['Fresh idea', 'Keyboard shortcuts', 'Export to CSV', 'Dark mode for the dashboard']);

    // Pinning the last memo moves it to the top, in both renderings.
    $page->click('[data-docs-example=pins] [data-test=blade-list] li:last-of-type button');
    expect(js($page, 'return '.inExample('pins', '[data-test=alpine-list] li .grow')))->toBe(['Dentist on Thursday', 'Standup notes', 'Release checklist', 'Ideas for the offsite']);
    js($page, 'await T.idle()');
    expect(js($page, 'return '.inExample('pins', '[data-test=blade-list] li .grow')))->toBe(['Dentist on Thursday', 'Standup notes', 'Release checklist', 'Ideas for the offsite']);

    // Moving a ticket twice before the server answered the first move: the second
    // click is on the optimistic copy in the middle column.
    js($page, "T.net({ latency: 600 })");
    $page->click('[data-docs-example=board] [data-test=blade-column-todo] li:first-of-type button:last-of-type');
    js($page, "await T.until(() => T.texts('[data-docs-example=board] [data-test=blade-column-doing] li .grow').includes('Record a demo video'))");
    js($page, "[...document.querySelectorAll('[data-docs-example=board] [data-test=blade-column-doing] li')].find(li => li.offsetParent && li.innerText.includes('Record a demo video')).querySelector('button:last-of-type').click()");
    js($page, 'await T.idle()');
    expect(Docs\Ticket::where('text', 'Record a demo video')->value('stage'))->toBe('done')
        ->and(js($page, 'return '.inExample('board', '[data-test=blade-column-done] li .grow')))->toBe(['Tag v2.0', 'Record a demo video'])
        ->and(js($page, 'return '.inExample('board', '[data-pane=alpine] .column:last-child li .grow')))->toBe(['Tag v2.0', 'Record a demo video']);
});

it('undoes, retries without duplicates, and patches other components', function () {
    $page = docs(['latency' => 100]);

    // Undo before the request goes out.
    $page->click('[data-docs-example=trash] [data-test=blade-list] li:first-of-type button');
    expect(js($page, 'return '.inExample('trash', '[data-test=blade-list] li')))->toHaveCount(3);
    $page->click('[data-docs-example=trash] [data-test=undo]');
    js($page, 'await T.idle()');
    expect(js($page, 'return '.inExample('trash', '[data-test=blade-list] li')))->toHaveCount(4)
        ->and(Docs\Draft::count())->toBe(4);

    // A failed comment stays, and its retry is stored once.
    js($page, "T.net({ mode: 'error', latency: 100 })");
    $page->fill('[data-test=comment-input]', 'Retry me')->keys('[data-test=comment-input]', 'Enter');
    js($page, "await T.until(() => T.entries().some(entry => entry.status === 'failed'))");
    expect(js($page, 'return '.inExample('comments', '[data-test=blade-list] li')))->toContain('Retry me not sent · retry · discard');
    $page->click('[data-docs-example=comments] [data-test=retry]');
    js($page, 'await T.idle()');
    expect(Docs\Comment::where('text', 'Retry me')->count())->toBe(1);

    // The badge in the other component follows the list, and rolls back with it.
    js($page, "T.net({ mode: 'error', latency: 300 })");
    $page->click('[data-test=mark-all-read]');
    expect(js($page, 'return '.inExample('inbox', '[data-test=unread]')))->toBe([]);
    js($page, "await T.until(() => T.entries().some(entry => entry.status === 'failed'))");
    expect(js($page, 'return '.inExample('inbox', '[data-test=unread]')))->toBe(['4']);
    js($page, "T.net({ latency: 100 })");
    $page->click('[data-test=mark-all-read]');
    js($page, 'await T.idle()');
    expect(js($page, 'return '.inExample('inbox', '[data-test=unread]')))->toBe([])
        ->and(Docs\Alert::whereNull('read_at')->count())->toBe(0);
});

it('never runs an action twice when a lost response is retried', function () {
    $page = docs(['mode' => 'lost', 'latency' => 100]);

    $page->click('[data-test=increment]');
    js($page, "await T.until(() => T.entries().some(entry => entry.status === 'failed'))");
    expect(Kv::get('docs-idempotent'))->toBe(['count' => 1, 'runs' => 1]);

    $page->click('[data-docs-example=idempotent] [data-test=retry]');
    js($page, 'await T.idle()');
    expect(Kv::get('docs-idempotent'))->toBe(['count' => 1, 'runs' => 1])
        ->and(js($page, 'return '.inExample('idempotent', '[data-test=runs]')))->toBe(['1']);
});

it('shows the replayed entries and the events, and resets an example', function () {
    $page = docs(['latency' => 400]);

    $page->click('[data-test=add-1]');
    $page->click('[data-test=add-10]');
    expect(js($page, "return [T.texts('[data-test=server]'), T.texts('[data-test=screen]'), ".inExample('replay', '.term.is-entry b').']'))
        ->toBe([['3'], ['14'], ['+1', '+10']]);
    js($page, 'await T.idle()');
    expect(js($page, "return [T.texts('[data-test=server]'), T.texts('[data-test=screen]')]"))->toBe([['14'], ['14']]);

    $page->click('[data-test=clap]');
    js($page, 'await T.idle()');
    expect(js($page, 'return '.inExample('events', '.log-type')))->toBe(['confirmed', 'sent', 'added']);

    $page->click('[data-docs-example=replay] [data-test=reset]');
    js($page, "await T.until(() => T.texts('[data-test=screen]')[0] === '3')");
    expect(Kv::get('docs-replay'))->toBe(3);
});

it('fits a phone screen', function () {
    $page = docs();
    $page->resize(390, 844);

    expect(js($page, 'return document.documentElement.scrollWidth'))->toBe(390);
});

it('links the playground to the docs and the repository', function () {
    $page = demo();

    expect(js($page, "return ['nav-install', 'nav-quick-start', 'nav-docs', 'nav-github'].map(name => document.querySelector('[data-test=' + name + ']').getAttribute('href'))"))
        ->toBe([url('/docs').'#installation', url('/docs').'#quick-start', url('/docs'), 'https://github.com/mateffy/optiwire']);
});
