{{-- Only in the static build (GitHub Pages), where PHP runs in the browser. --}}
@if (config('demo.static'))
    <section {{ $attributes->class('static-notice') }} role="note" data-test="static-notice">
        <h3>🧪 Static demo</h3>
        <p>The live examples run the real Laravel app in your browser, on PHP compiled to WebAssembly.</p>
        <p class="static-notice-links">
            <span>Run it for real:</span>
            <a class="btn small" href="https://github.com/mateffy/optiwire" target="_blank" rel="noopener">GitHub</a>
            <a class="btn small" href="https://codespaces.new/mateffy/optiwire?quickstart=1" target="_blank" rel="noopener">Codespaces</a>
        </p>
    </section>
@endif
