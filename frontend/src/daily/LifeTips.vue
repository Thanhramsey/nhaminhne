<script setup lang="ts">
import InstallGuide from '../reminders/InstallGuide.vue'
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { VCard, VDialog, VExpandTransition } from 'vuetify/components'
import { mdiBookmark, mdiBookmarkOutline, mdiClose, mdiChevronDown, mdiChevronLeft, mdiChevronRight, mdiMagnify, mdiLightbulbOnOutline } from '@mdi/js'
import { today, viDate } from '../calendar/dates'
import { tips, topics, type Topic, type Tip } from './tips'
import { news, recipes, validArticle, type Article } from './tipSources'
import WikiRecipe from './WikiRecipe.vue'

const props = defineProps<{ userId:number }>()
function isArticle(t:Tip): t is Article { return 'url' in t }
const emit = defineEmits<{ close:[] }>()
const storageKey = 'nhaminh.tips.v1.' + props.userId
const saved = ref<string[]>([])
const bookmarks = ref<Article[]>([])
const articles = ref<Article[]>([])
const loading = ref(false)
const partial = ref(false)
let request: AbortController | undefined
onBeforeUnmount(() => request?.abort())
async function refresh() {
  if (loading.value) return
  loading.value = true
  const current = request = new AbortController()
  const timer = window.setTimeout(() => current.abort(),15000)
  const results = await Promise.allSettled([
    ...(['life','tech','travel'] as const).map(c => news(c,current.signal)),
    recipes(current.signal),
  ])
  clearTimeout(timer)
  partial.value = results.some(r => r.status === 'rejected')
  const fresh = results.flatMap(r => r.status === 'fulfilled' ? r.value : [])
  articles.value = [...new Map(fresh.map(a => [a.id,a])).values()]
    .sort((a,b) => (b.published ?? '').localeCompare(a.published ?? ''))
  loading.value = false
}
void refresh()
const temporary = ref(false)
try {
  const ids = JSON.parse(localStorage.getItem(storageKey) ?? '[]')
  if (Array.isArray(ids)) {
    bookmarks.value = ids.filter(v => typeof v === 'object' && validArticle(v))
    saved.value = [...tips.filter(t => ids.includes(t.id)),...bookmarks.value].map(t => t.id)
  }
} catch { temporary.value = true }
function toggle(t: Tip | Article) {
  const id = t.id
  saved.value = saved.value.includes(id) ? saved.value.filter(i => i !== id) : [...saved.value,id]
  bookmarks.value = bookmarks.value.filter(b => b.id !== id)
  if ('url' in t && saved.value.includes(id)) bookmarks.value.push(t)
  try {
    localStorage.setItem(storageKey,JSON.stringify([...tips.filter(t => saved.value.includes(t.id)).map(t => t.id),...bookmarks.value]))
    temporary.value = false
  } catch { temporary.value = true }
}

const query = ref('')
const topic = ref<Topic | ''>('')
const onlySaved = ref(false)
const page = ref(1)
const pageSize = 8
const list = ref<HTMLElement>()
const keys = Object.keys(topics) as Topic[]
const normalize = (s:string) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d')
const mode = ref<'all'|'news'|'recipes'|'local'>('all')
const modes = { all:'Tất cả', news:'Bài mới', recipes:'Công thức', local:'Có sẵn' }
const featured = tips[Math.floor(Date.parse(today()) / 86400000) % tips.length]
const index = computed(() => {
  const all = new Map<string,Tip | Article>([...tips,...articles.value].map(t => [t.id,t]))
  for (const t of bookmarks.value) if (!all.has(t.id)) all.set(t.id,t)
  return [...all.values()].map(t => ({ t, search:normalize([topics[t.topic][0],t.title,t.ingredients,...t.steps].join(' ')) }))
})
const expanded = ref(featured.id)
const browsing = computed(() => !topic.value && !query.value.trim() && !onlySaved.value && mode.value === 'all')
const guide = computed(() => mode.value === 'all' && !topic.value && !onlySaved.value && page.value === 1 &&
  normalize(query.value).trim().split(/\s+/).every(w => 'huong dan cai dat app ung dung nha minh ne iphone ipad ios safari android chrome pwa'.includes(w)))
const matches = computed<(Tip | Article)[]>(() => {
  if (browsing.value) {
    const feed = articles.value.filter(a => !a.wiki)
    const wiki = articles.value.filter(a => a.wiki)
    const local = tips.filter(t => t !== featured)
    return [featured,...Array.from({length:Math.max(feed.length,wiki.length,local.length)},(_,i) =>
      [feed[i],local[i],wiki[i]].filter(Boolean)).flat()]
  }
  const words = normalize(query.value).trim().split(/\s+/)
  return index.value.filter(({t,search}) => {
    if (onlySaved.value && !saved.value.includes(t.id)) return false
    if (!onlySaved.value && 'url' in t && !articles.value.some(a => a.id === t.id)) return false
    if (mode.value === 'news' && !('published' in t)) return false
    if (mode.value === 'recipes' && !t.ingredients && !('wiki' in t)) return false
    if (mode.value === 'local' && 'url' in t) return false
    return (!topic.value || topic.value === t.topic) && words.every(word => search.includes(word))
  }).map(({t}) => t)
})
const last = computed(() => Math.max(1,Math.ceil(matches.value.length/pageSize)))
const items = computed(() => matches.value.slice((page.value-1)*pageSize,page.value*pageSize))
function resetList() {
  expanded.value = browsing.value && page.value === 1 ? featured.id : ''
  if (list.value) list.value.scrollTop = 0
}
watch([query,topic,onlySaved,mode], () => { page.value = 1; resetList() })
watch(page,resetList)
watch(last,n => { if (page.value > n) page.value = n })
</script>

