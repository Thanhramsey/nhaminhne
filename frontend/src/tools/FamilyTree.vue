<script setup lang="ts">
import { computed, ref } from 'vue'
import type { RecordItem, Edge } from './config'
const props = defineProps<{
  people: RecordItem[]
  edges: Edge[]
  selected?: number
}>()
defineEmits<{ pick: [id: number] }>()
const scale = ref(1)
const levels = computed(() => {
  const depths = new Map<number, number>(props.people.map((p) => [p.id, 0]))
  for (let i = 0; i < props.people.length; i++) {
    let changed = false
    for (const e of props.edges.filter((e) => e.kind === 'parent')) {
      const next = (depths.get(e.from_person_id) ?? 0) + 1
      if (next > (depths.get(e.to_person_id) ?? 0)) {
        depths.set(e.to_person_id, next)
        changed = true
      }
    }
    if (!changed) break
  }
  return Array.from(new Set(depths.values()))
    .sort((a, b) => a - b)
    .map((level) => ({
      level,
      people: props.people.filter((p) => depths.get(p.id) === level),
    }))
})
const name = (id: number) => props.people.find((p) => p.id === id)?.name
</script>
<template>
  <div class="actions">
    <v-btn aria-label="Thu nhỏ cây" @click="scale = Math.max(0.5, scale - 0.1)"
      >−</v-btn
    ><v-btn @click="scale = 1">{{ Math.round(scale * 100) }}%</v-btn
    ><v-btn
      aria-label="Phóng to cây"
      @click="scale = Math.min(1.8, scale + 0.1)"
      >+</v-btn
    >
  </div>
  <div
    class="tree-scroll"
    tabindex="0"
    aria-label="Sơ đồ các thế hệ, cuộn để xem"
  >
    <div :style="{ zoom: scale }">
      <div v-for="row in levels" :key="row.level" class="tree-level">
        <strong>Thế hệ {{ row.level + 1 }}</strong>
        <div class="tree-people">
          <button
            v-for="p in row.people"
            :key="p.id"
            :aria-pressed="selected === p.id"
            @click="$emit('pick', p.id)"
          >
            <span>👤</span><b>{{ p.name }}</b>
            <small
              v-for="edge in edges.filter(
                (e) => e.kind === 'parent' && e.to_person_id === p.id,
              )"
              :key="edge.id"
              >Con của {{ name(edge.from_person_id) }}</small
            >
            <small
              v-for="edge in edges.filter(
                (e) =>
                  e.kind === 'spouse' &&
                  (e.from_person_id === p.id || e.to_person_id === p.id),
              )"
              :key="edge.id"
              >♡
              {{
                name(
                  edge.from_person_id === p.id
                    ? edge.to_person_id
                    : edge.from_person_id,
                )
              }}</small
            >
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
<style scoped>
.tree-scroll {
  overflow: auto;
  max-height: 600px;
  margin: 16px 0;
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 14px;
}
.tree-level {
  padding: 10px 0;
  border-bottom: 1px dashed var(--line);
}
.tree-people {
  display: flex;
  gap: 12px;
  padding: 12px 0;
  min-width: max-content;
}
.tree-people button {
  display: grid;
  text-align: left;
  gap: 6px;
  border: 1px solid var(--line);
  border-top: 3px solid var(--accent);
  border-radius: 8px;
  padding: 12px;
  min-width: 150px;
  max-width: 230px;
  background: var(--card);
}
button[aria-pressed='true'] {
  background: var(--soft);
}
small {
  white-space: normal;
  max-width: 190px;
}
</style>
