import { onMounted, onUnmounted } from 'vue'

// iOS resizes the visible viewport for the keyboard, not the layout viewport.
export function useMobileViewport() {
  let frame = 0
  const viewport = window.visualViewport
  const root = document.documentElement
  function update() {
    cancelAnimationFrame(frame)
    frame = requestAnimationFrame(() => {
      const focused = document.activeElement
      const editing = focused instanceof HTMLElement && focused.matches('input:not([readonly]):not([disabled]), textarea:not([readonly]):not([disabled]), [contenteditable="true"]')
      const unzoomed = !viewport || Math.abs(viewport.scale - 1) < 0.05
      const keyboard = !!editing && unzoomed && window.innerHeight - (viewport?.height ?? window.innerHeight) > 150
      root.classList.toggle('app-keyboard-open', keyboard)
      root.style.setProperty('--app-visible-height', `${viewport?.height ?? window.innerHeight}px`)
      root.style.setProperty('--app-visible-top', `${viewport?.offsetTop ?? 0}px`)
    })
  }
  onMounted(() => {
    viewport?.addEventListener('resize', update)
    viewport?.addEventListener('scroll', update)
    window.addEventListener('resize', update)
    document.addEventListener('focusin', update)
    document.addEventListener('focusout', update)
    update()
  })
  onUnmounted(() => {
    cancelAnimationFrame(frame)
    viewport?.removeEventListener('resize', update)
    viewport?.removeEventListener('scroll', update)
    window.removeEventListener('resize', update)
    document.removeEventListener('focusin', update)
    document.removeEventListener('focusout', update)
    root.classList.remove('app-keyboard-open')
    root.style.removeProperty('--app-visible-height')
    root.style.removeProperty('--app-visible-top')
  })
}