<template>
  <v-dialog :model-value="true" attach=".v-application" max-width="810" :fullscreen="$vuetify.display.smAndDown"
    aria-label="Mẹo vặt" @update:model-value="emit('close')">
    <v-card class="tips-panel">
      <header class="tips-head">
        <v-icon :icon="mdiLightbulbOnOutline" color="#cc8711" />
        <h2>Mẹo vặt</h2>
        <v-btn :variant="onlySaved ? 'flat' : 'tonal'" color="primary" size="small" :aria-pressed="onlySaved"
          :prepend-icon="onlySaved ? mdiBookmark : mdiBookmarkOutline" @click="onlySaved = !onlySaved">Đã lưu · {{ saved.length }}</v-btn>
        <v-btn icon variant="text" aria-label="Đóng mẹo vặt" @click="emit('close')"><v-icon :icon="mdiClose" /></v-btn>
      </header>
      <div class="tips-search">
        <v-text-field v-model="query" density="compact" hide-details :prepend-inner-icon="mdiMagnify"
          label="Tìm mẹo, món ăn, nguyên liệu…" autocomplete="off" />
        <div class="topics modes" role="group" aria-label="Loại nội dung">
          <button v-for="(label,key) in modes" :key="key" :aria-pressed="mode === key" @click="mode = key; topic = ''">{{ label }}</button>
        </div>
        <div v-if="mode !== 'recipes'" class="topics" role="group" aria-label="Chủ đề">
          <button v-for="key in keys" :key="key" :aria-pressed="topic === key" @click="topic = topic === key ? '' : key">
            {{ topics[key][1] }} {{ topics[key][0] }}
          </button>
        </div>
        <small v-if="loading" role="status">Đang cập nhật nguồn trực tuyến…</small>
        <small v-else-if="partial" role="status">Một số nguồn chưa tải được. <button @click="refresh">Thử lại</button></small>
        <small v-if="temporary" role="status">Không lưu được dấu trang trên thiết bị này.</small>
      </div>
      <div ref="list" class="tips-list">
        <details v-if="guide" class="install-tip">
          <summary>📲 Hướng dẫn cài app · iPhone và Android</summary>
          <InstallGuide />
        </details>
        <div v-for="t in items" :key="t.id" class="tip" :class="{ featured:browsing && t === featured }">
          <div class="tip-row">
            <button class="tip-toggle" :aria-expanded="expanded === t.id" :aria-controls="'tip-'+t.id"
              @click="expanded = expanded === t.id ? '' : t.id">
              <span class="symbol" aria-hidden="true">{{ topics[t.topic][1] }}</span>
              <span>
                <small>
                  <b v-if="browsing && t === featured">Mẹo hôm nay · </b>{{ topics[t.topic][0] }}
                  <template v-if="isArticle(t)"> · {{ t.source }}<template v-if="t.published"> · {{ viDate(today(new Date(t.published))) }}</template></template>
                </small>
                <strong>{{ t.title }}</strong>
              </span>
              <v-icon :icon="mdiChevronDown" size="20" />
            </button>
            <v-btn icon variant="text" color="primary" :aria-label="(saved.includes(t.id) ? 'Bỏ lưu ' : 'Lưu ') + t.title"
              :aria-pressed="saved.includes(t.id)" @click="toggle(t)">
              <v-icon :icon="saved.includes(t.id) ? mdiBookmark : mdiBookmarkOutline" size="21" />
            </v-btn>
          </div>
          <v-expand-transition>
            <div v-show="expanded === t.id" :id="'tip-'+t.id" class="tip-body">
              <p v-if="t.ingredients" style="white-space:pre-line"><strong>{{ isArticle(t)?'Nguyên liệu theo nguồn':'Nguyên liệu cho 2 người' }}</strong><br />{{ t.ingredients }}</p>
              <template v-if="isArticle(t)">
                <WikiRecipe v-if="t.wiki && expanded === t.id" :page="t.wiki" :url="t.url" />
                <template v-else-if="t.foodApi">
                  <ol><li v-for="(step,i) in t.steps" :key="i">{{ step }}</li></ol>
                  <small>Nguồn <a :href="t.url" target="_blank" rel="noopener noreferrer">{{ t.source }}</a> · MIT · © 2026 dangduycuong</small>
                </template>
                <template v-else-if="!t.wiki">
                  <p>{{ t.steps[0] }}</p>
                  <a :href="t.url" target="_blank" rel="noopener noreferrer">Đọc tiếp trên {{ t.source }} ↗</a>
                </template>
              </template>
              <ol v-else><li v-for="(step,i) in t.steps" :key="i">{{ step }}</li></ol>
            </div>
          </v-expand-transition>
        </div>
        <div v-if="!matches.length && !loading && !guide" class="tips-empty">
          <p>{{ onlySaved && !saved.length ? 'Bấm biểu tượng đánh dấu bên cạnh mẹo để lưu vào đây.' : 'Không có mẹo phù hợp.' }}</p>
          <v-btn color="primary" variant="tonal" @click="topic = ''; query = ''; onlySaved = false; mode = 'all'">Xem tất cả</v-btn>
        </div>
      </div>
      <footer v-if="matches.length" class="tips-foot">
        <small aria-live="polite">{{ matches.length }} mẹo</small>
        <template v-if="last > 1">
          <v-btn icon variant="text" :disabled="page === 1" aria-label="Trang trước" @click="page--"><v-icon :icon="mdiChevronLeft" /></v-btn>
          <span>{{ page }} / {{ last }}</span>
          <v-btn icon variant="text" :disabled="page === last" aria-label="Trang sau" @click="page++"><v-icon :icon="mdiChevronRight" /></v-btn>
        </template>
      </footer>
    </v-card>
  </v-dialog>
