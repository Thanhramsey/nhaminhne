import { ref, onUnmounted } from 'vue'
import { api } from '../account/store'
type Notice = {
  id: number
  title: string
  occurrence: string
  due_on: string
  read_at: string | null
  reminder_time?: string
  personal_lunar?: boolean
  source_name?: string | null
}
type Result = {
  items: Notice[]
  unread: number
  last_page: number
  next: number | null
}
export function useInbox(path: string) {
  const items = ref<Notice[]>([]),
    unread = ref(0),
    busy = ref(false),
    error = ref(false),
    page = ref(1),
    last = ref(1)
  let version = 0
  async function sync(current = 1) {
    const request = ++version
    busy.value = true
    error.value = false
    try {
      let after: number | null = 0
      while (after !== null && request === version) {
        const result: Result = (
          await api.post<Result>(path, { page: current, after })
        ).data
        if (request !== version) return
        after = result.next
        items.value = result.items
        unread.value = result.unread
        page.value = current
        last.value = result.last_page
      }
    } catch {
      if (request === version) {
        items.value = []
        unread.value = 0
        error.value = true
      }
    } finally {
      if (request === version) busy.value = false
    }
  }
  async function read(item: Notice) {
    if (item.read_at) return true
    if (busy.value) return false
    busy.value = true
    try {
      await api.put(path + '/' + item.id)
      item.read_at = new Date().toISOString()
      unread.value = Math.max(0, unread.value - 1)
      return true
    } catch {
      error.value = true
      items.value = []
      unread.value = 0
      return false
    } finally {
      busy.value = false
    }
  }
  onUnmounted(() => version++)
  return { items, unread, busy, error, page, last, sync, read }
}
