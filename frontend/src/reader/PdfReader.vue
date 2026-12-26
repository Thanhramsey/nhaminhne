<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { isAxiosError } from 'axios'
import { bookImageUrl, readPage, type Story } from './library'

const props = defineProps<{ book: Story; startPage: number; startProgress: number; zoom: number }>()
const emit = defineEmits<{
  position: [index: number, progress: number]
  ready: [value: boolean]
  interact: []
}>()
const root = ref<HTMLElement>()
const list = ref<HTMLElement>()
const pages = reactive(props.book.pages.map(() => ({
  image: '',
  aspect: 1500 / 2121,
  error: '',
  imageError: false,
  loaded: false,
  revision: 0,
})))
const nearby = reactive(new Set<number>())
const queued = new Set<number>()
const active = new Map<number, AbortController>()
const requests: number[] = []
const clamp = (value: number) => Math.max(0, Math.min(1, value))
let pending: { index: number; progress: number } | undefined
let ready = false
let frame = 0
let queueTimer = 0
let interaction = 0
let disposed = false

function node(index: number) {
  return list.value?.children[index] as HTMLElement | undefined
}

function indexAt(offset: number) {
  let low = 0
  let high = pages.length - 1
  while (low < high) {
    const middle = Math.ceil((low + high) / 2)
    if ((node(middle)?.offsetTop ?? 0) <= offset) low = middle
    else high = middle - 1
  }
  return low
}

function current() {
  const el = root.value
  if (!el || !pages.length) return
  const atEnd = el.scrollTop + el.clientHeight >= el.scrollHeight - 2
  const index = atEnd ? pages.length - 1 : indexAt(el.scrollTop + Math.min(80, el.clientHeight / 4))
  const item = node(index)
  if (!item) return
  const distance = Math.max(0, item.offsetHeight - el.clientHeight)
  const progress = atEnd ? 1 : distance ? clamp((el.scrollTop - item.offsetTop) / distance) : 0
  return { index, progress }
}

function capture() {
  if (!ready || pending) return
  const position = current()
  if (position) emit('position', position.index, position.progress)
}

function setPosition(index: number, progress: number) {
  const el = root.value
  const item = node(index)
  if (!el || !item) return
  el.scrollTop = item.offsetTop + clamp(progress) * Math.max(0, item.offsetHeight - el.clientHeight)
}

function setReady(value: boolean) {
  ready = value
  emit('ready', value)
}

function updateNearby() {
  const el = root.value
  if (!el || !pages.length) return
  const first = indexAt(Math.max(0, el.scrollTop - el.clientHeight * 1.5))
  const last = indexAt(el.scrollTop + el.clientHeight * 2.5)
  for (const index of nearby) {
    if (index >= first && index <= last) continue
    nearby.delete(index)
    queued.delete(index)
    active.get(index)?.abort()
    pages[index].loaded = false
    pages[index].revision++
  }
  for (let index = first; index <= last; index++) {
    nearby.add(index)
    if (!pages[index].image && !pages[index].error && !active.has(index)) queued.add(index)
  }
  pump()
}

function pump() {
  if (disposed) return
  while (active.size < 3 && queued.size) {
    const now = Date.now()
    while (requests.length && requests[0] <= now - 60000) requests.shift()
    if (requests.length >= 90) {
      if (!queueTimer) queueTimer = window.setTimeout(() => { queueTimer = 0; pump() }, requests[0] + 60000 - now)
      break
    }
    const index = queued.values().next().value
    if (index === undefined) break
    queued.delete(index)
    if (!nearby.has(index)) continue
    const controller = new AbortController()
    active.set(index, controller)
    requests.push(now)
    void load(index, controller)
  }
}

async function load(index: number, controller: AbortController) {
  let timedOut = false
  const timeout = window.setTimeout(() => {
    timedOut = true
    controller.abort()
  }, 18000)
  try {
    const content = await readPage(props.book.pages[index], controller.signal, props.book, index)
    if (controller.signal.aborted || disposed) return
    if (!('blocks' in content) || content.blocks?.length !== 1 || content.blocks[0].type !== 'image')
      throw new Error('pdf-page')
    pages[index].image = content.blocks[0].image
    pages[index].error = ''
  } catch (error) {
    if ((!controller.signal.aborted || timedOut) && !disposed) {
      pages[index].error = isAxiosError(error) && error.response?.status === 429
        ? 'Đã đạt giới hạn tải trang. Hãy thử lại sau ít phút.'
        : 'Chưa tải được trang. Hãy kiểm tra kết nối và thử lại.'
      finishPending(index)
    }
  } finally {
    clearTimeout(timeout)
    if (active.get(index) === controller) active.delete(index)
    if (nearby.has(index) && !pages[index].image && !pages[index].error) queued.add(index)
    pump()
  }
}

function finishPending(index: number) {
  if (!pending || pending.index !== index) return
  const position = pending
  pending = undefined
  setPosition(position.index, position.progress)
  setReady(true)
  updateNearby()
  capture()
}

