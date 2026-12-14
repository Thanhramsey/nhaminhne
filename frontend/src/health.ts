import { defineStore } from 'pinia'
import axios from 'axios'
export const useHealth = defineStore('health', {
  state: () => ({ unavailable: false, status: 'Đang kết nối…' }),
  actions: {
    async check() {
      try {
        const { data } = await axios.get('/api/v1/health', { timeout: 5000 })
        if (data.status !== 'ok') throw Error()
        this.unavailable = false
        this.status = 'Đã kết nối'
      } catch {
        this.unavailable = true
        this.status = 'Không thể kết nối'
      }
    },
  },
})
