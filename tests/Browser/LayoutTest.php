<?php

// The demo page itself: every card can be reset on its own, nothing overflows its
// card at any width, and state messages don't push the rows around.

use Workbench\App\Models;

it('has a reset button on every demo card', function () {
    $page = demo();

    expect(js($page, "return [document.querySelectorAll('.card').length, document.querySelectorAll('.card [data-test=reset]').length]"))->toBe([20, 20]);
});

it('resets a single demo, including its failed and held-back entries', function () {
    $page = demo(['latency' => 150]);

    // 13: dismiss every suggestion, then bring them back
    foreach (range(1, 3) as $i) {
        $page->click('[data-example="13"] [data-test=blade-list] li:first-of-type button');
        js($page, 'await T.idle()');
    }
    expect(Models\Suggestion::where('dismissed', false)->count())->toBe(0);

    $page->click('[data-example="13"] [data-test=reset]');
    js($page, 'await T.until(() => T.texts(\'[data-example="13"] [data-test=alpine-list] > li\').length === 3)');
    expect(Models\Suggestion::where('dismissed', false)->count())->toBe(3);

    // 4: an open undo window is cancelled, so the reset rows stay
    $page->click('[data-example="4"] [data-test=blade-list] li:first-of-type button');
    $page->click('[data-example="4"] [data-test=reset]');
    $page->wait(6);
    expect(js($page, "return [T.texts('[data-example=\"4\"] [data-test=blade-list] > li').length, T.entries()]"))->toBe([4, []])
        ->and(Models\Task::where('bucket', 'undo')->count())->toBe(4);

    // 8: a failed message (retry: true) is dismissed
    js($page, "T.net({ mode: 'error', latency: 100 })");
    $page->fill('[data-test=chat-input]', 'doomed')->keys('[data-test=chat-input]', 'Enter');
    js($page, "await T.until(() => T.entries()[0]?.status === 'failed')");
    $page->click('[data-example="8"] [data-test=reset]');
    js($page, 'await T.idle()');
    expect(js($page, "return [T.entries(), T.texts('[data-example=\"8\"] [data-test=blade-list] > li').length]"))->toBe([[], 2]);

    // 11: the badge in the other component follows
    $page->click('[data-test=mark-all]');
    js($page, 'await T.idle()');
    $page->click('[data-example="11"] [data-test=reset]');
    js($page, "await T.until(() => T.texts('[data-test=unread]')[0] === '3')");

    // Other demos are untouched by a reset
    $page->click('[data-test=like-blade]');
    js($page, 'await T.idle()');
    $page->click('[data-example="2"] [data-test=reset]');
    js($page, 'await T.idle()');
    expect(js($page, "return T.texts('[data-test=likes-blade]')"))->toBe(['42']);
});

it('shows the undo notice below the rows without moving them', function () {
    $page = demo(['latency' => 100]);
    // Relative to the card: clicking may scroll the page.
    $measure = "return [T.card(4).querySelector('[data-test=blade-list] > li').getBoundingClientRect().top - T.card(4).getBoundingClientRect().top, T.card(4).querySelector('.slot').getBoundingClientRect().height]";

    [$top, $slot] = js($page, $measure);
    $page->click('[data-example="4"] [data-test=blade-list] li:last-child button');

    expect(js($page, "return T.visible('[data-test=undo-toast]')"))->toBeTrue()
        ->and(js($page, $measure))->toBe([$top, $slot]);
});

it('keeps every element inside its card at any width, even with long failed entries', function (int $width) {
    $page = demo(['mode' => 'offline', 'once' => false, 'latency' => 50]);
    $page->resize($width, 900);

    $page->click('[data-example="14"] [data-test=blade-list] li:first-of-type button');
    $page->fill('[data-test=chat-input]', str_repeat('averyveryverylongword', 12))->keys('[data-test=chat-input]', 'Enter');
    $page->fill('[data-test=new-task]', str_repeat('x', 59))->keys('[data-test=new-task]', 'Enter');
    js($page, 'await T.idle()');

    $overflowing = <<<'JS'
        return [...document.querySelectorAll('.card')].flatMap(card => {
            let box = card.getBoundingClientRect()
            return [...card.querySelectorAll('*')]
                .filter(el => el.offsetParent !== null && ! el.closest('.code, .board, .chat-scroll'))
                .filter(el => { let r = el.getBoundingClientRect(); return r.width && (r.right > box.right + 1 || r.left < box.left - 1) })
                .map(el => card.dataset.example + ' ' + (el.className || el.tagName))
        }).concat(document.documentElement.scrollWidth > innerWidth ? ['page scrolls horizontally'] : [])
    JS;

    expect(js($page, $overflowing))->toBe([]);
})->with([[390], [768], [1024], [1280], [1920]]);
