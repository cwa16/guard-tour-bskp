import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    // Tambahkan blok server di bawah ini:
    server: {
        host: '192.168.99.246', // Wajib disamakan dengan IP saat php artisan serve
        port: 5173,
        hmr: {
            host: '192.168.99.246',
        },
        cors: true,
    },
});
