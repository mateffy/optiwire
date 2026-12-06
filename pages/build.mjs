// Builds the static site into ../docs:
//
//   1. the demo/ Laravel app with its production dependencies, Optiwire copied in;
//   2. the playground (/) and the docs (/docs) pre-rendered to plain HTML by that app,
//      plus the two scripts they load (Livewire's and Optiwire's);
//   3. app.zip: the app and the database those pages were rendered from, which the
//      browser runs on PHP compiled to WebAssembly to drive the live examples;
//   4. src/boot.js (via Vite), which starts that PHP and routes Livewire's requests to it.
//
//   node build.mjs
//
// The site's address: STATIC_ORIGIN (https://optiwire.mateffy.org) and STATIC_BASE
// (/). To try a build locally, e.g. by serving the repository root:
//   STATIC_ORIGIN=http://127.0.0.1:8090 STATIC_BASE=/docs/ node build.mjs
import { execFileSync } from 'node:child_process'
import { createHash } from 'node:crypto'
import { cpSync, mkdirSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs'
import { dirname, join, relative } from 'node:path'
import { fileURLToPath } from 'node:url'
import { zipSync } from 'fflate'
import { build } from 'vite'

const here = dirname(fileURLToPath(import.meta.url))
const repo = join(here, '..')
const out = join(repo, 'docs')
const work = join(here, '.build')
const app = join(work, 'app')
const pkg = join(work, 'optiwire')
const origin = (process.env.STATIC_ORIGIN || 'https://optiwire.mateffy.org').replace(/\/$/, '')
const base = (process.env.STATIC_BASE || '/').replace(/\/?$/, '/')
const prefix = base.slice(0, -1)

const run = (command, args, cwd, env = {}) =>
    execFileSync(command, args, { cwd, stdio: ['ignore', 'inherit', 'inherit'], env: { ...process.env, ...env } })

rmSync(work, { recursive: true, force: true })

// ---- 1. The app -------------------------------------------------------------------

// The package, as Composer users get it (what .gitattributes doesn't export-ignore).
for (const entry of ['src', 'dist', 'config', 'resources', 'composer.json', 'LICENSE.md']) {
    cpSync(join(repo, entry), join(pkg, entry), { recursive: true })
}

// Every file git tracks in demo/ (no vendor, .env or local databases).
const tracked = execFileSync('git', ['ls-files', '-z', 'demo'], { cwd: repo }).toString().split('\0').filter(Boolean)
for (const file of tracked) {
    const target = join(app, relative('demo', file))
    mkdirSync(dirname(target), { recursive: true })
    cpSync(join(repo, file), target)
}

const composer = JSON.parse(readFileSync(join(app, 'composer.json'), 'utf8'))
composer.repositories = [{ type: 'path', url: pkg }]
writeFileSync(join(app, 'composer.json'), JSON.stringify(composer, null, 4))

const mirror = { COMPOSER_MIRROR_PATH_REPOS: '1' }
run('composer', ['update', 'mateffy/optiwire', '--no-dev', '--no-interaction', '--no-scripts', '--quiet'], app, mirror)
run('composer', ['install', '--no-dev', '--no-interaction', '--no-scripts', '--optimize-autoloader', '--classmap-authoritative', '--quiet'], app, mirror)

// One visitor in one browser tab: no per-visitor databases, and no CSRF check (see bootstrap/app.php).
const env = {
    APP_NAME: 'Optiwire',
    APP_ENV: 'production',
    APP_KEY: 'base64:T3B0aXdpcmUgc3RhdGljIGRlbW8sIG5vdCBhIHNlY3I=',
    APP_DEBUG: process.env.STATIC_DEBUG ? 'true' : 'false',   // STATIC_DEBUG=1 shows Laravel's error pages
    APP_URL: 'http://localhost',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: '/app/database/database.sqlite',
    SESSION_DRIVER: 'file',
    CACHE_STORE: 'file',
    QUEUE_CONNECTION: 'sync',
    LOG_CHANNEL: 'stderr',
    DEMO_ISOLATE: 'false',
    DEMO_STATIC: 'true',
}
writeFileSync(join(app, '.env'), Object.entries(env).map(([key, value]) => `${key}=${value}`).join('\n') + '\n')

// Locally, the database lives in the build folder; in the browser, at /app/database.
const database = join(app, 'database', 'database.sqlite')
const local = { DB_DATABASE: database }
writeFileSync(database, '')
run('php', ['artisan', 'package:discover', '--quiet'], app, local)
run('php', ['artisan', 'migrate', '--force', '--quiet'], app, local)

// ---- 2. Pre-rendered pages ----------------------------------------------------------

// Kept exactly as rendered: Livewire signs every component's snapshot (URLs included).
const render = path => execFileSync('php', [join(here, 'prerender.php'), app, path, origin, prefix], {
    env: { ...process.env, ...local },
    maxBuffer: 64 * 1024 * 1024,
})

// "/" seeds the playground's data, "/docs" the docs' (each route reseeds its own),
// so the database left behind is exactly what the two pages show.
const pages = { '/': render('/').toString(), '/docs': render('/docs').toString() }

// docs/ also holds a tracked document; everything else in it is generated.
mkdirSync(out, { recursive: true })
for (const name of readdirSync(out)) {
    if (! ['native-integration-examples.md', 'CNAME'].includes(name)) rmSync(join(out, name), { recursive: true, force: true })
}

// The scripts the pages load: Livewire's and Optiwire's, saved where the pages expect them.
for (const html of Object.values(pages)) {
    for (const [, src] of html.matchAll(/<script[^>]+src="([^"]+\/(?:livewire(?:\.min)?\.js|optiwire\.js))[^"]*"/g)) {
        const path = new URL(src, origin).pathname
        const target = join(out, path.slice(base.length))
        mkdirSync(dirname(target), { recursive: true })
        writeFileSync(target, render(path.slice(prefix.length)))
    }
}

