<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { VCard, VDialog, VProgressCircular } from 'vuetify/components'
import { mdiArrowLeft, mdiChevronLeft, mdiChevronRight, mdiTuneVariant } from '@mdi/js'
import { loadVolume, pageUrl, saveProgress, type ComicBook } from './comics'
import { usePageGestures } from './pageGestures'
import { usePanelCache } from './panelCache'
import PanelView from './PanelView.vue'

const props = defineProps<{ series: string; volume: string; next?: { slug: string; title: string } }>()
const emit = defineEmits<{ close: []; next: [volume: string] }>()

const settingsKey = 'nhaminh.comics.v1'
type Mode = 'panel' | 'paged' | 'scroll'
// Whole pages by default; panel by panel needs too many swipes to be the default.
const mode = ref<Mode>('paged')
// A sideways phone is too short for a whole page, so it reads at full width.
const sideways = window.matchMedia('(orientation: landscape) and (max-height: 540px)')
const rotated = ref(sideways.matches)
const view = computed<Mode>(() => (mode.value === 'paged' && rotated.value ? 'scroll' : mode.value))
const directions = ref<Record<string, 'rtl' | 'ltr'>>({})
// Order of panels inside a page, separate from the page-turn direction.
const orders = ref<Record<string, 'rtl' | 'ltr'>>({})
try {
  const saved = JSON.parse(localStorage.getItem(settingsKey) || '{}')
  if (['panel', 'paged', 'scroll'].includes(saved.reading)) mode.value = saved.reading
  for (const [target, values] of [[directions, saved.directions], [orders, saved.orders]] as const) {
    for (const [key, value] of Object.entries(values ?? {})) {
      if (value === 'rtl' || value === 'ltr') target.value[key] = value
    }
  }
} catch { /* Settings are optional. */ }

const book = ref<ComicBook>()
const failed = ref(false)
const page = ref(1)
const bars = ref(true)
const settings = ref(false)
const ended = ref(false)
const preview = ref<number>()
const broken = ref<Record<number, number>>({})
const retries = ref<Record<number, number>>({})
const stage = ref<HTMLElement>()
const scroller = ref<HTMLElement>()

const total = computed(() => book.value?.pages.length ?? 0)
const direction = computed(() => directions.value[props.series] ?? book.value?.direction ?? 'ltr')
const side = computed(() => (direction.value === 'rtl' ? -1 : 1))
const source = (n: number) =>
  pageUrl(props.series, props.volume, book.value!.version, n) + (retries.value[n] ? '&r=' + retries.value[n] : '')

// Panel by panel. LAST means the final panel, used when going back a page.
const LAST = Number.MAX_SAFE_INTEGER
const panel = ref(0)
const panelCache = usePanelCache(source)
const order = computed(() => orders.value[props.series] ?? 'rtl')
const panels = computed(() => panelCache.get(page.value, order.value === 'rtl'))
const panelIndex = computed(() => Math.min(panel.value, (panels.value?.length ?? 1) - 1))
watch([view, page, order, book], () => {
  if (view.value !== 'panel' || !book.value) return
  for (const n of [page.value, page.value + 1, page.value - 1]) {
    if (n >= 1 && n <= total.value) panelCache.load(n, order.value === 'rtl')
  }
})
function stepPanel(delta: 1 | -1) {
  // Wait until the panels are known so no page is skipped by a fast tap.
  if (!panels.value) return
  settings.value = false
  const target = panelIndex.value + delta
  if (target >= 0 && target < panels.value.length) panel.value = target
  else if (delta === 1 && page.value < total.value) {
    panel.value = 0
    page.value += 1
  } else if (delta === -1 && page.value > 1) {
    panel.value = LAST
    page.value -= 1
  } else {
    if (delta === 1) ended.value = true
    else bars.value = true
    return
  }
  bars.value = false
}
function pickPanel(x: number, y: number) {
  const index = panels.value?.findIndex((p) => x >= p.x && x <= p.x + p.w && y >= p.y && y <= p.y + p.h) ?? -1
  if (index >= 0) panel.value = index
  bars.value = false
  settings.value = false
}

