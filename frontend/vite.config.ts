import { defineConfig } from 'vite'
import { VitePWA } from 'vite-plugin-pwa'
import vue from '@vitejs/plugin-vue'
const target = process.env.API_PROXY || 'http://127.0.0.1:8000'
export default defineConfig({
  plugins: [
    vue(),
    VitePWA({
      strategies: 'injectManifest',
      srcDir: 'src',
      filename: 'sw.ts',
      injectRegister: false,
      registerType: 'prompt',
      injectManifest: {
        globPatterns: ['**/*.{js,css,html,png,svg,ico,woff2}', 'assets/*.mp3'],
        globIgnores: ['ocr/**'],
      },
      manifest: {
        name: 'Nhà Mình Nè!',
        short_name: 'Nhà Mình',
        lang: 'vi',
        start_url: '/',
        scope: '/',
        display: 'standalone',
        background_color: '#f3f6f8',
        theme_color: '#167c68',
        icons: [...[192, 512].map((size) => ({
          src: '/brand-v2-' + size + '.png',
          sizes: size + 'x' + size,
          type: 'image/png',
          purpose: 'any' as const,
        })), { src: '/brand-v2-maskable-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' }],
      },
    }),
  ],
  build: {
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (id.includes('/node_modules/@mdi/js/')) return 'icons'
        },
      },
    },
  },
  server: {
    host: '127.0.0.1',
    strictPort: true,
    proxy: { '/api': target, '/sanctum': target },
  },
})
