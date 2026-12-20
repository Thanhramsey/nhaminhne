<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { today, viDate } from '../calendar/dates'
import { loadPriceHistory, historyNotes, type PricePoint } from './priceHistory'

const props = defineProps<{ product:'gold'|'coffee'|'fuel'; name:string; zone:number; revision?:number }>()
const period = ref(0), index = ref(-1)
const data = ref<PricePoint[]>([]), busy = ref(false), error = ref(false)
const unit = computed(() => ({ gold:'lượng', coffee:'kg', fuel:'lít' })[props.product])
const fmt = (n:number) => n.toLocaleString('vi-VN')
const points = computed(() => {
  const groups = new Map<string,PricePoint>()
  for (const p of data.value) {
    if (props.product==='coffee' ? p.name!==props.name :
      props.product==='fuel' ? p.name!==props.name || p.zone!==props.zone : false) continue
    const key = p.date.slice(0,[10,7,4][period.value])
    if (!groups.has(key) || groups.get(key)!.date<p.date) groups.set(key,p)
  }
  const values = Array.from(groups.values()).sort((a,b)=>a.date.localeCompare(b.date))
  const prices = values.map(p => p.price)
  const min = Math.min(...prices), max = Math.max(...prices)
  return values.map((p,i) => ({
    ...p, x: values.length === 1 ? 150 : 6 + i * 288 / (values.length - 1),
    y: max === min ? 54 : 99 - (p.price - min) * 90 / (max - min),
    label: [viDate(p.date).slice(0,5),viDate(p.date).slice(3),p.date.slice(0,4)][period.value],
  }))
})
const current = computed(() => points.value[index.value] ?? points.value[points.value.length-1])
function pick(e:PointerEvent) {
  const box = (e.currentTarget as SVGElement).getBoundingClientRect()
  const x = ((e.clientX-box.left)/box.width*300-6)/288
  index.value = Math.round(Math.max(0,Math.min(1,x))*(points.value.length-1))
}
const retry = ref(0)
watch(() => [props.product,props.revision,retry.value] as const, async (_,previous,cleanup) => {
  let active = true
  cleanup(() => { active = false })
  busy.value = true; error.value = false; index.value = -1; data.value = []
  try {
    const failures = await loadPriceHistory(props.product,today(),period.value,
      next => { if (active) data.value = next }, () => active,
      !!previous && (retry.value!==previous[2] || props.revision!==previous[1]))
    if (active) error.value = failures>0
  } catch { if (active) error.value = true }
  finally { if (active) busy.value = false }
}, { immediate:true })
watch(() => [props.name,props.zone], () => { index.value = -1 })
watch(period,()=>{index.value=-1})
</script>
<template>
  <section class="trend">
    <strong>{{ product === 'gold' ? 'SJC 9999 · Giá bán' : name }}</strong>
    <div class="periods">
      <v-btn v-for="(label,i) in ['Ngày','Tháng','Năm']" :key="label" :aria-pressed="period===i"
        :variant="period===i?'flat':'text'" color="primary" @click="period=i">{{ label }}</v-btn>
    </div>
    <small v-if="busy" role="status">{{ current?'Đang bổ sung các mốc giá…':'Đang tải lịch sử giá…' }}</small>
    <template v-if="current">
      <div>{{ viDate(current.date) }} · <b>{{ fmt(current.price) }} ₫/{{ unit }}</b></div>
      <svg viewBox="0 0 300 108" preserveAspectRatio="none" role="img" aria-label="Biến động giá" @pointerdown="pick" @pointermove="pick">
        <path d="M0 9H300 M0 54H300 M0 99H300" stroke="currentColor" opacity=".18" stroke-dasharray="3 3"/>
        <polyline :points="points.map(p=>p.x+','+p.y).join(' ')" fill="none" stroke="currentColor" stroke-width="2" />
        <circle :cx="current.x" :cy="current.y" r="4" fill="currentColor"/>
      </svg>
      <div class="range"><span>{{ points[0].label }}</span><span v-if="points.length>1">{{ points[points.length-1].label }}</span></div>
      <input v-if="points.length>1" type="range" min="0" :max="points.length-1" :value="index<0?points.length-1:index"
        aria-label="Xem giá từng mốc" @input="index=Number(($event.target as HTMLInputElement).value)">
      <small v-else-if="!busy">Chỉ có một mốc giá trong khoảng này.</small>
      <small>{{ viDate(points[0].date) }} – {{ viDate(points[points.length-1].date) }} · Giá cuối kỳ trong các mốc nguồn có dữ liệu.</small>
    </template>
    <v-btn v-if="!busy && (error || !points.length)" variant="text" @click="retry++">{{ error && current?'Một số mốc chưa tải được':'Thiếu lịch sử giá' }} · Thử lại</v-btn>
    <small v-if="historyNotes[product]">{{ historyNotes[product] }}</small>
  </section>
</template>
<style scoped>
.trend { display:grid; gap:6px; background:var(--soft); padding:12px; border-radius:12px; min-width:0 }
.periods { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)) }
.range { display:flex; justify-content:space-between; font-size:12px }
svg,input { width:100%; color:var(--accent); accent-color:var(--accent) }
svg { height:110px; touch-action:pan-y }
a,small { font-size:12px }
</style>
