@props(['title' => 'Optiwire'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <meta name="description" content="Optiwire adds optimistic UI to Laravel Livewire: instant updates, automatic rollback, undo and retry, with the server as the source of truth.">

    <script>
        // Simulated network. Wraps fetch() for Livewire's update requests only.
        (function () {
            let storageKey = 'optimistic-demo-network'
            let defaults = { latency: 800, jitter: 0, mode: 'normal', once: true, failRate: 0 }
            let saved = {}
            try { saved = JSON.parse(localStorage.getItem(storageKey) || '{}') } catch (e) {}

            let settings = Object.assign({}, defaults, saved)
            let original = window.fetch.bind(window)
            let hung = []
            let counter = 0
            let sleep = ms => new Promise(resolve => setTimeout(resolve, ms))

            let save = () => {
                try { localStorage.setItem(storageKey, JSON.stringify(settings)) } catch (e) {}
                window.dispatchEvent(new CustomEvent('demo-network:change'))
            }

            let record = (request, patch) => {
                Object.assign(request, patch)
                window.dispatchEvent(new CustomEvent('demo-network:request', { detail: request }))
            }

            window.demoNetwork = {
                defaults,
                get settings() { return settings },
                set(patch) { Object.assign(settings, patch); save() },
                reset() { settings = Object.assign({}, defaults); save() },
                releaseHung() { hung.splice(0).forEach(release => release()) },
                get hungCount() { return hung.length },
                requests: [],
            }

            window.fetch = async function (input, init = {}) {
                let url = typeof input === 'string' ? input : input.url
                let method = String(init.method || 'GET').toUpperCase()

                if (method !== 'POST' || ! /\/update(\?|$)/.test(url)) return original(input, init)

                let mode = settings.mode
                if (mode === 'normal' && settings.failRate > 0 && Math.random() * 100 < settings.failRate) mode = 'offline'
                if (settings.once && settings.mode !== 'normal') window.demoNetwork.set({ mode: 'normal' })

                let request = { id: ++counter, mode, startedAt: Date.now(), status: 'sending' }
                window.demoNetwork.requests.unshift(request)
                record(request, {})

                let delay = Number(settings.latency) + Math.random() * Number(settings.jitter)
                await sleep(delay / 2)

                if (mode === 'offline') {
                    record(request, { status: 'dropped' })
                    throw new TypeError('Failed to fetch (simulated: request dropped before reaching the server)')
                }

                if (mode === 'error') {
                    await sleep(delay / 2)
                    record(request, { status: '500' })
                    return new Response('<h1>Simulated server error</h1>', { status: 500, headers: { 'Content-Type': 'text/html' } })
                }

                if (mode === 'hang') {
                    record(request, { status: 'hanging' })
                    await new Promise(resolve => hung.push(resolve))
                    record(request, { status: 'dropped' })
                    throw new TypeError('Failed to fetch (simulated: hung request released)')
                }

                let response = await original(input, init)
                await sleep(delay / 2)

                if (mode === 'lost') {
                    record(request, { status: 'lost' })
                    throw new TypeError('Failed to fetch (simulated: server handled it, response lost)')
                }

                record(request, { status: String(response.status) })
                return response
            }
        })()

        function demoPhase(entry) {
            if (entry.status === 'failed') return 'failed'
            if (entry.status === 'awaiting') return 'awaiting listener'
            if (entry.gates.includes('undo')) return 'undo window'
            if (entry.gates.length) return 'waiting'
            if (entry.linked) return 'linked'
            return entry.sent ? 'in flight' : 'queued'
        }

        // Kanban drag & drop (example 7), shared by the Blade and the Alpine
        // board. A drop sends the position halfway between its new neighbours.
        function demoKanban(wire, columns) {
            return {
                order: Object.keys(columns),
                labels: columns,
                dragging: null,
                over: null,

                step(column, by) {
                    return this.order[this.order.indexOf(column) + by] ?? null
                },

                start(event, id) {
                    this.dragging = id
                    event.dataTransfer.effectAllowed = 'move'
                    event.dataTransfer.setData('text/plain', id)
                },

                end() {
                    this.dragging = null
                    this.over = null
                },

                // The visible cards of a column, minus the dragged one, top to bottom.
                rows(list) {
                    return [...list.children].filter(row => row.matches('li')
                        && row.offsetParent !== null
                        && row.dataset.id !== this.dragging)
                },

                // How many cards are above the pointer.
                indexAt(event, list) {
                    return this.rows(list).filter(row => {
                        let box = row.getBoundingClientRect()
                        return box.top + box.height / 2 < event.clientY
                    }).length
                },

                hover(event, column, list) {
                    let rows = this.rows(list)
                    let index = this.indexAt(event, list)
                    let last = rows.at(-1)

                    // Rows and the line are both positioned relative to the column.
                    let y = rows[index] ? rows[index].offsetTop - 6
                        : last ? last.offsetTop + last.offsetHeight + 4
                        : list.offsetTop + 4

                    this.over = { column, index, y }
                },

                leave(event, el) {
                    if (! el.contains(event.relatedTarget)) this.over = null
                },

                drop(event, column, list) {
                    let id = this.dragging || event.dataTransfer.getData('text/plain')
                    let index = this.indexAt(event, list)
                    this.end()

                    let card = wire.cards.find(card => card.id === id)
                    if (! card) return

                    let siblings = wire.cards
                        .filter(other => other.column === column && other.id !== id)
                        .sort((a, b) => a.position - b.position)
                    let before = siblings[index - 1]
                    let after = siblings[index]

                    // Dropped where it already is: nothing to do.
                    let stays = card.column === column
                        && (! before || before.position < card.position)
                        && (! after || card.position < after.position)
                    if (stays) return

                    let position = before && after ? (before.position + after.position) / 2
                        : before ? before.position + 1
                        : after ? after.position - 1
                        : 1

                    // Failures show inline, on the card.
                    wire.moveCard(id, column, position).catch(() => {})
                },
            }
        }

        function demoCall(entry) {
            return entry.method + '(' + entry.params.map(param => JSON.stringify(param)).join(', ') + ')'
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Space+Grotesk:wght@400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/comic-mono@0.0.1/index.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
    <script>
        // Blade = HTML, plus echoes (PHP) and the control directives.
        hljs.registerLanguage('blade', hljs => ({
            name: 'Blade',
            subLanguage: 'xml',
            contains: [
                // Character classes, so Blade doesn't read these regexes as echoes.
                hljs.COMMENT(/[{][{]--/, /--[}][}]/),
                { className: 'template-variable', begin: /[{][{]/, end: /[}][}]/, subLanguage: 'php' },
                { className: 'keyword', begin: /@(?:foreach|endforeach|if|elseif|else|endif|isset|endisset|csrf)\b/ },
            ],
        }))
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.code code[data-lang]').forEach(code => {
                code.classList.add('language-' + code.dataset.lang)
                hljs.highlightElement(code)
            })
        })
    </script>

    <style>
        :root {
            --ink: #111; --paper: #fffdf5; --bg: #fff1cf; --muted: #4b4b4b;
            --yellow: #FFD23F; --pink: #FF7AB6; --cyan: #6FE3FF; --lime: #B6F36A; --violet: #B9A4FF; --orange: #FF9F5A;
            --pending: #FFD23F; --pending-soft: #FFF3C2; --failed: #FF4D4D; --failed-soft: #FFD3D3;
            --held: #5B8CFF; --held-soft: #D6E2FF; --ok: #2BD47D; --ok-soft: #CCF7DF;
            --accent: var(--yellow);
            --border: 3px solid var(--ink);
            --display: "Archivo Black", "Arial Black", Impact, sans-serif;
            --sans: "Space Grotesk", ui-sans-serif, system-ui, sans-serif;
            --mono: "Space Mono", ui-monospace, "SF Mono", Menlo, monospace;
            --press: transform .09s ease, box-shadow .09s ease, background-color .18s ease, color .18s ease, opacity .2s ease;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0; font: 500 14px/1.5 var(--sans); color: var(--ink);
            background-color: var(--bg);
            background-image: radial-gradient(rgb(17 17 17 / .16) 1.2px, transparent 1.3px);
            background-size: 22px 22px;
        }
        ::selection { background: var(--pink); color: var(--ink); }
        code, pre { font-family: var(--mono); font-size: 12px; }
        h1, h2, h3 { margin: 0; }
        h2 { font: 700 17px/1.2 var(--sans); letter-spacing: -.01em; }
        h3 { font: 12px/1.2 var(--display); letter-spacing: .04em; text-transform: uppercase; margin-bottom: 6px; }
        button, input, select { font: inherit; color: inherit; }
        p code, .teaches code { background: var(--paper); border: 2px solid var(--ink); border-radius: 5px; padding: 0 4px; }

        /* ---------- layout ---------- */
        .layout { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 28px; max-width: 1560px; margin: 0 auto; padding: 28px 24px 80px; }
        @media (max-width: 1100px) { .layout { grid-template-columns: minmax(0, 1fr); } .sidebar { position: static !important; max-height: none !important; } }
        @media (max-width: 640px) { .layout { padding: 16px 16px 60px; gap: 20px; } }

        /* ---------- hero ---------- */
        .hero { grid-column: 1 / -1; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 24px; align-items: end; background: var(--paper); border: var(--border); border-radius: 18px; box-shadow: 8px 8px 0 var(--ink); padding: 28px 32px; position: relative; }
        @media (max-width: 1320px) { .hero { grid-template-columns: minmax(0, 1fr); } }
        @media (max-width: 900px) { .hero { padding: 22px 20px; } }
        .hero h1 { font: clamp(48px, 8vw, 96px)/.95 var(--display); letter-spacing: -.03em; }
        .hero h1 span { display: inline-block; background: var(--pink); border: 4px solid var(--ink); border-radius: 14px; padding: 0 14px 4px; margin-left: 6px; box-shadow: 6px 6px 0 var(--ink); transform: rotate(-2.5deg); transition: transform .3s cubic-bezier(.3, 1.6, .5, 1); }
        .hero h1:hover span { transform: rotate(2deg) scale(1.04); }
        .tagline { margin: 30px 0 0; max-width: 760px; font-size: 20px; line-height: 1.5; color: var(--ink); }
        .sticker { position: absolute; top: -18px; right: 28px; background: var(--lime); border: var(--border); border-radius: 999px; padding: 6px 16px; font: 14px var(--display); text-transform: uppercase; transform: rotate(6deg); box-shadow: 4px 4px 0 var(--ink); animation: bob 3s ease-in-out infinite; }
        @keyframes bob { 50% { transform: rotate(3deg) translateY(-4px); } }
        .tagline b { font-weight: 700; }
        .tagline code { white-space: nowrap; }
        .tagline.small { margin-top: 10px; font-size: 14px; color: var(--muted); }
        .hero-nav { display: grid; grid-template-columns: minmax(0, 1fr); gap: 10px; width: 420px; max-width: 100%; }
        @media (max-width: 1320px) { .hero-nav { width: auto; grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .nav-link { display: grid; gap: 1px; padding: 9px 12px; border: var(--border); border-radius: 12px; background: #fff; color: var(--ink); text-decoration: none; box-shadow: 4px 4px 0 var(--ink); transition: var(--press); min-width: 0; }
        .nav-link b { font: 15px/1.2 var(--display); text-transform: uppercase; letter-spacing: .02em; }
        .nav-link b::after { content: " →"; font-family: var(--sans); }
        .nav-link small { font-size: 12px; color: var(--muted); font-weight: 600; overflow-wrap: anywhere; }
        .nav-link:hover { background: var(--yellow); transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--ink); }
        .nav-link:active { transform: translate(4px, 4px); box-shadow: 0 0 0 var(--ink); }
        .nav-link:nth-child(2):hover { background: var(--cyan); }
        .nav-link:nth-child(3):hover { background: var(--lime); }
        .nav-link.is-dark { background: var(--ink); color: #fff; box-shadow: 4px 4px 0 var(--pink); }
        .nav-link.is-dark small { color: #bbb; }
        .nav-link.is-dark:hover { background: #2a2a2a; box-shadow: 6px 6px 0 var(--pink); }
        .nav-link:focus-visible { outline: 3px solid var(--held); outline-offset: 3px; }
        .install { grid-column: 1 / -1; display: flex; align-items: center; gap: 8px; min-width: 0; padding: 6px 6px 6px 12px; background: var(--ink); color: #fff; border: var(--border); border-radius: 12px; box-shadow: 4px 4px 0 var(--yellow); }
        .install code { flex: 1; min-width: 0; overflow-x: auto; white-space: nowrap; font-size: 12px; scrollbar-width: none; }
        .install code span { color: var(--yellow); user-select: none; }
        .install .btn { background: var(--yellow); border-color: #fff; box-shadow: 2px 2px 0 #fff; flex: none; }
        .legend { display: flex; flex-wrap: wrap; gap: 6px; }
        .legend span { display: inline-flex; align-items: center; gap: 6px; padding: 3px 9px 3px 3px; line-height: 1.25; cursor: help; border: 2.5px solid var(--ink); border-radius: 10px; background: #fff; font-weight: 700; font-size: 13px; box-shadow: 3px 3px 0 var(--ink); }
        .legend small { display: none; }
        .legend .swatch { width: 20px; height: 20px; border-radius: 5px; border-width: 2px; }
        .pane > .btn { justify-self: start; }
        .swatch { width: 26px; height: 26px; border-radius: 7px; border: 2.5px solid var(--ink); flex: none; }
        .swatch.is-pending { background: linear-gradient(-45deg, var(--pending) 25%, var(--pending-soft) 25% 50%, var(--pending) 50% 75%, var(--pending-soft) 75%); background-size: 11.3px 11.3px; animation: march .6s linear infinite; }

        .marquee { grid-column: 1 / -1; overflow: hidden; background: var(--ink); color: var(--yellow); border: var(--border); border-radius: 12px; transform: rotate(-.6deg); box-shadow: 5px 5px 0 var(--pink); }
        .marquee-track { display: flex; width: max-content; animation: marquee 28s linear infinite; }
        .marquee-track span { font: 18px/1 var(--display); text-transform: uppercase; padding: 12px 0; white-space: nowrap; }
        @keyframes marquee { to { transform: translateX(-50%); } }

        /* ---------- cards ---------- */
        .cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 500px), 1fr)); grid-auto-flow: row dense; gap: 28px; align-content: start; align-items: start; }
        .card { background: #fff; border: var(--border); border-radius: 16px; box-shadow: 7px 7px 0 var(--ink); display: flex; flex-direction: column; min-width: 0; overflow: clip; scroll-margin-top: 24px; }
        .cards > * { display: flex; flex-direction: column; min-width: 0; }
        .cards > :has(> .card.is-wide) { grid-column: 1 / -1; }
        .card-head { display: flex; align-items: center; gap: 12px; min-width: 0; padding: 12px 16px; background: var(--accent); border-bottom: var(--border); border-radius: 13px 13px 0 0; }
        .num { display: grid; place-items: center; flex: none; width: 38px; height: 38px; border-radius: 12px; background: #fff; border: var(--border); font: 17px var(--display); box-shadow: 3px 3px 0 var(--ink); transform: rotate(var(--tilt)); transition: transform .35s cubic-bezier(.3, 1.8, .5, 1); }
        .card:hover .num { transform: rotate(calc(var(--tilt) * -4)) scale(1.12); }
        .card-body { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px; padding: 16px; align-content: start; }
        .card-head h2 { flex: 1; min-width: 0; overflow-wrap: anywhere; }
        .btn.reset { flex: none; background: #fff; }
        .btn.reset:hover:not(:disabled) { background: var(--paper); }
        .btn.reset span { font-size: 11px; }

        /* Overflow defence: grid and flex children may always shrink below their content
           (long ids in entries, long words, nowrap labels). Text wraps instead of pushing. */
        .card-body > *, .pane > *, .entries > *, .list > *, .chat > *, .panel > *, .column > *, .slot > * { min-width: 0; }
        .pane, .entries, .list, .chat, .column, .slot { grid-template-columns: minmax(0, 1fr); }
        .teaches, .tagline, .msg p, .grow, .truth b, .entry-error, .error, .slot-hint { overflow-wrap: anywhere; }
        img, select, input:not([type="checkbox"]):not([type="range"]) { max-width: 100%; }
        .teaches { margin: 0; font-size: 14px; }
        .code-panel { display: grid; grid-template-columns: minmax(0, 1fr); filter: drop-shadow(4px 4px 0 var(--accent)); }
        .code-tabs { display: flex; flex-wrap: wrap; gap: 4px; padding-left: 10px; }
        .code-tab { border: var(--border); border-bottom: 0; border-radius: 10px 10px 0 0; background: #fff; padding: 4px 12px 3px; font: 700 12px var(--sans); cursor: pointer; transform: translateY(3px); transition: background-color .15s, transform .15s; }
        .code-tab:hover { background: var(--accent); }
        .code-tab.is-on { background: var(--ink); color: var(--accent); transform: translateY(0); }
        .code { position: relative; margin: 0; padding: 14px 16px; background: var(--ink); color: #f4f4f4; border: var(--border); border-radius: 12px; overflow: auto; max-height: 270px; white-space: pre; line-height: 1.55; scrollbar-width: thin; scrollbar-color: var(--accent) var(--ink); }
        .code, .code code { font-family: "Comic Mono", var(--mono); font-size: 13.5px; }
        .code .hljs-keyword, .code .hljs-meta, .code .hljs-built_in { color: var(--pink); }
        .code .hljs-string, .code .hljs-attr + .hljs-string { color: var(--lime); }
        .code .hljs-title, .code .hljs-title.function_, .code .hljs-title.class_ { color: var(--cyan); }
        .code .hljs-variable, .code .hljs-template-variable { color: var(--yellow); }
        .code .hljs-tag, .code .hljs-name { color: var(--cyan); }
        .code .hljs-attr { color: var(--orange); }
        .code .hljs-number, .code .hljs-literal { color: var(--violet); }
        .code .hljs-comment { color: #8f8f8f; font-style: italic; }
        .code .hljs-template-variable .hljs-variable { color: var(--yellow); }

        .panes { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 8px; }
        .panes:has(> .pane:only-child), [data-example="7"] .panes { grid-template-columns: minmax(0, 1fr); gap: 26px; }
        @media (max-width: 640px) { .panes { grid-template-columns: minmax(0, 1fr); gap: 22px; } }
        .pane { position: relative; background: var(--paper); border: 2.5px solid var(--ink); border-radius: 12px; padding: 22px 12px 12px; display: grid; gap: 10px; align-content: start; min-width: 0; }
        .pane-label { position: absolute; top: -13px; left: 10px; display: flex; gap: 6px; align-items: center; background: var(--ink); color: #fff; border: 2.5px solid var(--ink); border-radius: 999px; padding: 2px 10px; font: 11px/1.4 var(--display); text-transform: uppercase; letter-spacing: .04em; }
        .pane-label code { font: 700 11px var(--mono); text-transform: none; color: var(--accent); letter-spacing: 0; }
        [data-pane="alpine"] .pane-label { background: #fff; color: var(--ink); }
        [data-pane="alpine"] .pane-label code { color: var(--ink); background: var(--accent); border-radius: 4px; padding: 0 4px; }

        /* ---------- controls ---------- */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: 2.5px solid var(--ink); background: #fff; padding: 7px 15px; border-radius: 10px; font-weight: 700; cursor: pointer; box-shadow: 3px 3px 0 var(--ink); transition: var(--press); white-space: nowrap; }
        .btn:hover:not(:disabled) { background: var(--accent); transform: translate(-1px, -1px); box-shadow: 4px 4px 0 var(--ink); }
        .btn:active:not(:disabled) { transform: translate(3px, 3px); box-shadow: 0 0 0 var(--ink); }
        .btn:disabled { opacity: .3; cursor: not-allowed; box-shadow: none; }
        .btn:focus-visible, .vote:focus-visible, .link:focus-visible { outline: 3px solid var(--held); outline-offset: 3px; }
        .btn.small { padding: 2px 10px; font-size: 12px; border-width: 2px; border-radius: 8px; box-shadow: 2px 2px 0 var(--ink); }
        .btn.small:hover:not(:disabled) { box-shadow: 3px 3px 0 var(--ink); }
        .btn.small:active:not(:disabled) { transform: translate(2px, 2px); box-shadow: 0 0 0 var(--ink); }
        .btn.ghost { background: var(--paper); }
        .btn.is-on { background: var(--ink); color: var(--accent); }
        .btn.is-on:hover:not(:disabled) { background: #333; }
        .btn.like { font-size: 18px; padding: 10px 22px; border-radius: 999px; }
        .btn.like.is-on { background: var(--pink); color: var(--ink); }
        .btn.like.is-on:hover:not(:disabled) { background: #ff5aa3; }
        .link { border: 0; background: none; padding: 0; color: inherit; font-weight: 700; cursor: pointer; text-decoration: underline 2px; text-underline-offset: 3px; }
        .link:hover { background: var(--yellow); }

        .input, .add input, select { border: 2.5px solid var(--ink); background: #fff; border-radius: 10px; padding: 7px 12px; box-shadow: 3px 3px 0 var(--ink); transition: var(--press); min-width: 0; }
        .input { flex: 1; padding: 4px 10px; border-width: 2px; border-radius: 8px; box-shadow: 2px 2px 0 var(--ink); }
        .input:focus, .add input:focus, select:focus { outline: none; background: #FFFBE0; transform: translate(-1px, -1px); box-shadow: 4px 4px 0 var(--accent), 4px 4px 0 2.5px var(--ink); }
        select { appearance: none; padding: 3px 28px 3px 10px; font-size: 12px; font-weight: 700; border-width: 2px; border-radius: 8px; box-shadow: 2px 2px 0 var(--ink); cursor: pointer; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23111' stroke-width='2.5' fill='none'/%3E%3C/svg%3E") no-repeat right 9px center; }
        .add { display: flex; gap: 10px; }
        .add input { flex: 1; }

        input[type="checkbox"] { appearance: none; flex: none; width: 22px; height: 22px; margin: 0; border: 2.5px solid var(--ink); border-radius: 6px; background: #fff; cursor: pointer; box-shadow: 2px 2px 0 var(--ink); transition: var(--press); }
        input[type="checkbox"]:hover { background-color: var(--accent); }
        input[type="checkbox"]:active { transform: translate(2px, 2px); box-shadow: none; }
        input[type="checkbox"]:checked { background: var(--lime) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M3 8.5l3.2 3L13 4.5' stroke='%23111' stroke-width='3' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center / 15px no-repeat; }
        input[type="checkbox"]:disabled { opacity: .45; cursor: default; }
        input[type="checkbox"]:focus-visible { outline: 3px solid var(--held); outline-offset: 2px; }

        input[type="range"] { appearance: none; width: 100%; height: 14px; border: 2.5px solid var(--ink); border-radius: 999px; background: #fff; box-shadow: 2px 2px 0 var(--ink); cursor: pointer; }
        input[type="range"]::-webkit-slider-thumb { appearance: none; width: 24px; height: 24px; border: 2.5px solid var(--ink); border-radius: 7px; background: var(--yellow); box-shadow: 2px 2px 0 var(--ink); transition: transform .1s; }
        input[type="range"]::-moz-range-thumb { width: 20px; height: 20px; border: 2.5px solid var(--ink); border-radius: 7px; background: var(--yellow); }
        input[type="range"]:active::-webkit-slider-thumb { transform: scale(1.15) rotate(8deg); }
        input[type="file"] { font-size: 13px; max-width: 100%; }
        input[type="file"]::file-selector-button { font: 700 13px var(--sans); border: 2.5px solid var(--ink); background: var(--accent); border-radius: 10px; padding: 6px 14px; margin-right: 10px; box-shadow: 3px 3px 0 var(--ink); cursor: pointer; transition: var(--press); }
        input[type="file"]::file-selector-button:active { transform: translate(3px, 3px); box-shadow: none; }

        /* ---------- lists & rows ---------- */
        .list { list-style: none; margin: 0; padding: 0; display: grid; gap: 9px; }
        .row { display: flex; flex-wrap: wrap; min-width: 0; align-items: center; gap: 9px; padding: 7px 10px; border: 2.5px solid var(--ink); border-radius: 10px; background: #fff; box-shadow: 3px 3px 0 var(--ink); transition: background-color .25s ease, opacity .25s ease, transform .25s ease, box-shadow .25s ease, border-color .25s ease; }
        .row label { display: flex; align-items: center; gap: 9px; flex: 1; }
        .grow { flex: 1; min-width: 0; overflow-wrap: anywhere; }
        .is-done { background: var(--paper); }
        .is-done span { text-decoration: line-through 2px; color: #777; }
        .unread { font-weight: 700; background: #fff; }
        .unread .grow::before { content: ""; display: inline-block; width: 9px; height: 9px; margin-right: 8px; border-radius: 99px; background: var(--pink); border: 2px solid var(--ink); vertical-align: 1px; }
        .tag { display: inline-block; font: 10px/1.6 var(--display); text-transform: uppercase; letter-spacing: .05em; color: var(--yellow); background: var(--ink); padding: 1px 8px; border-radius: 999px; transform: rotate(-4deg); animation: wiggle 1.2s ease-in-out infinite; }
        @keyframes wiggle { 50% { transform: rotate(4deg); } }
        .status { font-size: 12px; font-weight: 700; }
        .column-row { position: relative; }
        .list:has(> .column-row) { gap: 18px; padding-top: 6px; }
        .column-row .status { position: absolute; top: -12px; right: 10px; z-index: 2; max-width: calc(100% - 20px); font-size: 10px; line-height: 1.6; padding: 0 8px; border: 2px solid var(--ink); border-radius: 999px; background: var(--pending); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; animation: pop .25s cubic-bezier(.3, 1.6, .5, 1); }
        .column-row .status.error { background: var(--failed); color: #fff; border-color: #B00016; }
        .column-row .status.error:empty { display: none; }
        .error { color: #B00016; font-weight: 700; font-size: 13px; margin: 0; background: var(--failed-soft); border: 2px solid #B00016; border-radius: 8px; padding: 3px 10px; animation: pop .3s cubic-bezier(.3, 1.6, .5, 1); }
        .error:empty { display: none; }
        span.error { background: none; border: 0; padding: 0; }
        .full { flex-basis: 100%; }
        .muted { color: var(--muted); }
        .slot { display: grid; min-height: 56px; align-items: center; }
        .slot > .toast, .slot > .slot-hint { min-height: 56px; display: flex; align-items: center; }
        .slot-line { min-height: 32px; }
        .slot-line > .slot-hint { min-height: 0; }
        .slot-hint { margin: 0; padding: 10px 14px; border: 2.5px dashed #9a9a9a; border-radius: 12px; color: var(--muted); font-size: 12px; font-weight: 600; }
        .slot-line .slot-hint, .slot-line .error { padding: 4px 10px; border-radius: 8px; border-width: 2px; }
        .slot-line .slot-hint { border: 0; padding-left: 2px; }
        .row-between { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }

        /* ---------- optimistic states (applied by wire:optimistic.class / .class.failed) ---------- */
        .opt-pending {
            background-image: linear-gradient(-45deg, #FFE68F 25%, #FFF6D1 25% 50%, #FFE68F 50% 75%, #FFF6D1 75%) !important;
            background-size: 22.6px 22.6px !important; background-color: var(--pending-soft) !important;
            border-style: dashed !important; animation: march .9s linear infinite;
        }
        img.opt-pending { outline: 4px dashed var(--ink); outline-offset: 4px; animation: spin-outline 2s linear infinite; }
        .opt-failed { background-color: var(--failed-soft) !important; background-image: none !important; border-color: #B00016 !important; box-shadow: 3px 3px 0 #B00016 !important; animation: wobble .45s ease; }
        input[type="checkbox"].opt-pending, input[type="checkbox"].opt-failed { background-image: none !important; animation: none; }
        input[type="checkbox"].opt-pending { background-color: var(--pending) !important; border-style: dashed !important; }
        input[type="checkbox"].opt-failed { background-color: var(--failed-soft) !important; border-color: #B00016 !important; }
        input[type="checkbox"]:checked.opt-pending, input[type="checkbox"]:checked.opt-failed { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M3 8.5l3.2 3L13 4.5' stroke='%23111' stroke-width='3' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important; background-position: center !important; background-size: 15px !important; background-repeat: no-repeat !important; }
        .btn.opt-pending, .btn.opt-failed { color: var(--ink) !important; }
        /* In progress text: a calm striped highlight, nothing moves. */
        .opt-pending-text { background-color: var(--pending-soft); background-image: linear-gradient(-45deg, #FFE68F 25%, transparent 25% 50%, #FFE68F 50% 75%, transparent 75%); background-size: 16px 16px; outline: 2px dashed var(--ink); outline-offset: 1px; border-radius: 6px; animation: march-small .9s linear infinite; }
        @keyframes march-small { to { background-position: 16px 0; } }
        .shake { animation: wobble .45s ease; }
        @keyframes march { to { background-position: 22.6px 0; } }
        @keyframes wobble { 20% { transform: translateX(-6px) rotate(-1.5deg); } 40% { transform: translateX(5px) rotate(1deg); } 60% { transform: translateX(-3px); } 80% { transform: translateX(2px); } }
        @keyframes pulse { 50% { opacity: .35; } }
        @keyframes pop { from { transform: scale(.85); opacity: 0; } }
        @keyframes spin-outline { 50% { outline-offset: 7px; } }
        body.highlight [data-optimistic="pending"] { outline: 2px dashed var(--held); outline-offset: 4px; border-radius: 10px; }
        body.highlight [data-optimistic="failed"] { outline: 2px dashed #B00016; outline-offset: 4px; border-radius: 10px; }

        /* ---------- entries ("receipt" of what's in flight) ---------- */
        .entries { border-top: 3px dashed var(--ink); padding-top: 12px; display: grid; gap: 6px; }
        .entries-head { display: flex; justify-content: space-between; align-items: center; font: 11px var(--display); text-transform: uppercase; letter-spacing: .05em; }
        .entries-head .count { display: grid; place-items: center; min-width: 26px; height: 26px; padding: 0 6px; border-radius: 999px; border: 2.5px solid var(--ink); background: #fff; font: 12px var(--display); transition: background-color .2s, transform .2s cubic-bezier(.3, 1.8, .5, 1); }
        .entries:has(.entry) .entries-head .count { background: var(--pending); transform: scale(1.15) rotate(-6deg); }
        .entries-empty { font-size: 12px; color: var(--muted); font-weight: 600; }
        .entries-empty::before { content: "✓ "; color: #0E9F57; font-weight: 700; }
        .entry { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 12px; padding: 5px 6px 5px 10px; border-radius: 8px; background: var(--pending-soft); border: 2px solid var(--ink); box-shadow: 2px 2px 0 var(--ink); animation: slide-in .25s cubic-bezier(.3, 1.4, .5, 1); }
        .entry code { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 100%; min-width: 0; flex: 1; }
        .entry .phase { margin-left: auto; font: 10px/1.6 var(--display); text-transform: uppercase; letter-spacing: .04em; background: var(--pending); border: 2px solid var(--ink); border-radius: 999px; padding: 0 8px; white-space: nowrap; }
        .entry[data-phase="failed"] { background: var(--failed-soft); } .entry[data-phase="failed"] .phase { background: var(--failed); color: #fff; }
        .entry[data-phase="undo window"], .entry[data-phase="waiting"], .entry[data-phase="queued"] { background: var(--held-soft); }
        .entry[data-phase="undo window"] .phase, .entry[data-phase="waiting"] .phase, .entry[data-phase="queued"] .phase { background: var(--held); color: #fff; }
        .entry[data-phase="awaiting listener"] .phase, .entry[data-phase="linked"] .phase { background: var(--violet); }
        .entry-error { color: #B00016; font-weight: 700; flex-basis: 100%; }
        @keyframes slide-in { from { transform: translateX(-10px) scale(.96); opacity: 0; } }

        .truth { display: flex; flex-wrap: wrap; gap: 8px; font-size: 12px; }
        .truth-item { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; padding: 3px 8px 3px 3px; border-radius: 8px; background: #fff; border: 2px solid var(--ink); min-width: 0; max-width: 100%; }
        .truth-label { background: var(--ink); color: #fff; border-radius: 5px; padding: 0 6px; font-weight: 700; }
        .truth b { font-family: var(--mono); font-size: 11px; overflow-wrap: anywhere; }

        /* ---------- per-example bits ---------- */
        .toast { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 14px; border-radius: 12px; background: var(--ink); color: #fff; border: var(--border); box-shadow: 4px 4px 0 var(--held); animation: pop .3s cubic-bezier(.3, 1.6, .5, 1); }
        .toast b { color: var(--yellow); }
        .toast .btn { background: var(--yellow); color: var(--ink); box-shadow: 2px 2px 0 #fff; border-color: #fff; }
        .toast .btn:active { box-shadow: none; }

        .board { display: grid; grid-template-columns: repeat(3, minmax(150px, 1fr)); gap: 10px; overflow-x: auto; padding: 2px 4px 6px 2px; }
        .column { background: color-mix(in srgb, var(--accent) 22%, #fff); border: 2.5px solid var(--ink); border-radius: 12px; padding: 8px; min-height: 140px; min-width: 0; }
        .column:nth-of-type(2) { background: color-mix(in srgb, var(--cyan) 30%, #fff); }
        .column:nth-of-type(3) { background: color-mix(in srgb, var(--lime) 35%, #fff); }
        .card-item { font-size: 13px; padding: 6px; gap: 4px; flex-wrap: nowrap; cursor: grab; user-select: none; }
        .card-item:active { cursor: grabbing; }
        .card-item.is-dragging { opacity: .35; }
        .column { position: relative; transition: background-color .15s, box-shadow .15s, transform .15s; }
        .column.is-over { box-shadow: 4px 4px 0 var(--ink); transform: translate(-2px, -2px); background: #fff; }
        .drop-line { position: absolute; left: 8px; right: 8px; height: 5px; margin-top: -2px; border-radius: 999px; background: var(--pink); border: 2px solid var(--ink); pointer-events: none; }
        .card-item .grow { overflow-wrap: normal; hyphens: auto; }
        .card-item .btn.small { padding: 0 6px; flex: none; box-shadow: none; border-width: 2px; }

        .chat-scroll { max-height: 330px; overflow-y: auto; padding: 2px 6px 6px 2px; scrollbar-width: thin; scrollbar-color: var(--ink) transparent; }
        .chat { list-style: none; margin: 0; padding: 0; display: grid; gap: 9px; }
        .msg { display: flex; gap: 9px; align-items: flex-start; padding: 7px 10px; border: 2.5px solid var(--ink); border-radius: 4px 14px 14px 14px; background: #fff; box-shadow: 2px 2px 0 var(--ink); transition: background-color .25s ease; }
        .msg p { margin: 0; overflow-wrap: anywhere; }
        .msg > div { min-width: 0; }
        .avatar { width: 26px; height: 26px; border-radius: 999px; flex: none; border: 2.5px solid var(--ink); }

        .product { position: relative; display: flex; flex-wrap: wrap; align-items: center; gap: 9px; padding: 8px 4px; border-bottom: 2px dashed var(--ink); }
        .product > .error { position: absolute; left: 0; bottom: -12px; z-index: 2; max-width: 100%; font-size: 11px; line-height: 1.5; padding: 0 9px; border-radius: 999px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .product:last-of-type { border-bottom: 0; }
        .product small { color: var(--muted); }
        .qty { display: inline-grid; place-items: center; min-width: 32px; height: 30px; font: 17px var(--display); border-radius: 6px; transition: background-color .2s; }

        .vote { position: relative; display: flex; align-items: center; gap: 8px; width: 100%; border: 2.5px solid var(--ink); background: #fff; border-radius: 10px; padding: 8px 12px; cursor: pointer; overflow: hidden; text-align: left; font-weight: 700; box-shadow: 3px 3px 0 var(--ink); transition: var(--press); }
        .vote:hover { transform: translate(-1px, -1px); box-shadow: 4px 4px 0 var(--ink); }
        .vote:active { transform: translate(3px, 3px); box-shadow: none; }
        .vote .bar { position: absolute; inset: 0 auto 0 0; background: var(--accent); border-right: 2.5px solid var(--ink); z-index: 0; mix-blend-mode: multiply; transition: width .45s cubic-bezier(.3, 1.4, .5, 1); }
        .vote > *:not(.bar) { position: relative; }
        .vote b { font: 16px var(--display); }
        .vote.is-on { box-shadow: 3px 3px 0 var(--ink), 0 0 0 3px var(--ink) inset; }
        .vote.is-on::after { content: "★"; position: relative; font-size: 16px; }

        .nav-badge { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-weight: 700; }
        .badge-count { display: inline-grid; place-items: center; min-width: 28px; height: 28px; background: var(--failed); color: #fff; border: 2.5px solid var(--ink); border-radius: 999px; padding: 0 8px; font: 13px var(--display); box-shadow: 2px 2px 0 var(--ink); animation: pop .3s cubic-bezier(.3, 1.6, .5, 1); }
        .profile { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .profile > b { display: inline-grid; place-items: center; width: 40px; height: 40px; border-radius: 999px; background: var(--accent); border: 2.5px solid var(--ink); font: 12px var(--display); overflow: hidden; }
        .avatar-upload { position: relative; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; padding-bottom: 6px; }
        .avatar-upload > .error { position: absolute; left: 0; bottom: -14px; z-index: 2; max-width: 100%; font-size: 11px; line-height: 1.5; padding: 0 9px; border-radius: 999px; }
        .avatar-lg { width: 76px; height: 76px; border-radius: 999px; object-fit: cover; border: var(--border); box-shadow: 4px 4px 0 var(--ink); background: #fff; transition: opacity .2s; }
        .dot { width: 14px; height: 14px; border-radius: 999px; flex: none; border: 2px solid var(--ink); transition: background-color .25s; }
        .toggle { display: flex; gap: 10px; align-items: center; padding: 7px 10px; border-radius: 10px; border: 2.5px solid var(--ink); background: #fff; box-shadow: 2px 2px 0 var(--ink); cursor: pointer; font-weight: 600; }
        .toggle:has(input:checked) { background: color-mix(in srgb, var(--lime) 35%, #fff); }
        .two-lists { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        @media (max-width: 480px) { .two-lists { grid-template-columns: minmax(0, 1fr); } }
        .timer { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .clock { display: inline-block; font: 28px/1.2 var(--display); min-width: 120px; text-align: center; background: var(--ink); color: var(--lime); border: var(--border); border-radius: 10px; padding: 4px 12px; font-variant-numeric: tabular-nums; box-shadow: 3px 3px 0 var(--accent); }
        .pin { width: 20px; display: inline-block; animation: pop .3s cubic-bezier(.3, 1.8, .5, 1); }

        /* ---------- sidebar ---------- */
        .sidebar { position: sticky; top: 24px; align-self: start; display: flex; flex-direction: column; gap: 14px; max-height: calc(100vh - 48px); overflow: auto; padding: 0 10px 10px 0; scrollbar-width: thin; }
        .sidebar > .panel { flex: none; }
        /* The log takes whatever room is left, so the network panel and the legend always fit. */
        .sidebar > .panel-log { flex: 1 1 auto; min-height: 120px; display: flex; flex-direction: column; }
        .sidebar > .panel-log .log { flex: 1 1 auto; min-height: 0; max-height: none; align-content: start; }
        .static-notice { background: var(--ink); color: #fff; border: var(--border); border-radius: 16px; box-shadow: 7px 7px 0 var(--yellow); padding: 12px 16px 14px; display: grid; gap: 8px; }
        .static-notice h3 { margin: 0; font: 15px var(--display); color: var(--yellow); }
        .static-notice p { margin: 0; font-size: 13px; line-height: 1.5; }
        .static-notice-links { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; color: #bbb; }
        .static-notice .btn.small { color: var(--ink); background: var(--yellow); border-color: #fff; box-shadow: 2px 2px 0 #fff; text-decoration: none; }
        .static-notice .btn.small + .btn.small { background: #6FE3FF; }
        .toc .static-notice { border-radius: 10px; box-shadow: none; padding: 10px 12px 12px; }
        .panel { background: #fff; border: var(--border); border-radius: 16px; box-shadow: 7px 7px 0 var(--ink); display: grid; gap: 12px; padding: 0 16px 16px; }
        .panel-head { display: flex; justify-content: space-between; align-items: center; margin: 0 -16px; padding: 10px 16px; border-bottom: var(--border); border-radius: 13px 13px 0 0; background: var(--cyan); }
        .panel-head h3 { margin: 0; font-size: 14px; }
        .panel-log .panel-head { background: var(--lime); }
        .panel-legend .panel-head { background: var(--violet); }
        .field { display: grid; gap: 6px; }
        .field label { display: flex; justify-content: space-between; font-size: 13px; font-weight: 700; }
        .field label b { font: 12px var(--mono); background: var(--ink); color: var(--yellow); border-radius: 6px; padding: 0 6px; }
        .modes { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .modes button { text-align: left; padding: 7px 9px; font-size: 13px; display: block; white-space: normal; line-height: 1.25; }
        .modes button small { display: block; opacity: .75; font-size: 11px; font-weight: 500; margin-top: 2px; }
        .modes button.is-on { color: var(--ink); transform: translate(2px, 2px); box-shadow: 1px 1px 0 var(--ink); }
        .modes [data-test="mode-normal"].is-on { background: var(--lime); }
        .modes [data-test="mode-offline"].is-on { background: #c9c9c9; }
        .modes [data-test="mode-lost"].is-on { background: var(--violet); }
        .modes [data-test="mode-error"].is-on { background: var(--failed); }
        .modes [data-test="mode-hang"].is-on { background: var(--cyan); }
        .panel-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .panel-actions form { margin: 0; }
        .btn.danger:hover:not(:disabled) { background: var(--failed); }
        .check { display: flex; gap: 10px; align-items: center; font-size: 13px; font-weight: 600; cursor: pointer; }
        .log { display: grid; gap: 2px; font: 11px/1.5 var(--mono); max-height: 220px; overflow: auto; background: var(--ink); color: #e8e8e8; border-radius: 10px; padding: 8px; border: var(--border); scrollbar-width: thin; scrollbar-color: #555 var(--ink); }
        .log-row { display: grid; grid-template-columns: 44px 84px minmax(0, 1fr); gap: 6px; padding: 1px 4px; border-radius: 4px; animation: slide-in .2s ease; }
        .log-row:hover { background: #2a2a2a; }
        .log-row time { color: #8a8a8a; font-variant-numeric: tabular-nums; }
        .log-type { font-weight: 700; color: var(--yellow); }
        .log-row[data-type="confirmed"] .log-type { color: var(--ok); }
        .log-row[data-type="failed"] .log-type, .log-row[data-type="rolled-back"] .log-type { color: #ff6b6b; }
        .log-row[data-type="request"] .log-type { color: var(--cyan); }
        .log-row[data-type="retried"] .log-type { color: var(--violet); }
        .log-row[data-type="dismissed"] .log-type { color: #aaa; }
        .log-row code { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11px; }
        .log .muted { color: #9a9a9a; padding: 4px; }

        /* ================================================================ docs */
        .topbar { position: sticky; top: 0; z-index: 20; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 24px; background: var(--paper); border-bottom: var(--border); }
        .logo { font: 26px/1 var(--display); color: var(--ink); text-decoration: none; letter-spacing: -.02em; }
        .logo span { display: inline-block; background: var(--pink); border: 3px solid var(--ink); border-radius: 9px; padding: 0 7px 2px; margin-left: 3px; box-shadow: 3px 3px 0 var(--ink); transform: rotate(-3deg); transition: transform .3s cubic-bezier(.3, 1.6, .5, 1); }
        .logo:hover span, .logo:focus-visible span { transform: rotate(2deg) scale(1.04); }
        .topbar-links { display: flex; gap: 8px; flex-wrap: wrap; }
        .topbar-links a { padding: 5px 12px; border: 2.5px solid var(--ink); border-radius: 10px; background: #fff; color: var(--ink); font-weight: 700; text-decoration: none; box-shadow: 3px 3px 0 var(--ink); transition: var(--press); }
        .topbar-links a:hover { background: var(--yellow); transform: translate(-1px, -1px); box-shadow: 4px 4px 0 var(--ink); }
        .topbar-links a.is-on { background: var(--ink); color: var(--yellow); }
        .topbar-links a.is-dark { background: var(--ink); color: #fff; box-shadow: 3px 3px 0 var(--pink); }
        .logo, .hero h1 { white-space: nowrap; cursor: default; user-select: none; }
        .logo { cursor: pointer; }
        @media (max-width: 560px) { .topbar { padding: 10px 16px; gap: 8px; } .logo { font-size: 19px; } .topbar-links { flex-wrap: nowrap; gap: 5px; } .topbar-links a { padding: 2px 7px; font-size: 12px; border-width: 2px; box-shadow: 2px 2px 0 var(--ink); } }

        .docs { display: grid; grid-template-columns: 250px minmax(0, 1fr); gap: 40px; max-width: 1180px; margin: 0 auto; padding: 32px 24px 100px; }
        .toc { position: sticky; top: 84px; align-self: start; max-height: calc(100vh - 100px); overflow: auto; scrollbar-width: thin; padding: 0 8px 8px 0; }
        .toc-toggle { display: none; }
        .toc-nav { display: grid; gap: 18px; background: #fff; border: var(--border); border-radius: 16px; box-shadow: 6px 6px 0 var(--ink); padding: 16px 12px; }
        .toc-group { display: grid; gap: 2px; }
        .toc-group h4 { margin: 0 0 4px; padding: 0 8px; font: 11px var(--display); text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        .toc-group a { padding: 4px 8px; border: 2px solid transparent; border-radius: 8px; color: var(--ink); text-decoration: none; font-weight: 600; font-size: 14px; }
        .toc-group a:hover { background: var(--paper); border-color: var(--ink); }
        .toc-group a.is-on { background: var(--yellow); border-color: var(--ink); box-shadow: 2px 2px 0 var(--ink); }
        @media (max-width: 900px) {
            .docs { grid-template-columns: minmax(0, 1fr); gap: 20px; padding: 20px 16px 80px; }
            .toc { position: sticky; top: 62px; z-index: 10; max-height: none; overflow: visible; padding: 0; }
            .toc-toggle { display: flex; width: 100%; justify-content: space-between; }
            .prose > section { scroll-margin-top: 130px; }
            .toc-nav { display: none; position: absolute; left: 0; right: 0; top: calc(100% + 8px); max-height: 65vh; overflow: auto; }
            .toc.is-open .toc-nav { display: grid; }
        }

        .prose { min-width: 0; display: grid; gap: 64px; font-size: 16px; line-height: 1.7; }
        .prose > section { display: grid; gap: 16px; scroll-margin-top: 90px; min-width: 0; }
        .prose > section > * { min-width: 0; margin: 0; }
        .prose h1 { font: clamp(36px, 6vw, 60px)/1 var(--display); letter-spacing: -.03em; }
        .prose h2 { font: clamp(28px, 4vw, 38px)/1.05 var(--display); letter-spacing: -.02em; }
        .prose h2 code { font: inherit; font-family: var(--mono); font-size: .85em; letter-spacing: -.04em; }
        .eyebrow { justify-self: start; font: 11px/1.6 var(--display) !important; text-transform: uppercase; letter-spacing: .08em; background: var(--ink); color: var(--yellow); padding: 2px 10px; border-radius: 999px; transform: rotate(-2deg); margin-bottom: -6px !important; }
        .lead { font-size: 19px; line-height: 1.6; font-weight: 500; }
        .prose p, .prose li { overflow-wrap: anywhere; }
        .prose ul, .prose ol { padding-left: 22px; display: grid; gap: 6px; }
        .prose .result ul, .prose .result ol { padding-left: 0; }
        .prose a:not(.nav-link):not(.btn) { color: var(--ink); font-weight: 700; text-decoration: underline 2.5px var(--pink); text-underline-offset: 3px; }
        .prose a:not(.nav-link):not(.btn):hover { background: var(--yellow); }
        .prose > section > :is(p, ul, ol, .callout, .table, .docs-end) code { font-size: .86em; background: #fff; border: 2px solid var(--ink); border-radius: 6px; padding: 0 5px; white-space: normal; overflow-wrap: break-word; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
        .prose .table td code { font-size: .82em; }
        /* The first column is all code: no badges there, they're for code inside sentences. */
        .prose .table td:first-child code { white-space: nowrap; background: none; border: 0; padding: 0; border-radius: 0; font-size: 13px; font-weight: 700; }
        .result .pane > .stars { justify-self: start; }
        .steps { list-style: none; padding: 0 !important; counter-reset: step; gap: 10px !important; }
        .steps li { counter-increment: step; position: relative; padding: 10px 14px 10px 54px; background: #fff; border: 2.5px solid var(--ink); border-radius: 12px; box-shadow: 3px 3px 0 var(--ink); }
        .steps li::before { content: counter(step); position: absolute; left: 10px; top: 9px; display: grid; place-items: center; width: 30px; height: 30px; border: 2.5px solid var(--ink); border-radius: 9px; background: var(--yellow); font: 15px var(--display); transform: rotate(-4deg); }
        .steps li:nth-child(2)::before { background: var(--cyan); } .steps li:nth-child(3)::before { background: var(--lime); } .steps li:nth-child(4)::before { background: var(--pink); }
        .callout { padding: 12px 16px; border: 2.5px solid var(--ink); border-left-width: 10px; border-radius: 12px; background: color-mix(in srgb, var(--cyan) 25%, #fff); font-size: 15px; }
        .callout.is-tip { background: color-mix(in srgb, var(--lime) 30%, #fff); }
        .callout.is-warning { background: color-mix(in srgb, var(--yellow) 35%, #fff); }
        .features { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        @media (max-width: 640px) { .features { grid-template-columns: minmax(0, 1fr); } }
        .features > div { display: grid; gap: 2px; padding: 12px 14px; background: #fff; border: 2.5px solid var(--ink); border-radius: 12px; box-shadow: 4px 4px 0 var(--ink); line-height: 1.4; }
        .features > div:nth-child(1) { box-shadow: 4px 4px 0 var(--yellow), 4px 4px 0 2.5px var(--ink); }
        .features span { font-size: 14px; color: var(--muted); }
        .table { overflow-x: auto; border: var(--border); border-radius: 12px; box-shadow: 4px 4px 0 var(--ink); background: #fff; }
        .table table { width: 100%; border-collapse: collapse; font-size: 14px; line-height: 1.5; }
        .table th { text-align: left; background: var(--ink); color: #fff; font: 12px var(--display); text-transform: uppercase; letter-spacing: .04em; padding: 8px 12px; }
        .table td { padding: 8px 12px; border-top: 2px solid var(--ink); vertical-align: top; }
        .table td:first-child { width: 40%; }
        .table tr:nth-child(even) td { background: var(--paper); }
        @media (max-width: 640px) {
            .table thead { display: none; }
            .table td { display: block; width: auto !important; border-top: 0; }
            .table td:first-child { border-top: 2px solid var(--ink); padding-bottom: 2px; }
            .table tr:first-child td:first-child { border-top: 0; }
            .prose .table td:first-child code { white-space: normal; }
        }
        .install-wide { box-shadow: 5px 5px 0 var(--pink); }
        .install-wide code { font-size: 14px; }
        .snippet { display: grid; grid-template-columns: minmax(0, 1fr); filter: drop-shadow(4px 4px 0 var(--yellow)); }
        .snippet .code { max-height: none; }
        .docs-end { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-top: 24px !important; padding: 20px; background: var(--lime); border: var(--border); border-radius: 16px; box-shadow: 6px 6px 0 var(--ink); }
        .docs-end p { margin: 0; font-size: 18px; }

        /* a live example: code above, result below */
        .example { --accent: var(--yellow); display: grid; grid-template-columns: minmax(0, 1fr); gap: 0; margin: 4px 0 !important; min-width: 0; }
        .prose > section:nth-of-type(6n+2) .example { --accent: var(--pink); }
        .prose > section:nth-of-type(6n+3) .example { --accent: var(--cyan); }
        .prose > section:nth-of-type(6n+4) .example { --accent: var(--lime); }
        .prose > section:nth-of-type(6n+5) .example { --accent: var(--violet); }
        .prose > section:nth-of-type(6n) .example { --accent: var(--orange); }
        .example .code-panel { filter: none; position: relative; z-index: 1; }
        .example .code { border-radius: 12px 12px 0 0; max-height: min(620px, 70vh); padding-bottom: 34px; }
        .example .code-panel::after { content: ""; position: absolute; left: 3px; right: 3px; bottom: 0; height: 34px; background: linear-gradient(transparent, var(--ink) 85%); pointer-events: none; border-radius: 0; }
        .result .pane > .btn, .result-body > div > .btn { justify-self: start; }
        .equation { align-items: center; }
        .equation .op { font: 22px var(--display); }
        .term.is-idle { background: transparent; border-style: dashed; box-shadow: none; color: var(--muted); }
        .term.is-idle b { font: 600 12px var(--sans); }
        .profile-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)) auto; gap: 10px 12px; align-items: start; }
        @media (max-width: 640px) { .profile-form { grid-template-columns: minmax(0, 1fr); } }
        .profile-form label { display: grid; gap: 4px; font-weight: 700; font-size: 13px; min-width: 0; }
        .profile-form label small { font-weight: 500; color: var(--muted); }
        .profile-form input { border: 2.5px solid var(--ink); border-radius: 10px; padding: 7px 12px; box-shadow: 3px 3px 0 var(--ink); background: #fff; min-width: 0; }
        .profile-form .btn { margin-top: 23px; }
        .profile-form .error { font-size: 12px; padding: 1px 8px; }
        .profile-card { display: grid; gap: 2px; justify-self: start; padding: 2px 6px; overflow-wrap: anywhere; }
        .profile-card b { font: 20px var(--display); }
        .count-big { display: inline-flex; align-items: baseline; gap: 8px; font-weight: 700; }
        .count-big b { font: 28px var(--display); }
        .result { position: relative; background: #fff; border: var(--border); border-top: 0; border-radius: 0 0 16px 16px; box-shadow: 7px 7px 0 var(--ink); font-size: 14px; line-height: 1.5; min-width: 0; }
        .result-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; padding: 8px 12px; background: var(--accent); border-bottom: var(--border); }
        .result-label { margin-right: auto; font: 12px var(--display); text-transform: uppercase; letter-spacing: .05em; }
        .result-label::before { content: "● "; color: #E8113A; animation: pulse 1.6s ease-in-out infinite; display: inline-block; }
        .chip { display: inline-flex; align-items: center; gap: 4px; border: 2px solid var(--ink); background: #fff; border-radius: 999px; padding: 1px 10px; font: 700 12px var(--sans); cursor: pointer; box-shadow: 2px 2px 0 var(--ink); transition: var(--press); white-space: nowrap; }
        .chip:hover { transform: translate(-1px, -1px); box-shadow: 3px 3px 0 var(--ink); }
        .chip:active { transform: translate(2px, 2px); box-shadow: none; }
        .chip.is-armed { background: var(--failed); color: #fff; animation: wobble .45s ease; }
        .result-body { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px; padding: 18px 16px 16px; }
        .result-body > * { min-width: 0; }
        .result-body .panes { margin-top: 10px; }
        .stack { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .stack .error { flex-basis: 100%; }
        .stars { display: inline-flex; gap: 4px; border-radius: 8px; }
        .stars button { border: 2.5px solid var(--ink); background: #fff; border-radius: 8px; width: 34px; height: 34px; font-size: 18px; line-height: 1; cursor: pointer; color: #bbb; box-shadow: 2px 2px 0 var(--ink); transition: var(--press); }
        .stars button.is-on { background: var(--yellow); color: var(--ink); }
        .stars button:active { transform: translate(2px, 2px); box-shadow: none; }
        .handle { margin: 0; font: 22px var(--display); overflow-wrap: anywhere; justify-self: start; padding: 0 4px; }
        .compare { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        @media (max-width: 520px) { .compare { grid-template-columns: minmax(0, 1fr); } }
        .compare-side { display: grid; justify-items: start; gap: 8px; padding: 14px; border: 2.5px solid var(--ink); border-radius: 12px; background: var(--paper); min-height: 132px; align-content: start; }
        .compare-title { font: 12px var(--display); text-transform: uppercase; letter-spacing: .05em; }
        .compare-side small { font-weight: 700; color: var(--muted); }
        .btn.like.is-waiting { opacity: .55; cursor: progress; }
        .equation { display: flex; flex-wrap: wrap; align-items: stretch; gap: 8px; min-height: 64px; }
        .term { display: grid; justify-items: center; align-content: center; gap: 0; min-width: 64px; padding: 6px 10px; border: 2.5px solid var(--ink); border-radius: 10px; background: #fff; box-shadow: 3px 3px 0 var(--ink); animation: pop .25s cubic-bezier(.3, 1.6, .5, 1); }
        .term small { font: 10px var(--display); text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
        .term b { font: 22px/1.1 var(--display); }
        .term.is-entry { background: var(--pending-soft); border-style: dashed; }
        .term.is-entry[data-phase="failed"] { background: var(--failed-soft); text-decoration: line-through; }
        .term.is-screen { background: var(--lime); }
        .example .log { max-height: 180px; margin: 0; list-style: none; }
        .example .log-row { grid-template-columns: 100px minmax(0, 1fr); }
        .prose .install code { background: none; border: 0; padding: 0; border-radius: 0; color: #fff; font-size: 14px; white-space: nowrap; overflow-wrap: normal; }
        .prose .log code { background: none; border: 0; padding: 0; color: #e8e8e8; font-size: 11px; white-space: nowrap; }
        .example .board { grid-template-columns: repeat(3, minmax(130px, 1fr)); }
        @media (max-width: 560px) { .example .board { grid-template-columns: minmax(0, 1fr); } .example .column { min-height: 0; } }
        .example .panes:has(.board) { grid-template-columns: minmax(0, 1fr); gap: 26px; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }
    </style>
    {{ $head ?? "" }}
</head>
<body {{ $attributes }}>
    {{ $slot }}
</body>
</html>
