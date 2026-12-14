import { it, expect, vi } from 'vitest'
import { createPinia } from 'pinia'
import axios from 'axios'
import { useHealth } from './health'
it('không nhầm HTML fallback với API', async () => {
  vi.spyOn(axios, 'get').mockResolvedValueOnce({ data: '<html>' })
  const h = useHealth(createPinia())
  await h.check()
  expect(h.status).toBe('Không thể kết nối')
})
