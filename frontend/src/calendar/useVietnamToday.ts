import { onBeforeUnmount, ref } from 'vue'
import { today } from './dates'

export function useVietnamToday() {
  const day = ref(today())
  const refresh = () => { day.value = today() }
  const visible = () => { if (!document.hidden) refresh() }
  const timer = window.setInterval(refresh, 60000)
  window.addEventListener('focus', refresh)
  document.addEventListener('visibilitychange', visible)
  onBeforeUnmount(() => {
    window.clearInterval(timer)
    window.removeEventListener('focus', refresh)
    document.removeEventListener('visibilitychange', visible)
  })
  return day
}