let fromButton = false
const gestures = usePageGestures({
  stage,
  size: () => book.value?.pages[page.value - 1],
  side: () => side.value,
  canTurn: (delta) => page.value + delta >= 1 && page.value + delta <= total.value,
  commit: (delta) => {
    page.value += delta
    if (!fromButton) bars.value = false
    fromButton = false
    settings.value = false
  },
  edge: (delta) => {
    fromButton = false
    if (delta === 1) ended.value = true
    else bars.value = true
  },
  tapCenter: () => {
    bars.value = !bars.value
    settings.value = false
  },
})
const { zoom, drag, animating } = gestures
// Current page plus one neighbour on each side, so a swipe shows the next image at once.
const slides = computed(() =>
  [page.value - 1, page.value, page.value + 1].filter((n) => n >= 1 && n <= total.value),
)

let saved = 0
let timer = 0
async function flush() {
  clearTimeout(timer)
  if (!book.value || page.value === saved) return
  const value = page.value
  try {
    await saveProgress(props.series, props.volume, value)
    saved = value
  } catch { /* The next page turn tries again. */ }
}
watch(page, (value) => {
  ended.value = false
  clearTimeout(timer)
  timer = window.setTimeout(flush, 1200)
  if (value + 2 <= total.value) new Image().src = source(value + 2)
})

async function load() {
  failed.value = false
  try {
    const data = await loadVolume(props.series, props.volume)
    book.value = data
    saved = 0
    page.value = Math.min(Math.max(1, data.page), data.pages.length)
    await nextTick()
    showCurrent()
    // Opening a volume makes it the one offered by "Đọc tiếp".
    flush()
  } catch {
    failed.value = true
  }
}

function showCurrent() {
  if (view.value === 'scroll') {
    const item = scroller.value?.children[page.value - 1] as HTMLElement | undefined
    if (item) scroller.value!.scrollTop = item.offsetTop
  }
}
let frame = 0
function onScroll() {
  if (frame) return
  frame = requestAnimationFrame(() => {
    frame = 0
    const el = scroller.value
    if (!el || !total.value) return
    // Last page starting near the top, so reopening lands on the same page.
    const line = el.scrollTop + 80
    let low = 0
    let high = total.value - 1
    while (low < high) {
      const mid = Math.ceil((low + high) / 2)
      if ((el.children[mid] as HTMLElement).offsetTop <= line) low = mid
      else high = mid - 1
    }
    const atEnd = el.scrollTop + el.clientHeight >= el.scrollHeight - 4
    page.value = atEnd ? total.value : low + 1
    if (atEnd) bars.value = true
  })
}

async function go(value: number) {
  preview.value = undefined
  gestures.reset()
  panel.value = 0
  page.value = Math.min(total.value, Math.max(1, value))
  await nextTick()
  showCurrent()
}
function step(delta: 1 | -1) {
  if (view.value === 'paged') {
    fromButton = true
    gestures.turn(delta)
  } else go(page.value + delta)
}
function persist() {
  try {
    localStorage.setItem(settingsKey, JSON.stringify({ reading: mode.value, directions: directions.value, orders: orders.value }))
  } catch { /* Settings are optional. */ }
}
async function setMode(value: Mode) {
  gestures.reset()
  panel.value = 0
  mode.value = value
  persist()
  await nextTick()
  showCurrent()
}
function setDirection(value: 'rtl' | 'ltr') {
  directions.value = { ...directions.value, [props.series]: value }
  persist()
}
function setOrder(value: 'rtl' | 'ltr') {
  orders.value = { ...orders.value, [props.series]: value }
  panel.value = 0
  persist()
}
function failPage(n: number) {
  broken.value = { ...broken.value, [n]: 1 }
}
function retry(n: number) {
  delete broken.value[n]
  retries.value = { ...retries.value, [n]: (retries.value[n] ?? 0) + 1 }
}
async function leave(volume?: string) {
  // A slow connection must not keep the reader open.
  await Promise.race([flush(), new Promise((resolve) => setTimeout(resolve, 800))])
  if (volume) emit('next', volume)
  else emit('close')
}
function onKey(e: KeyboardEvent) {
  if (e.target instanceof HTMLInputElement) return
  if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return
  const delta = e.key === 'ArrowRight' ? side.value : (-side.value as 1 | -1)
  if (view.value === 'panel') stepPanel(delta)
  else step(delta)
}
function onVisibility() {
  if (document.hidden) flush()
}
async function onRotate() {
  // Keep the page: the new layout scrolls to it before reporting a position.
  const current = page.value
  gestures.reset()
  rotated.value = sideways.matches
  await nextTick()
  page.value = current
  showCurrent()
}
onMounted(() => {
  load()
  sideways.addEventListener('change', onRotate)
  window.addEventListener('keydown', onKey)
  document.addEventListener('visibilitychange', onVisibility)
})
onBeforeUnmount(() => {
  cancelAnimationFrame(frame)
  flush()
  sideways.removeEventListener('change', onRotate)
  window.removeEventListener('keydown', onKey)
  document.removeEventListener('visibilitychange', onVisibility)
})
</script>

