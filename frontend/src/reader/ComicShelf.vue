<script setup lang="ts">
import { computed, defineAsyncComponent, onMounted, ref } from 'vue'
import { VProgressCircular, VProgressLinear } from 'vuetify/components'
import { mdiChevronRight, mdiMagnify } from '@mdi/js'
import { loadShelf, pageUrl, type Progress, type Series, type Volume } from './comics'

const ComicViewer = defineAsyncComponent(() => import('./ComicViewer.vue'))
const series = ref<Series[]>([])
const progress = ref<Progress[]>([])
const loading = ref(true)
const failed = ref(false)
const query = ref('')
const reading = ref<{ series: string; volume: string }>()
const following = computed(() => {
  const current = reading.value
  const volumes = series.value.find((s) => s.slug === current?.series)?.volumes ?? []
  const index = volumes.findIndex((v) => v.slug === current?.volume)
  return index < 0 ? undefined : volumes[index + 1]
})

async function load() {
  failed.value = false
  try {
    const data = await loadShelf()
    series.value = data.series
    progress.value = data.progress
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}
onMounted(load)

const normalize = (s: string) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replaceAll('đ', 'd')
const results = computed(() => series.value.filter((s) => normalize(s.title).includes(normalize((query.value ?? '').trim()))))
const read = (s: Series, v: Volume) => progress.value.find((p) => p.series === s.slug && p.volume === v.slug)?.page ?? 0
// Progress arrives newest first.
const recent = computed(() => {
  for (const p of progress.value) {
    const s = series.value.find((item) => item.slug === p.series)
    const v = s?.volumes.find((item) => item.slug === p.volume)
    if (s && v) return { series: s, volume: v, page: Math.min(p.page, v.pages) }
  }
  return undefined
})
function open(s: Series, v: Volume) {
  reading.value = { series: s.slug, volume: v.slug }
}
function closed() {
  reading.value = undefined
  load()
}
</script>

<template>
  <div class="comic-toolbar">
    <v-text-field v-model="query" label="Tìm bộ truyện" :prepend-inner-icon="mdiMagnify" density="compact" hide-details clearable @click:clear="query = ''" />
  </div>
  <div class="comic-shelf">
    <div v-if="loading" class="comic-note" role="status"><v-progress-circular indeterminate /> Đang tải tủ truyện…</div>
    <div v-else-if="failed" class="comic-note" role="alert">
      Chưa tải được tủ truyện tranh.
      <v-btn variant="tonal" @click="load">Thử lại</v-btn>
    </div>
    <p v-else-if="!series.length" class="comic-note">Chưa có truyện tranh nào.</p>
    <template v-else>
      <button v-if="recent && !query" class="comic-resume" @click="open(recent.series, recent.volume)">
        <img :src="pageUrl(recent.series.slug, recent.volume.slug, recent.volume.version, 1)" alt="" />
        <span>
          <small>Đọc tiếp</small>
          <strong>{{ recent.series.title }} · {{ recent.volume.title }}</strong>
          <small>Trang {{ recent.page }}/{{ recent.volume.pages }}</small>
        </span>
        <v-icon :icon="mdiChevronRight" />
      </button>
      <section v-for="s in results" :key="s.slug">
        <h3>{{ s.title }} <small>{{ s.volumes.length }} tập</small></h3>
        <div class="comic-grid">
          <button v-for="v in s.volumes" :key="v.slug" class="comic-volume" @click="open(s, v)">
            <img :src="pageUrl(s.slug, v.slug, v.version, 1)" alt="" loading="lazy" decoding="async" />
            <strong>{{ v.title }}</strong>
            <small>{{ read(s, v) ? 'Trang ' + read(s, v) + '/' + v.pages : v.pages + ' trang' }}</small>
            <v-progress-linear :model-value="(100 * read(s, v)) / v.pages" color="primary" height="4" rounded
              :aria-label="'Đã đọc ' + s.title + ' ' + v.title" />
          </button>
        </div>
      </section>
      <p v-if="!results.length" class="comic-note">Không có bộ truyện phù hợp.</p>
    </template>
  </div>
  <ComicViewer v-if="reading" :key="reading.series + '/' + reading.volume" :series="reading.series" :volume="reading.volume"
    :next="following" @next="reading = { series: reading.series, volume: $event }" @close="closed" />
</template>

<style scoped>
.comic-toolbar { flex: none; padding: 10px 14px 8px; border-bottom: 1px solid var(--line); }
.comic-shelf { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 12px 14px calc(18px + env(safe-area-inset-bottom, 0px)); }
.comic-note { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: center; padding: 24px 4px; text-align: center; }
.comic-resume { display: flex; width: 100%; gap: 14px; align-items: center; text-align: left; padding: 10px 14px 10px 10px; margin-bottom: 16px;
  border-radius: 14px; color: #fff; background: linear-gradient(125deg, var(--brand-deep), var(--brand-solid)); }
.comic-resume img { width: 46px; height: 68px; flex: none; object-fit: cover; border-radius: 6px; background: #fff; }
.comic-resume > span { flex: 1; min-width: 0; display: grid; gap: 2px; }
h3 { font-size: 16px; margin: 0 0 10px; }
h3 small { font-weight: 400; color: var(--muted); }
.comic-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 14px 10px; margin-bottom: 22px; }
.comic-volume { display: flex; flex-direction: column; gap: 3px; min-width: 0; text-align: left; border-radius: 10px; }
.comic-volume img { width: 100%; aspect-ratio: 2 / 3; object-fit: cover; border-radius: 8px; border: 1px solid var(--line); background: var(--shade); }
.comic-volume strong { font-size: 14px; overflow-wrap: anywhere; }
.comic-volume small { font-size: 12px; opacity: .8; }
.comic-volume .v-progress-linear { flex: none; }
</style>
