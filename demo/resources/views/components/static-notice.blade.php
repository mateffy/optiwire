{{-- Only in the static build (GitHub Pages), where PHP runs in the browser. --}}
@if (config('demo.static'))
    <section {{ $attributes->class('static-notice') }} role="note" data-test="static-notice">
        <h3>🧪 Real Laravel, in your browser</h3>
        <p>Every demo on this site runs the real Laravel and Livewire code, on PHP compiled to WebAssembly, right here in your browser. No server involved.</p>
        <p class="static-notice-links">
            <span>Run it on a server:</span>
            <a class="btn small" href="https://github.com/mateffy/optiwire" target="_blank" rel="noopener">GitHub</a>
            <a class="btn small" href="https://codespaces.new/mateffy/optiwire?quickstart=1" target="_blank" rel="noopener">Codespaces</a>
        </p>
    </section>
@endif
