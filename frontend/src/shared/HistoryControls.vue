<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import * as compactIcons from '../shared/compactIcons'

import { VBtn, VTextField } from 'vuetify/components'
import UtilityToolbar from './UtilityToolbar.vue'
defineProps<{ query: string; page: number; last: number; busy: boolean; count?: number; label?: string }>()
defineEmits<{ 'update:query': [value: string]; search: []; page: [value: number] }>()
</script>

<template>
  <div class="history-controls">
    <UtilityToolbar>
      <form @submit.prevent="$emit('search')">
        <v-text-field :model-value="query" @update:model-value="$emit('update:query', $event)" :label="label ?? 'Tìm trong lịch sử'" maxlength="100" :disabled="busy" hide-details />
        <CompactAction type="submit" variant="tonal" color="primary" :disabled="busy" label="Tìm" :icon="compactIcons.mdiMagnify" />
        <slot />
      </form>
    </UtilityToolbar>
    <div class="history-controls-pages">
      <small v-if="count !== undefined">{{ count }} mục phù hợp</small>
      <div>
        <v-btn size="small" variant="text" :disabled="busy || page <= 1" aria-label="Trang trước" @click="$emit('page', page - 1)">‹</v-btn>
        <span>{{ page }} / {{ last }}</span>
        <v-btn size="small" variant="text" :disabled="busy || page >= last" aria-label="Trang sau" @click="$emit('page', page + 1)">›</v-btn>
      </div>
    </div>
  </div>
</template>

<style>
.history-controls { margin-block: 14px; }
.history-controls-pages { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: var(--muted); }
.history-controls-pages > div { display: flex; align-items: center; gap: 4px; margin-left: auto; font-size: 12px; }
.history-controls-pages .v-btn { min-width: 44px; min-height: 44px; }
.history-controls .utility-toolbar form { display: flex; flex-wrap: wrap; gap: 8px; }
.history-controls .utility-toolbar form > .v-text-field { flex: 1 1 160px; }
.history-controls .utility-toolbar form > .v-btn { flex: none; }
.compact-history-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 4px 12px; padding: 12px !important; margin: 8px 0 !important; border: 1px solid var(--line); border-radius: 10px; background: var(--card); }
.compact-history-row > strong { font-size: 14px; overflow-wrap: anywhere; }
.compact-history-row > p { grid-column: 1; margin: 0 !important; font-size: 12px; color: var(--muted); overflow-wrap: anywhere; }
.compact-history-row > .v-btn, .compact-history-row > .history-row-actions { grid-column: 2; grid-row: 1 / span 3; align-self: center; }
.history-top-actions { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0; justify-content: flex-end; }
</style>
