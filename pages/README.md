# Static demo (GitHub Pages)

The Optiwire playground and docs as a static site, with nothing faked: the real
[`demo/`](../demo) Laravel app runs in the visitor's browser, on PHP 8.4 compiled to
WebAssembly ([php-wasm](https://github.com/WordPress/wordpress-playground)). Livewire,
Blade, Optiwire and SQLite all run exactly as they do on a server.

## How it works

- `index.html` (the shell) shows a loading screen and starts PHP in a Web Worker
  (`src/php-worker.js`), which unpacks `app.zip`: the demo app with its production
  dependencies and a seeded SQLite database.
- The app is shown in an iframe at `app/~<tab>/…`. A service worker (`public/sw.js`)
  hands every request from it (pages, Livewire updates, uploads, images) to the PHP
  of that browser tab, and returns PHP's response. Each tab has its own PHP and data.
- Laravel serves the app under that sub-path because the service worker sends
  `X-Forwarded-Prefix` and the demo trusts proxy headers.
- The address bar follows the page shown (`?page=/docs`), so links can be shared.
  `404.html` sends deep links into the app back through the shell.

## Build

```bash
cd pages
npm ci
npm run build   # needs PHP 8.4 and Composer; writes the site to ../docs
```

`build-app.mjs` packs the app into `public/app.zip`, then Vite builds the shell into
`docs/`. Serve `docs/` with any static server to try it (service workers need
`localhost` or HTTPS).

CI (`.github/workflows/pages.yml`) builds and publishes it on every push to `main`
that touches the demo or the package. The build output is not committed: the
PHP runtime alone is about 40 MB.
