import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';
import { existsSync } from 'fs';

// Helper to locate PHP binary on shared hosting / Plesk servers
function findPhpBinary(): string {
    if (process.env.PHP_BINARY) {
        return process.env.PHP_BINARY;
    }
    const candidatePaths = [
        '/opt/homebrew/bin/php',
        '/opt/plesk/php/8.5/bin/php',
        '/opt/plesk/php/8.4/bin/php',
        '/opt/plesk/php/8.3/bin/php',
        '/opt/plesk/php/8.2/bin/php',
    ];
    for (const path of candidatePaths) {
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
            input: [
                'resources/css/app.css',
                'resources/js/app.ts',
                'resources/js/maintenance.ts',
            ],
            ssr: 'resources/js/ssr.ts',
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
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        if (
                            id.includes('reka-ui') ||
                            id.includes('radix-vue') ||
                            id.includes('class-variance-authority') ||
                            id.includes('tailwind-merge') ||
                            id.includes('clsx')
                        ) {
                            return 'vendor-ui';
                        }
                        if (
                            id.includes('vue-i18n') ||
                            id.includes('@intlify')
                        ) {
                            return 'vendor-i18n';
                        }
                        if (id.includes('@material/material-color-utilities')) {
                            return 'vendor-material';
                        }
                        if (id.includes('cropperjs')) {
                            return 'vendor-cropper';
                        }
                        if (id.includes('ogl')) {
                            return 'vendor-ogl';
                        }
                    }
                },
            },
        },
    },
});
