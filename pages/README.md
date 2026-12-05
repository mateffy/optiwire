# Static demo (GitHub Pages)

The Optiwire playground and docs as a static site. The pages are plain HTML,
readable the moment they load. Only the live examples need a server, and they get
one: the real [`demo/`](../demo) Laravel app, running in the visitor's browser on
PHP 8.4 compiled to WebAssembly ([php-wasm](https://github.com/WordPress/wordpress-playground)).
Livewire, Blade, Optiwire and SQLite all behave exactly as on a server.

## How it works

- **Build time** (`build.mjs`): the demo app renders `/` and `/docs` to HTML
  (`prerender.php`), with the site's real address, and those pages are saved as they
  are. Livewire signs every component's snapshot, so the HTML isn't rewritten. The app,
  plus the database the pages were rendered from, is packed into `app.zip`.
- **In the browser** (`src/boot.js`): the page shows at once. Meanwhile a Web Worker
  (`src/php-worker.js`) downloads PHP and `app.zip` and boots Laravel; a chip in the
  corner shows the progress.
- **Requests**: a service worker (`public/sw.js`) hands Livewire's requests (updates,
  uploads, previews) and the uploaded avatars to the PHP in that tab. Laravel builds
  its URLs under the site's path because the service worker sends `X-Forwarded-Prefix`
  and the demo trusts proxy headers.
- **Clicks before PHP is ready** show their optimistic update at once and are sent as
  soon as PHP runs.
- **CSRF**: the pre-rendered pages carry a token from the build, which no in-browser
  session knows. With `DEMO_STATIC=true` (only in this build) the demo turns the
  check off; there's no server to protect.
- Each page load starts PHP with fresh data, like the server version, which reseeds on
  every page load.

## Build

```bash
cd pages
npm ci
npm run build   # needs PHP 8.4 and Composer; writes the site to ../docs
```

It builds for `https://mateffy.github.io/optiwire/`. To try a build locally, serve the
repository root and build for that address instead:

```bash
STATIC_ORIGIN=http://127.0.0.1:8090 STATIC_BASE=/docs/ node build.mjs
python3 -m http.server 8090   # in the repository root, then open http://127.0.0.1:8090/docs/
```

`STATIC_DEBUG=1` turns on Laravel's error pages in the browser.

CI (`.github/workflows/pages.yml`) builds and publishes the site on every push to
`main` that touches the demo or the package. The build output isn't committed: the
PHP runtime alone is about 40 MB.
