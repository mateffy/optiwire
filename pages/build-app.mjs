// Packs the demo/ Laravel app into public/app.zip for the static build: the files
// git tracks, the production dependencies (with Optiwire copied in from this
// repository), a ready-made SQLite database and an .env for running in the browser.
//
//   node build-app.mjs
import { execFileSync } from 'node:child_process'
import { cpSync, existsSync, mkdirSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs'
import { dirname, join, relative } from 'node:path'
import { fileURLToPath } from 'node:url'
import { zipSync } from 'fflate'

const here = dirname(fileURLToPath(import.meta.url))
const repo = join(here, '..')
const work = join(here, '.build')
const app = join(work, 'app')
const pkg = join(work, 'optiwire')

const run = (command, args, cwd, env = {}) =>
    execFileSync(command, args, { cwd, stdio: ['ignore', 'inherit', 'inherit'], env: { ...process.env, ...env } })

rmSync(work, { recursive: true, force: true })

// 1. The package, as Composer users get it (what .gitattributes doesn't export-ignore).
for (const entry of ['src', 'dist', 'config', 'resources', 'composer.json', 'LICENSE.md']) {
    cpSync(join(repo, entry), join(pkg, entry), { recursive: true })
}

// 2. The demo app: every file git tracks (no vendor, .env or local databases).
const tracked = execFileSync('git', ['ls-files', '-z', 'demo'], { cwd: repo }).toString().split('\0').filter(Boolean)
for (const file of tracked) {
    const target = join(app, relative('demo', file))
    mkdirSync(dirname(target), { recursive: true })
    cpSync(join(repo, file), target)
}

const composer = JSON.parse(readFileSync(join(app, 'composer.json'), 'utf8'))
composer.repositories = [{ type: 'path', url: pkg }]
writeFileSync(join(app, 'composer.json'), JSON.stringify(composer, null, 4))

run('composer', ['update', 'mateffy/optiwire', '--no-dev', '--no-interaction', '--no-scripts', '--quiet'], app, { COMPOSER_MIRROR_PATH_REPOS: '1' })
run('composer', ['install', '--no-dev', '--no-interaction', '--no-scripts', '--optimize-autoloader', '--classmap-authoritative', '--quiet'], app, { COMPOSER_MIRROR_PATH_REPOS: '1' })

// 3. Configuration for one visitor in one browser tab: no per-visitor databases needed.
writeFileSync(join(app, '.env'), [
    'APP_NAME=Optiwire',
    'APP_ENV=production',
    'APP_KEY=base64:T3B0aXdpcmUgc3RhdGljIGRlbW8sIG5vdCBhIHNlY3I=',
    'APP_DEBUG=false',
    'APP_URL=http://localhost',
    'DB_CONNECTION=sqlite',
    'DB_DATABASE=/app/database/database.sqlite',
    'SESSION_DRIVER=file',
    'CACHE_STORE=file',
    'QUEUE_CONNECTION=sync',
    'LOG_CHANNEL=stderr',
    'DEMO_ISOLATE=false',
    '',
].join('\n'))

// 4. A migrated, seeded database, built with the local PHP (SQLite files are portable).
const database = join(app, 'database', 'database.sqlite')
writeFileSync(database, '')
run('php', ['artisan', 'package:discover', '--quiet'], app)
run('php', ['artisan', 'migrate', '--force', '--seed', '--quiet'], app, { DB_DATABASE: database })
run('php', ['artisan', 'db:seed', '--class=Database\\Seeders\\DocsSeeder', '--force', '--quiet'], app, { DB_DATABASE: database })

// 5. Leave out what PHP never reads at runtime, to keep the download small.
const skip = /(^|\/)(tests?|Tests?|docs?|\.github|\.git)(\/|$)|\.(md|markdown|txt|dist|neon|xml)$|(^|\/)(phpunit|phpstan|psalm|\.editorconfig|\.gitattributes|\.gitignore)/
const files = {}
const walk = dir => {
    for (const name of readdirSync(dir)) {
        const path = join(dir, name)
        const rel = relative(app, path)
        if (statSync(path).isDirectory()) walk(path)
        else if (! (rel.startsWith('vendor/') && skip.test(rel)) && ! rel.startsWith('storage/logs/')) files[rel] = readFileSync(path)
    }
}
walk(app)

mkdirSync(join(here, 'public'), { recursive: true })
const zip = zipSync(files, { level: 9 })
writeFileSync(join(here, 'public', 'app.zip'), zip)

console.log(`app.zip: ${Object.keys(files).length} files, ${(zip.length / 1024 / 1024).toFixed(1)} MB`)
