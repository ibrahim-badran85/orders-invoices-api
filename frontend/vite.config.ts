import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';

// The dashboard is built into Laravel's public directory, so the API and the
// UI are served from one origin and there is no CORS to configure.
export default defineConfig({
  plugins: [react()],
  build: {
    outDir: '../public',
    emptyOutDir: false,
  },
  server: {
    port: 5173,
    proxy: {
      '/api': 'http://127.0.0.1:8000',
      '/up': 'http://127.0.0.1:8000',
    },
  },
  test: {
    environment: 'jsdom',
    globals: true,
    setupFiles: ['./src/test/setup.ts'],
    css: false,
  },
});
