@props(['lang' => 'php', 'file' => null])

@php
    // Slot content is written inside @verbatim, so it arrives as raw source.
    // Blade trims the first line's indentation, so measure the others.
    $lines = explode("\n", trim((string) $slot, "\n"));
    $indent = collect(array_slice($lines, 1))->filter(fn ($line) => trim($line) !== '')->map(fn ($line) => strlen($line) - strlen(ltrim($line)))->min() ?? 0;
    $code = rtrim(implode("\n", array_map(fn ($line) => substr($line, min($indent, strlen($line) - strlen(ltrim($line)))), $lines)));
@endphp

<div class="snippet">
    @if ($file)
        <div class="code-tabs"><span class="code-tab is-on">{{ $file }}</span></div>
    @endif
    <pre class="code"><code data-lang="{{ $lang }}">{{ $code }}</code></pre>
</div>
