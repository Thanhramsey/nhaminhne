<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import { VDialog, VCard, VSlider, VProgressLinear } from 'vuetify/components'
import {
  mdiRadio, mdiMicrophoneOutline, mdiWaves, mdiClose, mdiChevronDown, mdiHeart, mdiHeartOutline, mdiBabyFaceOutline,
  mdiPlay, mdiPause, mdiSkipNext, mdiSkipPrevious, mdiShuffleVariant, mdiMagnify,
  mdiWeatherRainy, mdiWaterOutline, mdiFire, mdiWaveform, mdiVolumeHigh, mdiTimerOutline,
  mdiBird, mdiWeatherWindy, mdiLeaf, mdiWeatherLightningRainy, mdiForest, mdiFerry, mdiFish, mdiEqualizer,
} from '@mdi/js'
import { episodes, normalize, regions, shows, stations, type Track } from './library'
import { sounds, prepareSounds } from './ambient'
import { usePlayer } from './usePlayer'
import { chillTracks, kidsTracks } from './collections'
import ListeningCollection from './ListeningCollection.vue'
const RelaxScene = defineAsyncComponent(()=>import('./RelaxScene.vue'))

const props = defineProps<{ userId: number }>()
const open = defineModel<boolean>({ required: true })
const { favorites, recent, star, temporary, volume, current, playing, waiting, error, duration, elapsed,
  minutes, remaining, timer, toggle, start, skip, multiple, stop, seek, mix, playMix,
  natureEnabled, natureVolume, natureError, setNature } = usePlayer(props.userId)
const tabs = [
  { title: 'Radio', icon: mdiRadio }, { title: 'Podcast', icon: mdiMicrophoneOutline },
  { title: 'Thư giãn', icon: mdiWaves },
  { title: 'Cho bé', icon: mdiBabyFaceOutline },
]
const icons = [mdiWeatherRainy, mdiWaves, mdiWaterOutline, mdiFire, mdiWaveform,
  mdiBird, mdiWeatherWindy, mdiLeaf, mdiWeatherLightningRainy, mdiForest, mdiFerry, mdiFish, mdiEqualizer]
const preparing = ref(false)
const missing = ref<number[]>([])
const presets: { name: string; levels: Record<number, number> }[] = [
  { name: 'Sớm trong rừng', levels: { 5: 60, 7: 35, 9: 45 } },
  { name: 'Ngoài khơi', levels: { 1: 60, 6: 25, 10: 45 } },
  { name: 'Đêm mưa', levels: { 0: 40, 3: 30, 8: 55 } },
  { name: 'Tập trung', levels: { 11: 45, 12: 35 } },
]
function preset(levels: Record<number, number>) {
  mix.value = sounds.map((_, i) => levels[i] || 0)
}
async function prepare() {
  if (preparing.value) return
  preparing.value = true
  try { missing.value = await prepareSounds() }
  catch { missing.value = sounds.map((_, i) => i).slice(5) }
  finally { preparing.value = false }
}
const tab = ref(0)
const relaxMode = ref(0)
watch(tab, value => { if (value === 2) void prepare() })
const region = ref('VN')
const show = ref('today')
const selectedShow = computed(() => shows.find(s => s.value === show.value))
const filter = ref(0)
const search = ref('')
const loading = ref(false)
const failed = ref(false)
const refresh = ref(0)
const limit = ref(12)
const rows = ref<Track[]>([])
const cache = new Map<string, { at: number; data: Track[] }>()
const source = computed(() => tab.value === 0 ? region.value : show.value)
watch([tab, source, filter], () => { search.value = ''; limit.value = 12 })
watch(search, () => { limit.value = 12 })
watch([source, tab, filter, refresh, open], async (_, __, cleanup) => {
  loading.value = failed.value = false
  if (!open.value || tab.value >= 2 || (!tab.value && filter.value)) return
  const id = source.value
  const cached = cache.get(id)
  rows.value = cached && Date.now() - cached.at < 1800000 ? cached.data : []
  if (rows.value.length) return
  const ctrl = new AbortController()
  const timeout = window.setTimeout(() => ctrl.abort(), 12500)
  let disposed = false
  cleanup(() => { disposed = true; clearTimeout(timeout); ctrl.abort() })
  loading.value = true
  try {
    const data = await (tab.value ? episodes(id, ctrl.signal) : stations(id, ctrl.signal))
    if (disposed) return
    if (!data.length) throw new Error()
    rows.value = data
    cache.set(id, { at: Date.now(), data })
  } catch {
    if (!disposed) failed.value = true
  } finally {
    clearTimeout(timeout)
    if (!disposed) loading.value = false
  }
}, { immediate: true })
const tracks = computed(() => {
  const list = tab.value || !filter.value ? rows.value : filter.value === 1 ? favorites.value : recent.value
  const q = normalize(search.value.trim())
  return q ? list.filter(t => normalize([t.title, t.info, t.tags].join(' ')).includes(q)) : list
})
const favoriteIds = computed(() => new Set(favorites.value.map(t => t.id)))
const times = computed(() => [...new Set([0, 15, 30, 45, 60, minutes.value, -1])]
  .map(value => ({ value, title: value === -1 ? 'Tùy chỉnh' : value ? value + ' phút' : 'Không hẹn' })))
