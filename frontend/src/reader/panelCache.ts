import { shallowRef } from 'vue'
import { detectPanels, wholePage, type Panel } from './panels'

// Finds panels once per page and reading order, from the image the browser already caches.
export function usePanelCache(source: (page: number) => string) {
  const found = shallowRef(new Map<string, Panel[]>())
  const pending = new Set<string>()
  const key = (page: number, rtl: boolean) => page + (rtl ? 'r' : 'l')

  function load(page: number, rtl: boolean) {
    const id = key(page, rtl)
    if (found.value.has(id) || pending.has(id)) return
    pending.add(id)
    const image = new Image()
    const done = (panels: Panel[]) => {
      pending.delete(id)
      found.value = new Map(found.value).set(id, panels)
    }
    image.onload = () => done(detectPanels(image, rtl))
    image.onerror = () => done([wholePage])
    image.src = source(page)
  }
  return { load, get: (page: number, rtl: boolean) => found.value.get(key(page, rtl)) }
}
