// The "web server" of the static site, for the live examples only. The pages are
// plain files; Livewire's requests (updates, uploads, previews) and the uploaded
// avatars go to the PHP running in the tab that made them, which answers like a
// server would.
const BASE = new URL('./', self.registration.scope).pathname    // e.g. / or /docs/
const PHP_PATHS = /^(livewire-[^/]+\/(update|upload-file|preview-file)|demo\/avatars\/)/

self.addEventListener('install', () => self.skipWaiting())
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()))
// A page loaded with a hard reload isn't controlled; it asks to be claimed (boot.js).
self.addEventListener('message', event => {
    if (event.data?.type === 'claim') event.waitUntil(self.clients.claim())
})

self.addEventListener('fetch', event => {
    const url = new URL(event.request.url)
    if (url.origin !== location.origin || ! url.pathname.startsWith(BASE)) return
    if (! PHP_PATHS.test(url.pathname.slice(BASE.length))) return

    event.respondWith(serve(event, url))
})

async function serve(event, url) {
    const request = event.request
    const client = await self.clients.get(event.clientId)
    if (! client) return new Response('No page to run PHP in.', { status: 503 })

    const headers = Object.fromEntries(request.headers)
    // Laravel generates its URLs with this prefix (the demo trusts proxy headers).
    headers['x-forwarded-prefix'] = BASE.slice(0, -1)
    headers['x-forwarded-host'] = url.host
    headers['x-forwarded-proto'] = url.protocol.slice(0, -1)
    headers['x-forwarded-port'] = url.port || (url.protocol === 'https:' ? '443' : '80')

    const body = ['GET', 'HEAD'].includes(request.method) ? null : await request.arrayBuffer()
    const channel = new MessageChannel()
    const reply = new Promise(resolve => { channel.port1.onmessage = event => resolve(event.data) })

    client.postMessage({
        type: 'php-request',
        request: { method: request.method, url: url.pathname.slice(BASE.length - 1) + url.search, headers, body },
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
