<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Optiwire Demo</title>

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

        // Kanban drag & drop (example 7), shared by the Blade and the Alpine board. A drop
        // sends the position halfway between the two cards it landed between.
        function demoKanban(wire, order) {
            return {
                order,
                dragging: null,
                over: null,
                step(column, by) { return this.order[this.order.indexOf(column) + by] ?? null },
                start(event, id) {
                    this.dragging = id
                    event.dataTransfer.effectAllowed = 'move'
                    event.dataTransfer.setData('text/plain', id)
                },
                end() { this.dragging = null; this.over = null },
                // Visible cards of a column, without the one being dragged, top to bottom.
                rows(list) {
                    return [...list.children].filter(row => row.matches('li') && row.offsetParent !== null && row.dataset.id !== this.dragging)
                },
                indexAt(event, list) {
                    return this.rows(list).filter(row => { let box = row.getBoundingClientRect(); return box.top + box.height / 2 < event.clientY }).length
                },
                hover(event, column, list) {
                    let rows = this.rows(list)
                    let index = this.indexAt(event, list)
                    // Rows and the line are both positioned relative to the column.
                    let y = rows[index] ? rows[index].offsetTop - 6
                        : rows.length ? rows.at(-1).offsetTop + rows.at(-1).offsetHeight + 4
                        : list.offsetTop + 4
                    this.over = { column, index, y }
                },
                leave(event, el) { if (! el.contains(event.relatedTarget)) this.over = null },
                drop(event, column, list) {
                    let id = this.dragging || event.dataTransfer.getData('text/plain')
                    let index = this.indexAt(event, list)
                    this.end()

                    let card = wire.cards.find(card => card.id === id)
                    if (! card) return

                    let siblings = wire.cards.filter(other => other.column === column && other.id !== id).sort((a, b) => a.position - b.position)
                    let before = siblings[index - 1], after = siblings[index]

                    // Dropped where it already is: nothing to do.
                    if (card.column === column && (! before || before.position < card.position) && (! after || card.position < after.position)) return

                    let position = before && after ? (before.position + after.position) / 2
                        : before ? before.position + 1
                        : after ? after.position - 1
                        : 1

                    wire.moveCard(id, column, position).catch(() => {})   // failures show inline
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
        @media (max-width: 900px) { .hero { grid-template-columns: minmax(0, 1fr); padding: 22px 20px; } }
        .hero h1 { font: clamp(48px, 8vw, 96px)/.95 var(--display); letter-spacing: -.03em; }
        .hero h1 span { display: inline-block; background: var(--pink); border: 4px solid var(--ink); border-radius: 14px; padding: 0 14px 4px; margin-left: 6px; box-shadow: 6px 6px 0 var(--ink); transform: rotate(-2.5deg); transition: transform .3s cubic-bezier(.3, 1.6, .5, 1); }
        .hero h1:hover span { transform: rotate(2deg) scale(1.04); }
        .tagline { margin: 18px 0 0; max-width: 760px; font-size: 16px; color: var(--ink); }
        .sticker { position: absolute; top: -18px; right: 28px; background: var(--lime); border: var(--border); border-radius: 999px; padding: 6px 16px; font: 14px var(--display); text-transform: uppercase; transform: rotate(6deg); box-shadow: 4px 4px 0 var(--ink); animation: bob 3s ease-in-out infinite; }
        @keyframes bob { 50% { transform: rotate(3deg) translateY(-4px); } }
        .legend { display: grid; gap: 8px; }
        .legend span { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; border: 2.5px solid var(--ink); border-radius: 10px; background: #fff; font-weight: 700; font-size: 13px; box-shadow: 3px 3px 0 var(--ink); }
        .legend small { font-weight: 500; color: var(--muted); }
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
        .code, .code code { font-family: "Comic Mono", var(--mono); font-size: 12.5px; }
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
        .opt-pending-text { background: var(--pending); border: 2px dashed var(--ink); border-radius: 6px; animation: pulse .8s ease-in-out infinite; }
        .shake { animation: wobble .45s ease; }
        @keyframes march { to { background-position: 22.6px 0; } }
        @keyframes wobble { 20% { transform: translateX(-6px) rotate(-1.5deg); } 40% { transform: translateX(5px) rotate(1deg); } 60% { transform: translateX(-3px); } 80% { transform: translateX(2px); } }
        @keyframes pulse { 50% { transform: scale(1.12); } }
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
        .sidebar { position: sticky; top: 24px; align-self: start; display: grid; gap: 22px; max-height: calc(100vh - 48px); overflow: auto; padding: 0 10px 10px 0; scrollbar-width: thin; }
        .panel { background: #fff; border: var(--border); border-radius: 16px; box-shadow: 7px 7px 0 var(--ink); display: grid; gap: 12px; padding: 0 16px 16px; }
        .panel-head { display: flex; justify-content: space-between; align-items: center; margin: 0 -16px; padding: 10px 16px; border-bottom: var(--border); border-radius: 13px 13px 0 0; background: var(--cyan); }
        .panel-head h3 { margin: 0; font-size: 14px; }
        .panel-log .panel-head { background: var(--lime); }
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
        .log { display: grid; gap: 2px; font: 11px/1.5 var(--mono); max-height: 380px; overflow: auto; background: var(--ink); color: #e8e8e8; border-radius: 10px; padding: 8px; border: var(--border); scrollbar-width: thin; scrollbar-color: #555 var(--ink); }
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

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }
    </style>
</head>
<body x-data="{ highlight: false }" :class="highlight && 'highlight'">
    <div class="layout">
        <header class="hero">
            <span class="sticker">live demo!</span>
            <div>
                <h1>Opti<span>wire</span></h1>
                <p class="tagline">Optimistic UI for Livewire. Every card below is a real Livewire component, rendered twice from the same component: once in Blade with <code>@@foreach</code> and once in Alpine with <code>x-for</code>. Click around, then slow down or break the network in the network panel and watch things roll back.</p>
            </div>
            <div class="legend">
                <span><i class="swatch is-pending"></i> pending <small>shown before the server confirmed</small></span>
                <span><i class="swatch" style="background: var(--failed-soft); border-color: #B00016"></i> failed <small>rolled back</small></span>
                <span><i class="swatch" style="background: var(--held)"></i> held back <small>undo window, queued</small></span>
                <span><i class="swatch" style="background: var(--ok)"></i> confirmed <small>server state takes over</small></span>
            </div>
        </header>

        <div class="marquee" aria-hidden="true">
            <div class="marquee-track">
                @foreach (range(1, 2) as $copy)
                    <span>&nbsp;✦ click fast ✦ break the network ✦ watch it roll back ✦ the server is always right ✦ no wrapper components ✦ just #[Optimistic]</span>
                @endforeach
            </div>
        </div>

        <main class="cards">
            <livewire:demo.like-button />
            <livewire:demo.todo-checklist />
            <livewire:demo.todo-add />
            <livewire:demo.undo-delete />
            <livewire:demo.inline-rename />
            <livewire:demo.pin-notes />
            <livewire:demo.kanban />
            <livewire:demo.chat />
            <livewire:demo.cart />
            <livewire:demo.poll />
            <livewire:demo.notification-list />
            <livewire:demo.bulk-archive />
            <livewire:demo.dismiss-suggestions />
            <livewire:demo.duplicate-pages />
            <livewire:demo.follow-button />
            <livewire:demo.avatar-upload />
            <livewire:demo.assign-issue />
            <livewire:demo.settings-toggles />
            <livewire:demo.restore-trash />
            <livewire:demo.timer />
        </main>

        <aside class="sidebar">
            <section class="panel" x-data="{
                settings: { ...demoNetwork.settings },
                modes: [
                    ['normal', 'Normal', 'requests succeed'],
                    ['offline', 'Request dropped', 'never reaches the server'],
                    ['lost', 'Lost response', 'server ran it, answer lost'],
                    ['error', 'Server error', 'HTTP 500'],
                    ['hang', 'Hang', 'no answer until released'],
                ],
                update(patch) { demoNetwork.set(patch); this.settings = { ...demoNetwork.settings } },
            }" @demo-network:change.window="settings = { ...demoNetwork.settings }" data-test="network-panel">
                <div class="panel-head"><h3>📡 Simulated network</h3></div>
                <div class="field">
                    <label>Latency <b x-text="settings.latency + ' ms'"></b></label>
                    <input type="range" min="0" max="5000" step="100" :value="settings.latency" @input="update({ latency: +$el.value })" data-test="latency">
                </div>
                <div class="field">
                    <label>Jitter (random extra) <b x-text="settings.jitter + ' ms'"></b></label>
                    <input type="range" min="0" max="3000" step="100" :value="settings.jitter" @input="update({ jitter: +$el.value })">
                </div>
                <div class="field">
                    <label>Random failures <b x-text="settings.failRate + '%'"></b></label>
                    <input type="range" min="0" max="100" step="5" :value="settings.failRate" @input="update({ failRate: +$el.value })">
                </div>
                <div class="modes">
                    <template x-for="[mode, label, hint] in modes" :key="mode">
                        <button class="btn" :class="settings.mode === mode && 'is-on'" @click="update({ mode })" :data-test="'mode-' + mode">
                            <span x-text="label"></span><small x-text="hint"></small>
                        </button>
                    </template>
                </div>
                <label class="check"><input type="checkbox" :checked="settings.once" @change="update({ once: $el.checked })"> Only break the next request</label>
                <label class="check"><input type="checkbox" x-model="highlight"> <span>Outline elements with <code>data-optimistic</code></span></label>
                <div class="panel-actions">
                    <button class="btn small" @click="demoNetwork.releaseHung()">Release hung requests</button>
                    <button class="btn small danger" @click="location.reload()" title="The demo data is reset on every page load">Reset demo (reload)</button>
                </div>
            </section>

            <section class="panel panel-log" x-data="{
                rows: [],
                push(row) { this.rows.unshift({ ...row, id: Math.random(), at: new Date().toLocaleTimeString([], { minute: '2-digit', second: '2-digit' }) }); this.rows = this.rows.slice(0, 80) },
            }"
                @optimistic:event.window="push({ type: $event.detail.type, text: $event.detail.entry.component + ' · ' + demoCall($event.detail.entry) + ($event.detail.error ? ' · ' + $event.detail.error : '') })"
                @demo-network:request.window="$event.detail.status !== 'sending' && push({ type: 'request', text: '#' + $event.detail.id + ' ' + $event.detail.status + ($event.detail.mode !== 'normal' ? ' (' + $event.detail.mode + ')' : '') })"
                data-test="event-log">
                <div class="panel-head"><h3>🧾 Event log</h3><button class="btn small" @click="rows = []">Clear</button></div>
                <div class="log">
                    <template x-for="row in rows" :key="row.id">
                        <div class="log-row" :data-type="row.type">
                            <time x-text="row.at"></time>
                            <span class="log-type" x-text="row.type"></span>
                            <code x-text="row.text" :title="row.text"></code>
                        </div>
                    </template>
                    <span class="muted" x-show="! rows.length">$ waiting for you to click something…</span>
                </div>
            </section>
        </aside>
    </div>
</body>
</html>
