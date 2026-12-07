import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/admin.js',
                'resources/js/chat.js',
            ],
            refresh: true,
        }),
        vue({
            template: {
                compilerOptions: {
                    // Elemen dengan huruf hubung (custom element) dianggap sebagai elemen native,
                    // bukan komponen Vue, agar markup Blade/HTML standar tidak menyebabkan peringatan kompilasi.
                    isCustomElement: (tag) => tag.includes('-'),
                },
            },
        }),
    ],
});

