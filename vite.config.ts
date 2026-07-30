import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';
import { readdirSync, statSync, existsSync } from 'fs';
import { relative, join, resolve } from 'path';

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

// Helper to recursively find vue page components for Vite entry points
function getPageFiles(dir: string, baseDir: string): string[] {
    let results: string[] = [];
    const list = readdirSync(dir);
    list.forEach((file) => {
        const filePath = join(dir, file);
        const stat = statSync(filePath);
        if (stat && stat.isDirectory()) {
            results = results.concat(getPageFiles(filePath, baseDir));
        } else if (file.endsWith('.vue')) {
            // Convert to relative path with forward slashes
            const relativePath = relative(baseDir, filePath).replace(/\\/g, '/');
            results.push(relativePath);
        }
    });
    return results;
}

const rootPath = resolve(__dirname);
const pagesPath = resolve(rootPath, 'resources/js/pages');
const pages = getPageFiles(pagesPath, rootPath);

export default defineConfig({
    server: {
        host: 'localhost',
        cors: true,
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 
                'resources/js/app.ts',
                ...pages
            ],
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
});
