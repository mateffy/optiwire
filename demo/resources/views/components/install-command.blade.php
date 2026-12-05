{{-- A copyable install command. --}}
<div {{ $attributes->class('install') }} x-data="{ copied: false }">
    <code><span>$</span> composer require mateffy/optiwire:dev-main</code>
    <button type="button" class="btn small" data-test="copy-install"
            @click="navigator.clipboard?.writeText('composer require mateffy/optiwire:dev-main'); copied = true; setTimeout(() => copied = false, 1500)"
            x-text="copied ? 'copied!' : 'copy'">copy</button>
</div>
