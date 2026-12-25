<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { mdiPlay, mdiPause } from '@mdi/js'
import type { Track } from './library'
import StoryPodcasts from './StoryPodcasts.vue'
import { normalize } from './library'
import { mdiMagnify, mdiChevronLeft, mdiChevronRight } from '@mdi/js'
const props = defineProps<{ items: Track[]; kids?: boolean; selected?: string; active: boolean }>()
const emit = defineEmits<{ play: [track: Track, list: Track[]] }>()
const groups = [
  { key: 'stories', name: 'Truyện đọc', emoji: '📖' }, { key: 'sleep', name: 'Ru ngủ', emoji: '🌙' },
  { key: 'animals', name: 'Động vật', emoji: '🐣' }, { key: 'vehicles', name: 'Xe cộ', emoji: '🚂' },
]
const category = ref('stories')
const query = ref(''), musicGroup = ref('all'), page = ref(1)
watch(() => props.selected, id => {
  const track = props.items.find(t => t.id === id)
  if (track?.category) category.value = track.category
}, { immediate: true })
const visible = computed(() => props.items.filter(t => !props.kids || t.category === category.value))
const filtered = computed(() => visible.value.filter(t =>
  (!query.value || normalize(t.title + ' ' + t.info + ' ' + t.tags).includes(normalize(query.value))) &&
  (props.kids || musicGroup.value === 'all' || t.tags.includes(musicGroup.value))))
const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / 10)))
const displayed = computed(() => filtered.value.slice((page.value - 1) * 10, page.value * 10))
watch(category, () => { query.value = '' })
watch([category, query, musicGroup], () => { page.value = 1 })
</script>
<template>
  <section class="listening-collection">
    <div v-if="kids" class="kids-groups" role="group" aria-label="Nội dung cho bé">
      <button v-for="g in groups" :key="g.key" type="button" :aria-pressed="category === g.key" @click="category = g.key"><span aria-hidden="true">{{ g.emoji }}</span>{{ g.name }}</button>
    </div>
    <StoryPodcasts v-if="kids && category === 'stories'" :selected="selected" :active="active" @play="(t, list) => emit('play', t, list)" />
    <template v-else>
    <div class="collection-search" v-if="!kids || visible.length > 8"><v-text-field v-model="query" :prepend-inner-icon="mdiMagnify" :label="kids ? 'Tìm con vật, âm thanh' : 'Tìm nhạc, nhạc cụ'" density="compact" hide-details /><v-select v-if="!kids" v-model="musicGroup" :items="[{title:'Tất cả',value:'all'},{title:'Piano',value:'piano'},{title:'Ambient',value:'ambient'},{title:'Guitar / Harp',value:'strings'},{title:'Chill / Jazz',value:'jazz'}]" label="Dòng nhạc" density="compact" hide-details /></div>
    <div class="collection-heading"><h3>{{ kids ? groups.find(g => g.key === category)?.name : 'Nhạc không lời' }}</h3><small>{{ filtered.length }} {{ kids && category === 'stories' ? 'truyện' : 'bản nghe' }}</small></div>
    <p v-if="kids && ['animals', 'vehicles'].includes(category)" class="collection-note">Chạm từng thẻ để nghe, không tự chuyển tiếng.</p>
    <p v-else class="collection-note">Phát lặp bản bạn chọn · Có thể hẹn tắt ở thanh phát.</p>
    <div class="collection-grid" :class="{ 'sound-grid': kids && ['animals', 'vehicles'].includes(category) }">
      <article v-for="t in displayed" :key="t.id" class="collection-track" :class="{ selected: selected === t.id }">
        <button type="button" class="collection-play" :aria-label="(selected === t.id && active ? 'Tạm dừng ' : 'Nghe ') + t.title" @click="emit('play', t, filtered)">
          <span class="collection-art" aria-hidden="true">{{ t.emoji }}</span>
          <span class="collection-copy"><strong>{{ t.title }}</strong><small>{{ t.info }}</small></span>
          <span class="collection-play-icon"><v-icon :icon="selected === t.id && active ? mdiPause : mdiPlay" size="21" /></span>
        </button>
      </article>
    </div>
    <div v-if="pages > 1" class="collection-pages"><v-btn :icon="mdiChevronLeft" variant="text" aria-label="Trang trước" :disabled="page === 1" @click="page--" /><span>{{ page }}/{{ pages }}</span><v-btn :icon="mdiChevronRight" variant="text" aria-label="Trang sau" :disabled="page >= pages" @click="page++" /></div>
    <p v-if="!filtered.length" class="collection-note">Không tìm thấy nội dung khớp từ khóa.</p>
    <details class="collection-credits"><summary>Nguồn & ghi công</summary>
      <ul><li v-for="t in displayed" :key="t.id"><a v-if="t.source" :href="t.source" target="_blank" rel="noreferrer">{{ t.title }}</a><span v-else>{{ t.title }}</span> · {{ t.credit }}<template v-if="t.license"> · <a :href="t.license === 'CC0' ? 'https://creativecommons.org/publicdomain/zero/1.0/' : 'https://creativecommons.org/licenses/by/4.0/'" target="_blank" rel="noreferrer">{{ t.license }}</a></template></li></ul>
      <p v-if="visible.some(t => t.kind === 'music')">Nhạc của Kevin MacLeod (incompetech.com), CC BY 4.0, phát bản gốc trực tiếp từ nguồn.</p>
    </details>
    </template>
  </section>
