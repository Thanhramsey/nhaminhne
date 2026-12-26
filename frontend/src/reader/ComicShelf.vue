<script setup lang="ts">
import { computed, defineAsyncComponent, onMounted, ref } from 'vue'
import { VProgressCircular, VProgressLinear } from 'vuetify/components'
import { mdiArrowLeft, mdiBookOpenPageVariantOutline, mdiChevronDown, mdiChevronRight, mdiChevronUp, mdiMagnify, mdiTuneVariant } from '@mdi/js'
import { loadShelf, pageUrl, type Progress, type Series, type Volume } from './comics'
import {
  filterComicVolumes,
  searchComicSeries,
  type ComicReadFilter,
  type ComicVolumeSort,
} from './comicShelf'

const ComicViewer = defineAsyncComponent(() => import('./ComicViewer.vue'))
const series = ref<Series[]>([])
const progress = ref<Progress[]>([])
const loading = ref(true)
const failed = ref(false)
const seriesQuery = ref('')
const volumeQuery = ref('')
const selectedSeriesSlug = ref<string>()
const readFilter = ref<ComicReadFilter>('all')
const sortOrder = ref<ComicVolumeSort>('ascending')
const filtersOpen = ref(false)
const reading = ref<{ series: string; volume: string }>()
const selectedSeries = computed(() =>
  series.value.find((item) => item.slug === selectedSeriesSlug.value),
)
const visibleSeries = computed(() => searchComicSeries(series.value, seriesQuery.value))
const visibleVolumes = computed(() => {
  const item = selectedSeries.value
  return item
    ? filterComicVolumes(item, progress.value, volumeQuery.value, readFilter.value, sortOrder.value)
    : []
})
const readFilters = [
  { title: 'Mọi trạng thái', value: 'all' },
  { title: 'Chưa đọc', value: 'unread' },
  { title: 'Đang đọc', value: 'reading' },
  { title: 'Đã tới trang cuối', value: 'last-page' },
]
const sortOptions = [
  { title: 'Tập tăng dần', value: 'ascending' },
  { title: 'Tập giảm dần', value: 'descending' },
]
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

const read = (s: Series, v: Volume) =>
  progress.value.find((p) => p.series === s.slug && p.volume === v.slug)?.page ?? 0

function cover(item: Series) {
  const volume = item.volumes[0]
  return volume ? pageUrl(item.slug, volume.slug, volume.version, 1) : undefined
}

function progressSummary(item: Series) {
  const started = item.volumes.filter((volume) => read(item, volume) > 0).length
  return started ? `${started}/${item.volumes.length} tập có tiến độ` : 'Chưa đọc'
}

function showCover(event: Event, visible: boolean) {
  (event.target as HTMLImageElement).hidden = !visible
}

const recent = computed(() => {
  const item = selectedSeries.value
  if (!item) return undefined
  for (const p of progress.value) {
    if (p.series !== item.slug) continue
    const volume = item.volumes.find((v) => v.slug === p.volume)
    if (volume) return { volume, page: Math.min(p.page, volume.pages) }
  }
  return undefined
})

function chooseSeries(item: Series) {
  selectedSeriesSlug.value = item.slug
  seriesQuery.value = ''
  volumeQuery.value = ''
}

function showSeriesList() {
  selectedSeriesSlug.value = undefined
  volumeQuery.value = ''
}

function open(volume: Volume) {
  const item = selectedSeries.value
  if (item) reading.value = { series: item.slug, volume: volume.slug }
}

function closed() {
  reading.value = undefined
  load()
}
</script>

