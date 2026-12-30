import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [vue()],
    test: {
        environment: 'jsdom',
        include: ['resources/js/tests/**/*.test.js'],
        clearMocks: true,
        restoreMocks: true,
    },
});
