import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Google Sans', {
                    weights: [400, 500, 600],
                    subsets: ['latin', 'latin-ext', 'vietnamese'],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        // Đường dẫn tuyệt đối như /brand/logo.svg trỏ tới public/, không phải module.
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