<template>
  <v-dialog class="reader-dialog comic-dialog" :model-value="true" fullscreen z-index="900" attach=".v-application" aria-label="Đọc truyện tranh"
    @update:model-value="leave()">
    <v-card class="comic" rounded="0">
      <div v-if="!book" class="comic-state" :role="failed ? 'alert' : 'status'">
        <template v-if="failed">
          <p>Chưa mở được tập truyện.</p>
          <v-btn variant="tonal" @click="load">Thử lại</v-btn>
        </template>
        <template v-else><v-progress-circular indeterminate /> Đang mở truyện…</template>
        <v-btn variant="text" @click="leave()">Đóng</v-btn>
      </div>

      <template v-else>
        <template v-if="view === 'panel'">
          <!-- While the bars are open the whole page is shown; tap a panel to go back to it. -->
          <PanelView :src="source(page)" :alt="'Trang ' + page" :size="book.pages[page - 1]" :side="side"
            :panel="bars ? undefined : panels?.[panelIndex]" @step="stepPanel" @center="bars = true" @pick="pickPanel" @failed="failPage(page)" />
          <div v-if="broken[page]" class="comic-state" role="alert">
            Chưa tải được trang {{ page }}.
            <v-btn variant="tonal" @click="retry(page)">Thử lại</v-btn>
          </div>
        </template>
        <div v-else-if="view === 'paged'" ref="stage" class="stage" @pointerdown="gestures.down" @pointermove="gestures.move"
          @pointerup="gestures.up" @pointercancel="gestures.up" @dblclick.prevent>
          <div class="track" :class="{ animating }" :style="{ transform: `translate3d(${drag}px,0,0)` }">
            <div v-for="n in slides" :key="n" class="slide" :style="{ transform: `translateX(${(n - page) * side * 100}%)` }">
              <img :src="source(n)" :alt="'Trang ' + n" draggable="false" decoding="async"
                :style="n === page ? { transform: `translate(${zoom.x}px,${zoom.y}px) scale(${zoom.scale})` } : undefined"
                @load="delete broken[n]" @error="failPage(n)" />
              <div v-if="broken[n]" class="comic-state" role="alert" @pointerdown.stop>
                Chưa tải được trang {{ n }}.
                <v-btn variant="tonal" @click="retry(n)">Thử lại</v-btn>
              </div>
            </div>
          </div>
        </div>
        <div v-else ref="scroller" class="strip" @scroll.passive="onScroll" @click="bars = !bars; settings = false">
          <img v-for="(size, i) in book.pages" :key="i" :src="source(i + 1)" :alt="'Trang ' + (i + 1)" loading="lazy" decoding="async"
            :width="size[0]" :height="size[1]" @error="failPage(i + 1)" />
        </div>

        <header v-show="bars" class="comic-bar top">
          <v-btn icon variant="text" aria-label="Về tủ truyện" @click="leave()"><v-icon :icon="mdiArrowLeft" /></v-btn>
          <strong>{{ book.series_title }} · {{ book.title }}</strong>
          <v-btn icon variant="text" aria-label="Cài đặt đọc" :aria-expanded="settings" @click="settings = !settings"><v-icon :icon="mdiTuneVariant" /></v-btn>
        </header>
        <v-btn v-if="!bars" class="comic-settings-restore" icon variant="tonal" aria-label="Cài đặt đọc"
          @click="bars = true; settings = true"><v-icon :icon="mdiTuneVariant" /></v-btn>
        <div v-if="bars && settings" class="comic-settings" role="region" aria-label="Cài đặt đọc">
          <div role="group" aria-label="Kiểu đọc" class="modes">
            <v-btn :variant="mode === 'paged' ? 'flat' : 'outlined'" :color="mode === 'paged' ? 'primary' : undefined" :aria-pressed="mode === 'paged'" @click="setMode('paged')">Lật trang</v-btn>
            <v-btn :variant="mode === 'panel' ? 'flat' : 'outlined'" :color="mode === 'panel' ? 'primary' : undefined" :aria-pressed="mode === 'panel'" @click="setMode('panel')">Từng khung</v-btn>
            <v-btn :variant="mode === 'scroll' ? 'flat' : 'outlined'" :color="mode === 'scroll' ? 'primary' : undefined" :aria-pressed="mode === 'scroll'" @click="setMode('scroll')">Cuộn dọc</v-btn>
          </div>
          <div v-if="view === 'panel'" role="group" aria-label="Thứ tự khung trong trang">
            <v-btn :variant="order === 'rtl' ? 'flat' : 'outlined'" :color="order === 'rtl' ? 'primary' : undefined" :aria-pressed="order === 'rtl'" @click="setOrder('rtl')">Khung phải → trái</v-btn>
            <v-btn :variant="order === 'ltr' ? 'flat' : 'outlined'" :color="order === 'ltr' ? 'primary' : undefined" :aria-pressed="order === 'ltr'" @click="setOrder('ltr')">Khung trái → phải</v-btn>
          </div>
          <div v-if="view !== 'scroll'" role="group" aria-label="Chiều lật trang">
            <v-btn :variant="direction === 'ltr' ? 'flat' : 'outlined'" :color="direction === 'ltr' ? 'primary' : undefined" :aria-pressed="direction === 'ltr'" @click="setDirection('ltr')">Như sách Việt</v-btn>
            <v-btn :variant="direction === 'rtl' ? 'flat' : 'outlined'" :color="direction === 'rtl' ? 'primary' : undefined" :aria-pressed="direction === 'rtl'" @click="setDirection('rtl')">Kiểu manga Nhật</v-btn>
          </div>
          <small v-if="view === 'panel'">Vuốt sang {{ direction === 'ltr' ? 'trái' : 'phải' }} hoặc chạm mép {{ direction === 'ltr' ? 'phải' : 'trái' }} để sang khung tiếp. Chạm giữa để xem cả trang, chạm vào khung để đọc từ khung đó.</small>
          <small v-else-if="view === 'scroll' && rotated && mode === 'paged'">Đang xoay ngang nên trang được hiện vừa chiều rộng, cuộn dọc.</small>
          <small v-else-if="mode === 'paged'">Vuốt sang {{ direction === 'ltr' ? 'trái' : 'phải' }} hoặc chạm mép {{ direction === 'ltr' ? 'phải' : 'trái' }} để qua trang. Chụm hai ngón hoặc chạm đúp giữa trang để phóng to.</small>
          <v-btn class="settings-done" variant="tonal" @click="settings = false">Xong</v-btn>
        </div>

        <div v-if="ended" class="comic-end" role="status">
          <strong>Hết {{ book.title }}</strong>
          <v-btn v-if="next" color="primary" variant="flat" @click="leave(next.slug)">Đọc {{ next.title }}</v-btn>
          <v-btn variant="tonal" @click="leave()">Về tủ truyện</v-btn>
          <v-btn variant="text" @click="ended = false">Ở lại</v-btn>
        </div>

        <footer v-show="bars" class="comic-bar bottom" :dir="view === 'paged' ? direction : 'ltr'">
          <v-btn icon variant="text" aria-label="Trang trước" :disabled="page === 1" @click="step(-1)">
            <v-icon :icon="view === 'paged' && direction === 'rtl' ? mdiChevronRight : mdiChevronLeft" />
          </v-btn>
          <input type="range" min="1" :max="total" :value="preview ?? page" aria-label="Chọn trang"
            :aria-valuetext="'Trang ' + (preview ?? page)"
            @input="preview = Number(($event.target as HTMLInputElement).value)"
            @change="go(Number(($event.target as HTMLInputElement).value))" />
          <span dir="ltr">{{ preview ?? page }}/{{ total }}</span>
          <v-btn icon variant="text" :aria-label="page === total && next ? 'Tập sau' : 'Trang sau'"
            @click="page === total ? (ended = true) : step(1)">
            <v-icon :icon="view === 'paged' && direction === 'rtl' ? mdiChevronLeft : mdiChevronRight" />
          </v-btn>
        </footer>
        <span v-show="!bars" class="comic-count">{{ page }}/{{ total }}<template v-if="view === 'panel' && panels && panels.length > 1"> · khung {{ panelIndex + 1 }}/{{ panels.length }}</template></span>
      </template>
    </v-card>
  </v-dialog>
