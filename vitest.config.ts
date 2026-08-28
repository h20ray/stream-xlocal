import { fileURLToPath, URL } from 'node:url';
import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [vue()],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            '@ptcg': fileURLToPath(
                new URL(
                    './vendor/xlocal/ptcg-xlocal/resources/js',
                    import.meta.url,
                ),
            ),
        },
    },
    test: {
        environment: 'happy-dom',
        globals: true,
        include: ['resources/js/**/*.test.ts'],
        restoreMocks: true,
        clearMocks: true,
        setupFiles: ['resources/js/composables/player/__tests__/setup.ts'],
    },
});
