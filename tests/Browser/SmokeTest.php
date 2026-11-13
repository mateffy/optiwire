<?php

it('renders the demo without errors', function () {
    $page = demo();

    $page->assertSee('Optimistic UI for Livewire')
        ->assertNoJavaScriptErrors();

    expect(js($page, 'return Livewire.all().length'))->toBe(21)
        ->and(js($page, 'return !! window.Optimistic'))->toBeTrue();
});
