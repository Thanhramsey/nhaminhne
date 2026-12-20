import { onMounted, onBeforeUnmount, ref } from 'vue'
import { api } from '../account/store'
export type ChildNotice = { id: number; child_id: number; child_name: string; title: string; recorded_on: string; family_group_id: number; family_name: string; created_at: string; read_at: string | null }
export function useChildNotices() {
  const items = ref<ChildNotice[]>([]), unread = ref(0), page = ref(1), last = ref(1), busy = ref(false), error = ref(false)
  const controller = new AbortController()
  let timer: ReturnType<typeof setInterval> | undefined
  let refreshPending = false
  function refreshAfterRead() {
    if (busy.value) refreshPending = true
    else void sync()
  }
  function finish() {
    busy.value = false
    if (refreshPending) {
      refreshPending = false
      void sync()
    }
  }
  async function sync(n = page.value) {
    if (busy.value || controller.signal.aborted) return
    busy.value = true; error.value = false
    try {
      const { data } = await api.get('/child-notifications', { params: { page: n }, signal: controller.signal })
      items.value = data.items; unread.value = data.unread; page.value = n; last.value = data.last_page
    } catch {
      if (!controller.signal.aborted) { error.value = true; items.value = []; unread.value = 0 }
    } finally { finish() }
  }
  async function read(item: ChildNotice) {
    if (item.read_at) return true
    if (busy.value) return false
    busy.value = true
    try {
      await api.put('/child-notifications/' + item.id, {}, { signal: controller.signal })
      item.read_at = new Date().toISOString(); unread.value = Math.max(0, unread.value - 1)
      return true
    } catch { items.value = []; unread.value = 0; error.value = true; return false }
    finally { finish() }
  }
  const visible = () => { if (!document.hidden) sync() }
  onMounted(() => { sync(); timer = setInterval(visible, 60000); window.addEventListener('focus', visible); document.addEventListener('visibilitychange', visible) })
  onBeforeUnmount(() => { controller.abort(); clearInterval(timer); window.removeEventListener('focus', visible); document.removeEventListener('visibilitychange', visible) })
  return { items, unread, page, last, busy, error, sync, read, refreshAfterRead }
}
