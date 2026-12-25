<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch, computed } from 'vue'
import { init, use, type ECharts } from 'echarts/core'
import { PieChart } from 'echarts/charts'
import { SVGRenderer } from 'echarts/renderers'
import { type Report, money } from './ledger'
import { useTheme } from 'vuetify'
use([PieChart, SVGRenderer])
const props = defineProps<{ report: Report }>()
const chart = ref<HTMLElement>()
const theme = useTheme()
const colors = computed(() => [
  theme.current.value.colors.primary,
  '#db8a36',
  '#5986c5',
  '#bc6074',
  '#8a71b7',
  '#69a79f',
])
const rows = computed(() =>
  props.report.breakdown.map((row, i) => ({
    name: [...props.report.categories, ...props.report.archived_categories].find((c) => c.id === row.category_id)?.name,
    total: money(row.total),
    value: Number(
      (BigInt(row.total) * 1000000n) / BigInt(props.report.expense),
    ),
    itemStyle: { color: colors.value[i % colors.value.length] },
  })),
)
let graph: ECharts | undefined
function draw() {
  graph?.setOption({
    animation: false,
    textStyle: { fontFamily: 'Be Vietnam Pro' },
    series: [
      {
        type: 'pie',
        radius: ['62%', '92%'],
        label: { show: false },
        silent: true,
        data: rows.value,
      },
    ],
  })
}
onMounted(() => {
  graph = init(chart.value!, undefined, { renderer: 'svg' })
  draw()
})
watch(rows, draw)
onUnmounted(() => graph?.dispose())
</script>
<template>
  <div
    ref="chart"
    aria-hidden="true"
    style="width: 164px; height: 164px; margin: auto"
  ></div>
  <div v-for="r in rows" :key="r.name" class="book-row">
    <span><i :style="{ background: r.itemStyle.color }"></i>{{ r.name }}</span
    ><strong>{{ r.total }}</strong>
  </div>
</template>
<style scoped>
i {
  display: inline-block;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  margin-right: 8px;
}
</style>
