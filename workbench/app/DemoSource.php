<?php

namespace Workbench\App;

use Illuminate\Support\Str;

/**
 * The source shown in each demo card's code panel, read from the real files so
 * it can never drift from what's running. Demo plumbing (the reset trait,
 * data-test hooks, the state readouts) is stripped, long tags are wrapped.
 */
class DemoSource
{
    const WIDTH = 96;

    /** The Livewire component class, without the demo-only bits. */
    public static function backend(string $name): string
    {
        $class = Str::studly(Str::after($name, 'demo.'));
        $source = file_get_contents(__DIR__."/Livewire/{$class}.php");

        $source = preg_replace([
            '/^<\?php\s*/',
            '/^namespace [^;]+;\n+/m',
            '/^\s*use Concerns\\\\ResetsDemo;\n+/m',
        ], '', $source);

        // A long data: URI isn't worth reading.
        $source = preg_replace("/const PLACEHOLDER = .*?;\n/s", "const PLACEHOLDER = 'data:image/svg+xml,…'; // a grey silhouette\n", $source);

        return static::tidy($source);
    }

    /**
     * The view as you'd write it for one rendering mode: the shared markup (forms,
     * toasts) plus either the Blade (@foreach) or the Alpine (x-for) version.
     */
    public static function frontend(string $name, string $mode): ?string
    {
        $file = __DIR__.'/../resources/views/livewire/'.Str::after($name, 'demo.').'.blade.php';
        $view = file_get_contents($file);

        $slot = fn (string $slot) => preg_match('/<x-slot:'.$slot.'>\n(.*?)\n\s*<\/x-slot:'.$slot.'>/s', $view, $match) ? static::dedent($match[1]) : null;

        $own = $slot($mode);
        if ($own === null) {
            return null;
        }

        // Whatever sits directly in the card (forms, notices) is shared by both modes.
        preg_match('/<x-demo-card\b(?:[^>"]|"[^"]*")*>\n(.*)<\/x-demo-card>/s', $view, $card);
        $body = preg_replace('/^\s*<x-slot:(\w+)>.*?<\/x-slot:\1>\n?/ms', '', $card[1] ?? '');
        $shared = trim(static::dedent(rtrim($body)));

        $parts = array_filter([$shared ?: null, $own, $slot('footer')]);

        $code = static::wrap(static::tidy(implode("\n\n", $parts)));

        // The kanban's drag & drop helper lives in the page; show it too.
        $page = file_get_contents(__DIR__.'/../resources/views/demo.blade.php');
        if (str_contains($code, 'demoKanban(') && preg_match('/^( *)\/\/ Kanban drag.*?^\1\}$/ms', $page, $helper)) {
            $code .= "\n\n<script>\n".static::indent(static::dedent($helper[0]), 4)."\n</script>";
        }

        return $code;
    }

    protected static function indent(string $text, int $spaces): string
    {
        return preg_replace('/^(?=.)/m', str_repeat(' ', $spaces), $text);
    }

    protected static function tidy(string $source): string
    {
        $source = preg_replace('/\s+:?data-test="[^"]*"/', '', $source);
        $source = preg_replace('/^\s*<x-truth\b.*?\/>\n/m', '', $source);
        $source = preg_replace("/\n{3,}/", "\n\n", $source);

        return trim($source);
    }

    protected static function dedent(string $text): string
    {
        $lines = explode("\n", $text);
        $indent = collect($lines)->filter(fn ($line) => trim($line) !== '')
            ->map(fn ($line) => strlen($line) - strlen(ltrim($line)))
            ->min() ?? 0;

        return implode("\n", array_map(fn ($line) => substr($line, $indent), $lines));
    }

    /** Opening tags that were split by hand go back on one line, so wrap() treats all alike. */
    protected static function joinTags(string $source): string
    {
        $out = [];
        $open = null;

        foreach (explode("\n", $source) as $line) {
            if ($open !== null) {
                $open .= ' '.trim($line);
            } elseif (preg_match('/^\s*<[\w:.-]+\s/', $line)) {
                $open = $line;
            } else {
                $out[] = $line;
                continue;
            }

            // Still inside the tag while there's no ">" outside quotes.
            // (An attribute value still open at the end of the line doesn't count.)
            $unquoted = preg_replace(['/"[^"]*"|\'[^\']*\'/', '/["\'].*$/'], '', $open);
            if (str_contains($unquoted, '>')) {
                $out[] = $open;
                $open = null;
            }
        }

        if ($open !== null) {
            $out[] = $open;
        }

        return implode("\n", $out);
    }

    /** Puts every attribute of a too long opening tag on its own line. */
    protected static function wrap(string $source): string
    {
        return collect(explode("\n", static::joinTags($source)))->map(function ($line) {
            if (strlen($line) <= static::WIDTH || ! preg_match('/^(\s*)<([\w:.-]+)(\s.*)$/', $line, $match)) {
                return $line;
            }

            [, $indent, $tag, $rest] = $match;
            preg_match_all('/\s+([^\s=>"\']+(?:=(?:"[^"]*"|\'[^\']*\'))?)/A', $rest, $attributes);
            $consumed = implode('', $attributes[0]);
            $tail = substr($rest, strlen($consumed));

            if (! $attributes[1] || ! str_starts_with(ltrim($tail), '>') && ! str_starts_with(ltrim($tail), '/>')) {
                return $line;
            }

            $lines = [$indent.'<'.$tag];
            foreach ($attributes[1] as $attribute) {
                $lines[] = $indent.'    '.$attribute;
            }
            $lines[count($lines) - 1] .= ltrim($tail);

            return implode("\n", $lines);
        })->implode("\n");
    }
}
