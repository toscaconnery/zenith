import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react'

export default defineConfig({
    plugins: [
        laravel({
            input: 
                [
                    'resources/css/app.css',
                    'resources/js/main.jsx'
                ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        react(),
        tailwindcss(),
    ],
    
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        origin: 'http://192.168.1.20:5173',
        cors: {
            origin: [
                'http://192.168.1.20:8000',
            ],
        },
        hmr: {
            host: '192.168.1.20',
        },
        proxy: {
            '/api': 'http://localhost:8000',
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },

});
