import { computed, reactive } from 'vue'
import { max, plus, lunar } from './dates'

export type LunarReminderSettings = {
  enabled: boolean
  daysBefore: number
}

export type LunarObservance = {
  date: string
  day: 1 | 15
  month: number
  year: number
  isLeap: boolean
  label: string
}

const defaults: LunarReminderSettings = { enabled: true, daysBefore: 3 }
const settings = reactive(new Map<number, LunarReminderSettings>())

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
        return { enabled: value.enabled, daysBefore: value.daysBefore! }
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
  const config = computed(() => settings.get(userId) ?? { ...defaults })
  const update = (patch: Partial<LunarReminderSettings>) => {
    const next = { ...config.value, ...patch }
    if (
      !Number.isInteger(next.daysBefore) ||
      next.daysBefore < 0 ||
      next.daysBefore > 30
    )
      return
    settings.set(userId, next)
    try {
      localStorage.setItem(`nhaminh.lunar-reminder.${userId}`, JSON.stringify(next))
    } catch {
      // The setting still applies for the current app session.
    }
  }
  const due = (date: string) => {
    if (!config.value.enabled) return null
    const observance = nextLunarObservance(date)
    if (!observance) return null
    const remindOn = plus(observance.date, -config.value.daysBefore)
    return date >= remindOn ? { ...observance, remindOn } : null
  }
  return { config, update, due }
}
