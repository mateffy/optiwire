// Runs the demo/ Laravel app on PHP 8.4, compiled to WebAssembly, inside this
// Web Worker. The page relays the live examples' HTTP requests to it (from the
// service worker) and gets PHP's responses back: the same Laravel, Livewire and
// Blade as on a server.
import { loadWebRuntime } from '@php-wasm/web'
import { PHP, PHPRequestHandler } from '@php-wasm/universal'
import { unzipSync } from 'fflate'

let handler = null

// Requests can arrive before PHP is up (an upload started right away): they wait.
let booted
const running = new Promise(resolve => { booted = resolve })

const progress = (step, done = 0, total = 0) => postMessage({ type: 'progress', step, done, total })

async function download(url, step) {
    const response = await fetch(url)
    if (! response.ok) throw new Error(`Could not download ${url} (${response.status})`)

    const total = Number(response.headers.get('content-length')) || 0
    const reader = response.body.getReader()
    const chunks = []
    let done = 0

    for (;;) {
        const { value, done: finished } = await reader.read()
        if (finished) break
        chunks.push(value)
        done += value.length
        progress(step, done, total)
    }

    const bytes = new Uint8Array(done)
    let offset = 0
    for (const chunk of chunks) {
        bytes.set(chunk, offset)
        offset += chunk.length
    }

    return bytes
}

async function boot({ appUrl }) {
    progress('php')
    const app = download(appUrl, 'app')
    const php = new PHP(await loadWebRuntime('8.4'))

    const files = unzipSync(await app)
    progress('unpack')

    for (const [path, data] of Object.entries(files)) {
        if (path.endsWith('/')) continue
        php.mkdirTree('/app/' + path.split('/').slice(0, -1).join('/'))
        php.writeFile('/app/' + path, data)
    }

    // Laravel needs these to exist; the build leaves them empty.
    for (const dir of ['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/app/private', 'storage/logs']) {
        php.mkdirTree('/app/' + dir)
    }

    handler = new PHPRequestHandler({
        php,
        documentRoot: '/app/public',
        absoluteUrl: 'http://localhost',
        // Like a web server's rewrite to index.php: anything that isn't a file goes to Laravel.
        getFileNotFoundAction: () => ({ type: 'internal-redirect', uri: '/index.php' }),
    })

    booted()
    progress('ready')
}

async function request({ method, url, headers, body }) {
    await running

    const response = await handler.request({
        method,
        url,
        headers,
        body: body ? new Uint8Array(body) : undefined,
    })

    return {
        status: response.httpStatusCode,
        headers: response.headers,
        body: response.bytes,
    }
}

addEventListener('message', async ({ data, ports }) => {
    if (data.type === 'boot') {
        try {
            await boot(data)
        } catch (error) {
            postMessage({ type: 'error', message: String(error?.message ?? error) })
        }
    }

    if (data.type === 'request') {
        const [port] = ports
        try {
            const response = await request(data.request)
            port.postMessage(response, [response.body.buffer])
        } catch (error) {
            port.postMessage({ status: 500, headers: {}, error: String(error?.message ?? error) })
        }
    }
})
