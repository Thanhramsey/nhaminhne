<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { isAxiosError } from 'axios'
import { VProgressLinear } from 'vuetify/components'
import { mdiPlay, mdiPause, mdiMagnify, mdiChevronLeft, mdiChevronRight, mdiRefresh } from '@mdi/js'
import { api, useAccount } from '../account/store'
import { viDate } from '../calendar/dates'
import type { Track } from './library'
const props = defineProps<{ selected?: string; active: boolean }>()
const emit = defineEmits<{ play: [track: Track, list: Track[]] }>()
const account = useAccount()
const channels = [
  { title: 'Cô Ủn Ỉn · Chuyện kể cho bé', value: 'unin', website: 'https://podcasters.spotify.com/pod/show/moe-adal' },
  { title: 'An Nguyen · Truyện cổ tích cho Bé', value: 'fairytales', website: 'https://podcasters.spotify.com/pod/show/liam0968' },
  { title: 'VNPodcast · Truyện cổ tích', value: 'vnpodcast', website: 'https://podcasters.spotify.com/pod/show/vnpod139' },
]
const channel = ref('unin'), query = ref(''), page = ref(1), refresh = ref(0)
const loading = ref(false), failed = ref(false), total = ref(0), pages = ref(1)
const tracks = ref<Track[]>([])
type Episode = { id: string; title: string; url: string; published: string | null; duration: string | null }
const today = ref<Track[]>([]), todayDate = ref('')
const source = computed(() => channels.find(c => c.value === channel.value)!)
function episodeLength(raw: string | null) {
  if (!raw) return ''
  if (raw.includes(':')) return raw.replace(/^00:/, '')
  const seconds = Number(raw)
  return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0')
}
watch([channel, query], () => { page.value = 1 })
watch(channel, () => { today.value = []; todayDate.value = '' })
watch([channel, query, page, refresh], (_, previous, cleanup) => {
  const ctrl = new AbortController()
  let disposed = false
  const channelId = channel.value, channelSource = source.value
  loading.value = true; failed.value = false; tracks.value = []
  const timer = window.setTimeout(async () => {
    try {
      const { data } = await api.get<{ items: Episode[]; today: { date: string; items: Episode[] }; total: number; catalog_total: number; pages: number }>('/kids-stories/' + channelId, { params: { q: query.value, page: page.value }, signal: ctrl.signal })
      if (disposed) return
      total.value = data.total; pages.value = data.pages
      const asTrack = (t: Episode): Track => ({
        ...t, kind: 'podcast', collection: 'kids', category: 'stories', emoji: '📖', tags: '',
        info: [channelSource.title, episodeLength(t.duration), t.published ? viDate(t.published) : ''].filter(Boolean).join(' · '),
        credit: channelSource.title, source: channelSource.website,
      })
      tracks.value = data.items.map(asTrack)
      today.value = (data.today?.items ?? []).map(asTrack)
      todayDate.value = data.today?.date ?? ''
    } catch (e) {
      if (disposed) return
      if (isAxiosError(e) && [401, 419].includes(e.response?.status ?? 0)) await account.run(async () => { throw e })
      failed.value = true
    } finally { if (!disposed) loading.value = false }
  }, previous?.length && query.value ? 350 : 0)
  cleanup(() => { disposed = true; ctrl.abort(); clearTimeout(timer) })
}, { immediate: true })
function move(delta: number) { if (!loading.value) page.value = Math.max(1, Math.min(pages.value, page.value + delta)) }
</script>
<template>
  <section class="story-podcasts">
    <div class="story-source"><v-select v-model="channel" :items="channels" label="Kênh kể chuyện" density="compact" hide-details /><v-btn :icon="mdiRefresh" variant="tonal" color="primary" aria-label="Tải lại kênh truyện" title="Tải lại kênh truyện" :disabled="loading" @click="refresh++" /></div>
    <section v-if="today.length && !query" class="story-today" aria-label="Gợi ý truyện hôm nay">
      <div class="today-heading"><h3>✨ Truyện hôm nay</h3><small>{{ viDate(todayDate) }}</small></div>
      <div class="story-episodes"><button v-for="t in today" :key="t.id" type="button" :class="{ selected: selected === t.id }" :aria-label="(selected === t.id && active ? 'Tạm dừng ' : 'Nghe ') + t.title" @click="emit('play', t, today)"><span class="story-copy"><strong>{{ t.title }}</strong><small>Truyện kể thu sẵn</small></span><v-icon :icon="selected === t.id && active ? mdiPause : mdiPlay" size="22" /></button></div>
      <small class="story-note">Đổi gợi ý mỗi ngày · Người lớn chọn truyện phù hợp cho bé.</small>
    </section>
    <v-text-field v-model="query" :prepend-inner-icon="mdiMagnify" label="Tìm tên truyện trong kênh" density="compact" hide-details clearable @click:clear="query = ''" />
    <div class="story-results"><span>{{ loading ? 'Đang tải truyện…' : failed ? 'Chưa kết nối được kênh' : total + ' truyện' + (query ? ' phù hợp' : ' trong kênh') }}</span><div v-if="!failed && pages > 1"><v-btn :icon="mdiChevronLeft" variant="text" size="small" aria-label="Trang truyện trước" :disabled="loading || page === 1" @click="move(-1)" /><b>{{ page }}/{{ pages }}</b><v-btn :icon="mdiChevronRight" variant="text" size="small" aria-label="Trang truyện sau" :disabled="loading || page >= pages" @click="move(1)" /></div></div>
    <v-progress-linear v-if="loading" indeterminate color="primary" />
    <p v-if="failed" role="alert">Chưa tải được nguồn. Chọn kênh khác hoặc nhấn tải lại.</p>
    <p v-else-if="!loading && !tracks.length" class="story-note">Chưa có truyện khớp từ khóa. Thử tìm tên ngắn hơn.</p>
    <div class="story-episodes">
      <button v-for="t in tracks" :key="t.id" type="button" :class="{ selected: selected === t.id }" :aria-label="(selected === t.id && active ? 'Tạm dừng ' : 'Nghe ') + t.title" @click="emit('play', t, tracks)"><span class="story-book" aria-hidden="true">📚</span><span class="story-copy"><strong>{{ t.title }}</strong><small>{{ t.info }}</small></span><v-icon :icon="selected === t.id && active ? mdiPause : mdiPlay" size="22" /></button>
    </div>
    <div v-if="!loading && !failed && pages > 1" class="story-bottom"><v-btn variant="text" :disabled="page === 1" @click="move(-1)">Trước</v-btn><span>{{ page }}/{{ pages }}</span><v-btn variant="text" :disabled="page >= pages" @click="move(1)">Sau</v-btn></div>
  </section>