</template>
<style scoped>
.listening-collection { min-width:0; }
.collection-pages { display:flex; align-items:center; justify-content:center; gap:6px; margin:12px 0; font-size:12px; color:var(--muted); }
.collection-search { display:grid; grid-template-columns:minmax(0,1fr) minmax(110px,.7fr); gap:8px; margin-bottom:12px; }
.collection-search > :only-child { grid-column:1/-1; }
.kids-groups { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; margin:6px 0 18px; }
.kids-groups button { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:6px; padding:12px 4px; min-height:76px; border:1px solid var(--line); border-radius:14px; font-size:12px; font-weight:600; color:var(--ink); background:var(--card); }
.kids-groups button > span { font-size:26px; }
.kids-groups button[aria-pressed=true] { border-color:var(--accent); color:var(--accent); background:var(--soft); }
.collection-heading { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.collection-heading h3 { font-size:16px; margin:0; }
.collection-heading small,.collection-note { font-size:12px; color:var(--muted); }
.collection-note { margin:6px 0 12px; line-height:1.6; }
.collection-grid { display:grid; gap:8px; }
.collection-track { min-width:0; border:1px solid var(--line); border-radius:14px; background:var(--card); overflow:hidden; }
.collection-track.selected { border-color:var(--accent); background:var(--soft); }
.collection-play { display:flex; align-items:center; gap:10px; width:100%; padding:12px; min-height:72px; text-align:left; color:var(--ink); }
.collection-art { display:grid; place-items:center; width:46px; height:46px; flex:none; border-radius:13px; font-size:27px; background:var(--shade); }
.collection-copy { flex:1; min-width:0; }
.collection-copy strong { display:block; font-size:14px; overflow-wrap:anywhere; }
.collection-copy small { display:block; font-size:11px; line-height:1.5; color:var(--muted); margin-top:4px; }
.collection-play-icon { display:grid; place-items:center; width:36px; height:36px; border-radius:50%; color:var(--accent); background:var(--soft); flex:none; }
.collection-credits { margin:16px 0; font-size:11px; color:var(--muted); overflow-wrap:anywhere; }
.collection-credits summary { cursor:pointer; min-height:44px; line-height:44px; }
.collection-credits ul { padding-left:18px; line-height:1.8; }
.collection-credits a { color:var(--accent); }
.sound-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
.sound-grid .collection-play { flex-wrap:wrap; justify-content:center; text-align:center; }
.sound-grid .collection-art { width:56px; height:56px; font-size:34px; }
.sound-grid .collection-copy { flex-basis:100%; order:1; }
button:focus-visible,summary:focus-visible { outline:2px solid var(--accent); outline-offset:-3px; }
@media(max-width:380px) { .kids-groups { gap:5px; } .kids-groups button { font-size:11px; } }
</style>
