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

    /**
     * The tabs of a code panel: label => [language, source]. Components passed as
     * $also (a badge listening to the list) get their own tabs, prefixed by name.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function sources(string $name, array $also = []): array
    {
        $tabs = static::tabs($name, $also ? static::label($name).' · ' : '');

        foreach ($also as $other) {
            $tabs += static::tabs($other, static::label($other).' · ');
        }

        return $tabs;
    }

    /** Whether the Blade and the Alpine version render a loop. */
    public static function loops(?string $name): array
    {
        return [
            'blade' => $name !== null && str_contains(static::frontend($name, 'blade') ?? '', '@foreach'),
            'alpine' => $name !== null && str_contains(static::frontend($name, 'alpine') ?? '', 'x-for'),
        ];
    }

    protected static function tabs(string $name, string $prefix): array
    {
        $alpine = static::frontend($name, 'alpine');

        return array_filter([
            $prefix.'Backend' => ['php', static::backend($name)],
            $prefix.($alpine === null ? 'Frontend' : 'Frontend · Blade') => ['blade', static::frontend($name, 'blade')],
            $prefix.'Frontend · Alpine' => ['blade', $alpine],
        ], fn ($source) => $source[1] !== null);
    }

    protected static function label(string $name): string
    {
        return Str::headline(Str::afterLast($name, '.'));
    }

    /** The Livewire component class, without the demo-only bits. */
    public static function backend(string $name): string
    {
        $class = collect(explode('.', Str::after($name, 'demo.')))->map(fn ($part) => Str::studly($part))->implode('/');
        $source = file_get_contents(__DIR__."/Livewire/{$class}.php");

        $source = preg_replace([
            '/^<\?php\s*/',
            '/^namespace [^;]+;\n+/m',
            '/^use [^;]*\bResetsDemo;\n/m',
            '/^\s+use (Concerns\\\\)?ResetsDemo;\n+/m',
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
        $file = __DIR__.'/../resources/views/livewire/'.str_replace('.', '/', Str::after($name, 'demo.')).'.blade.php';
        $view = file_get_contents($file);

        $slot = fn (string $slot) => preg_match('/<x-slot:'.$slot.'>\n(.*?)\n\s*<\/x-slot:'.$slot.'>/s', $view, $match) ? static::dedent($match[1]) : null;

        // Views without a Blade and an Alpine version are shown whole, as the Blade tab.
        $own = $slot($mode);
        $split = $slot('blade') !== null || $slot('alpine') !== null;
        if ($own === null && ($split || $mode !== 'blade')) {
            return null;
        }

        // Whatever sits directly in the card (forms, notices) is shared by both modes.
        preg_match('/<x-(demo-card|docs-demo)\b(?:[^>"]|"[^"]*")*>\n(.*)<\/x-\1>/s', $view, $card);
        // A view without a card (a badge) is shown as it is.
        $body = isset($card[2]) ? preg_replace('/^\s*<x-slot:(\w+)>.*?<\/x-slot:\1>\n?/ms', '', $card[2]) : $view;
        $shared = trim(static::dedent(rtrim($body)));

        $parts = array_filter([$shared ?: null, $own, $slot('footer')]);

        $code = static::wrap(static::tidy(implode("\n\n", $parts)));

        // The kanban's drag & drop helper lives in the page; show it too.
        $page = file_get_contents(__DIR__.'/../resources/views/components/layout.blade.php');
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
