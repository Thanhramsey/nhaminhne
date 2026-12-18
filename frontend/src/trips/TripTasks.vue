<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import HistoryControls from '../shared/HistoryControls.vue'
type Task = { id: string; text: string; checked: boolean }
const props = defineProps<{ items: Task[]; busy: boolean; readonly: boolean }>()
defineEmits<{ toggle: [task: Task] }>()
const query = ref('')
const page = ref(1)
const matching = computed(() => props.items.filter((i) => i.text.toLocaleLowerCase('vi').includes(query.value.trim().toLocaleLowerCase('vi'))))
const last = computed(() => Math.max(1, Math.ceil(matching.value.length / 12)))
const current = computed(() => Math.min(page.value, last.value))
const visible = computed(() => matching.value.slice((current.value - 1) * 12, current.value * 12))
watch(query, () => { page.value = 1 })
</script>

<template>
  <details class="trip-task-details">
    <summary>Checklist · {{ items.filter((i) => i.checked).length }}/{{ items.length }} đã xong</summary>
    <HistoryControls v-model:query="query" :page="current" :last="last" :count="matching.length" :busy="busy" label="Tìm việc chuẩn bị" @search="page = 1" @page="page = $event" />
    <ul class="trip-tasks">
      <li v-for="item in visible" :key="item.id">
        <label><input type="checkbox" :checked="item.checked" :disabled="busy || readonly" @change="$emit('toggle', item)" /><span :class="{ 'trip-done': item.checked }">{{ item.text }}</span></label>
      </li>
    </ul>
    <p v-if="!matching.length">Không có việc phù hợp.</p>
  </details>
</template>

<style scoped>
.trip-task-details summary { cursor: pointer; padding: 10px 0; color: var(--accent); font-size: 13px; font-weight: 600; }
.trip-tasks { padding: 0; margin: 0; list-style: none; }
.trip-tasks li { border-bottom: 1px solid var(--line); }
.trip-tasks label { display: flex; align-items: center; gap: 10px; min-height: 44px; font-size: 13px; overflow-wrap: anywhere; }
.trip-tasks input { flex: none; }
.trip-done { text-decoration: line-through; color: var(--muted); }
</style>
