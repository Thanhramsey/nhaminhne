<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { mdiChevronLeft, mdiChevronRight } from '@mdi/js'
import { monthDays, viDate, iso } from './dates'
const props = defineProps<{ now: string }>()
defineEmits<{ pick: [day: string] }>()
const date = ref(props.now)
watch(
  () => props.now,
  (d) => (date.value = d),
)
const days = computed(() => monthDays(date.value))
function shift(n: number) {
  const d = new Date(date.value)
  d.setUTCDate(1)
  d.setUTCMonth(d.getUTCMonth() + n)
  date.value = iso(d)
}
</script>
<template>
  <section class="mini-month">
    <div class="toolbar">
      <h2>Tháng {{ Number(date.slice(5, 7)) }} · {{ date.slice(0, 4) }}</h2>
      <button
        aria-label="Tháng trước"
        :disabled="date.startsWith('2000-01')"
        @click="shift(-1)"
      >
        <v-icon :icon="mdiChevronLeft" />
      </button>
      <button
        aria-label="Tháng sau"
        :disabled="date.startsWith('2099-12')"
        @click="shift(1)"
      >
        <v-icon :icon="mdiChevronRight" />
      </button>
    </div>
    <div class="days">
      <span v-for="w in ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN']" :key="w">{{
        w
      }}</span>
      <button
        v-for="d in days"
        :key="d.day"
        :aria-label="viDate(d.day) + ' ' + d.holiday"
        :aria-current="d.day === now ? 'date' : undefined"
        :style="{ gridColumnStart: d.offset }"
        :class="{ festival: d.holiday }"
        @click="$emit('pick', d.day)"
      >
        {{ d.number }}
      </button>
    </div>
  </section>
</template>
