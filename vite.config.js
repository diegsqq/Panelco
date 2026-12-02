import { readdirSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Every page stylesheet in resources/css/pages is its own entry, loaded with @vite() by its view.
const pageStyles = readdirSync('resources/css/pages')
    .filter((file) => file.endsWith('.css'))
    .map((file) => `resources/css/pages/${file}`);

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/p3.css',
                ...pageStyles,
                'resources/js/app.js',
            ],
            refresh: true,
        }),
    ],
});