const custom = ref(false)
const customTime = ref(20)
function setTimer(value: number) {
  custom.value = value === -1
  if (!custom.value) timer(value)
}
const label = computed(() => waiting.value ? 'Đang kết nối…' : playing.value ? 'Đang phát' : 'Tạm dừng')
const active = computed(() => playing.value || waiting.value)
const clock = (seconds: number) => Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0')
function random() {
  const choices = tracks.value.filter(t => t.id !== current.value?.id)
  if (choices.length) start(choices[Math.floor(Math.random() * choices.length)], tracks.value)
}
function reopen() {
  tab.value = current.value?.collection === 'kids' ? 3 : current.value?.collection === 'chill' || current.value?.kind === 'ambient' ? 2 : current.value?.kind === 'podcast' ? 1 : 0
  if (current.value?.collection === 'chill') relaxMode.value = 1
  open.value = true
}
function playCollection(track: Track, list: Track[]) {
  if (current.value?.id === track.id) toggle()
  else start(track, list)
}
</script>

<template>
  <div v-if="current && !open" class="listen-mini" role="region" aria-label="Trình phát thu nhỏ">
    <button class="listen-name" @click="reopen">
      <strong>{{ current.title }}</strong><small>{{ error ? 'Lỗi phát · Nhấn để mở' : label }}{{ remaining ? ' · ' + remaining + ' phút' : '' }}</small>
    </button>
    <button v-if="multiple" class="previous" aria-label="Trước" @click="skip(-1)"><v-icon :icon="mdiSkipPrevious" /></button>
    <button class="play" :aria-label="active ? 'Tạm dừng' : 'Phát'" @click="toggle"><v-icon :icon="active ? mdiPause : mdiPlay" /></button>
    <button v-if="multiple" aria-label="Tiếp theo" @click="skip(1)"><v-icon :icon="mdiSkipNext" /></button>
    <button aria-label="Tắt trình phát" @click="stop"><v-icon :icon="mdiClose" /></button>
  </div>
  <v-dialog v-model="open" attach=".v-application" max-width="760" aria-label="Nghe & thư giãn" class="listen-dialog">
    <v-card class="listen-card">
      <div class="listen-top">
        <div class="listen-line">
          <h2>Nghe & thư giãn</h2>
          <button :aria-label="current ? 'Thu nhỏ' : 'Đóng'" @click="open = false">
            <v-icon :icon="current ? mdiChevronDown : mdiClose" />
          </button>
        </div>
        <div v-if="current" class="listen-hero" :class="current.kind">
          <div class="listen-line">
            <div class="listen-art" :class="{ running: playing }" aria-hidden="true"><i v-for="n in 5" :key="n" /></div>
            <div class="listen-name"><strong>{{ current.title }}</strong>
              <small>{{ label }} · {{ current.info }}{{ remaining ? ' · Còn ' + remaining + ' phút' : '' }}</small>
            </div>
            <button v-if="multiple" aria-label="Trước" @click="skip(-1)"><v-icon :icon="mdiSkipPrevious" /></button>
            <button class="play" :aria-label="active ? 'Tạm dừng' : 'Phát'" @click="toggle"><v-icon :icon="active ? mdiPause : mdiPlay" /></button>
            <button v-if="multiple" aria-label="Tiếp theo" @click="skip(1)"><v-icon :icon="mdiSkipNext" /></button>
            <button aria-label="Tắt trình phát" @click="stop"><v-icon :icon="mdiClose" /></button>
          </div>
          <div v-if="['podcast', 'music'].includes(current.kind) && duration" class="listen-line seek">
            {{ clock(elapsed) }}<v-slider aria-label="Vị trí nghe" :model-value="elapsed" :max="duration" :step="1" hide-details @end="seek" />{{ clock(duration) }}
          </div>
          <div v-if="error" role="alert">{{ error }}</div>
        </div>
        <div class="listen-tabs">
          <button v-for="(t, i) in tabs" :key="t.title" :aria-pressed="tab === i" @click="tab = i">
            <v-icon :icon="t.icon" size="18" />{{ t.title }}
          </button>
        </div>
      </div>
      <div class="listen-scroll">
        <div v-if="current" class="listen-line settings-row">
          <v-icon :icon="mdiVolumeHigh" size="19" /><v-slider v-model="volume" :step="1" aria-label="Âm lượng" hide-details />
          <v-select :model-value="custom ? -1 : minutes" :items="times" :prepend-inner-icon="mdiTimerOutline"
            density="compact" label="Hẹn tắt" hide-details @update:model-value="setTimer" />
        </div>
        <div v-if="current && custom" class="listen-line settings-row">
          <v-slider v-model="customTime" :min="1" :max="180" :step="1" aria-label="Số phút" hide-details />
          <v-btn color="primary" variant="tonal" @click="setTimer(customTime)">Hẹn {{ customTime }} phút</v-btn>
        </div>
        <small v-if="temporary">Thiết bị chưa cho phép lưu tùy chọn lâu dài.</small>
        <ListeningCollection v-if="tab === 3" :items="kidsTracks" kids :selected="current?.id" :active="active" @play="playCollection" />
        <template v-else-if="tab === 2">
          <div class="relax-modes" role="group" aria-label="Nội dung thư giãn"><button type="button" :aria-pressed="relaxMode === 0" @click="relaxMode = 0">Âm thanh thiên nhiên</button><button type="button" :aria-pressed="relaxMode === 1" @click="relaxMode = 1">Nhạc chill không lời</button></div>
          <div v-if="relaxMode === 1" class="nature-layer">
            <v-switch :model-value="natureEnabled" color="primary" label="Phát cùng tiếng thiên nhiên" hide-details density="compact" @update:model-value="value => setNature(!!value)" />
            <div v-if="natureEnabled" class="listen-line"><span>Tiếng thiên nhiên</span><v-slider v-model="natureVolume" :step="1" aria-label="Âm lượng tiếng thiên nhiên" hide-details /><small>{{ natureVolume }}%</small></div>
            <small v-if="natureEnabled && current?.collection !== 'chill'" class="listen-tip">Chọn một bản nhạc bên dưới để nghe cùng.</small>
            <small v-if="natureError" role="alert">{{ natureError }}</small>
          </div>
          <details :open="relaxMode === 0" class="nature-controls"><summary>{{ relaxMode === 1 ? 'Chỉnh tiếng mưa, sóng biển, chim hót…' : 'Bản phối thiên nhiên' }}</summary>
          <RelaxScene v-if="open && relaxMode === 0" :user-id="userId" />
          <div class="mix-presets">
            <v-btn v-for="p in presets" :key="p.name" variant="tonal" color="primary" size="small"
              :disabled="preparing || missing.some(i => i in p.levels)" @click="preset(p.levels)">{{ p.name }}</v-btn>
            <v-btn variant="text" size="small" @click="preset({})">Đặt về 0</v-btn>
          </div>
          <v-progress-linear v-if="preparing" indeterminate color="primary" />
          <small v-else-if="missing.length">Chưa tải được một số âm thanh. <v-btn variant="text" @click="prepare">Thử lại</v-btn></small>
          <v-btn color="primary" block :disabled="!mix.some(Boolean) || preparing" :prepend-icon="mdiPlay" @click="relaxMode === 1 ? setNature(true) : playMix()">
            {{ relaxMode === 1 || current?.collection === 'chill' ? 'Áp dụng tiếng thiên nhiên cùng nhạc' : current?.kind === 'ambient' ? 'Phát bản phối mới' : 'Phát âm thanh' }}
          </v-btn>
          <p class="listen-tip">Chọn bản phối hoặc chỉnh từng tiếng rồi nhấn phát.</p>
          <div v-for="(name, i) in sounds" :key="name" class="listen-line mix-row">
            <v-icon :icon="icons[i]" color="primary" /><span>{{ name }}</span>
            <v-slider v-model="mix[i]" :disabled="(preparing && i >= 5) || missing.includes(i)" :aria-label="name" :step="1" hide-details /><small>{{ mix[i] }}%</small>
          </div>
          <small class="listen-tip">Âm tổng hợp và bản thu CC0 từ Blanket, Noisekun · Trộn trên thiết bị.</small>
          </details>
          <ListeningCollection v-if="relaxMode === 1" :items="chillTracks" :selected="current?.id" :active="active" @play="playCollection" />
        </template>
        <template v-else>
          <div v-if="tab === 0" class="listen-line filter-row">
            <button v-for="(name, i) in ['Khám phá', 'Yêu thích', 'Gần đây']" :key="name" :aria-pressed="filter === i" @click="filter = i">{{ name }}</button>
            <button v-if="tracks.length > 1" aria-label="Phát ngẫu nhiên" @click="random"><v-icon :icon="mdiShuffleVariant" size="19" /></button>
          </div>
          <div class="listen-line searches">
            <v-select v-if="tab === 1" v-model="show" :items="shows" label="Chương trình" density="compact" hide-details />
            <v-select v-else-if="!filter" v-model="region" :items="regions" label="Khu vực" density="compact" hide-details />
            <v-text-field v-model="search" :prepend-inner-icon="mdiMagnify" :label="tab ? 'Tìm tập' : 'Tên kênh, thể loại'" density="compact" hide-details />
          </div>
          <v-progress-linear v-if="loading" indeterminate color="primary" />
          <div v-else-if="failed" role="alert">Chưa tải được danh sách. <v-btn variant="text" @click="refresh++">Thử lại</v-btn></div>
          <p v-else-if="!tracks.length" class="listen-tip">{{ search ? 'Không có kết quả.' : filter === 1 ? 'Nhấn trái tim cạnh kênh để lưu.' : 'Bạn chưa nghe kênh nào.' }}</p>
          <div v-for="t in tracks.slice(0, limit)" :key="t.id" class="listen-line station" :class="{ selected: current?.id === t.id }">
            <button class="listen-line tune" @click="current?.id === t.id ? toggle() : start(t, tracks)">
              <span class="station-logo"><v-icon :icon="current?.id === t.id && active ? mdiPause : mdiPlay" /></span>
              <span class="listen-name"><strong>{{ t.title }}</strong><small>{{ t.info }}</small></span>
            </button>
            <button v-if="t.kind === 'radio'" :aria-label="'Yêu thích ' + t.title" :aria-pressed="favoriteIds.has(t.id)" @click="star(t)">
              <v-icon :icon="favoriteIds.has(t.id) ? mdiHeart : mdiHeartOutline" size="21" />
            </button>
          </div>
          <v-btn v-if="tracks.length > limit" variant="text" block @click="limit += 12">Xem thêm</v-btn>
          <small class="listen-tip">Nguồn
            <a v-if="!tab" href="https://www.radio-browser.info/" target="_blank" rel="noreferrer">Radio Browser</a>
            <a v-else-if="selectedShow?.url" :href="selectedShow.url" target="_blank" rel="noreferrer">{{ selectedShow.title }}</a>
            <a v-else-if="show === 'stories'" href="https://librivox.org/fairy-tales-every-child-should-know-by-hamilton-wright-mabie/" target="_blank" rel="noreferrer">LibriVox · Fairy Tales Every Child Should Know</a>
            <a v-else :href="show === 'en' ? 'https://learningenglish.voanews.com/podcasts' : 'https://www.voatiengviet.com/podcasts'" target="_blank" rel="noreferrer">VOA · Kho podcast</a>
            · Phát trực tiếp từ nguồn ngoài.
          </small>
        </template>
      </div>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.listen-card { display:flex; flex-direction:column; color:var(--ink); background:var(--card); border-radius:20px!important; }
