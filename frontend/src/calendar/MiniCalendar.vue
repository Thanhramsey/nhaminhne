<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { mdiChevronLeft, mdiChevronRight } from '@mdi/js'
import { monthDays, viDate, iso, lunar, lunarLabel, weekday, holiday, plus } from './dates'
const props = defineProps<{ now: string; monthView?: boolean }>()
defineEmits<{ pick: [day: string] }>()
const date = ref(props.now)
const calendarMode = ref(props.monthView ?? false)
watch(
  () => props.now,
  (d) => (date.value = d),
)
const days = computed(() => monthDays(date.value))
const lunarInfo = computed(() => lunar(date.value))
function shift(n: number) {
  const d = new Date(date.value)
  d.setUTCDate(1)
  d.setUTCMonth(d.getUTCMonth() + n)
  date.value = iso(d)
}
</script>
<template>
  <section class="mini-month">
    <template v-if="!calendarMode">
      <div class="tear-header">
        <button aria-label="Ngày trước" :disabled="date <= '2000-01-01'" @click="date = plus(date, -1)"><v-icon :icon="mdiChevronLeft" /></button>
        <strong>THÁNG {{ Number(date.slice(5, 7)) }} NĂM {{ date.slice(0, 4) }}</strong>
        <button aria-label="Ngày sau" :disabled="date >= '2099-12-31'" @click="date = plus(date, 1)"><v-icon :icon="mdiChevronRight" /></button>
      </div>
      <button class="tear-day" :aria-label="'Chọn ngày ' + viDate(date)" @click="$emit('pick', date)">{{ Number(date.slice(8, 10)) }}</button>
      <strong class="tear-weekday">{{ weekday(date) }}</strong>
      <div class="tear-details">
        <span class="tear-lunar-number">{{ lunarInfo.date }}</span>
        <span><b>Ngày âm lịch</b>{{ lunarLabel(date) }}</span>
      </div>
      <p v-if="holiday(date)" class="tear-holiday">✦ {{ holiday(date) }}</p>
      <button class="tear-switch" @click="calendarMode = true">Xem lịch tháng</button>
    </template>
    <template v-else>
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
        :aria-label="viDate(d.day) + ' · Âm lịch ' + d.small + (d.holiday ? ' · ' + d.holiday : '')"
        :aria-current="d.day === now ? 'date' : undefined"
        :style="{ gridColumnStart: d.offset }"
        :class="{ festival: d.holiday }"
        @click="$emit('pick', d.day)"
      >
        <strong>{{ d.number }}</strong>
        <small>{{ d.small }}</small>
      </button>
    </div>
    <div class="mini-month-footer">
      <small>Số nhỏ là ngày âm · N: tháng nhuận</small>
      <button class="tear-switch" @click="date = now">Hôm nay</button>
      <button v-if="!monthView" class="tear-switch" @click="calendarMode = false">Xem tờ lịch</button>
    </div>
    </template>
  </section>
</template>
