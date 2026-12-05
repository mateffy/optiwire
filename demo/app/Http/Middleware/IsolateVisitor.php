<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DocsSeeder;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public demo reseeds its data on every page load. With one shared database,
 * one visitor reloading would reset what another is clicking on. So every visitor
 * (session) gets a small SQLite file of their own, copied from a migrated and
 * seeded template. Files nobody touched for a few hours are cleaned up.
 */
class IsolateVisitor
{
    const KEEP_HOURS = 6;

    public function handle(Request $request, Closure $next): Response
    {
        $directory = storage_path('demo');
        File::ensureDirectoryExists($directory);

        $file = $directory.'/'.hash('sha256', $request->session()->getId()).'.sqlite';

        if (! File::exists($file)) {
            File::copy($this->template($directory), $file);
        }

        $this->use($file);
        touch($file);

        if (random_int(1, 50) === 1) {
            $this->cleanUp($directory);
        }

        return $next($request);
    }

    /** A migrated, seeded database to copy, built once per deployment. */
    protected function template(string $directory): string
    {
        $template = $directory.'/template.sqlite';

        if (File::exists($template)) {
            return $template;
        }

        // Built under a temporary name, so a visitor never copies a half-built one.
        $building = $directory.'/template-'.bin2hex(random_bytes(4)).'.sqlite';
        touch($building);
        $this->use($building);

        Artisan::call('migrate', ['--force' => true, '--path' => dirname(__DIR__, 3).'/database/migrations', '--realpath' => true]);
        (new DatabaseSeeder)->run();
        (new DocsSeeder)->run();

        DB::disconnect('sqlite');
        rename($building, $template);

        return $template;
    }

    protected function use(string $file): void
    {
        config(['database.connections.sqlite.database' => $file]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
    }

    protected function cleanUp(string $directory): void
    {
        foreach (File::glob($directory.'/*.sqlite') as $old) {
            if (basename($old) !== 'template.sqlite' && File::lastModified($old) < now()->subHours(self::KEEP_HOURS)->getTimestamp()) {
                File::delete($old);
            }
        }
    }
}
