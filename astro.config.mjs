import { defineConfig } from 'astro/config';
import tailwindcss from '@tailwindcss/vite';

const remotePatterns = [{ protocol: 'https' }, { protocol: 'http' }];

export default defineConfig({
  output: 'static',
  vite: {
    plugins: [tailwindcss()],
  },
  image: {
    remotePatterns,
  },
});
