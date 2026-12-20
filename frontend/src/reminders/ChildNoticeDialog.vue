<script setup lang="ts">
import { ref, onUnmounted } from 'vue'
import { VDialog, VCard } from 'vuetify/components'
import { mdiClose } from '@mdi/js'
import { api } from '../account/store'
import { viDate } from '../calendar/dates'
import JournalMedia from '../children/JournalMedia.vue'
import type { ChildNotice } from './childNotices'

type Entry = Pick<ChildNotice, 'child_name' | 'title' | 'recorded_on' | 'family_name' | 'read_at'> & {
  status: string; note: string | null; height_cm: string | null; weight_kg: string | null
  photos: { id: number; mime: string; url: string }[]
}
const props = defineProps<{ id: number }>()
const emit = defineEmits<{ close: []; read: [] }>()
const entry = ref<Entry>()
const failed = ref(false)
const controller = new AbortController()
onUnmounted(() => controller.abort())
async function load() {
  failed.value = false
  const url = '/child-notifications/' + props.id
  const signal = controller.signal
  try {
    const { data } = await api.get<Entry>(url, { signal })
    entry.value = data
    if (!data.read_at) await api.put(url, {}, { signal })
    emit('read')
  } catch {
    if (!signal.aborted) failed.value = true
  }
}
load()
</script>
<template>
  <v-dialog :model-value="true" max-width="680" :retain-focus="!entry?.photos.length"
    aria-label="Nhật ký của bé" @update:model-value="emit('close')">
    <v-card class="journal-preview">
      <header>
        <strong>{{ entry?.child_name ?? 'Nhật ký của bé' }}</strong>
        <v-btn icon variant="text" aria-label="Đóng nhật ký" @click="emit('close')"><v-icon :icon="mdiClose" /></v-btn>
      </header>
      <section v-if="entry">
        <small>{{ viDate(entry.recorded_on) }} · {{ entry.family_name }}{{ entry.status === 'planned' ? ' · Dự kiến' : '' }}</small>
        <h2>{{ entry.title }}</h2>
        <p v-if="entry.height_cm || entry.weight_kg">{{ [entry.height_cm && entry.height_cm + ' cm', entry.weight_kg && entry.weight_kg + ' kg'].filter(Boolean).join(' · ') }}</p>
        <p v-if="entry.note">{{ entry.note }}</p>
        <JournalMedia v-if="entry.photos.length" :r="entry" />
      </section>
      <p v-else-if="!failed" role="status">Đang mở nhật ký…</p>
      <v-alert v-if="failed" type="warning" variant="tonal">
        {{ entry ? 'Chưa đánh dấu đã đọc.' : 'Không mở được nhật ký. Kiểm tra kết nối hoặc quyền xem.' }}
        <v-btn v-if="!entry" variant="text" @click="load">Thử lại</v-btn>
      </v-alert>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.journal-preview { padding: 0 18px 18px; overflow-wrap: anywhere; }
header { display: flex; align-items: center; justify-content: space-between; color: var(--accent); border-bottom: 1px solid var(--line); }
section { overflow-y: auto; padding-top: 14px; }
small { color: var(--muted); }
h2 { font-size: 19px; margin: 6px 0; }
p { white-space: pre-wrap; margin: 10px 0; }
</style>
