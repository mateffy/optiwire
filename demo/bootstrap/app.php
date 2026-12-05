<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    // The routes are loaded by App\Providers\DemoServiceProvider, which the package's
    // Testbench setup uses too.
    ->withRouting(health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel Cloud's load balancer, and the service worker of the static
        // GitHub Pages build (which serves the app under a sub-path and says so
        // with X-Forwarded-Prefix).
        $middleware->trustProxies(at: '*');

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
