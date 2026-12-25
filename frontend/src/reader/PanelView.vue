<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import type { Panel } from './panels'

const props = defineProps<{
  src: string
  alt: string
  size: [number, number]
  /** Undefined shows the whole page. */
  panel?: Panel
  /** 1 when "next" is on the right, -1 for the manga page direction. */
  side: 1 | -1
}>()
const emit = defineEmits<{ step: [delta: 1 | -1]; center: []; pick: [x: number, y: number]; failed: [] }>()

const stage = ref<HTMLElement>()
const box = ref({ width: 0, height: 0 })
let observer: ResizeObserver | undefined
onMounted(() => {
  observer = new ResizeObserver(([entry]) => (box.value = { width: entry.contentRect.width, height: entry.contentRect.height }))
  observer.observe(stage.value!)
})
onBeforeUnmount(() => observer?.disconnect())

const layout = computed(() => {
  const { width, height } = box.value
  const fit = Math.min(width / props.size[0], height / props.size[1]) || 0
  const page = { width: props.size[0] * fit, height: props.size[1] * fit }
  const p = props.panel
  if (!p || !fit || (p.w === 1 && p.h === 1)) return { page, image: 'none', frame: undefined }
  const scale = Math.min(6, Math.max(1, 0.97 * Math.min(width / (p.w * page.width), height / (p.h * page.height))))
  const x = -(p.x + p.w / 2 - 0.5) * page.width * scale
  const y = -(p.y + p.h / 2 - 0.5) * page.height * scale
  return {
    page,
    image: `translate(${x}px,${y}px) scale(${scale})`,
    // Dims the neighbouring panels.
    frame: { width: p.w * page.width * scale + 6 + 'px', height: p.h * page.height * scale + 6 + 'px' },
  }
})

let start: { x: number; y: number } | undefined
function down(e: PointerEvent) {
  start = e.isPrimary ? { x: e.clientX, y: e.clientY } : undefined
}
function up(e: PointerEvent) {
  if (!start) return
  const dx = e.clientX - start.x
  const dy = e.clientY - start.y
  start = undefined
  const forward = props.side
  const back = -props.side as 1 | -1
  if (Math.abs(dx) > 30 && Math.abs(dx) > Math.abs(dy)) return emit('step', dx < 0 ? forward : back)
  if (Math.hypot(dx, dy) > 12) return
  const rect = stage.value!.getBoundingClientRect()
  if (!props.panel) {
    const { page } = layout.value
    return emit('pick', (e.clientX - rect.left - rect.width / 2) / page.width + 0.5, (e.clientY - rect.top - rect.height / 2) / page.height + 0.5)
  }
  const ratio = (e.clientX - rect.left) / rect.width
  if (ratio < 0.3) emit('step', back)
  else if (ratio > 0.6) emit('step', forward)
  else emit('center')
}
</script>

<template>
  <div ref="stage" class="panel-stage" @pointerdown="down" @pointerup="up" @pointercancel="start = undefined">
    <!-- A new element per page avoids animating from the previous page's zoom. -->
    <img :key="src" :src="src" :alt="alt" draggable="false" :style="{ transform: layout.image }" @error="emit('failed')" />
    <div v-if="layout.frame" class="frame" :style="layout.frame" />
  </div>
</template>

<style scoped>
.panel-stage { position: absolute; inset: env(safe-area-inset-top, 0px) 0 env(safe-area-inset-bottom, 0px); overflow: hidden;
  touch-action: none; user-select: none; -webkit-user-select: none; -webkit-touch-callout: none; }
img { width: 100%; height: 100%; object-fit: contain; pointer-events: none; transition: transform .25s ease-out; }
.frame { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); pointer-events: none; border-radius: 4px;
  box-shadow: 0 0 0 200vmax #111d; transition: width .25s ease-out, height .25s ease-out; }
@media (prefers-reduced-motion: reduce) {
  img, .frame { transition: none; }
}
</style>