</template>
<style scoped>
.story-podcasts { display:grid; gap:10px; min-width:0; }
.story-source { display:flex; align-items:center; gap:8px; }
.story-source > .v-select { flex:1; min-width:0; }
.story-today { padding:12px; background:var(--soft); border-radius:14px; display:grid; gap:8px; }
.today-heading { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.today-heading h3 { font-size:14px; margin:0; }
.today-heading > small { font-size:11px; color:var(--muted); }
.story-today .story-episodes button { min-height:60px; padding:9px 10px; }
.story-results,.story-results > div,.story-bottom { display:flex; align-items:center; justify-content:space-between; gap:4px; font-size:12px; color:var(--muted); }
.story-results b { font-size:12px; min-width:38px; text-align:center; }
.story-episodes { display:grid; gap:8px; }
.story-episodes button { display:flex; align-items:center; width:100%; gap:10px; padding:12px; min-height:76px; border:1px solid var(--line); border-radius:13px; text-align:left; color:var(--ink); background:var(--card); }
.story-episodes button.selected { background:var(--soft); border-color:var(--accent); }
.story-book { display:grid; place-items:center; width:40px; height:44px; flex:none; font-size:25px; background:var(--soft); border-radius:11px; }
.story-copy { min-width:0; flex:1; }
.story-copy strong { display:block; font-size:14px; line-height:1.6; overflow-wrap:anywhere; }
.story-copy small { display:block; font-size:11px; color:var(--muted); margin-top:3px; line-height:1.6; }
.story-episodes .v-icon { color:var(--accent); flex:none; }
.story-note { font-size:11px; color:var(--muted); line-height:1.8; }
.story-note a { color:var(--accent); }
.story-bottom { justify-content:center; }
.story-episodes button:focus-visible { outline:2px solid var(--accent); outline-offset:2px; }
</style>

