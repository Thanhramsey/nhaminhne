<script setup lang="ts">
import { computed, defineAsyncComponent, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { VDialog, VCard, VProgressCircular } from 'vuetify/components'
import { mdiArrowLeft, mdiBookOpenPageVariantOutline, mdiChevronLeft, mdiChevronRight, mdiClose, mdiFullscreen, mdiMagnify, mdiPause, mdiPlay, mdiTuneVariant } from '@mdi/js'
import { books, readPage, original, resolveStory, storyId, type Story } from './library'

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
const themes = ['Sáng','Giấy','Dịu mắt','Đêm']
const fonts = ['Be Vietnam Pro','Có chân','Hệ thống']
const families = ['"Be Vietnam Pro", sans-serif','Georgia, "Times New Roman", serif','system-ui, sans-serif']
const prefs = ref({ theme:1, font:0, size:19, space:1.8, speed:25 })
const marks = ref<Record<number,number>>({})
const last = ref(0)
const positions = ref<Record<number,number>>({})
const focusMode = ref(false)
const clamp = (n:number) => Math.max(0, Math.min(1,n))
try {
  const saved = JSON.parse(localStorage.getItem(key) || '{}')
  const settings = saved.prefs
  if (settings) {
    for (const [name,min,max] of [['theme',0,3],['font',0,2],['size',14,32],['space',1.4,2.4],['speed',5,90]] as const) {
      const n = settings[name]
      if (Number.isFinite(n) && n >= min && n <= max && (name === 'space' || Number.isInteger(n))) prefs.value[name] = n
    }
  }
  for (const id of books.flatMap(b => b.pages)) {
    if (Number.isFinite(saved.marks?.[id])) marks.value[id] = clamp(saved.marks[id])
    if (id === saved.last) last.value = id
  }
  for (const [id,value] of Object.entries(saved.marks ?? {}).slice(-1000)) {
    if (Number.isSafeInteger(Number(id)) && Number(id)!==0 && typeof value==='number' && Number.isFinite(value))
      marks.value[Number(id)]=clamp(value)
  }
  for (const b of books) {
    const id = storyId(b)
    const pos = b.indexPage ? saved.positions?.[id] ?? 0 : b.pages.includes(last.value) ? b.pages.indexOf(last.value) : saved.positions?.[id]
    if (Number.isInteger(pos) && pos>=0 && pos<500 && (b.indexPage || b.pages[pos])) positions.value[id] = pos
  }
} catch { temporary.value = true }
function store() {
  try {
    localStorage.setItem(key, JSON.stringify({ prefs:prefs.value, marks:marks.value, last:last.value, positions:positions.value }))
  } catch { temporary.value = true }
}
const query = ref('')
const genre = ref('Tất cả')
const genres = ['Tất cả','Nước ngoài','Khu đọc mở', ...new Set(books.map(b => b.genre))]
const normalize = (s:string) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d')
const results = computed(() => books.filter(b => (genre.value === 'Tất cả' || genre.value === b.genre || (genre.value === 'Nước ngoài' && b.foreign) || (genre.value==='Khu đọc mở' && b.source==='khudocmo'))
  && normalize(b.title + ' ' + b.author).includes(normalize((query.value ?? '').trim()))))
const recent = computed(() => books.find(b => storyId(b)===last.value || b.pages.includes(last.value)))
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
const sectionName = computed(()=>book.value?.source==='khudocmo'?'Phần':'Chương')
const chapter = ref(0)
const page = computed(() => book.value?.pages[chapter.value])
const scroll = ref<HTMLElement>()
const content = ref<Awaited<ReturnType<typeof readPage>>>()
const failed = ref(false)
const failedHint = ref('')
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
function seek(ratio:number) {
  const el = scroll.value
  if (el) el.scrollTop = distance(el) * clamp(ratio)
}
function remember() {
  const el = scroll.value
  if (!ready || !el || !page.value) return
  const max = distance(el)
  progress.value = max ? clamp(el.scrollTop / max) : 0
  marks.value[page.value] = progress.value
  last.value = book.value?.indexPage ?? page.value
  if (book.value) positions.value[storyId(book.value)] = chapter.value
  if (!saveTimer) saveTimer = window.setTimeout(() => { saveTimer = 0; store() },1000)
}
function play() {
  if (playing.value) return pause()
  const el = scroll.value
  if (!ready || !el || !distance(el)) return
  if (el.scrollTop >= distance(el)-1) el.scrollTop = 0
  playing.value = true
  let previous = performance.now(), y = el.scrollTop
  function step(now:number) {
    if (!playing.value || !scroll.value) return
    y += prefs.value.speed * Math.min(80,now-previous)/1000
    previous = now
    scroll.value.scrollTop = y
    if (y >= distance(scroll.value)) return pause()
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
  suspend()
  document.removeEventListener('visibilitychange',onVisibility)
})
watch(prefs, async () => {
  const before = progress.value
  store()
  await nextTick()
  if (ready) seek(before)
}, { deep:true })
function toggleSettings() {
  pause()
  const before = progress.value
  settingsOpen.value = !settingsOpen.value
  nextTick(() => seek(before))
}
function library() {
  suspend()
  focusMode.value = false
  ready = false
  request?.abort()
  settingsOpen.value = false
  book.value = undefined
  content.value = undefined
}
async function open(b: Story, index = positions.value[storyId(b)] ?? 0) {
  library()
  book.value = b
  chapter.value = index
  progress.value = 0
  failed.value = false
  failedHint.value = ''
  const controller = request = new AbortController()
  const timeout = window.setTimeout(() => controller.abort(),18000)
  try {
    b = await resolveStory(b,controller.signal)
    if (controller!==request || controller.signal.aborted) return
    index = b.pages[index] ? index : 0
    book.value = {...b}
    chapter.value = index
    const id = b.pages[index]
    progress.value = marks.value[id] ?? 0
    const loaded = await readPage(id, controller.signal)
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
  <v-dialog class="reader-dialog" :model-value="true" attach=".v-application" aria-label="Đọc truyện" max-width="960"
    :fullscreen="$vuetify.display.smAndDown" @update:model-value="back">
    <v-card class="reader" :class="'paper-' + (book ? prefs.theme : 0)">
      <header v-show="!focusMode" class="reader-bar">
        <v-btn v-if="book" icon variant="text" aria-label="Về tủ truyện" @click="library"><v-icon :icon="mdiArrowLeft" /></v-btn>
        <v-icon v-else class="ml-2" :icon="mdiBookOpenPageVariantOutline" />
        <strong>{{ book?.title ?? 'Tủ truyện' }}</strong>
        <v-btn v-if="book && content && !settingsOpen" icon variant="text" aria-label="Ẩn thanh công cụ" @click="focusReader"><v-icon :icon="mdiFullscreen" /></v-btn>
        <v-btn v-if="book" icon variant="text" :aria-expanded="settingsOpen" aria-label="Cài đặt đọc" @click="toggleSettings"><v-icon :icon="mdiTuneVariant" /></v-btn>
        <v-btn icon variant="text" aria-label="Đóng trình đọc" @click="emit('close')"><v-icon :icon="mdiClose" /></v-btn>
      </header>
      <small v-if="temporary" role="status">Không lưu được tiến độ trên thiết bị này.</small>
      <div v-if="!book" class="shelf-tabs" role="tablist" aria-label="Loại truyện">
        <button type="button" role="tab" :aria-selected="tab === 'text'" @click="choose('text')">Truyện chữ</button>
        <button type="button" role="tab" :aria-selected="tab === 'comic'" @click="choose('comic')">Truyện tranh</button>
      </div>
      <ComicShelf v-if="!book && tab === 'comic'" />
      <div v-if="!book && tab === 'text'" class="shelf-toolbar">
        <v-text-field v-model="query" label="Tìm tên truyện, tác giả" :prepend-inner-icon="mdiMagnify" density="compact" hide-details clearable @click:clear="query = ''" />
        <v-select class="mobile-genres" v-model="genre" :items="genres" label="Thể loại / nguồn" density="compact" hide-details />
        <div class="genres shelf-genres">
          <button v-for="g in genres" :key="g" :aria-pressed="genre === g" @click="genre = g">{{ g }}</button>
        </div>
        <small v-if="results.length" aria-live="polite">{{ results.length }} tác phẩm · Trang {{ shelfPage }}/{{ pageCount }}</small>
      </div>
      <div v-if="!book && tab === 'text'" ref="shelf" class="shelf">
        <button v-if="recent" class="resume" @click="open(recent)">
          <span>Đọc tiếp</span>
          <strong>{{ recent.title }} <template v-if="recent.pages.length > 1 || recent.indexPage"> · {{ recent.source==='khudocmo'?'Phần':'Chương' }} {{ (positions[storyId(recent)] ?? 0)+1 }}</template></strong>
          <v-icon :icon="mdiChevronRight" />
        </button>
        <div class="shelf-grid">
          <button v-for="b in volumes" :key="storyId(b)" class="volume" @click="open(b)">
            <span class="cover" :class="'cover-' + Math.abs(b.pages[0])%4"><v-icon :icon="mdiBookOpenPageVariantOutline" /></span>
            <span><strong>{{ b.title }}</strong><small>{{ b.author }}<template v-if="b.pages.length > 1"> · {{ b.pages.length }} {{ b.source==='khudocmo'?'phần':'chương' }}</template><template v-else-if="b.indexPage"> · {{ b.source==='khudocmo'?'Khu đọc mở':'Truyện nhiều chương' }}</template></small><small>{{ b.genre }}{{ b.edition ? ' · '+b.edition : '' }}</small></span>
          </button>
        </div>
        <p v-if="!results.length">Không có truyện phù hợp.</p>
        <small>Wikisource · Khu đọc mở · Global African Storybook. Vị trí đọc lưu trên thiết bị này.</small>
      </div>
      <footer v-if="!book && tab === 'text' && pageCount > 1" class="reader-bar">
        <v-btn variant="text" :disabled="shelfPage === 1" :prepend-icon="mdiChevronLeft" @click="shelfPage--">Trước</v-btn>
        <strong style="text-align:center">{{ shelfPage }} / {{ pageCount }}</strong>
        <v-btn variant="text" :disabled="shelfPage === pageCount" :append-icon="mdiChevronRight" @click="shelfPage++">Sau</v-btn>
      </footer>
      <template v-if="book">
        <div v-if="settingsOpen" class="reader-settings">
          <div class="genres">
            <button v-for="(theme,i) in themes" :key="theme" :aria-pressed="prefs.theme === i" @click="prefs.theme = i">{{ theme }}</button>
          </div>
          <v-select v-model="prefs.font" label="Phông chữ" :items="fonts.map((title,value) => ({title,value}))" density="compact" hide-details />
          <label>Cỡ chữ<input v-model.number="prefs.size" type="range" min="14" max="32" />{{ prefs.size }} px</label>
          <label>Giãn dòng<input v-model.number="prefs.space" type="range" min="1.4" max="2.4" step=".1" />{{ prefs.space }}</label>
          <label>Tự cuộn<input v-model.number="prefs.speed" type="range" min="5" max="90" />{{ prefs.speed }} px/s</label>
          <v-btn variant="tonal" @click="toggleSettings">Xong</v-btn>
        </div>
        <v-btn v-if="focusMode" class="reader-restore" size="small" @click="focusReader">Hiện thanh · {{ Math.round(progress*100) }}%</v-btn>
        <div ref="scroll" class="paper" tabindex="0" @scroll.passive="remember" @pointerdown="pause" @wheel.passive="pause" @keydown="pause">
          <article v-if="content" :style="{ fontFamily:families[prefs.font],fontSize:prefs.size+'px',lineHeight:prefs.space }">
            <small>{{ book.author }}{{ book.edition ? ' · '+book.edition : '' }}</small>
            <h2>{{ book.title }}<template v-if="book.pages.length > 1"> · {{ sectionName }} {{ chapter+1 }}</template></h2>
            <template v-for="(line,i) in content.lines" :key="i">
              <img v-if="'imageBase' in content && content.imageBase" class="story-picture" alt="" loading="lazy" decoding="async"
                referrerpolicy="no-referrer" :src="content.imageBase + String(i+1).padStart(2,'0') + '.jpg'" @error="hideImage" />
              <p>{{ line }}</p>
            </template>
            <small v-if="'sourceLabel' in content">Bản số hóa từ <a :href="content.url" target="_blank" rel="noopener noreferrer">{{ content.sourceLabel }}</a> · <a :href="content.credits" target="_blank" rel="noopener noreferrer">Nguồn và giấy phép</a>.</small>
            <small v-else-if="'original' in content">Kể lại rút gọn bằng tiếng Việt theo {{ content.original }} · {{ book.author }}.</small>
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
            <p>{{ failedHint || ('Chưa tải được truyện từ '+(book.source==='khudocmo'?'Khu đọc mở':book.pages[0] < 0 ? 'Global African Storybook' : 'Wikisource')+'.') }}</p>
            <v-btn variant="tonal" @click="open(book,chapter)">Thử lại</v-btn>
            <a :href="original(book.pages[chapter])" target="_blank" rel="noopener noreferrer">Xem bản gốc</a>
          </div>
          <div v-else class="notice" role="status"><v-progress-circular indeterminate /> Đang tải truyện…</div>
        </div>
        <input v-if="!focusMode && content" class="reader-seek" type="range" min="0" max="1000" :value="Math.round(progress*1000)"
          aria-label="Đến vị trí trong chương" :aria-valuetext="Math.round(progress*100)+'%'" @input="pause(); seek(Number(($event.target as HTMLInputElement).value)/1000)" />
        <footer v-show="!focusMode" class="reader-bar">
          <template v-if="book.pages.length > 1">
            <v-btn icon variant="text" :disabled="!chapter" aria-label="Chương trước" @click="open(book,chapter-1)"><v-icon :icon="mdiChevronLeft" /></v-btn>
            <v-select :model-value="chapter" aria-label="Chọn phần đọc" :items="book.pages.map((_,value) => ({title:sectionName+' '+(value+1),value}))"
              density="compact" hide-details @update:model-value="index => book && open(book,index)" />
            <v-btn icon variant="text" aria-label="Chương sau" :disabled="chapter+1===book.pages.length" @click="open(book,chapter+1)"><v-icon :icon="mdiChevronRight" /></v-btn>
          </template>
          <span>{{ Math.round(progress*100) }}%</span>
          <v-btn v-if="book.pages.length === 1" variant="text" @click="pause(); seek(0)">Về đầu</v-btn>
          <v-btn variant="tonal" :disabled="!content" :prepend-icon="playing ? mdiPause : mdiPlay" @click="play">{{ playing ? 'Dừng' : 'Tự cuộn' }}</v-btn>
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
.v-card.reader { display:flex; flex-direction:column; height:90vh; height:90dvh; overflow:hidden; color:var(--print); background:var(--paper); }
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
.resume .v-icon { grid-column:2; grid-row:1/3; align-self:center; }
.volume { display:flex; gap:14px; align-items:center; border:1px solid var(--line); padding:12px; min-width:0; overflow-wrap:anywhere; }
.volume > :last-child { min-width:0; }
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
.reader-settings { padding:0 16px 12px; display:grid; max-height:48%; flex:none; background:var(--card); color:var(--ink); }
.reader-settings label { display:grid; grid-template-columns:85px 1fr 65px; align-items:center; min-height:42px; gap:10px; font-size:14px; }
.reader-settings input { width:100%; min-width:0; accent-color:var(--accent); height:36px; }
progress { flex:none; width:100%; height:3px; border:none; accent-color:var(--accent); }
progress::-webkit-progress-bar { background:#89958f40; }
progress::-webkit-progress-value { background:var(--accent); }
.paper { flex:1; overflow-wrap:anywhere; }
.paper article { max-width:710px; margin:auto; padding:28px 24px 52px; color:inherit; }
.paper article h2 { font-weight:700; font-family:inherit; font-size:1.45em; line-height:1.3; color:inherit; margin:6px 0 1em; }
.paper article p { white-space:pre-line; margin:0 0 .85em; font:inherit; color:inherit; }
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
  header.reader-bar .v-btn--icon { width:40px; height:40px; flex:none; }
  .paper article { padding:22px 18px 40px; }
  .shelf { padding:0 12px 12px; }
  .volume { padding:10px; gap:12px; font-size:14px; }
  .volume small { font-size:12px; }
  footer.reader-bar:has(.v-select) { display:grid; grid-template-columns:38px minmax(70px,1fr) 38px auto; }
  footer.reader-bar:has(.v-select) > span { display:none; }
  footer.reader-bar .v-select { max-width:none; min-width:0; }
  footer.reader-bar { gap:2px; padding:6px; }
  footer.reader-bar .v-btn { min-width:36px; padding-inline:8px; font-size:13px; }
  footer.reader-bar .v-btn--icon { width:38px; }
}
@media(max-width:370px) { footer.reader-bar:has(.v-select) span { display:none; } }
.reader-seek { flex:none; height:28px; margin:0 16px; accent-color:var(--accent); cursor:pointer; }
.reader-restore { position:absolute; right:12px; bottom:calc(10px + env(safe-area-inset-bottom,0px)); z-index:1; opacity:.82; }
.reader .paper { scroll-padding:16px; }
.reader .paper article { max-width:68ch; padding-bottom:80px; border-top:0; }
.reader .genres { flex-wrap:nowrap; overflow-x:auto; padding-bottom:4px; }
.reader .genres button { flex:none; }
</style>
