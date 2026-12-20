import { ref, computed, watch } from 'vue'
import { api, useAccount } from '../account/store'
import { max, min } from './dates'
export const repeats = {
  once: 'Một lần',
  daily: 'Hằng ngày',
  weekly: 'Hằng tuần',
  monthly: 'Hằng tháng',
  yearly: 'Hằng năm dương lịch',
  lunar: 'Hằng năm âm lịch',
}
export type Draft = {
  title: string
  starts_on: string
  recurrence: keyof typeof repeats
  missing_policy: 'last' | 'skip'
  leap_policy: 'regular' | 'leap' | 'both'
  lead_days: number | null
  reminder_time?: string
  reminder_repeat_days?: number
}
export type Item = Draft & {
  source_scope?: 'personal' | 'household' | 'family_group'
  source_space_id?: number
  source_name?: string | null
  aggregated?: boolean
  id: number
  editable: boolean
  occurrences: { date: string; done: boolean; remind: string | null }[]
}
export function useEvents(from: () => string, to: () => string, includeFamily: () => boolean = () => true) {
  const account = useAccount()
  const path = computed(
    () =>
      '/calendar/' +
      account.profile!.active.type +
      '/' +
      account.profile!.active.id +
      '/events',
  )
  const events = ref<Item[]>([]),
    loading = ref(false),
    error = ref('')
  let generation = 0
  async function load() {
    const request = ++generation
    const url = path.value
    const start = from(),
      end = to()
    const family = includeFamily()
    loading.value = true
    error.value = ''
    events.value = []
    try {
      let page = 1
      const all: Item[] = []
      while (request === generation) {
        const { data } = await api.get<{ events: Item[]; last_page: number }>(
          url,
          {
            params: {
              from: start < min ? min : start,
              to: end > max ? max : end,
              page,
              include_family: family ? 1 : 0,
            },
          },
        )
        all.push(...data.events)
        if (page++ >= data.last_page) break
      }
      if (request === generation) events.value = [...new Map(all.map(event => [event.id, event])).values()]
    } catch {
      if (request === generation)
        error.value =
          'Không tải được lịch. Hãy kiểm tra kết nối và quyền truy cập.'
    } finally {
      if (request === generation) loading.value = false
    }
  }
  watch([from, to, includeFamily], load, { immediate: true })
  const rows = computed(() =>
    events.value
      .flatMap((event) => event.occurrences.map((o) => ({ event, ...o })))
      .sort((a, b) => a.date.localeCompare(b.date)),
  )
  async function mark(id: number, date: string, action: string, source?: Item) {
    await account.run(async () => {
      const origin = source?.aggregated && source.source_scope === 'family_group' && source.source_space_id ? `/calendar/family_group/${source.source_space_id}/events` : path.value
      await api.put(origin + '/' + id + '/reminder', { date, action })
      await load()
    })
  }
  return { rows, loading, error, load, path, mark }
}
