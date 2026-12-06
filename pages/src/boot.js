// Brings the pre-rendered pages to life. The HTML, the headers and the docs are all
// there already; this starts PHP (compiled to WebAssembly) in a Web Worker with the
// demo app, and registers the service worker that hands Livewire's requests to it.
// Requests made before PHP is up wait for it: their optimistic updates show at once.
const base = new URL('../', import.meta.url)                 // assets/boot.js → the site root
const version = new URL(import.meta.url).searchParams.get('v') ?? ''   // the build, see build.mjs
const PHP_PATHS = /^(livewire-[^/]+\/(update|upload-file|preview-file)|demo\/avatars\/)/

const status = document.createElement('div')
status.className = 'static-status'
status.setAttribute('role', 'status')
status.innerHTML = '<span class="dot"></span><span class="label">Live examples: starting PHP… <small></small></span>'
document.body.append(status)

const label = status.querySelector('.label')
const detail = status.querySelector('small')

function show(text, state = '') {
    status.className = 'static-status ' + state
    label.firstChild.textContent = text + ' '
    detail.textContent = ''
}

let resolveReady, rejectReady
const ready = new Promise((resolve, reject) => { resolveReady = resolve; rejectReady = reject })
ready.catch(() => {})

// Outermost fetch wrapper: Livewire's requests to PHP wait until PHP is running.
const original = window.fetch
window.fetch = async (input, init) => {
    const url = new URL(typeof input === 'string' ? input : input.url, location.href)
    if (url.origin === location.origin && url.pathname.startsWith(base.pathname) && PHP_PATHS.test(url.pathname.slice(base.pathname.length))) {
        await ready
    }
    return original(input, init)
}

async function start() {
    if (! ('serviceWorker' in navigator)) throw new Error('this browser has no service workers')

    await navigator.serviceWorker.register(new URL('sw.js', base), { scope: base.pathname })
    const registration = await navigator.serviceWorker.ready

    // The first visit, or a hard reload (which skips the service worker on purpose):
    // the page isn't controlled yet. The worker claims it on its first activation;
    // after a hard reload it's long active, so ask it to claim this page now.
    if (! navigator.serviceWorker.controller) {
        const controlled = new Promise(resolve => navigator.serviceWorker.addEventListener('controllerchange', resolve, { once: true }))
        registration.active?.postMessage({ type: 'claim' })
        const timeout = new Promise((resolve, reject) => setTimeout(() => reject(new Error('the service worker did not take over, please reload the page')), 5000))
        await Promise.race([controlled, timeout])
    }

    const php = new Worker(new URL('./php-worker.js', import.meta.url), { type: 'module' })

    // From the service worker to PHP; PHP answers straight to the service worker's port.
    navigator.serviceWorker.addEventListener('message', ({ data, ports }) => {
        if (data?.type !== 'php-request') return
        php.postMessage({ type: 'request', request: data.request }, [...ports, ...(data.request.body ? [data.request.body] : [])])
    })

    await new Promise((resolve, reject) => {
        php.addEventListener('message', ({ data }) => {
            if (data.type === 'progress' && data.total) {
                detail.textContent = Math.round((data.done / data.total) * 100) + '%'
            }
            if (data.type === 'progress' && data.step === 'unpack') show('Live examples: unpacking Laravel…')
            if (data.type === 'progress' && data.step === 'ready') resolve()
            if (data.type === 'error') reject(new Error(data.message))
        })
        php.postMessage({ type: 'boot', appUrl: new URL(`app.zip?v=${version}`, base).href })
    })
}

start().then(() => {
    resolveReady()
    show('Live examples ready', 'is-ready')
    setTimeout(() => status.classList.add('is-gone'), 2500)
}).catch(error => {
    rejectReady(error)
    show(`Live examples unavailable: ${error.message}.`, 'is-error')
})
