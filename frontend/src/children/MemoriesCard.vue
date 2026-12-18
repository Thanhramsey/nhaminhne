<script setup lang="ts">
import { ref, watch, onUnmounted } from 'vue'
import { VBtn, VIcon, VDialog, VCard } from 'vuetify/components'
import { mdiImageMultipleOutline, mdiClose } from '@mdi/js'
import { api, useAccount } from '../account/store'
import { viDate } from '../calendar/dates'
type Memory = { id: number; child_id: number; child_name: string; title: string; note: string | null; recorded_on: string; years_ago: number; cover: { url: string; mime: string } | null }
const emit = defineEmits<{ open: [selection: { childId: number; date: string; title: string }] }>()
const account = useAccount()
const props = defineProps<{ day: string }>()
const items = ref<Memory[]>([])
const busy = ref(false)
const failed = ref(false)
const selected = ref<Memory>()
let controller: AbortController | undefined
watch(() => [account.profile!.active.type, account.profile!.active.id, props.day], async () => {
  controller?.abort()
  const current = new AbortController()
  controller = current
  items.value = []; selected.value = undefined; busy.value = true; failed.value = false
  const scope = account.profile!.active
  try {
    const { data } = await api.get('/children/memories', { params: scope.type === 'personal' ? {} : { [scope.type]: scope.id }, signal: current.signal })
    if (!current.signal.aborted) items.value = data.items
  } catch { if (!current.signal.aborted) failed.value = true }
  finally { if (!current.signal.aborted) busy.value = false }
}, { immediate: true })
onUnmounted(() => controller?.abort())
</script>

<template>
  <section class="memories-card">
    <h2><v-icon :icon="mdiImageMultipleOutline" /> Ngày này năm trước</h2>
    <p v-if="busy" role="status">Đang tìm kỷ niệm…</p>
    <p v-else-if="failed" role="status">Chưa tải được kỷ niệm. Bạn có thể xem lại trong Bé nhà mình.</p>
    <p v-else-if="!items.length">Chưa có kỷ niệm cùng ngày này trong những năm trước.</p>
    <div v-else class="memories-grid">
      <button v-for="item in items" :key="item.id" class="memory-preview" @click="selected = item">
        <img v-if="item.cover && item.cover.mime.startsWith('image/')" :src="item.cover.url" :alt="item.title" loading="lazy" />
        <span v-else class="memory-placeholder"><v-icon :icon="mdiImageMultipleOutline" size="30" />{{ item.cover ? 'Video kỷ niệm' : 'Nhật ký' }}</span>
        <span class="memory-caption"><small>{{ item.years_ago }} năm trước · {{ item.child_name }}</small><strong>{{ item.title }}</strong></span>
      </button>
    </div>
    <v-dialog :model-value="!!selected" max-width="720" attach=".v-application" aria-label="Kỷ niệm của bé" @update:model-value="!$event && (selected = undefined)">
      <v-card v-if="selected" class="pa-4 memory-dialog">
        <header><h2>{{ selected.title }}</h2><v-btn icon variant="text" aria-label="Đóng kỷ niệm" @click="selected = undefined"><v-icon :icon="mdiClose" /></v-btn></header>
        <p>{{ selected.child_name }} · {{ viDate(selected.recorded_on) }} · {{ selected.years_ago }} năm trước</p>
        <img v-if="selected.cover?.mime.startsWith('image/')" :src="selected.cover.url" :alt="selected.title" />
        <video v-else-if="selected.cover" :src="selected.cover.url" controls playsinline preload="none" />
        <p v-if="selected.note">{{ selected.note }}</p>
        <v-btn color="primary" @click="emit('open', { childId: selected.child_id, date: selected.recorded_on, title: selected.title }); selected = undefined">Xem nhật ký đầy đủ</v-btn>
      </v-card>
    </v-dialog>
  </section>
</template>

<style scoped>
.memories-card { margin-top: 20px; padding: 20px; }
.memories-card h2 { display: flex; align-items: center; gap: 8px; font-size: 17px; }
.memories-card h2 .v-icon { color: var(--accent); }
.memories-card > p { color: var(--muted); font-size: 13px; }
.memories-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(180px, 100%), 1fr)); gap: 12px; }
.memory-preview { overflow: hidden; border: 1px solid var(--line); border-radius: 12px; text-align: left; }
.memory-preview > img, .memory-placeholder { width: 100%; height: 140px; object-fit: cover; }
.memory-placeholder { display: flex; align-items: center; justify-content: center; gap: 8px; background: var(--soft); color: var(--accent); font-size: 12px; }
.memory-caption { display: grid; gap: 6px; padding: 12px; }
.memory-caption small { color: var(--muted); font-size: 11px; }
.memory-caption strong { font-size: 14px; overflow-wrap: anywhere; }
.memory-dialog header { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.memory-dialog h2 { font-size: 18px; }
.memory-dialog img, .memory-dialog video { width: 100%; max-height: 55dvh; object-fit: contain; }
.memory-dialog p { font-size: 13px; overflow-wrap: anywhere; white-space: pre-line; margin-block: 12px; }
@media (max-width: 959px) { .memories-card { order: 4; margin: 0; padding: 14px; } .memories-card h2 { font-size: 15px; } .memories-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .memory-preview > img, .memory-placeholder { height: 110px; } }
</style>
