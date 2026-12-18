import { computed, reactive, onMounted, onBeforeUnmount } from 'vue'
import { api } from '../account/store'
import { max, plus, lunar } from './dates'

export type LunarReminderSettings = {
  enabled: boolean
  daysBefore: number
  reminderTime: string
  version: number
}

export type LunarObservance = {
  date: string
  day: 1 | 15
  month: number
  year: number
  isLeap: boolean
  label: string
}

const defaults: LunarReminderSettings = { enabled: true, daysBefore: 3, reminderTime: '08:00', version: 0 }
const settings = reactive(new Map<number, LunarReminderSettings>())
const statuses = reactive(new Map<number, { loading: boolean; saving: boolean; error: string; pushReady: boolean | null }>())
const pending = new Map<number, Promise<void>>()
type ServerSettings = { exists: boolean; enabled: boolean; days_before: number; reminder_time: string; version: number; push_ready: boolean }

function readSettings(userId: number): LunarReminderSettings {
  try {
    const saved = localStorage.getItem(`nhaminh.lunar-reminder.${userId}`)
    if (saved) {
      const value = JSON.parse(saved) as Partial<LunarReminderSettings>
      if (
        typeof value.enabled === 'boolean' &&
        Number.isInteger(value.daysBefore) &&
        value.daysBefore! >= 0 &&
        value.daysBefore! <= 30
      )
        return { enabled: value.enabled, daysBefore: value.daysBefore!, reminderTime: typeof value.reminderTime === 'string' && /^([01]\d|2[0-3]):[0-5]\d$/.test(value.reminderTime) ? value.reminderTime : '08:00', version: 0 }
    }
  } catch {
    // Use the default when local storage is unavailable or malformed.
  }
  return { ...defaults }
}

export function nextLunarObservance(from: string): LunarObservance | null {
  for (let offset = 0; offset <= 32; offset++) {
    const date = plus(from, offset)
    if (date > max) return null
    const value = lunar(date)
    if (value.date !== 1 && value.date !== 15) continue
    const day = value.date as 1 | 15
    return {
      date,
      day,
      month: value.month,
      year: value.year,
      isLeap: value.isLeap,
      label: `${day === 1 ? 'Mùng 1' : 'Rằm'} tháng ${value.month}${value.isLeap ? ' nhuận' : ''}`,
    }
  }
  return null
}

export function useLunarReminder(userId: number) {
  if (!settings.has(userId)) settings.set(userId, readSettings(userId))
  if (!statuses.has(userId)) statuses.set(userId, { loading: false, saving: false, error: '', pushReady: null })
  const status = statuses.get(userId)!
  const config = computed(() => settings.get(userId) ?? { ...defaults })
  function apply(data: ServerSettings, notify = true) {
    const changed = data.version !== config.value.version
    const next = { enabled: data.enabled, daysBefore: data.days_before, reminderTime: data.reminder_time, version: data.version }
    settings.set(userId, next)
    status.pushReady = data.push_ready
    try { localStorage.setItem(`nhaminh.lunar-reminder.${userId}`, JSON.stringify(next)) } catch { /* Server remains the source of truth. */ }
    if (changed && notify) window.dispatchEvent(new Event('nhaminh:lunar-updated'))
  }
  async function load() {
    if (pending.has(userId)) return pending.get(userId)
    const task = (async () => {
      status.loading = true; status.error = ''
      try {
        const response = await api.get<ServerSettings>('/me/lunar-reminders')
        if (response.data.exists) apply(response.data, config.value.version > 0)
        else {
          // One-time import preserves an existing device's opt-out; never replay a stale write.
          const local = config.value
          const saved = await api.put<ServerSettings>('/me/lunar-reminders', { enabled: local.enabled, days_before: local.daysBefore, reminder_time: local.reminderTime, version: 0 })
          apply(saved.data)
        }
      } catch {
        status.error = 'Chưa đồng bộ thiết lập. Kết nối mạng rồi thử lại; Push dùng thiết lập đã lưu trên máy chủ.'
      } finally { status.loading = false; pending.delete(userId) }
    })()
    pending.set(userId, task)
    return task
  }
  const update = async (patch: Partial<LunarReminderSettings>) => {
    if (status.loading || status.saving) return
    const next = { ...config.value, ...patch }
    if (
      !Number.isInteger(next.daysBefore) ||
      next.daysBefore < 0 ||
      next.daysBefore > 30 || !/^([01]\d|2[0-3]):[0-5]\d$/.test(next.reminderTime)
    )
      return
    status.saving = true; status.error = ''
    try {
      const response = await api.put<ServerSettings>('/me/lunar-reminders', { enabled: next.enabled, days_before: next.daysBefore, reminder_time: next.reminderTime, version: config.value.version })
      apply(response.data)
    } catch {
      status.error = 'Chưa lưu được hoặc thiết lập đã đổi trên máy khác. Tải lại thiết lập trước khi sửa tiếp.'
    } finally { status.saving = false }
  }
  const focus = () => { if (!status.saving && !document.hidden) load() }
  onMounted(() => { load(); window.addEventListener('focus', focus) })
  onBeforeUnmount(() => window.removeEventListener('focus', focus))
  const due = (date: string) => {
    if (!config.value.enabled) return null
    const observance = nextLunarObservance(date)
    if (!observance) return null
    const remindOn = plus(observance.date, -config.value.daysBefore)
    return date >= remindOn ? { ...observance, remindOn } : null
  }
  return { config, update, due, status, load }
}
