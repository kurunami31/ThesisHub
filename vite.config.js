import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

/*
 * Tailwind and the remote font loader are intentionally not enabled.
 *
 * The interface is hand-written CSS built on the two brand colours, so a
 * utility framework would only add a build step and a layer of classes to
 * override. The font is a system stack, which also means the defence works
 * with no network.
 */
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/auth.css',
                'resources/css/landing.css',
                'resources/js/app.js',
                'resources/js/landing.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        // Bind to IPv4 so public/hot and the CSP agree. Without this Vite can
        // announce [::1]:5173 while the policy lists 127.0.0.1:5173, and the
        // browser blocks every stylesheet and module.
        host: '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