</template>

<style scoped>
.install-tip { border:1px solid var(--line); border-radius:12px; padding:12px; margin-bottom:10px }
.install-tip summary { color:var(--accent); cursor:pointer; font-weight:600; font-size:14px }
.v-card.tips-panel { display:flex; flex-direction:column; height:88vh; height:88dvh; overflow:hidden; background:var(--card); color:var(--ink); }
.tips-head,.tips-foot,.tip-row { display:flex; align-items:center; flex:none; }
.tips-head { padding:10px 12px 8px 22px; gap:8px; }
.tips-head h2 { flex:1; font-size:20px; }
.tips-search { padding:6px 22px 12px; border-bottom:1px solid var(--line); }
.topics { display:flex; gap:6px; flex-wrap:wrap; margin-top:10px; }
.topics button { flex:none; border:1px solid var(--line); padding:7px 11px; border-radius:24px; font-size:13px; }
.topics button[aria-pressed=true] { background:var(--accent); color:var(--card); border-color:var(--accent); font-weight:600; }
.topics.modes { flex-wrap:nowrap; overflow:auto; }
.topics.modes button { flex:1 0 auto; border-radius:8px; padding:6px; }
.tip-body a,.tips-search small button { color:var(--accent); text-decoration:underline; }
.tips-list { overflow:auto; overscroll-behavior:contain; flex:1; min-height:0; padding:14px 22px; }
.tip { border:1px solid var(--line); border-radius:14px; margin-bottom:10px; overflow:hidden; }
.featured { background:linear-gradient(120deg,#ffc03020,transparent); border-color:#dba74288; }
.tip-toggle { display:grid; grid-template-columns:40px minmax(0,1fr) auto; gap:12px; align-items:center; flex:1; min-width:0; padding:13px 0 13px 14px; text-align:left; font-size:15px; }
.tip-toggle small { display:block; font-size:12px; color:var(--muted); margin-bottom:3px; }
.tip-toggle .v-icon { transition:transform .2s; }
.tip-toggle[aria-expanded=true] .v-icon { transform:rotate(180deg); }
.symbol { display:grid; place-items:center; height:40px; font-size:21px; background:var(--soft); border-radius:12px; }
.tip-body { padding:0 24px 16px 66px; font-size:15px; line-height:1.7; }
.tip-body ol { padding-left:22px; }
.tip-body li { margin-top:6px; overflow-wrap:anywhere; }
.tip-body li::marker { color:var(--accent); font-weight:700; }
.tips-foot { padding:2px 14px 2px 22px; min-height:40px; border-top:1px solid var(--line); font-size:14px; }
.tips-foot small { margin-right:auto; color:var(--muted); }
.tips-empty { padding:28px 0; text-align:center; }
.tips-empty p { margin-bottom:14px; }
@media(max-width:959px) {
  .v-card.tips-panel { height:100%; padding:env(safe-area-inset-top,0px) 0 env(safe-area-inset-bottom,0px); }
  .tips-head { padding:4px 4px 4px 14px; gap:4px; }
  .tips-head h2 { font-size:17px; }
  .tips-search { padding:6px 12px 8px; }
  .topics { flex-wrap:nowrap; overflow-x:auto; padding-bottom:4px; }
  .topics button { min-height:38px; }
  .tips-list { padding:10px 12px; }
  .tip-toggle { padding:11px 0 11px 10px; grid-template-columns:32px minmax(0,1fr) auto; gap:8px; font-size:14px; }
  .symbol { height:32px; font-size:18px; }
  .tip-body { padding:0 14px 14px; font-size:14px; }
}
@media(max-height:440px) {
  .tips-panel.v-card { overflow:auto; }
  .tips-list { flex:none; overflow:visible; }
}
</style>
