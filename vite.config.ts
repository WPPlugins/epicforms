import {defineConfig} from 'vite'
import react from '@vitejs/plugin-react'
import fs from 'fs'
import path from 'path'
import tsconfigPaths from 'vite-tsconfig-paths'
import svgr from 'vite-plugin-svgr'
import tailwindcss from '@tailwindcss/vite'
import { viteStaticCopy } from 'vite-plugin-static-copy'
import { visualizer } from 'rollup-plugin-visualizer'

const wordpressHotFile = () => {
    const hotFile = path.resolve(__dirname, 'dist/.hot')
    const clean = () => {
        if (fs.existsSync(hotFile)) {
            fs.rmSync(hotFile)
        }
    }
    return {
        name: 'wordpress-hot-file',
        configureServer(server: any) {
            server.httpServer?.once('listening', () => {
                fs.mkdirSync(path.dirname(hotFile), { recursive: true })
                fs.writeFileSync(hotFile, 'https://localhost:3000')
            })
            process.on('exit', clean)
            for (const sig of ['SIGINT', 'SIGTERM', 'SIGHUP']) {
                process.once(sig, () => {
                    clean()
                    process.exit(0)
                })
            }
        },
    }
}

export default defineConfig(() => {

    const entry = process.env.ENTRY || 'src/public/index.jsx'
    const fileName = process.env.FILE_NAME || 'public'

    const isServe = process.env.npm_lifecycle_event === 'dev' || process.argv.includes('serve')

    return {
        root: '.',
        plugins: [
            react({
                jsxRuntime: 'classic',
            }),
            viteStaticCopy({
                targets: [
                    { src: 'src/public/block.json', dest: '' },
                    // { src: 'public/icons/*', dest: 'icons' },
                    // you can add more patterns as needed
                ],
            }),
            tsconfigPaths(),
            svgr(),
            tailwindcss(),
            visualizer({ open: false }),
            wordpressHotFile(),
        ],
        define: {
            'process.env.NODE_ENV': JSON.stringify(process.env.NODE_ENV),
        },
        optimizeDeps: {
            // Dev-server only: react must be prebundled here (CJS); the
            // wp.element externalization applies to production builds via
            // rollupOptions.external/globals below.
            include: [ 'react', 'react-dom', 'react-resizable', 'react-grid-layout', 'react-apexcharts', 'react-date-range', '@uppy/core', '@uppy/react' ],
        },
        build: {
            outDir: 'dist',
            emptyOutDir: false,
            copyPublicDir: false,
            sourcemap: process.env.NODE_ENV !== 'production',
            minify: 'esbuild',
            lib: {
                entry,
                name: 'EpicForms',
                // Gutenberg and Elementor bundles stay IIFE: both load widget/block
                // assets via classic script handles (block.json editorScript /
                // Elementor get_script_depends), which cannot reference an ES module.
                // The window.wp.* shims work for IIFE too, so no external/globals needed.
                // admin/public (shortcode) remain ESM.
                formats: [ 'gutenberg', 'elementor' ].includes( process.env.FILE_NAME ?? '' ) ? ['iife'] : ['es'],
                fileName,
            },
            // Shared deps (react, react-dom, @wordpress/*) are aliased to
            // src/common/shims/* at build time (see resolve.alias below), so the ESM
            // output has zero bare specifiers and needs no import map. The classic
            // wp-element/wp-i18n/... scripts (enqueued as deps of the module's stub
            // handle) provide the window.wp.* globals the shims read. No rollup
            // external/globals here — those only work for IIFE/UMD output.
        },
        resolve: {
            alias: [
                // Production only: alias shared deps to window.wp.* shims so the ESM
                // build has no bare specifiers (no import map needed). In dev these
                // resolve from node_modules so React is bundled for HMR.
                ...( process.env.NODE_ENV === 'production' ? [
                    { find: /^react$/,             replacement: path.resolve(__dirname, 'src/common/shims/wp-element.ts') },
                    { find: /^react-dom$/,         replacement: path.resolve(__dirname, 'src/common/shims/wp-element.ts') },
                    { find: /^react-dom\/client$/, replacement: path.resolve(__dirname, 'src/common/shims/wp-element.ts') },
                    { find: "@wordpress/element",      replacement: path.resolve(__dirname, 'src/common/shims/wp-element.ts') },
                    { find: "@wordpress/i18n",         replacement: path.resolve(__dirname, 'src/common/shims/wp-i18n.ts') },
                    { find: "@wordpress/components",   replacement: path.resolve(__dirname, 'src/common/shims/wp-components.ts') },
                    { find: "@wordpress/data",         replacement: path.resolve(__dirname, 'src/common/shims/wp-data.ts') },
                    { find: "@wordpress/blocks",       replacement: path.resolve(__dirname, 'src/common/shims/wp-blocks.ts') },
                    { find: "@wordpress/block-editor", replacement: path.resolve(__dirname, 'src/common/shims/wp-block-editor.ts') },
                ] : [] ),
                {
                    find: "react/jsx-runtime",
                    replacement: path.resolve(__dirname, 'src/common/shims/jsx-runtime.ts'),
                },
                {
                    find: "@epicformbuilder/common",
                    replacement: path.resolve(__dirname, 'src/common'),
                },
                {
                    find: "@epicformbuilder/public/data",
                    replacement: path.resolve(__dirname, 'src/public/data'),
                },
                {
                    find: "@epicformbuilder/public/services/api",
                    replacement: path.resolve(__dirname, 'src/public/services/api'),
                },
                {
                    find: "@epicformbuilder/public/form/components",
                    replacement: path.resolve(__dirname, 'src/public/scenes/Form/components'),
                },
                {
                    find: "@epicformbuilder/admin/data",
                    replacement: path.resolve(__dirname, 'src/admin/data'),
                },
                {
                    find: "@epicformbuilder/admin/hooks",
                    replacement: path.resolve(__dirname, 'src/admin/hooks'),
                },
                {
                    find: "@epicformbuilder/admin/images",
                    replacement: path.resolve(__dirname, 'src/admin/images'),
                },
                {
                    find: "@epicformbuilder/admin/editor/components",
                    replacement: path.resolve(__dirname, 'src/admin/scenes/Editor/components'),
                },

                {
                    find: "react-resizable",
                    replacement: path.resolve(__dirname, 'node_modules/react-resizable/index.js'),
                },
                {
                    find: "react-grid-layout",
                    replacement: path.resolve(__dirname, 'node_modules/react-grid-layout/index.ts'),
                },
                {
                    find: "react-apexcharts",
                    replacement: path.resolve(__dirname, 'node_modules/react-apexcharts/src/react-apexcharts.jsx'),
                },
                {
                    find: /^react-date-range$/,
                    replacement: path.resolve(__dirname, 'node_modules/react-date-range/src/index.js'),
                },
            ],
        },
        server: {
            https: isServe ? {
                key: fs.readFileSync(path.resolve(__dirname, 'localhost-key.pem')),
                cert: fs.readFileSync(path.resolve(__dirname, 'localhost.pem')),
            } : undefined,
            hmr: {
                protocol: 'wss',
                host: 'localhost',
            },
            cors: true,
            origin: 'https://localhost:3000',
            open: true,
            port: 3000,
            strictPort: true
        }
    }
})
