import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig({
  plugins: [react()],
  // Laravel serves the public directory itself; don't copy it into the build.
  publicDir: false,
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
    },
  },
  build: {
    // Laravel's @vite directive reads public/build/manifest.json.
    manifest: 'manifest.json',
    outDir: 'public/build',
    rollupOptions: {
      input: 'resources/js/app.jsx',
    },
  },
  server: {
    host: '0.0.0.0',
  },
});