.listen-top { padding:12px 18px; }
.listen-scroll { padding:4px 18px 16px; min-height:0; overflow:auto; overscroll-behavior:contain; }
.listen-line,.listen-mini,.listen-tabs { display:flex; align-items:center; gap:8px; }
.listen-line h2 { font-size:19px; flex:1; }
button:not(.v-btn) { min-height:44px; min-width:44px; border-radius:12px; }
.listen-tabs { background:var(--shade); padding:4px; gap:4px; border-radius:14px; }
.listen-tabs button { flex:1; display:flex; align-items:center; justify-content:center; gap:6px; font-weight:600; font-size:14px; }
.listen-tabs [aria-pressed=true] { color:white; background:var(--accent); }
.relax-modes { display:flex; gap:6px; padding:4px; margin:4px 0 14px; background:var(--shade); border-radius:12px; }
.relax-modes button { flex:1; min-width:0; padding:6px; font-size:12px; color:var(--muted); }
.relax-modes button[aria-pressed=true] { background:var(--card); color:var(--accent); font-weight:600; box-shadow:var(--shadow); }
.nature-layer { padding:8px 12px; background:var(--soft); border-radius:12px; margin-bottom:8px; }
.nature-layer span,.nature-layer small { font-size:12px; }
.nature-layer .listen-line { gap:8px; }
.nature-controls { margin-bottom:14px; border:1px solid var(--line); border-radius:12px; padding:0 10px; }
.nature-controls > summary { cursor:pointer; padding:12px 0; color:var(--accent); font-size:12px; min-height:44px; }
.listen-hero,.listen-mini { background:linear-gradient(120deg,var(--brand-deep),var(--brand-solid)); color:white; padding:14px; border-radius:16px; }
.listen-hero { margin:4px 0 14px; font-size:14px; }
.podcast { background:linear-gradient(120deg,#302459,#6850a3); }
.ambient { background:linear-gradient(120deg,#173753,#23667c); }
.listen-mini { position:fixed; z-index:12; right:18px; bottom:16px; width:min(410px,95vw); padding:8px 10px 8px 16px; box-shadow:0 5px 24px #0b253933; }
.listen-name { flex:1; min-width:0!important; text-align:left; }
.listen-name strong,.listen-name small { display:block; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
.listen-name small { font-size:12px; opacity:.85; margin-top:3px; }
.listen-mini strong,.station strong { font-size:14px; }
.play { background:white; color:var(--brand-deep); border-radius:50%!important; }
.listen-art,.station-logo { width:44px; height:44px; border-radius:14px; display:flex; align-items:center; justify-content:center; background:#ffffff21; gap:3px; flex:none; }
.listen-art i { background:white; height:22px; width:3px; border-radius:4px; transform:scaleY(.45); }
.running i { animation:pulse .85s ease-in-out infinite alternate; }
.listen-art i:nth-child(2n) { animation-delay:-.55s; transform:scaleY(.85); }
.listen-art i:nth-child(3) { animation-delay:-.3s; }
@keyframes pulse { from {transform:scaleY(.25)} to {transform:scaleY(1)} }
@media (prefers-reduced-motion:reduce) { .running i { animation:none } }
.seek { font-size:12px; }
.settings-row { margin:8px 0 14px; }
.settings-row .v-select { flex:0 1 190px; min-width:145px; }
.listen-line .v-slider { min-width:40px; flex:1; }
.filter-row { margin:0 0 8px; gap:0; }
.filter-row button { padding:0 10px; font-size:13px; }
.filter-row button:last-child { margin-left:auto; }
.filter-row [aria-pressed=true],.station-logo { background:var(--soft); color:var(--accent); }
.searches { margin:6px 0 12px; gap:12px; }
.searches > * { flex:1; min-width:0; }
.station,.mix-row { border-top:1px solid var(--line); padding:8px 0; }
.station-logo { width:38px; height:38px; }
.station .tune { flex:1; min-width:0; gap:12px; }
.station [aria-pressed=true] { color:#db4060; }
.station.selected strong { color:var(--accent); }
.station strong { white-space:normal; overflow-wrap:anywhere; }
.listen-tip { display:block; font-size:13px; margin:12px 0; color:var(--muted); }
.listen-tip a { color:var(--accent); }
.mix-row span { width:105px; font-size:14px; }
.mix-presets { display:flex; flex-wrap:wrap; gap:6px; margin:4px 0 12px; }
.mix-row small { width:38px; text-align:right; }
:global(main:has(.listen-mini) .calendar-shell .workspace) { padding-bottom:calc(160px + env(safe-area-inset-bottom)); }
:global(.app-keyboard-open .listen-mini) { display:none; }
@media(max-width:959px){
  .listen-mini { bottom:calc(74px + env(safe-area-inset-bottom)); left:10px; right:10px; width:auto; gap:1px; }
}
@media(max-width:600px){
  :global(.listen-dialog .v-overlay__content) { width:calc(100% - 16px)!important; margin:8px!important; }
  .listen-scroll,.listen-top { padding-inline:12px; }
  .listen-hero { padding:10px; }
  .listen-hero > .listen-line { gap:0; }
  .listen-hero .listen-name { flex-basis:100%; padding:0 4px 5px; }
  .listen-hero > .listen-line:first-child { flex-wrap:wrap; justify-content:center; }
  .listen-art { display:none; }
  .listen-tabs button { font-size:11px; gap:3px; flex-direction:column; min-width:0; padding:6px 2px; }
  .filter-row button { padding:0 6px; font-size:12px; }
  .searches { flex-direction:column; align-items:stretch; }
  .searches > * { flex:auto; }
}
@media(max-width:380px){ .previous { display:none; } }
@media(max-height:510px){ .listen-card { overflow:auto; } .listen-scroll { flex:none; overflow:visible; } }
</style>
