import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/portal.css',
                'resources/js/portal.js',
                'resources/css/kantor.css',
                'resources/js/kantor.js',
                'resources/js/checkin.js',
            ],
            refresh: true,
        }),
    ],
    build: {
        chunkSizeWarningLimit: 1000,
        rollupOptions: {
            output: {
                manualChunks: {
                    vendor: ['axios', 'lucide'],
                },
            },
        },
    },
});
