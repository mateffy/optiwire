<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Workbench\Database\Seeders\DatabaseSeeder;
use Workbench\Database\Seeders\DocsSeeder;

// Every page load starts from fresh demo data, so whatever you tried last time is gone.
Route::get('/', function () {
    DB::transaction(fn () => (new DatabaseSeeder)->run());

    return view('demo');
})->name('demo');

// The docs, with a live example next to every code sample. Same deal: fresh data on every load.
Route::get('/docs', function () {
    DB::transaction(fn () => (new DocsSeeder)->run());

    return view('docs');
})->name('docs');

Route::get('/demo/avatars/{file}', function (string $file) {
    abort_unless(preg_match('/^[\w.-]+$/', $file) && Storage::disk('local')->exists('avatars/'.$file), 404);

    return response()->file(Storage::disk('local')->path('avatars/'.$file));
})->name('demo.avatar');
