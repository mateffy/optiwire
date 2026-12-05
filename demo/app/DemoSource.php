<?php

namespace App;

use Illuminate\Support\Str;

/**
 * The source shown in each demo card's code panel, read from the real files so
 * it can never drift from what's running. Demo plumbing (the reset trait,
 * data-test hooks, the state readouts) is stripped, long tags are wrapped.
 */
class DemoSource
{
    const WIDTH = 80;

    /** One attribute: a name (which may hold a Blade call like @checked($task->done)) and an optional quoted value. */
    const ATTRIBUTE = '/\s+((?:[^\s=>"\'(]|\((?:[^()]|\([^()]*\))*\))+(?:=(?:"[^"]*"|\'[^\']*\'))?)/A';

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
    /** @return array<int, string> one entry per line, a whole opening tag counting as one */
    protected static function joinTags(string $source): array
    {
        $out = [];
        $open = null;

        foreach (explode("\n", $source) as $line) {
            if ($open !== null) {
                // Inside a quoted value the line break is kept: long Alpine expressions
                // can be written over several lines.
                $open .= static::scan($open)['quoted'] ? "\n".$line : ' '.trim($line);
            } elseif (preg_match('/^\s*<[\w:.-]+\s/', $line)) {
                $open = $line;
            } else {
                $out[] = $line;
                continue;
            }

            // Still inside the tag while there's no ">" outside quotes and parentheses:
            // @checked($task->done) isn't the end of the tag.
            if (static::scan($open)['end'] !== null) {
                $out[] = $open;
                $open = null;
            }
        }

        if ($open !== null) {
            $out[] = $open;
        }

        return $out;
    }

    /** An attribute on its own line; a value written over several lines keeps its shape. */
    protected static function attributeLines(string $attribute, string $indent): string
    {
        $lines = explode("\n", $attribute);
        $rest = array_slice($lines, 1);

        if (! $rest) {
            return $indent.$attribute;
        }

        return $indent.$lines[0]."\n".static::indent(static::dedent(implode("\n", $rest)), strlen($indent));
    }

    /**
     * Reads an opening tag: where it ends (the first ">" outside quotes and parentheses,
     * so @checked($task->done) doesn't end it), and whether a quoted value is still open.
     *
     * @return array{end: ?int, quoted: bool}
     */
    protected static function scan(string $tag): array
    {
        $quote = null;
        $depth = 0;

        for ($i = 0; $i < strlen($tag); $i++) {
            $char = $tag[$i];

            if ($quote !== null) {
                $quote = $char === $quote ? null : $quote;
            } elseif ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth = max(0, $depth - 1);
            } elseif ($char === '>' && $depth === 0) {
                return ['end' => $i, 'quoted' => false];
            }
        }

        return ['end' => null, 'quoted' => $quote !== null];
    }

    /**
     * Tags with three or more attributes, or tags too long for one line, get one
     * attribute per line. Inline content after the tag moves below the attributes:
     *
     *     <button
     *         wire:click="save"
     *         class="btn"
     *     >Save</button>
     *
     *     <div
     *         class="board"
     *         x-data="demoKanban($wire, @js($columns))"
     *     >
     *         @foreach ($columns as $column => $label)
     */
    protected static function wrap(string $source): string
    {
        return collect(static::joinTags($source))->map(function ($line) {
            if (! preg_match('/^(\s*)<([\w:.-]+)(\s.*)$/s', $line, $match)) {
                return $line;
            }

            [, $indent, $tag, $rest] = $match;
            preg_match_all(static::ATTRIBUTE, $rest, $attributes);
            $tail = ltrim(substr($rest, strlen(implode('', $attributes[0]))));
            $count = count($attributes[1]);

            $width = max(array_map('strlen', explode("\n", $line)));

            if ($count < 2 || ! preg_match('#^/?>#', $tail) || ($count < 3 && $width <= static::WIDTH && ! str_contains($line, "\n"))) {
                return $line;
            }

            $lines = [$indent.'<'.$tag];
            foreach ($attributes[1] as $attribute) {
                $lines[] = static::attributeLines($attribute, $indent.'    ');
            }

            // The ">" gets a line of its own, so the children don't line up with the attributes.
            if ($tail === '>' || $tail === '/>') {
                $lines[] = $indent.$tail;
            } elseif (preg_match('#^>(.*)(</'.preg_quote($tag, '#').'>)$#s', $tail, $parts) && (str_contains($parts[1], '<') || strlen($indent.$tail) > static::WIDTH)) {
                // Nested markup goes on its own line, between the tag and its end.
                $lines[] = $indent.'>';
                $lines[] = $indent.'    '.trim($parts[1]);
                $lines[] = $indent.$parts[2];
            } else {
                $lines[] = $indent.$tail;
            }

            return implode("\n", $lines);
        })->implode("\n");
    }
}