<template>
  <div class="comic-toolbar">
    <template v-if="selectedSeries">
      <div class="comic-detail-heading">
        <v-btn icon variant="tonal" aria-label="Danh sách bộ truyện" @click="showSeriesList">
          <v-icon :icon="mdiArrowLeft" />
        </v-btn>
        <div>
          <h2>{{ selectedSeries.title }}</h2>
          <small>{{ selectedSeries.volumes.length }} tập</small>
        </div>
      </div>
      <v-text-field v-model="volumeQuery" label="Tìm tập" :prepend-inner-icon="mdiMagnify"
        density="compact" hide-details clearable @click:clear="volumeQuery = ''" />
      <div class="comic-filter-summary">
        <button type="button" class="comic-filter-toggle" :aria-expanded="filtersOpen" aria-controls="comic-filter-fields" @click="filtersOpen = !filtersOpen">
          <v-icon :icon="mdiTuneVariant" size="18" />
          <span>Bộ lọc & sắp xếp</span>
          <span v-if="readFilter !== 'all' || sortOrder !== 'ascending'" class="comic-filter-active">Đang áp dụng</span>
          <v-icon :icon="filtersOpen ? mdiChevronUp : mdiChevronDown" size="18" />
        </button>
        <small class="comic-result-count" role="status" aria-live="polite">
          {{ visibleVolumes.length }} / {{ selectedSeries.volumes.length }} tập
        </small>
      </div>
      <div id="comic-filter-fields" class="comic-filters" :class="{ 'comic-filters-open': filtersOpen }">
        <v-select v-model="readFilter" label="Tiến độ đọc" :items="readFilters" density="compact" hide-details />
        <v-select v-model="sortOrder" label="Thứ tự tập" :items="sortOptions" density="compact" hide-details />
      </div>
    </template>
    <template v-else>
      <v-text-field v-model="seriesQuery" label="Tìm tên truyện" :prepend-inner-icon="mdiMagnify"
        density="compact" hide-details clearable @click:clear="seriesQuery = ''" />
      <small v-if="!loading && !failed" class="comic-result-count" role="status" aria-live="polite">
        {{ visibleSeries.length }} bộ truyện
      </small>
    </template>
  </div>
  <div class="comic-shelf">
    <div v-if="loading" class="comic-note" role="status"><v-progress-circular indeterminate /> Đang tải tủ truyện…</div>
    <div v-else-if="failed" class="comic-note" role="alert">
      Chưa tải được tủ truyện tranh.
      <v-btn variant="tonal" @click="load">Thử lại</v-btn>
    </div>
    <p v-else-if="!series.length" class="comic-note">Chưa có truyện tranh nào.</p>
    <template v-else-if="selectedSeries">
      <button v-if="recent" class="comic-resume" @click="open(recent.volume)">
        <img :src="pageUrl(selectedSeries.slug, recent.volume.slug, recent.volume.version, 1)" alt="" />
        <span>
          <small>Đọc tiếp</small>
          <strong>{{ recent.volume.title }}</strong>
          <small>Trang {{ recent.page }}/{{ recent.volume.pages }}</small>
        </span>
        <v-icon :icon="mdiChevronRight" />
      </button>
      <div v-if="visibleVolumes.length" class="comic-grid">
        <button v-for="volume in visibleVolumes" :key="volume.slug" class="comic-volume" @click="open(volume)">
          <img :src="pageUrl(selectedSeries.slug, volume.slug, volume.version, 1)" alt=""
            loading="lazy" decoding="async" />
          <strong>{{ volume.title }}</strong>
          <small>{{ read(selectedSeries, volume) ? 'Trang ' + read(selectedSeries, volume) + '/' + volume.pages : volume.pages + ' trang' }}</small>
          <v-progress-linear :model-value="(100 * read(selectedSeries, volume)) / volume.pages"
            color="primary" height="4" rounded
            :aria-label="'Đã đọc ' + selectedSeries.title + ' ' + volume.title" />
        </button>
      </div>
      <p v-else class="comic-note">Không có tập truyện phù hợp.</p>
    </template>
    <template v-else>
      <div v-if="visibleSeries.length" class="comic-series-grid">
        <button v-for="item in visibleSeries" :key="item.slug" class="comic-series-card"
          @click="chooseSeries(item)">
          <span class="comic-series-cover">
            <v-icon :icon="mdiBookOpenPageVariantOutline" size="28" aria-hidden="true" />
            <img v-if="cover(item)" :src="cover(item)" alt="" loading="lazy" decoding="async"
              @load="showCover($event, true)" @error="showCover($event, false)" />
            <span class="comic-cover-count">{{ item.volumes.length }} tập</span>
          </span>
          <span class="comic-series-info">
            <strong>{{ item.title }}</strong>
            <small class="comic-series-count">{{ item.volumes.length }} tập</small>
            <small>{{ progressSummary(item) }}</small>
          </span>
          <v-icon class="comic-series-arrow" :icon="mdiChevronRight" />
        </button>
      </div>
      <p v-else class="comic-note">Không tìm thấy bộ truyện phù hợp.</p>
    </template>
  </div>
  <ComicViewer v-if="reading" :key="reading.series + '/' + reading.volume" :series="reading.series" :volume="reading.volume"
    :next="following" @next="reading = { series: reading.series, volume: $event }" @close="closed" />
</template>

