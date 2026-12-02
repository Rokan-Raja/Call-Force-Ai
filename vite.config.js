import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import {
    defineConfig
} from 'vite';
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.jsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    esbuild: {
        jsx: 'automatic',
    },
    build: {
        rollupOptions: {
            onwarn(warning, warn) {
                // Ignore benign annotation-position warnings emitted by dependencies (e.g. zod).
                if (warning.code === 'INVALID_ANNOTATION' || warning.code === 'ANNOTATION') {
                    return;
                }

                warn(warning);
            },
        },
    },
});