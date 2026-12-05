import { defineConfig } from 'vite'
import { fileURLToPath } from 'node:url'

// Only PHP 8.4 ships: the loaders for the other versions point at an empty module.
const stub = fileURLToPath(new URL('./src/stub.js', import.meta.url))
const otherVersions = ['5-2', '7-4', '8-0', '8-1', '8-2', '8-3', '8-5']

export default defineConfig({
    base: './',
    build: {
        outDir: '../docs',
        emptyOutDir: false,
        target: 'es2022',
        assetsInlineLimit: 0,
        chunkSizeWarningLimit: 4096,
        // No HTML here: build.mjs adds the script to the pre-rendered pages.
        rollupOptions: {
            input: fileURLToPath(new URL('./src/boot.js', import.meta.url)),
            output: { entryFileNames: 'assets/boot.js' },
        },
    },
    // php-wasm's binary files (the PHP runtime, ICU data, extensions) are plain assets.
    assetsInclude: ['**/*.wasm', '**/*.dat', '**/*.so'],
    worker: { format: 'es' },
    resolve: {
        alias: Object.fromEntries(otherVersions.map(version => [`@php-wasm/web-${version}`, stub])),
    },
})
