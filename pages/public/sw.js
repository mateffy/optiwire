// The "web server" of the static demo. Requests from the demo iframe (pages,
// Livewire updates, uploads, images) go to app/~<tab>/…, where <tab> is the id
// of the browser tab running PHP in a Web Worker. This hands each request to
// that tab, which answers with PHP's response.
const APP = new URL('app/', self.registration.scope).pathname   // e.g. /optiwire/app/

self.addEventListener('install', () => self.skipWaiting())
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()))

// The shell page asks which client id it has: that's its <tab>.
self.addEventListener('message', event => {
    if (event.data?.type === 'whoami') event.source.postMessage({ type: 'you-are', id: event.source.id })
})

self.addEventListener('fetch', event => {
    const url = new URL(event.request.url)
    if (url.origin === location.origin && url.pathname.startsWith(APP)) event.respondWith(serve(event.request, url))
})

async function serve(request, url) {
    const [, tab = '', ...rest] = url.pathname.slice(APP.length - 1).split('/')
    const client = tab.startsWith('~') ? await self.clients.get(tab.slice(1)) : null

    // Opened on its own (a shared link, a new tab): start the demo with that page.
    if (! client) {
        const page = '/' + rest.join('/') + url.search
        return request.mode === 'navigate'
            ? Response.redirect(new URL('./?page=' + encodeURIComponent(page), self.registration.scope).href, 302)
            : new Response('The demo is not running in this tab.', { status: 503 })
    }

    const headers = Object.fromEntries(request.headers)
    // Laravel generates its links with this prefix (it trusts the proxy headers).
    headers['x-forwarded-prefix'] = APP + tab
    headers['x-forwarded-host'] = url.host
    headers['x-forwarded-proto'] = url.protocol.slice(0, -1)
    headers['x-forwarded-port'] = url.port || (url.protocol === 'https:' ? '443' : '80')

    const body = ['GET', 'HEAD'].includes(request.method) ? null : await request.arrayBuffer()
    const channel = new MessageChannel()
    const reply = new Promise(resolve => { channel.port1.onmessage = event => resolve(event.data) })

    client.postMessage({
        type: 'php-request',
        request: { method: request.method, url: '/' + rest.join('/') + url.search, headers, body },
    }, [channel.port2, ...(body ? [body] : [])])

    const response = await reply
    if (response.error) return new Response(response.error, { status: 500 })

    const responseHeaders = new Headers()
    for (const [name, values] of Object.entries(response.headers ?? {})) {
        // PHP keeps the session cookie itself; the browser doesn't need it.
        if (name.toLowerCase() === 'set-cookie') continue
        for (const value of [].concat(values)) responseHeaders.append(name, value)
    }

    return new Response([101, 204, 205, 304].includes(response.status) ? null : response.body, {
        status: response.status,
        headers: responseHeaders,
    })
}