// ---- 3. app.zip ---------------------------------------------------------------------

// Leave out what PHP never reads at runtime, to keep the download small.
const skip = /(^|\/)(tests?|Tests?|docs?|\.github|\.git)(\/|$)|\.(md|markdown|txt|dist|neon|xml)$|(^|\/)(phpunit|phpstan|psalm|\.editorconfig|\.gitattributes|\.gitignore)/
const files = {}
const walk = dir => {
    for (const name of readdirSync(dir)) {
        const path = join(dir, name)
        const rel = relative(app, path)
        if (statSync(path).isDirectory()) walk(path)
        else if (! (rel.startsWith('vendor/') && skip.test(rel)) && ! rel.startsWith('storage/')) files[rel] = readFileSync(path)
    }
}
walk(app)

const zip = zipSync(files, { level: 9 })
writeFileSync(join(out, 'app.zip'), zip)

// A new build gets a new URL, so browsers never run an app.zip from the cache that
// doesn't match the pages (see src/boot.js).
const version = createHash('sha256').update(zip).digest('hex').slice(0, 12)
console.log(`app.zip: ${Object.keys(files).length} files, ${(zip.length / 1024 / 1024).toFixed(1)} MB`)

// ---- 4. The boot script, and the pages ----------------------------------------------

await build({ configFile: join(here, 'vite.config.js'), logLevel: 'warn' })

const notice = readFileSync(join(here, 'src', 'notice.html'), 'utf8')
for (const [path, html] of Object.entries(pages)) {
    const page = html
        .replace('</head>', `    <script type="module" src="${base}assets/boot.js?v=${version}"></script>\n</head>`)
        .replace(/(<body[^>]*>)/, `$1\n${notice}`)   // the status chip; the notice itself is in the sidebars

    const target = join(out, path === '/' ? 'index.html' : path.slice(1) + '/index.html')
    mkdirSync(dirname(target), { recursive: true })
    writeFileSync(target, page)
}

console.log(`Built the static site for ${base} into docs/`)
