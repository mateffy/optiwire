// The static demo's page: starts PHP in a Web Worker, registers the service
// worker that routes the demo's requests to it, and shows the Laravel app in an
// iframe. The URL (?page=/docs) follows the page shown, so links can be shared.
const loader = document.querySelector('.loader')
const frame = document.querySelector('.app')
const fill = document.querySelector('.bar-fill')
const errorBox = document.querySelector('.error')
const steps = ['php', 'app', 'unpack', 'ready']

function show(step, done = 0, total = 0) {
    const index = steps.indexOf(step)
    document.querySelectorAll('.steps li').forEach((li, i) => {
        li.classList.toggle('is-done', i < index)
        li.classList.toggle('is-active', i === index)
    })
    const within = total ? Math.min(1, done / total) : 0
    fill.style.width = `${Math.round(((index + within) / steps.length) * 100)}%`
}

function fail(message) {
    errorBox.hidden = false
    errorBox.textContent = message
}

async function start() {
    if (! ('serviceWorker' in navigator)) {
        return fail('This browser can\'t run the demo (no service workers). Try a current Chrome, Firefox or Safari, or run it for real with the links above.')
    }

    const registration = await navigator.serviceWorker.register('./sw.js', { scope: './' })
    await navigator.serviceWorker.ready

    // Our id at the service worker: the demo's URLs carry it, so its requests reach this tab.
    const tab = await new Promise(resolve => {
        navigator.serviceWorker.addEventListener('message', function listen(event) {
            if (event.data?.type !== 'you-are') return
            navigator.serviceWorker.removeEventListener('message', listen)
            resolve(event.data.id)
        })
        registration.active.postMessage({ type: 'whoami' })
    })

    const php = new Worker(new URL('./php-worker.js', import.meta.url), { type: 'module' })

    await new Promise((resolve, reject) => {
        php.addEventListener('message', ({ data }) => {
            if (data.type === 'progress') show(data.step, data.done, data.total)
            if (data.type === 'progress' && data.step === 'ready') resolve()
            if (data.type === 'error') reject(new Error(data.message))
        })
        php.postMessage({ type: 'boot', appUrl: new URL('./app.zip', location.href).href })
    })

    // From the service worker to PHP and back: the reply goes straight to the service worker's port.
    navigator.serviceWorker.addEventListener('message', ({ data, ports }) => {
        if (data?.type !== 'php-request') return
        php.postMessage({ type: 'request', request: data.request }, [...ports, ...(data.request.body ? [data.request.body] : [])])
    })

    const base = new URL(`./app/~${tab}`, location.href)
    const page = new URLSearchParams(location.search).get('page') || '/'

    frame.addEventListener('load', () => follow(base))
    frame.src = base.href + (page.startsWith('/') ? page : '/' + page)
}

// Keeps the address bar and title in step with the demo, and opens outside links
// (GitHub, the Codespaces button) in the whole window instead of the frame.
function follow(base) {
    loader.hidden = true
    frame.hidden = false

    const inner = frame.contentWindow.location
    const page = inner.pathname.slice(base.pathname.length) || '/'
    const url = new URL(location.href)
    if (page === '/') url.searchParams.delete('page')
    else url.searchParams.set('page', page)
    url.hash = inner.hash
    history.replaceState(null, '', url)
    document.title = frame.contentDocument.title || document.title

    frame.contentDocument.addEventListener('click', event => {
        const link = event.target.closest?.('a[href]')
        if (link && new URL(link.href).origin !== location.origin) link.target = '_top'
    }, true)

    frame.contentWindow.addEventListener('hashchange', () => follow(base))
}

show('php')
start().catch(error => fail(`The demo couldn't start: ${error.message}`))