<style scoped>
.comic-toolbar { flex: none; padding: 10px 14px 8px; border-bottom: 1px solid var(--line); }
.comic-filters { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 8px; }
.comic-filter-toggle { display: none; }
.comic-result-count { display: block; margin-top: 6px; color: var(--muted); font-size: 12px; }
.comic-shelf { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 12px 14px calc(18px + env(safe-area-inset-bottom, 0px)); }
.comic-note { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: center; padding: 24px 4px; text-align: center; }
.comic-detail-heading { display: grid; grid-template-columns: 48px minmax(0, 1fr); align-items: center; gap: 8px; margin-bottom: 8px; }
.comic-detail-heading h2 { overflow-wrap: anywhere; font-size: 18px; }
.comic-detail-heading small { color: var(--muted); }
.comic-series-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
.comic-series-card { display: grid; grid-template-columns: 60px minmax(0, 1fr) 24px; align-items: center; gap: 12px; min-width: 0; padding: 10px;
  border: 1px solid var(--line); border-radius: 12px; background: var(--shade); color: inherit; text-align: left; }
.comic-series-cover { position: relative; display: grid; place-items: center; width: 60px; height: 84px; overflow: hidden; border-radius: 6px; background: var(--shade); color: var(--muted); }
.comic-series-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; background: var(--shade); }
.comic-series-cover img[hidden] { display: none; }
.comic-cover-count { display: none; }
.comic-series-info { display: grid; min-width: 0; gap: 4px; }
.comic-series-info strong { overflow-wrap: anywhere; font-size: 15px; }
.comic-series-info small { color: var(--muted); font-size: 12px; }
.comic-resume { display: flex; width: 100%; gap: 14px; align-items: center; text-align: left; padding: 10px 14px 10px 10px; margin-bottom: 16px;
  border-radius: 14px; color: #fff; background: linear-gradient(125deg, var(--brand-deep), var(--brand-solid)); }
.comic-resume img { width: 46px; height: 68px; flex: none; object-fit: contain; border-radius: 6px; background: #fff; }
.comic-resume > span { flex: 1; min-width: 0; display: grid; gap: 2px; }
.comic-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 14px 10px; margin-bottom: 22px; }
.comic-volume { display: flex; flex-direction: column; gap: 3px; min-width: 0; text-align: left; border-radius: 10px; }
.comic-volume img { width: 100%; aspect-ratio: 2 / 3; object-fit: contain; border-radius: 8px; border: 1px solid var(--line); background: var(--shade); }
.comic-volume strong { font-size: 14px; overflow-wrap: anywhere; }
.comic-volume small { font-size: 12px; opacity: .8; }
.comic-volume .v-progress-linear { flex: none; }
@media (max-width: 599px) {
  .comic-toolbar { padding: 10px 12px 8px; }
  .comic-toolbar :deep(.v-field) { min-height: 44px; }
  .comic-shelf { padding: 12px 12px calc(18px + env(safe-area-inset-bottom, 0px)); }
  .comic-detail-heading { margin-bottom: 10px; }
  .comic-detail-heading h2 { font-size: 17px; line-height: 1.3; }
  .comic-filter-summary { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
  .comic-filter-toggle { display: inline-flex; align-items: center; gap: 5px; min-width: 0; min-height: 44px; color: var(--accent); font-size: 12px; font-weight: 600; text-align: left; }
  .comic-filter-active { color: var(--muted); font-size: 11px; font-weight: 400; }
  .comic-filter-summary .comic-result-count { flex: none; margin: 0; }
  .comic-filters { display: none; margin: 0 0 4px; }
  .comic-filters-open { display: grid; }
  .comic-series-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
  .comic-series-card { display: flex; flex-direction: column; align-items: stretch; gap: 0; padding: 0; overflow: hidden; background: var(--card); }
  .comic-series-cover { width: 100%; height: auto; aspect-ratio: 4 / 3; border-radius: 0; }
  .comic-cover-count { position: absolute; right: 7px; bottom: 7px; z-index: 1; display: block; padding: 3px 7px; border-radius: 8px; background: #152b24dc; color: #fff; font-size: 11px; line-height: 1.2; }
  .comic-series-info { flex: 1; gap: 4px; padding: 10px; }
  .comic-series-info strong { font-size: 14px; line-height: 1.35; }
  .comic-series-count, .comic-series-arrow { display: none; }
  .comic-resume { margin-bottom: 14px; }
  .comic-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px 8px; }
  .comic-volume { gap: 5px; padding: 6px; border: 1px solid var(--line); background: var(--card); }
  .comic-volume img { border-radius: 6px; }
  .comic-volume strong { font-size: 13px; line-height: 1.3; }
  .comic-volume small { font-size: 11px; }
}
@media (max-width: 359px) {
  .comic-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
