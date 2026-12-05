<?php

namespace App\Providers;

use App\Http\Middleware\IsolateVisitor;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use App\Livewire as Demo;

/**
 * Everything the demo needs, in the demo app and in the package's Testbench setup
 * alike: the Livewire components, the views, the routes and (on the public demo)
 * a database per visitor.
 */
class DemoServiceProvider extends ServiceProvider
{
    public const COMPONENTS = [
        'demo.like-button' => Demo\LikeButton::class,
        'demo.todo-checklist' => Demo\TodoChecklist::class,
        'demo.todo-add' => Demo\TodoAdd::class,
        'demo.undo-delete' => Demo\UndoDelete::class,
        'demo.inline-rename' => Demo\InlineRename::class,
        'demo.pin-notes' => Demo\PinNotes::class,
        'demo.kanban' => Demo\Kanban::class,
        'demo.chat' => Demo\Chat::class,
        'demo.cart' => Demo\Cart::class,
        'demo.poll' => Demo\Poll::class,
        'demo.notification-list' => Demo\NotificationList::class,
        'demo.nav-badge' => Demo\NavBadge::class,
        'demo.bulk-archive' => Demo\BulkArchive::class,
        'demo.dismiss-suggestions' => Demo\DismissSuggestions::class,
        'demo.duplicate-pages' => Demo\DuplicatePages::class,
        'demo.follow-button' => Demo\FollowButton::class,
        'demo.avatar-upload' => Demo\AvatarUpload::class,
        'demo.assign-issue' => Demo\AssignIssue::class,
        'demo.settings-toggles' => Demo\SettingsToggles::class,
        'demo.restore-trash' => Demo\RestoreTrash::class,
        'demo.timer' => Demo\Timer::class,
    ];

    public function boot(): void
    {
        foreach (self::COMPONENTS as $name => $class) {
            Livewire::component($name, $class);
        }

        // The live examples on the docs page: Docs\InboxBadge is docs.inbox-badge.
        foreach (glob(__DIR__.'/../Livewire/Docs/*.php') as $file) {
            $class = basename($file, '.php');
            Livewire::component('docs.'.Str::kebab($class), 'App\\Livewire\\Docs\\'.$class);
        }

        $root = dirname(__DIR__, 2);

        View::addLocation($root.'/resources/views');

        // The static build serves pages pre-rendered at build time, whose CSRF token no
        // in-browser session knows. There is no server to protect there, so the check
        // is off in that build only.
        if (config('demo.static')) {
            ValidateCsrfToken::except(['*']);
        }

        // Public demo: every visitor gets a database of their own (see IsolateVisitor).
        if (config('demo.isolate')) {
            $this->app->make(Kernel::class)->appendMiddlewareToGroup('web', IsolateVisitor::class);
        }

        Route::middleware('web')->group($root.'/routes/web.php');
    }
}
