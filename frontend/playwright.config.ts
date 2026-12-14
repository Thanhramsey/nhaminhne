import { defineConfig } from '@playwright/test'
export default defineConfig({
  testDir: 'e2e',
  use: { channel: 'chrome', baseURL: 'http://127.0.0.1:5173' },
  projects: [
    { name: 'mobile', use: { viewport: { width: 360, height: 800 } } },
    { name: 'desktop', use: { viewport: { width: 1366, height: 800 } } },
  ],
})
