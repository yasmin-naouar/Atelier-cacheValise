import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', 'resources/js/app.js', 'resources/js/charts.js'],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            // Bootstrap 5 still uses Sass features that newer Sass reports as deprecated.
            scss: { quietDeps: true, silenceDeprecations: ['import', 'if-function'] },
        },
    },
});
