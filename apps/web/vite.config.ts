import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { VitePWA } from 'vite-plugin-pwa'

export default defineConfig({
  plugins: [
    react(),
    tailwindcss(),
    VitePWA({
      registerType: 'prompt',
      includeAssets: [
        'favicon.svg',
        'brand/marlova-horizontal-compact.svg',
        'brand/marlova-icon-192.png',
        'brand/marlova-icon-512.png',
      ],
      manifest: {
        name: 'Marlova',
        short_name: 'Marlova',
        description: 'AI-assisted, reviewable nutrition estimates from a meal photo.',
        start_url: '/today',
        display: 'standalone',
        orientation: 'portrait',
        theme_color: '#3B168F',
        background_color: '#FBFAFE',
        icons: [
          { src: '/brand/marlova-icon-192.png', sizes: '192x192', type: 'image/png', purpose: 'any' },
          { src: '/brand/marlova-icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'any' },
          { src: '/brand/marlova-icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
        ],
        shortcuts: [
          { name: 'Log a meal', short_name: 'Log meal', url: '/log/category', icons: [{ src: '/brand/marlova-icon-192.png', sizes: '192x192', type: 'image/png' }] }
        ]
      },
      workbox: {
        navigateFallbackDenylist: [/^\/api\//, /^\/sanctum\//],
        runtimeCaching: [
          {
            urlPattern: ({ request }) => request.destination === 'document',
            handler: 'NetworkFirst',
            options: { cacheName: 'marlova-shell', networkTimeoutSeconds: 3 }
          }
        ]
      }
    })
  ],
  server: {
    port: 4173,
    host: '127.0.0.1',
    proxy: {
      '/api': 'http://127.0.0.1:8000',
      '/sanctum': 'http://127.0.0.1:8000',
    }
  },
  build: {
    target: 'es2020',
    sourcemap: true,
    chunkSizeWarningLimit: 550
  }
})