async function imageLoaded(index: number, event: Event) {
  const image = event.target as HTMLImageElement
  if (!nearby.has(index) || !image.isConnected) return
  const el = root.value
  const anchor = ready && !pending && el ? current() : undefined
  const anchorNode = anchor ? node(anchor.index) : undefined
  const offset = el && anchorNode ? el.scrollTop - anchorNode.offsetTop : 0
  const version = interaction
  if (image.naturalWidth && image.naturalHeight) pages[index].aspect = image.naturalWidth / image.naturalHeight
  pages[index].loaded = true
  pages[index].imageError = false
  await nextTick()
  if (disposed) return
  if (pending?.index === index) finishPending(index)
  else if (el && anchor && version === interaction) {
    const currentNode = node(anchor.index)
    if (currentNode) el.scrollTop = currentNode.offsetTop + offset
    updateNearby()
    capture()
  }
}

function imageFailed(index: number) {
  pages[index].imageError = true
  pages[index].loaded = false
  finishPending(index)
}

function retry(index: number) {
  const page = pages[index]
  page.error = ''
  page.imageError = false
  page.loaded = false
  if (page.image) page.revision++
  else {
    queued.add(index)
    pump()
  }
}

function go(index: number, progress = 0) {
  const target = Math.min(pages.length - 1, Math.max(0, index))
  if (!pages.length) return
  pending = { index: target, progress: clamp(progress) }
  setReady(false)
  setPosition(target, progress)
  updateNearby()
  emit('position', target, clamp(progress))
  if (pages[target].error || pages[target].imageError || pages[target].loaded) finishPending(target)
}

function seek(progress: number) {
  const index = pending?.index ?? current()?.index
  if (index === undefined) return
  go(index, progress)
}

function onScroll() {
  if (frame) return
  frame = requestAnimationFrame(() => {
    frame = 0
    updateNearby()
    capture()
  })
}

function onInteract() {
  interaction++
  emit('interact')
  if (pending) {
    pending = undefined
    setReady(true)
    capture()
  }
}

watch(() => props.zoom, async () => {
  const before = pending ?? current()
  const version = interaction
  await nextTick()
  if (!before || disposed || version !== interaction) return
  setPosition(before.index, before.progress)
  updateNearby()
  capture()
})

onMounted(async () => {
  await nextTick()
  if (!disposed) go(props.startPage, props.startProgress)
})
onBeforeUnmount(() => {
  disposed = true
  cancelAnimationFrame(frame)
  clearTimeout(queueTimer)
  for (const controller of active.values()) controller.abort()
})

defineExpose({ capture, go, seek, element: () => root.value })
</script>

<template>
  <div ref="root" class="pdf-scroll" tabindex="0" aria-label="Nội dung sách PDF"
    @scroll.passive="onScroll" @pointerdown="onInteract" @wheel.passive="onInteract" @keydown="onInteract">
    <div ref="list" class="pdf-pages">
      <section v-for="(page, index) in pages" :key="index" class="pdf-sheet"
        :style="{ width: zoom + '%', aspectRatio: String(page.aspect) }" :aria-label="'Trang ' + (index + 1)">
        <img v-if="nearby.has(index) && page.image && !page.imageError" :key="page.revision"
          :src="bookImageUrl(book.slug!, page.image)" :alt="'Trang ' + (index + 1)"
          decoding="async" @load="imageLoaded(index, $event)" @error="imageFailed(index)" />
        <div v-if="page.error || page.imageError" class="pdf-placeholder" role="alert">
          <span>{{ page.error || 'Chưa tải được ảnh trang. Hãy kiểm tra kết nối và thử lại.' }}</span>
          <v-btn variant="tonal" @click.stop="retry(index)">Thử lại</v-btn>
        </div>
        <div v-else-if="!page.loaded" class="pdf-placeholder" :role="nearby.has(index) ? 'status' : undefined">
          {{ nearby.has(index) ? 'Đang chờ tải trang ' : 'Trang ' }}{{ index + 1 }}
        </div>
        <span v-if="page.loaded" class="pdf-page-number" aria-hidden="true">{{ index + 1 }}</span>
      </section>
    </div>
  </div>
</template>

<style scoped>
.pdf-scroll { flex: 1; min-height: 0; overflow: auto; overscroll-behavior: contain; }
.pdf-pages { position: relative; width: min(100%, 1000px); margin: 0 auto; padding: 8px 0 24px; }
.pdf-sheet { position: relative; display: block; margin: 0 0 12px; background: #fff; color: #333; box-shadow: 0 2px 8px #0002; overflow: hidden; }
.pdf-sheet img { display: block; width: 100%; height: 100%; object-fit: contain; }
.pdf-placeholder { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 16px; text-align: center; color: #52636a; background: #f2f4f4; }
.pdf-page-number { position: absolute; right: 8px; bottom: 8px; border-radius: 12px; padding: 2px 8px; background: #000a; color: white; font-size: 12px; pointer-events: none; }
@media (max-width: 599px) {
  .pdf-pages { padding-top: 0; }
  .pdf-sheet { margin-bottom: 8px; }
}
</style>
