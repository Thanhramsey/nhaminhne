<script setup lang="ts">
import { computed, defineAsyncComponent, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { VDialog, VCard, VProgressCircular } from 'vuetify/components'
import { mdiArrowLeft, mdiBookOpenPageVariantOutline, mdiChevronLeft, mdiChevronRight, mdiClose, mdiFullscreen, mdiMagnify, mdiPause, mdiPlay, mdiTuneVariant } from '@mdi/js'
import { books, bookImageUrl, loadEpubBooks, readPage, original, resolveStory, storyId, type Story, type StoryPage } from './library'
import PdfReader from './PdfReader.vue'

const props = defineProps<{ userId:number }>()
const emit = defineEmits<{ close:[] }>()
const key = 'nhaminh.reader.v1.' + props.userId
const ComicShelf = defineAsyncComponent(() => import('./ComicShelf.vue'))
const tabKey = 'nhaminh.reader.tab.' + props.userId
const tab = ref<'text'|'comic'>('text')
try { if (localStorage.getItem(tabKey) === 'comic') tab.value = 'comic' } catch { /* Keep the text shelf. */ }
function choose(value:'text'|'comic') {
  tab.value = value
  try { localStorage.setItem(tabKey,value) } catch { /* Only remembered for this visit. */ }
}
const temporary = ref(false)
const themes = ['Theo app','Giấy','Dịu mắt','Đêm','Trắng']
const fonts = ['Be Vietnam Pro','Có chân','Hệ thống']
const families = ['"Be Vietnam Pro", sans-serif','Georgia, "Times New Roman", serif','system-ui, sans-serif']
type ReaderPrefs = {
  theme:number
  font:number
  size:number
  space:number
  speed:number
  weight:400|600
  align:'left'|'justify'
  margin:'narrow'|'normal'|'wide'
  paragraphGap:number
  pdfZoom:number
}
const defaultPrefs = ():ReaderPrefs => ({ theme:1, font:0, size:19, space:1.8, speed:25, weight:400, align:'left', margin:'normal', paragraphGap:85, pdfZoom:100 })
const prefs = ref<ReaderPrefs>(defaultPrefs())
const marks = ref<Record<string,number>>({})
const last = ref<StoryPage>(0)
const positions = ref<Record<string,number>>({})
type ReaderSaved = { prefs?:Partial<typeof prefs.value>; marks?:Record<string,number>; last?:StoryPage; positions?:Record<string,number> }
let saved:ReaderSaved = {}
const focusMode = ref(false)
const clamp = (n:number) => Math.max(0, Math.min(1,n))
try {
  saved = JSON.parse(localStorage.getItem(key) || '{}') as ReaderSaved
  const settings = saved.prefs
  if (settings) {
    for (const [name,min,max] of [['theme',0,4],['font',0,2],['size',14,40],['space',1.4,2.4],['speed',5,90],['paragraphGap',50,150]] as const) {
      const n = settings[name]
      if (typeof n === 'number' && Number.isFinite(n) && n >= min && n <= max && (name === 'space' || Number.isInteger(n))) prefs.value[name] = n
    }
    if (settings.weight === 400 || settings.weight === 600) prefs.value.weight = settings.weight
    if (settings.align === 'left' || settings.align === 'justify') prefs.value.align = settings.align
    if (settings.margin === 'narrow' || settings.margin === 'normal' || settings.margin === 'wide') prefs.value.margin = settings.margin
    if (typeof settings.pdfZoom === 'number' && Number.isInteger(settings.pdfZoom) && settings.pdfZoom >= 100 && settings.pdfZoom <= 300 && settings.pdfZoom % 25 === 0) prefs.value.pdfZoom = settings.pdfZoom
  }
  for (const id of books.flatMap(b => b.pages)) {
    const mark = saved.marks?.[String(id)]
    if (typeof mark === 'number' && Number.isFinite(mark)) marks.value[String(id)] = clamp(mark)
    if (id === saved.last) last.value = id
  }
  for (const [id,value] of Object.entries(saved.marks ?? {}).slice(-1000)) {
    if ((Number.isSafeInteger(Number(id)) && Number(id)!==0 || /^epub:[a-z0-9-]+:\d+$/.test(id)) &&
      typeof value==='number' && Number.isFinite(value))
      marks.value[id]=clamp(value)
  }
  for (const [id,pos] of Object.entries(saved.positions ?? {})) {
    if ((/^-?\d+$/.test(id) || /^epub-book:[a-z0-9-]{1,80}$/.test(id)) &&
      Number.isInteger(pos) && pos>=0 && pos<999)
      positions.value[id]=pos
  }
  for (const b of books) {
    const id = storyId(b)
    const pos = b.indexPage ? saved.positions?.[String(id)] ?? 0 : b.pages.includes(last.value) ? b.pages.indexOf(last.value) : saved.positions?.[String(id)]
    if (typeof pos==='number' && Number.isInteger(pos) && pos>=0 && pos<999 && (b.indexPage || b.pages[pos])) positions.value[String(id)] = pos
  }
} catch { temporary.value = true }
function store() {
  try {
    localStorage.setItem(key, JSON.stringify({ prefs:prefs.value, marks:marks.value, last:last.value, positions:positions.value }))
  } catch { temporary.value = true }
}
const query = ref('')
const genre = ref('Tất cả')
const allBooks = ref<Story[]>([])
const catalogError = ref('')
const catalogLoading = ref(true)
let catalogRequest:AbortController|undefined
onMounted(async () => {
  const controller = catalogRequest = new AbortController()
  try {
    const localBooks = await loadEpubBooks(controller.signal)
    if (controller.signal.aborted) return
    allBooks.value = localBooks
    for (const b of localBooks) {
      const id = storyId(b)
      const savedPosition = saved.positions?.[String(id)]
      const lastPosition = b.pages.indexOf(saved.last ?? 0)
      const position = savedPosition ?? (lastPosition >= 0 ? lastPosition : undefined)
      if (typeof position==='number' && Number.isInteger(position) && position>=0 && position<b.pages.length) positions.value[String(id)] = position
      if (lastPosition >= 0) last.value = b.pages[lastPosition]
    }
  } catch {
    if (!controller.signal.aborted) catalogError.value = 'Chưa tải được danh mục truyện chữ. Bạn hãy đóng và mở lại tủ truyện.'
  } finally {
    catalogLoading.value = false
  }
})
const genres = computed(() => ['Tất cả', ...new Set(allBooks.value.map(b => b.genre))])
const normalize = (s:string) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d')
const results = computed(() => allBooks.value.filter(b => (genre.value === 'Tất cả' || genre.value === b.genre)
  && normalize(b.title + ' ' + b.author).includes(normalize((query.value ?? '').trim()))))
const recent = computed(() => allBooks.value.find(b => storyId(b)===last.value || b.pages.includes(last.value)))
const shelfPage = ref(1)
const shelfSize = 12
const pageCount = computed(() => Math.ceil(results.value.length/shelfSize))
const volumes = computed(() => results.value.slice((shelfPage.value-1)*shelfSize, shelfPage.value*shelfSize))
const shelf = ref<HTMLElement>()
watch([genre,query], () => {
  shelfPage.value = 1
  if (shelf.value) shelf.value.scrollTop = 0
})
watch(shelfPage, () => { if (shelf.value) shelf.value.scrollTop = 0 })
function hideImage(event:Event) { (event.target as HTMLImageElement).hidden = true }
const book = ref<Story>()
const sectionName = computed(()=>book.value?.format==='pdf'?'Trang':book.value?.source==='khudocmo'||book.value?.source==='epub'?'Phần':'Chương')
const chapter = ref(0)
const page = computed(() => book.value?.pages[chapter.value])
const originalPage = computed(() => typeof page.value==='number' ? original(page.value) : undefined)
const scroll = ref<HTMLElement>()
const pdfReader = ref<InstanceType<typeof PdfReader>>()
const pdfStart = ref<{ index:number; progress:number }>()
const pdfReady = ref(false)
const content = ref<Awaited<ReturnType<typeof readPage>>>()
const readerAvailable = computed(() => book.value?.format === 'pdf' ? !!pdfStart.value : !!content.value)
const failed = ref(false)
const failedHint = ref('')
const imageError = ref(false)
const settingsOpen = ref(false)
const playing = ref(false)
const progress = ref(0)
let request: AbortController | undefined
let frame = 0
let saveTimer = 0
let ready = false
function pause() {
  playing.value = false
  cancelAnimationFrame(frame)
}
function distance(el:HTMLElement) { return Math.max(0,el.scrollHeight - el.clientHeight) }
function scrollElement() { return book.value?.format === 'pdf' ? pdfReader.value?.element() : scroll.value }
function seek(ratio:number) {
  if (book.value?.format === 'pdf') return pdfReader.value?.seek(clamp(ratio))
  const el = scrollElement()
  if (el) el.scrollTop = distance(el) * clamp(ratio)
}
function rememberPdf(index:number, ratio:number) {
  if (book.value?.format !== 'pdf') return
  const id = book.value.pages[index]
  if (!id) return
  chapter.value = index
  progress.value = clamp(ratio)
  marks.value[String(id)] = progress.value
  last.value = id
  positions.value[storyId(book.value)] = index
  if (!saveTimer) saveTimer = window.setTimeout(() => { saveTimer = 0; store() },1000)
}
function setPdfReady(value:boolean) { ready = value; pdfReady.value = value }
function remember() {
  if (book.value?.format === 'pdf') return pdfReader.value?.capture()
  const el = scroll.value
  if (!ready || !el || !page.value) return
  const max = distance(el)
  progress.value = max ? clamp(el.scrollTop / max) : 0
  marks.value[String(page.value)] = progress.value
  last.value = book.value?.indexPage ?? page.value
  if (book.value) positions.value[storyId(book.value)] = chapter.value
  if (!saveTimer) saveTimer = window.setTimeout(() => { saveTimer = 0; store() },1000)
}
function play() {
  if (playing.value) return pause()
  const el = scrollElement()
  if (!ready || !el || !distance(el)) return
  if (el.scrollTop >= distance(el)-1) el.scrollTop = 0
  playing.value = true
  let previous = performance.now(), y = el.scrollTop
  function step(now:number) {
    const current = scrollElement()
    if (!playing.value || !current) return
    if (Math.abs(current.scrollTop - y) > 1) y = current.scrollTop
    y += prefs.value.speed * Math.min(80,now-previous)/1000
    previous = now
    current.scrollTop = y
    if (y >= distance(current)) return pause()
    frame = requestAnimationFrame(step)
  }
  frame = requestAnimationFrame(step)
}
function suspend() {
  pause()
  remember()
  clearTimeout(saveTimer)
  saveTimer = 0
  store()
}
function onVisibility() { if (document.hidden) suspend() }
document.addEventListener('visibilitychange',onVisibility)
onBeforeUnmount(() => {
  request?.abort()
  catalogRequest?.abort()
  suspend()
  document.removeEventListener('visibilitychange',onVisibility)
})
function visibleTextAnchor() {
  const el = scroll.value
  const article = el?.querySelector('article')
  if (!el || !article || !el.clientHeight) return
  const top = el.getBoundingClientRect().top
  const line = top + Math.min(24, el.clientHeight / 4)
  for (const node of article.children) {
    const box = node.getBoundingClientRect()
    if (box.bottom > line && box.height > 0) {
      const position = Math.max(line, box.top)
      return { el, node, inset:position - top, fraction:clamp((position - box.top) / box.height) }
    }
  }
}
let settingsRevision = 0
watch(prefs, async () => {
  const revision = ++settingsRevision
  const before = progress.value
  const currentBook = book.value
  const currentPage = page.value
  const anchor = ready && book.value?.format !== 'pdf' ? visibleTextAnchor() : undefined
  store()
  await nextTick()
  if (!ready || revision !== settingsRevision || currentBook !== book.value || currentPage !== page.value) return
  if (currentBook?.format === 'pdf') return
  if (anchor && anchor.el === scroll.value && anchor.node.isConnected) {
    const box = anchor.node.getBoundingClientRect()
    const line = anchor.el.getBoundingClientRect().top + anchor.inset
    anchor.el.scrollTop += box.top + box.height * anchor.fraction - line
    remember()
  } else seek(before)
}, { deep:true })
function toggleSettings() {
  pause()
  settingsOpen.value = !settingsOpen.value
}
function resetSettings() {
  pause()
  const defaults = defaultPrefs()
  prefs.value = book.value?.format === 'pdf'
    ? { ...prefs.value, theme:defaults.theme, speed:defaults.speed, pdfZoom:defaults.pdfZoom }
    : { ...defaults, pdfZoom:prefs.value.pdfZoom }
}
function library() {
  suspend()
  focusMode.value = false
  ready = false
  request?.abort()
  settingsOpen.value = false
  book.value = undefined
  content.value = undefined
  pdfStart.value = undefined
  pdfReady.value = false
}
async function open(b: Story, index = positions.value[storyId(b)] ?? 0) {
  library()
  book.value = b
  chapter.value = index
  progress.value = 0
  failed.value = false
  failedHint.value = ''
  imageError.value = false
  const controller = request = new AbortController()
  const timeout = window.setTimeout(() => controller.abort(),18000)
  try {
    b = await resolveStory(b,controller.signal)
    if (controller!==request || controller.signal.aborted) return
    index = b.pages[index] ? index : 0
    book.value = {...b}
    chapter.value = index
    const id = b.pages[index]
    progress.value = marks.value[String(id)] ?? 0
    if (b.format === 'pdf') {
      pdfStart.value = { index, progress:progress.value }
      return
    }
    const loaded = await readPage(id, controller.signal, b, index)
    if (controller !== request || controller.signal.aborted) return
    content.value = loaded
    await nextTick()
    if (controller !== request || !book.value) return
    seek(progress.value)
    ready = true
    remember()
  } catch (error) {
    if (controller === request) {
      failed.value = true
      if (error instanceof Error && error.message==='rate-limit') failedHint.value='Nguồn truyện đang giới hạn lượt truy cập. Bạn thử lại sau ít phút nhé.'
    }
  } finally { clearTimeout(timeout) }
}
function goPage(index:number) {
  if (!book.value || !Number.isInteger(index) || index < 0 || index >= book.value.pages.length) return
  if (book.value.format !== 'pdf') return void open(book.value,index)
  pause()
  pdfReader.value?.go(index, marks.value[String(book.value.pages[index])] ?? 0)
}
async function focusReader() {
  pause()
  const before = progress.value
  focusMode.value = !focusMode.value
  await nextTick()
  seek(before)
}
function back() {
  if (focusMode.value) return void focusReader()
  if (settingsOpen.value) toggleSettings()
  else if (book.value) library()
  else emit('close')
}
</script>

<template>
  <v-dialog class="reader-dialog" :model-value="true" z-index="900" attach=".v-application" aria-label="Đọc truyện"
    :width="$vuetify.display.smAndDown ? undefined : 'calc(100vw - 48px)'" :max-width="$vuetify.display.smAndDown ? undefined : 1440"
    :fullscreen="$vuetify.display.smAndDown" @update:model-value="back">
    <v-card class="reader" :class="'paper-' + (book ? prefs.theme : 0)">
      <header v-show="!focusMode" class="reader-bar">
        <v-btn v-if="book" icon variant="text" aria-label="Về tủ truyện" @click="library"><v-icon :icon="mdiArrowLeft" /></v-btn>
        <v-icon v-else class="ml-2" :icon="mdiBookOpenPageVariantOutline" />
        <strong>{{ book?.title ?? 'Tủ truyện' }}</strong>
        <v-btn v-if="book && readerAvailable && !settingsOpen" icon variant="text" aria-label="Ẩn thanh công cụ" @click="focusReader"><v-icon :icon="mdiFullscreen" /></v-btn>
        <v-btn v-if="book" icon variant="text" :aria-expanded="settingsOpen" aria-label="Cài đặt đọc" @click="toggleSettings"><v-icon :icon="mdiTuneVariant" /></v-btn>
        <v-btn icon variant="text" aria-label="Đóng trình đọc" @click="emit('close')"><v-icon :icon="mdiClose" /></v-btn>
      </header>
      <small v-if="temporary" role="status">Không lưu được cài đặt và tiến độ trên thiết bị này.</small>
      <div v-if="!book" class="shelf-tabs" role="tablist" aria-label="Loại truyện">
        <button type="button" role="tab" :aria-selected="tab === 'text'" @click="choose('text')">Truyện chữ</button>
        <button type="button" role="tab" :aria-selected="tab === 'comic'" @click="choose('comic')">Truyện tranh</button>
      </div>
      <ComicShelf v-if="!book && tab === 'comic'" />
      <div v-if="!book && tab === 'text'" class="shelf-toolbar">
        <v-text-field v-model="query" label="Tìm truyện, tác giả" :prepend-inner-icon="mdiMagnify" density="compact" hide-details clearable @click:clear="query = ''" />
        <v-select class="mobile-genres" v-model="genre" :items="genres" label="Định dạng" density="compact" hide-details />
        <div class="genres shelf-genres">
          <button v-for="g in genres" :key="g" :aria-pressed="genre === g" @click="genre = g">{{ g }}</button>
        </div>
        <small v-if="catalogLoading" role="status">Đang tải danh mục truyện chữ…</small>
        <small v-if="catalogError" role="alert">{{ catalogError }}</small>
        <small v-if="results.length" aria-live="polite">{{ results.length }} tác phẩm · Trang {{ shelfPage }}/{{ pageCount }}</small>
      </div>
      <div v-if="!book && tab === 'text'" ref="shelf" class="shelf">
        <button v-if="recent" class="resume" @click="open(recent)">
          <span>Đọc tiếp</span>
          <strong>{{ recent.title }}</strong>
          <small v-if="recent.pages.length > 1 || recent.indexPage">{{ recent.format==='pdf'?'Trang':recent.source==='khudocmo'||recent.source==='epub'?'Phần':'Chương' }} {{ (positions[storyId(recent)] ?? 0)+1 }}</small>
          <v-icon :icon="mdiChevronRight" />
        </button>
        <div class="shelf-grid">
          <button v-for="b in volumes" :key="storyId(b)" class="volume" @click="open(b)">
            <span class="volume-top">
              <span class="cover" :class="'cover-' + (Math.abs(Number(b.pages[0])||b.pages.length)%4)"><v-icon :icon="mdiBookOpenPageVariantOutline" /></span>
              <span v-if="b.format" class="volume-format" aria-hidden="true">{{ b.format.toUpperCase() }}</span>
            </span>
            <span class="volume-info"><strong>{{ b.title }}</strong><small>{{ b.author }}<template v-if="b.pages.length > 1"> · {{ b.pages.length }} {{ b.format==='pdf'?'trang':b.source==='khudocmo'||b.source==='epub'?'phần':'chương' }}</template><template v-else-if="b.indexPage"> · {{ b.source==='khudocmo'?'Khu đọc mở':'Truyện nhiều chương' }}</template></small><small>{{ b.genre }}{{ b.edition ? ' · '+b.edition : '' }}</small></span>
          </button>
        </div>
        <p v-if="!catalogLoading && !catalogError && !results.length">{{ allBooks.length ? 'Không có truyện phù hợp.' : 'Chưa có truyện chữ trong thư viện gia đình.' }}</p>
        <small>Sách gia đình. Vị trí đọc lưu trên thiết bị này.</small>
      </div>
      <footer v-if="!book && tab === 'text' && pageCount > 1" class="reader-bar">
        <v-btn variant="text" :disabled="shelfPage === 1" :prepend-icon="mdiChevronLeft" @click="shelfPage--">Trước</v-btn>
        <strong style="text-align:center">{{ shelfPage }} / {{ pageCount }}</strong>
        <v-btn variant="text" :disabled="shelfPage === pageCount" :append-icon="mdiChevronRight" @click="shelfPage++">Sau</v-btn>
      </footer>
      <template v-if="book">
        <div v-if="settingsOpen" class="reader-settings" role="region" aria-label="Tùy chỉnh đọc">
          <div class="settings-heading">
            <div><strong>Tùy chỉnh đọc</strong><small>Lưu trên thiết bị này</small></div>
            <v-btn icon variant="text" aria-label="Đóng cài đặt đọc" @click="toggleSettings"><v-icon :icon="mdiClose" /></v-btn>
          </div>
          <div class="settings-group">
            <strong>Giao diện</strong>
            <div class="theme-options" role="group" aria-label="Màu nền đọc">
              <button v-for="(theme,i) in themes" :key="theme" type="button" class="theme-option"
                :aria-pressed="prefs.theme === i" @click="prefs.theme = i">
                <span class="theme-sample" :class="'theme-sample-' + i" aria-hidden="true">Aa</span>
                <span>{{ theme }}</span>
              </button>
            </div>
            <small v-if="book.format==='pdf'">PDF hiển thị bằng ảnh trang; màu nền không đổi nội dung ảnh.</small>
          </div>
          <template v-if="book.format!=='pdf'">
            <div class="settings-group">
              <strong>Chữ và khoảng cách</strong>
              <v-select v-model="prefs.font" label="Phông chữ" :items="fonts.map((title,value) => ({title,value}))" density="compact" hide-details />
              <div class="setting-range">
                <div class="setting-label"><span>Cỡ chữ</span><strong>{{ prefs.size }} px</strong></div>
                <div class="size-controls">
                  <button type="button" aria-label="Giảm cỡ chữ" :disabled="prefs.size <= 14" @click="prefs.size--">A−</button>
                  <input v-model.number="prefs.size" type="range" min="14" max="40" aria-label="Cỡ chữ" :aria-valuetext="prefs.size + ' pixel'" />
                  <button type="button" aria-label="Tăng cỡ chữ" :disabled="prefs.size >= 40" @click="prefs.size++">A+</button>
                </div>
              </div>
              <label class="setting-range">
                <span class="setting-label"><span>Giãn dòng</span><strong>{{ prefs.space.toFixed(1) }}</strong></span>
                <input v-model.number="prefs.space" type="range" min="1.4" max="2.4" step=".1" />
              </label>
              <label class="setting-range">
                <span class="setting-label"><span>Khoảng cách đoạn</span><strong>{{ prefs.paragraphGap }}%</strong></span>
                <input v-model.number="prefs.paragraphGap" type="range" min="50" max="150" step="5" />
              </label>
              <div class="setting-choice">
                <span>Độ đậm</span>
                <div role="group" aria-label="Độ đậm chữ">
                  <button type="button" :aria-pressed="prefs.weight === 400" @click="prefs.weight = 400">Thường</button>
                  <button type="button" :aria-pressed="prefs.weight === 600" @click="prefs.weight = 600">Đậm hơn</button>
                </div>
              </div>
            </div>
            <div class="settings-group">
              <strong>Bố cục trang</strong>
              <div class="setting-choice">
                <span>Căn chữ</span>
                <div role="group" aria-label="Căn chữ">
                  <button type="button" :aria-pressed="prefs.align === 'left'" @click="prefs.align = 'left'">Căn trái</button>
                  <button type="button" :aria-pressed="prefs.align === 'justify'" @click="prefs.align = 'justify'">Căn đều</button>
                </div>
              </div>
              <div class="setting-choice">
                <span>Lề trang</span>
                <div role="group" aria-label="Lề trang">
                  <button type="button" :aria-pressed="prefs.margin === 'narrow'" @click="prefs.margin = 'narrow'">Hẹp</button>
                  <button type="button" :aria-pressed="prefs.margin === 'normal'" @click="prefs.margin = 'normal'">Vừa</button>
                  <button type="button" :aria-pressed="prefs.margin === 'wide'" @click="prefs.margin = 'wide'">Rộng</button>
                </div>
              </div>
            </div>
          </template>
          <div class="settings-group">
            <strong>Cuộn và phóng trang</strong>
            <label v-if="book.format==='pdf'" class="setting-range">
              <span class="setting-label"><span>Phóng trang PDF</span><strong>{{ prefs.pdfZoom }}%</strong></span>
              <input v-model.number="prefs.pdfZoom" type="range" min="100" max="300" step="25" />
            </label>
            <label class="setting-range">
              <span class="setting-label"><span>Tốc độ tự cuộn</span><strong>{{ prefs.speed }} px/s</strong></span>
              <input v-model.number="prefs.speed" type="range" min="5" max="90" />
            </label>
          </div>
          <div class="settings-actions">
            <v-btn variant="text" @click="resetSettings">Mặc định</v-btn>
            <v-btn color="primary" variant="flat" @click="toggleSettings">Xong</v-btn>
          </div>
        </div>
        <v-btn v-if="focusMode" class="reader-restore" size="small" @click="focusReader">Hiện thanh · {{ Math.round(progress*100) }}%</v-btn>
        <PdfReader v-if="book.format === 'pdf' && pdfStart" ref="pdfReader" :book="book" :start-page="pdfStart.index"
          :start-progress="pdfStart.progress" :zoom="prefs.pdfZoom" @position="rememberPdf" @ready="setPdfReady" @interact="pause" />
        <div v-else ref="scroll" class="paper" tabindex="0" @scroll.passive="remember" @pointerdown="pause" @wheel.passive="pause" @keydown="pause">
          <article v-if="content" :class="'reading-margin-' + prefs.margin"
            :style="{ fontFamily:families[prefs.font],fontSize:prefs.size+'px',lineHeight:prefs.space,fontWeight:prefs.weight,'--reader-align':prefs.align,'--paragraph-gap':(prefs.paragraphGap/100)+'em' }">
            <small>{{ book.author }}{{ book.edition ? ' · '+book.edition : '' }}</small>
            <h2>{{ book.title }}<template v-if="book.source==='epub' && 'chapterTitle' in content && content.chapterTitle"> · {{ content.chapterTitle }}</template><template v-else-if="book.pages.length > 1"> · {{ sectionName }} {{ chapter+1 }}</template></h2>
            <template v-if="'blocks' in content && content.blocks?.length && book.slug">
              <template v-for="(block,i) in content.blocks" :key="i">
                <p v-if="block.type==='text'">{{ block.text }}</p>
                <img v-else class="book-image" :src="bookImageUrl(book.slug,block.image)" alt="Hình minh họa trong sách" loading="lazy" decoding="async" @error="imageError = true" />
              </template>
              <p v-if="imageError" role="alert">Không tải được hình trong sách. Hãy thử mở lại phần này.</p>
            </template>
            <template v-else v-for="(line,i) in content.lines" :key="i">
              <img v-if="'imageBase' in content && content.imageBase" class="story-picture" alt="" loading="lazy" decoding="async"
                referrerpolicy="no-referrer" :src="content.imageBase + String(i+1).padStart(2,'0') + '.jpg'" @error="hideImage" />
              <p>{{ line }}</p>
            </template>
            <small v-if="'sourceLabel' in content">Bản số hóa từ <a :href="content.url" target="_blank" rel="noopener noreferrer">{{ content.sourceLabel }}</a> · <a :href="content.credits" target="_blank" rel="noopener noreferrer">Nguồn và giấy phép</a>.</small>
            <small v-else-if="'original' in content">Kể lại rút gọn bằng tiếng Việt theo {{ content.original }} · {{ book.author }}.</small>
            <small v-else-if="'localEpub' in content">Sách trong thư viện gia đình có đăng nhập. Tệp được lưu riêng trên máy chủ.</small>
            <small v-else-if="'translator' in content">
              Dịch giả · {{ content.translator }}<br />
              <template v-if="content.artist">Minh họa · {{ content.artist }} · <a :href="content.credits" target="_blank" rel="noopener noreferrer">GSN Imagebank</a><br /></template>
              Trình bày lại từ <a :href="content.url" target="_blank" rel="noopener noreferrer">Global African Storybook</a> ·
              <a href="https://creativecommons.org/licenses/by/3.0/" target="_blank" rel="noopener noreferrer">CC BY 3.0</a>.
            </small>
            <small v-else>Văn bản đã định dạng lại từ
              <a :href="content.url" target="_blank" rel="noopener noreferrer">Wikisource tiếng Việt và các cộng tác viên</a> ·
              <a :href="'https://creativecommons.org/licenses/by-sa/'+content.license+'/deed.vi'" target="_blank" rel="noopener noreferrer">CC BY-SA {{ content.license }}</a>.
            </small>
          </article>
          <div v-else-if="failed" class="notice" role="alert">
            <p>{{ failedHint || (book.source==='epub' ? 'Chưa tải được phần EPUB trong thư viện gia đình.' : 'Chưa tải được truyện từ '+(book.source==='khudocmo'?'Khu đọc mở':Number(book.pages[0]) < 0 ? 'Global African Storybook' : 'Wikisource')+'.') }}</p>
            <v-btn variant="tonal" @click="open(book,chapter)">Thử lại</v-btn>
            <a v-if="originalPage && book.source!=='epub'" :href="originalPage" target="_blank" rel="noopener noreferrer">Xem bản gốc</a>
          </div>
          <div v-else class="notice" role="status"><v-progress-circular indeterminate /> Đang tải truyện…</div>
        </div>
        <input v-if="!focusMode && readerAvailable" class="reader-seek" type="range" min="0" max="1000" :value="Math.round(progress*1000)"
          :aria-label="book.format === 'pdf' ? 'Đến vị trí trong trang' : 'Đến vị trí trong chương'" :aria-valuetext="Math.round(progress*100)+'%'" @input="pause(); seek(Number(($event.target as HTMLInputElement).value)/1000)" />
        <footer v-show="!focusMode" class="reader-bar">
          <template v-if="book.pages.length > 1">
            <v-btn icon variant="text" :disabled="!chapter" :aria-label="sectionName + ' trước'" @click="goPage(chapter-1)"><v-icon :icon="mdiChevronLeft" /></v-btn>
            <v-select :model-value="chapter" aria-label="Chọn phần đọc" :items="book.pages.map((_,value) => ({title:sectionName+' '+(value+1),value}))"
              density="compact" hide-details @update:model-value="goPage" />
            <v-btn icon variant="text" :aria-label="sectionName + ' sau'" :disabled="chapter+1===book.pages.length" @click="goPage(chapter+1)"><v-icon :icon="mdiChevronRight" /></v-btn>
          </template>
          <span>{{ Math.round(progress*100) }}%</span>
          <v-btn v-if="book.pages.length === 1" variant="text" @click="pause(); seek(0)">Về đầu</v-btn>
          <v-btn variant="tonal" :disabled="!readerAvailable || (book.format === 'pdf' && !pdfReady)" :prepend-icon="playing ? mdiPause : mdiPlay" @click="play">{{ playing ? 'Dừng' : 'Tự cuộn' }}</v-btn>
        </footer>
      </template>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.reader.paper-0 { --paper:var(--card); --print:var(--ink); }
.reader.paper-1 { --paper:#fcf4e1; --print:#483626; }
.reader.paper-2 { --paper:#e6f2e9; --print:#213c33; }
.reader.paper-3 { --paper:#16212c; --print:#e4e6e4; color-scheme:dark; }
.reader.paper-4 { --paper:#fff; --print:#1b282f; color-scheme:light; }
.v-card.reader { display:flex; flex-direction:column; height:calc(100vh - 48px); height:calc(100dvh - 48px); overflow:hidden; color:var(--print); background:var(--paper); }
.reader-bar { padding:6px 10px; display:flex; align-items:center; gap:6px; flex:none; }
header.reader-bar { border-bottom:1px solid #89958f42; }
.reader-bar strong { flex:1; text-overflow:ellipsis; white-space:nowrap; overflow:hidden; min-width:0; }
.reader-bar span { font-size:13px; margin-right:auto; }
.reader-bar .v-select { flex:1; min-width:90px; max-width:140px; font-size:14px; }
.reader-bar .v-btn { color:inherit; }
.reader small { display:block; font-size:13px; opacity:.83; }
.shelf,.paper,.reader-settings { overflow:auto; overscroll-behavior:contain; min-height:0; }
.shelf { padding:0 18px 18px; flex:1; min-width:0; overflow-x:hidden; }
.shelf-toolbar { flex:none; min-width:0; padding:12px 18px 8px; border-bottom:1px solid var(--line); }
.mobile-genres { display:none; }
.shelf-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr)); gap:10px; margin-bottom:20px; }
.resume,.volume { text-align:left; border-radius:14px; }
.resume { width:100%; padding:16px 20px; margin-bottom:18px; display:grid; grid-template-columns:1fr auto; background:linear-gradient(125deg,var(--brand-deep),var(--brand-solid)); color:#fff; }
.resume span { font-size:13px; color:#ffffffde; }
.resume strong { font-size:18px; }
.resume .v-icon { grid-column:2; grid-row:1/4; align-self:center; }
.volume { display:flex; gap:14px; align-items:center; border:1px solid var(--line); padding:12px; min-width:0; overflow-wrap:anywhere; }
.volume > :last-child { min-width:0; }
.volume-top { flex:none; }
.volume-format { display:none; }
.volume:hover { background:var(--soft); }
.volume small { margin-top:4px; }
.cover { width:45px; height:60px; flex:none; display:grid; place-items:center; border-radius:3px 8px 8px 3px; color:#ffedc9; box-shadow:inset 5px 0 #0002, inset 6px 0 #ffffff38,0 3px 5px #0001; }
.cover-0 { background:#176858; }
.cover-1 { background:#964547; }
.cover-2 { background:#425780; }
.cover-3 { background:#925930; }
.genres { display:flex; gap:6px; flex-wrap:wrap; margin:12px 0; }
.shelf-tabs { display:grid; grid-template-columns:1fr 1fr; flex:none; border-bottom:1px solid var(--line); }
.shelf-tabs button { min-height:46px; font-weight:600; border-bottom:3px solid transparent; opacity:.7; }
.shelf-tabs button[aria-selected=true] { border-bottom-color:var(--accent); color:var(--accent); opacity:1; }
.genres button { padding:8px 12px; font-size:13px; border:1px solid #89958f60; border-radius:24px; }
.genres [aria-pressed=true] { color:white; background:var(--brand-solid); }
.reader-settings { position:absolute; z-index:3; right:12px; bottom:88px; width:min(440px,calc(100% - 24px)); max-height:min(70%,620px);
  display:grid; gap:16px; padding:16px; border:1px solid var(--line); border-radius:16px; box-shadow:0 8px 32px #0004; background:var(--card); color:var(--ink); }
.settings-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; }
.settings-heading strong { font-size:17px; }
.settings-heading .v-btn { width:44px; height:44px; }
.settings-group { display:grid; gap:12px; padding-top:12px; border-top:1px solid var(--line); }
.settings-group > strong { font-size:14px; }
.theme-options { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:6px; }
.theme-option { display:grid; justify-items:center; gap:4px; min-width:0; min-height:60px; padding:5px 2px; border:1px solid var(--line); border-radius:10px; font-size:12px; }
.theme-option > span:last-child { font-size:11px; line-height:1.2; }
.theme-option[aria-pressed=true] { border:2px solid var(--accent); padding:4px 1px; }
.theme-sample { display:grid; place-items:center; width:100%; min-height:30px; border-radius:6px; font-weight:600; }
.theme-sample-0 { border:1px solid var(--line); background:var(--card); color:var(--ink); }
.theme-sample-1 { background:#fcf4e1; color:#483626; }
.theme-sample-2 { background:#e6f2e9; color:#213c33; }
.theme-sample-3 { background:#16212c; color:#e4e6e4; }
.theme-sample-4 { border:1px solid #d5dfe2; background:#fff; color:#1b282f; }
.setting-range { display:grid; gap:2px; font-size:14px; }
.setting-label { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.setting-label strong { font-size:13px; font-variant-numeric:tabular-nums; }
.reader-settings input[type=range] { width:100%; min-width:0; height:44px; accent-color:var(--accent); }
.size-controls { display:grid; grid-template-columns:44px minmax(0,1fr) 44px; align-items:center; gap:8px; }
.size-controls button, .setting-choice button { min-height:44px; border:1px solid var(--line); border-radius:9px; font-size:13px; }
.size-controls button:disabled { opacity:.45; }
.setting-choice { display:grid; gap:6px; font-size:14px; }
.setting-choice > div { display:flex; gap:6px; }
.setting-choice button { flex:1; padding:6px; }
.setting-choice button[aria-pressed=true] { border-color:var(--accent); background:var(--soft); color:var(--accent); font-weight:600; }
.settings-actions { display:flex; justify-content:space-between; gap:8px; padding-top:4px; }
.settings-actions .v-btn { min-height:44px; }
progress { flex:none; width:100%; height:3px; border:none; accent-color:var(--accent); }
progress::-webkit-progress-bar { background:#89958f40; }
progress::-webkit-progress-value { background:var(--accent); }
.paper { flex:1; overflow-wrap:anywhere; }
.paper article { max-width:710px; margin:auto; padding:28px 24px 52px; color:inherit; }
.book-image { display:block; max-width:100%; height:auto; margin:1em auto; }
.paper article h2 { font-weight:700; font-family:inherit; font-size:1.45em; line-height:1.3; color:inherit; margin:6px 0 1em; }
.paper article p { white-space:pre-line; margin:0 0 var(--paragraph-gap,.85em); font:inherit; color:inherit; text-align:var(--reader-align,left); }
.paper a { text-decoration:underline; color:inherit; }
.story-picture:not([hidden]) { display:block; width:min(100%,420px); aspect-ratio:4/3; object-fit:contain; margin:1.4em auto .7em; border-radius:12px; }
.shelf .shelf-grid { margin-top:10px; }
.notice { padding:40px 14px; display:grid; justify-items:center; gap:14px; }
footer.reader-bar { border-top:1px solid #89958f42; }
@media(max-width:959px) {
  .v-card.reader { height:100%; max-height:100%; min-width:0; border-radius:0; padding:env(safe-area-inset-top,0px) env(safe-area-inset-right,0px) env(safe-area-inset-bottom,0px) env(safe-area-inset-left,0px); }
  .shelf-toolbar { display:grid; grid-template-columns:minmax(0,1fr); gap:10px; padding:10px 12px; }
  .mobile-genres { display:block; }
  .reader .shelf-genres { display:none; }
  header.reader-bar { padding:4px 8px; gap:2px; }
  header.reader-bar .v-btn--icon { width:44px; height:44px; flex:none; }
  .paper article { padding:22px 18px 40px; }
  .shelf { padding:12px 12px 12px; }
  .volume { padding:10px; gap:12px; font-size:14px; }
  .volume small { font-size:12px; }
  footer.reader-bar:has(.v-select) { display:grid; grid-template-columns:44px minmax(60px,1fr) 44px auto; }
  footer.reader-bar:has(.v-select) > span { display:none; }
  footer.reader-bar .v-select { max-width:none; min-width:0; }
  footer.reader-bar { gap:2px; padding:6px; }
  footer.reader-bar .v-btn { min-width:36px; padding-inline:8px; font-size:13px; }
  footer.reader-bar .v-btn--icon { width:44px; height:44px; }
}
@media(max-width:599px) {
  .shelf-toolbar { grid-template-columns:minmax(0,1fr) minmax(136px,40%); gap:8px; }
  .shelf-toolbar > small { grid-column:1 / -1; }
  .shelf-toolbar :deep(.v-field) { min-height:44px; }
  .shelf-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
  .volume { flex-direction:column; align-items:stretch; gap:10px; padding:12px; background:var(--card); }
  .volume-top { display:flex; align-items:flex-start; justify-content:space-between; gap:8px; }
  .volume-format { display:block; padding:3px 7px; border-radius:7px; background:var(--shade); color:var(--muted); font-size:11px; font-weight:600; }
  .volume-info { display:block; line-height:1.4; }
  .volume-info strong { display:block; line-height:1.35; }
  .resume { gap:3px 10px; padding:14px; margin-bottom:14px; }
  .resume strong { font-size:16px; line-height:1.35; overflow-wrap:anywhere; }
}
@media(max-width:359px) {
  .shelf-toolbar { grid-template-columns:minmax(0,1fr); }
  .shelf-toolbar > small { grid-column:auto; }
}
@media(max-width:370px) { footer.reader-bar:has(.v-select) span { display:none; } }
.reader-seek { flex:none; height:28px; margin:0 16px; accent-color:var(--accent); cursor:pointer; }
.reader-restore { position:absolute; right:12px; bottom:calc(10px + env(safe-area-inset-bottom,0px)); z-index:1; opacity:.82; }
.reader .paper { scroll-padding:16px; }
.reader .paper article { max-width:68ch; padding-bottom:80px; border-top:0; }
.reader .paper article.reading-margin-narrow { padding-inline:12px; }
.reader .paper article.reading-margin-wide { padding-inline:40px; }
.reader .genres { flex-wrap:nowrap; overflow-x:auto; padding-bottom:4px; }
.reader .genres button { flex:none; }
@media(max-width:599px) {
  .reader-settings { right:8px; left:8px; bottom:calc(88px + env(safe-area-inset-bottom,0px)); width:auto; max-height:min(65%,calc(100% - 140px)); }
  .reader .paper article.reading-margin-wide { padding-inline:28px; }
}
</style>
