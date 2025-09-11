import { defineConfig } from 'vite';
import { resolve } from 'path';
import manifestSRI from 'vite-plugin-manifest-sri';

export default defineConfig({
    plugins: [
        manifestSRI({
            algorithms: ['sha384']
        })
    ],
    build: {
        rollupOptions: {
            input: {
                'iframe-wrapper': resolve(__dirname, 'resources/js/widget/iframe/wrapper.ts'),
                'iframe-child': resolve(__dirname, 'resources/js/widget/iframe/child.ts'),
                'widget': resolve(__dirname, 'resources/js/widget/index.ts'),
                'iframe-styles': resolve(__dirname, 'resources/css/widget-iframe.css'),
                'iframe-init': resolve(__dirname, 'resources/js/widget/iframe/iframe-init.js')
            },
            output: {
                entryFileNames: '[name]-[hash].js',
                chunkFileNames: '[name]-[hash].js',
                assetFileNames: '[name]-[hash].[ext]',
                globals: {}
            },
            external: []
        },
        outDir: 'public/widget/build',
        emptyOutDir: true,
        minify: 'terser',
        sourcemap: true,
        manifest: 'manifest.json', // Put manifest in root of build directory
        target: 'es2015',
        copyPublicDir: false
    },
    resolve: {
        alias: {
            '@': resolve(__dirname, 'resources/js'),
            '@/widget': resolve(__dirname, 'resources/js/widget')
        }
    },
    define: {
        'process.env.NODE_ENV': JSON.stringify(process.env.NODE_ENV || 'production')
    },
    server: {
        origin: 'http://localhost:5173'
    }
});