import { onBeforeUnmount, reactive, ref, type Ref } from 'vue'

type Options = {
  stage: Ref<HTMLElement | undefined>
  size: () => [number, number] | undefined
  /** 1 when the next page is on the right, -1 for right-to-left books. */
  side: () => 1 | -1
  canTurn: (delta: 1 | -1) => boolean
  commit: (delta: 1 | -1) => void
  edge: (delta: 1 | -1) => void
  tapCenter: () => void
}

// Swipe to turn, pinch or double tap to zoom, drag to pan while zoomed.
export function usePageGestures(options: Options) {
  const zoom = reactive({ scale: 1, x: 0, y: 0 })
  const drag = ref(0)
  const animating = ref(false)
  const pointers = new Map<number, { x: number; y: number }>()
  let start = { x: 0, y: 0, tx: 0, ty: 0, time: 0 }
  let pinch: { distance: number; scale: number; x: number; y: number } | undefined
  let moved = false
  let lastTap = 0
  let tapTimer = 0
  let turnTimer = 0

  function rect() {
    return options.stage.value!.getBoundingClientRect()
  }
  // Position relative to the centre of the stage, which is the transform origin.
  function point(x: number, y: number) {
    const r = rect()
    return { x: x - r.left - r.width / 2, y: y - r.top - r.height / 2 }
  }
  function clamp() {
    const size = options.size()
    if (!size || !options.stage.value) return
    const r = rect()
    const fit = Math.min(r.width / size[0], r.height / size[1])
    const maxX = Math.max(0, (size[0] * fit * zoom.scale - r.width) / 2)
    const maxY = Math.max(0, (size[1] * fit * zoom.scale - r.height) / 2)
    zoom.x = Math.min(maxX, Math.max(-maxX, zoom.x))
    zoom.y = Math.min(maxY, Math.max(-maxY, zoom.y))
  }
  function reset() {
    zoom.scale = 1
    zoom.x = 0
    zoom.y = 0
    drag.value = 0
  }
  function finish(delta?: 1 | -1) {
    clearTimeout(turnTimer)
    animating.value = false
    if (delta) {
      reset()
      options.commit(delta)
    }
  }
  function turn(delta: 1 | -1) {
    if (animating.value) return
    if (!options.canTurn(delta)) {
      settle()
      return options.edge(delta)
    }
    const width = options.stage.value?.clientWidth ?? 0
    zoom.scale = 1
    zoom.x = zoom.y = 0
    if (!width || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return finish(delta)
    animating.value = true
    drag.value = -delta * options.side() * width
    turnTimer = window.setTimeout(() => finish(delta), 200)
  }
  function settle() {
    if (!drag.value) return
    animating.value = true
    drag.value = 0
    turnTimer = window.setTimeout(() => finish(), 200)
  }
  function tap(x: number, y: number) {
    const r = rect()
    const ratio = (x - r.left) / r.width
    if (zoom.scale === 1 && (ratio < 0.3 || ratio > 0.7)) {
      return turn(ratio > 0.7 ? options.side() : (-options.side() as 1 | -1))
    }
    const now = performance.now()
    clearTimeout(tapTimer)
    if (now - lastTap < 300) {
      lastTap = 0
      if (zoom.scale > 1) return reset()
      const p = point(x, y)
      zoom.scale = 2.2
      zoom.x = p.x * (1 - zoom.scale)
      zoom.y = p.y * (1 - zoom.scale)
      return clamp()
    }
    lastTap = now
    tapTimer = window.setTimeout(options.tapCenter, 300)
  }
  function middle() {
    const [a, b] = [...pointers.values()]
    return { distance: Math.hypot(a.x - b.x, a.y - b.y), ...point((a.x + b.x) / 2, (a.y + b.y) / 2) }
  }
  function anchor() {
    const p = [...pointers.values()][0]
    start = { x: p.x, y: p.y, tx: zoom.x, ty: zoom.y, time: performance.now() }
  }
  function down(e: PointerEvent) {
    if (animating.value || e.button > 0) return
    options.stage.value?.setPointerCapture(e.pointerId)
    pointers.set(e.pointerId, { x: e.clientX, y: e.clientY })
    if (pointers.size === 1) {
      moved = false
      anchor()
    } else if (pointers.size === 2) {
      moved = true
      drag.value = 0
      clearTimeout(tapTimer)
      const m = middle()
      // Image point under the fingers when the pinch starts.
      pinch = { distance: m.distance || 1, scale: zoom.scale, x: (m.x - zoom.x) / zoom.scale, y: (m.y - zoom.y) / zoom.scale }
    }
  }
  function move(e: PointerEvent) {
    if (!pointers.has(e.pointerId)) return
    pointers.set(e.pointerId, { x: e.clientX, y: e.clientY })
    if (pinch && pointers.size >= 2) {
      const m = middle()
      zoom.scale = Math.min(4, Math.max(1, (pinch.scale * m.distance) / pinch.distance))
      zoom.x = m.x - pinch.x * zoom.scale
      zoom.y = m.y - pinch.y * zoom.scale
      return clamp()
    }
    const dx = e.clientX - start.x
    const dy = e.clientY - start.y
    if (Math.hypot(dx, dy) > 8) moved = true
    if (!moved) return
    if (zoom.scale > 1) {
      zoom.x = start.tx + dx
      zoom.y = start.ty + dy
      clamp()
    } else drag.value = dx
  }
  function up(e: PointerEvent) {
    if (!pointers.delete(e.pointerId)) return
    if (pointers.size) {
      // One finger left after a pinch keeps panning from where it is.
      pinch = undefined
      anchor()
      return
    }
    if (pinch || zoom.scale < 1.05) {
      if (zoom.scale < 1.05) zoom.scale = 1, zoom.x = 0, zoom.y = 0
      pinch = undefined
    }
    if (e.type === 'pointercancel') return settle()
    if (!moved) return tap(e.clientX, e.clientY)
    const dx = drag.value
    const speed = Math.abs(dx) / Math.max(1, performance.now() - start.time)
    const width = options.stage.value?.clientWidth ?? 320
    if (Math.abs(dx) > width * 0.2 || (Math.abs(dx) > 24 && speed > 0.4)) {
      turn(dx < 0 ? options.side() : (-options.side() as 1 | -1))
    } else settle()
  }
  onBeforeUnmount(() => {
    clearTimeout(tapTimer)
    clearTimeout(turnTimer)
  })
  return { zoom, drag, animating, reset, turn, down, move, up }
}
