import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/about.css',
                'resources/css/artworks.css',
                'resources/css/bookshelf.css',
                'resources/css/books.css',
                'resources/css/contact.css',
                'resources/css/diwans.css',
                'resources/css/interviews.css',
                'resources/css/literature.css',
                'resources/css/privacy.css',
                'resources/css/publication-reader.css',
                'resources/js/app.js',
                'resources/js/artworks.js',
                'resources/js/contact.js',
                'resources/js/home.js',
                'resources/js/home-scroll.js',
                'resources/js/interviews.js',
                'resources/js/literature.js',
                'resources/js/privacy.js',
                'resources/js/publication-reader.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        host: '127.0.0.1',
        port: 5173,
        cors: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