</template>

<style scoped>
.v-card.comic { position: relative; width: 100%; height: 100%; overflow: hidden; background: #111; color: #f2f2f2; }
.stage { position: absolute; inset: env(safe-area-inset-top, 0px) 0 env(safe-area-inset-bottom, 0px); overflow: hidden;
  touch-action: none; user-select: none; -webkit-user-select: none; -webkit-touch-callout: none; }
.track { position: absolute; inset: 0; }
.track.animating { transition: transform .2s ease-out; }
.slide { position: absolute; inset: 0; overflow: hidden; }
.slide img { width: 100%; height: 100%; object-fit: contain; pointer-events: none; will-change: transform; }
.strip { position: absolute; inset: 0; overflow-y: auto; overscroll-behavior: contain;
  padding: env(safe-area-inset-top, 0px) 0 env(safe-area-inset-bottom, 0px); }
.strip img { display: block; width: 100%; max-width: 900px; height: auto; margin: 0 auto; }
.comic-state { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 12px; padding: 24px; text-align: center; }
.comic-bar { position: absolute; left: 0; right: 0; z-index: 2; display: flex; align-items: center; gap: 6px; background: #111111ed; }
.comic-bar.top { top: 0; padding: calc(4px + env(safe-area-inset-top, 0px)) 6px 4px; }
.comic-bar.bottom { bottom: 0; padding: 4px 6px calc(4px + env(safe-area-inset-bottom, 0px)); }
.comic-bar .v-btn { color: inherit; }
.comic-bar strong { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.comic-settings-restore { position: absolute; z-index: 4; top: calc(8px + env(safe-area-inset-top, 0px)); right: 8px; color: inherit; background: #222d; }
.comic-bar input { flex: 1; min-width: 0; height: 44px; accent-color: #4fd1b5; }
.comic-bar span { font-size: 13px; font-variant-numeric: tabular-nums; }
.comic-settings { position: absolute; z-index: 3; right: 8px; left: 8px; max-width: 420px; margin-left: auto;
  top: calc(58px + env(safe-area-inset-top, 0px)); display: grid; gap: 10px; padding: 14px; border-radius: 14px; background: #222; }
.comic-settings > div { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.comic-settings > div.modes { grid-template-columns: repeat(3, 1fr); }
.comic-settings .v-btn { min-height: 44px; min-width: 0; padding-inline: 8px; }
.comic-settings small { opacity: .75; }
.comic-settings .settings-done { justify-self: end; min-width: 72px; }
.comic-end { position: absolute; z-index: 3; left: 50%; top: 50%; transform: translate(-50%, -50%); width: min(300px, calc(100% - 32px));
  display: flex; flex-direction: column; gap: 10px; padding: 20px; text-align: center; border-radius: 16px; background: #222; }
.comic-count { position: absolute; z-index: 1; right: 8px; bottom: calc(4px + env(safe-area-inset-bottom, 0px)); padding: 2px 8px;
  border-radius: 10px; background: #000a; font-size: 12px; pointer-events: none; }
@media (max-width: 599px) {
  .comic-settings { top: auto; bottom: calc(64px + env(safe-area-inset-bottom, 0px)); max-height: calc(100vh - 150px);
    max-height: min(60vh, calc(100dvh - 150px)); margin-left: 0; overflow-y: auto; overscroll-behavior: contain; }
}
</style>
