import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';
import { fileURLToPath, URL } from 'node:url';
import { existsSync } from 'fs';

// Helper to locate PHP binary on shared hosting / Plesk servers
function findPhpBinary(): string {
    if (process.env.PHP_BINARY) {
        return process.env.PHP_BINARY;
    }
    const pleskPaths = [
        '/opt/plesk/php/8.5/bin/php',
        '/opt/plesk/php/8.4/bin/php',
        '/opt/plesk/php/8.3/bin/php',
        '/opt/plesk/php/8.2/bin/php',
    ];
    for (const path of pleskPaths) {
        if (existsSync(path)) {
            return path;
        }
    }
    return 'php';
}

export default defineConfig({
    server: {
        host: 'localhost',
        cors: true,
        watch: {
            ignored: [
                '**/storage/framework/views/**',
                '**/storage/logs/**',
                '**/resources/js/actions/**',
                '**/resources/js/routes/**',
            ],
        },
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts', 'resources/js/maintenance.ts'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
            command: `${findPhpBinary()} artisan wayfinder:generate`,
        }),
    ],
    resolve: {
        alias: {
            '@ptcg': fileURLToPath(
                new URL('./vendor/xlocal/ptcg-xlocal/resources/js', import.meta.url),
            ),
        },
    },
});
