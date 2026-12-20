import { onScopeDispose, ref } from 'vue'
import axios from 'axios'
import { api } from '../account/store'

export type Club = { id: number; name: string }
type Birthday = { date: string; name: string; family: string; days: number; age: number; adjusted: boolean }
type Preferences = { clubs: Club[]; football_minutes: number | null; birthday_days: number | null }
type Settings = Preferences & {
  version: number; ready: boolean; pushReady: boolean; birthdays?: Birthday[]
}

export function usePersonalAlerts(birthdays = false) {
  const settings = ref<Settings>()
  const error = ref('')
  const busy = ref(false)
  const controller = new AbortController()
  const config = { signal: controller.signal, params: { birthdays: Number(birthdays) } }
  onScopeDispose(() => controller.abort())

  async function load() {
    busy.value = true
    error.value = ''
    try {
      settings.value = (await api.get<Settings>('/me/alerts', config)).data
    } catch { error.value = 'Không tải được tùy chọn nhắc.' }
    finally { busy.value = false }
  }

  async function save(change: Partial<Preferences>) {
    if (!settings.value?.ready || busy.value) return
    busy.value = true
    error.value = ''
    try {
      settings.value = (await api.put<Settings>('/me/alerts', {
        ...change, version: settings.value.version,
      }, config)).data
    } catch (e) {
      if (axios.isAxiosError(e) && e.response?.status === 409) {
        await load()
        error.value = 'Tùy chọn đã thay đổi. Hãy chọn lại.'
      } else error.value = 'Chưa lưu được tùy chọn nhắc.'
    } finally { busy.value = false }
  }
  void load()
  return { settings, error, busy, load, save }
}
