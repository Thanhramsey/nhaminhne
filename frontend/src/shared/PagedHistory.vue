<script setup lang="ts" generic="T">
import { computed, ref, watch } from 'vue'
import HistoryControls from './HistoryControls.vue'
const props = defineProps<{ items: T[]; text: (item: T) => string; busy: boolean; label?: string }>()
const query = ref('')
const page = ref(1)
const matching = computed(() => props.items.filter((item) => props.text(item).toLocaleLowerCase('vi').includes(query.value.trim().toLocaleLowerCase('vi'))))
const last = computed(() => Math.max(1, Math.ceil(matching.value.length / 12)))
const current = computed(() => Math.min(page.value, last.value))
const visible = computed(() => matching.value.slice((current.value - 1) * 12, current.value * 12))
watch(query, () => { page.value = 1 })
</script>

<template>
  <HistoryControls v-model:query="query" :page="current" :last="last" :count="matching.length" :busy="busy" :label="label" @search="page = 1" @page="page = $event" />
  <slot :items="visible" />
  <p v-if="!matching.length">Không có mục phù hợp.</p>
</template>
