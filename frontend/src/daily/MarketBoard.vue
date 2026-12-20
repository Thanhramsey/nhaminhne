<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { today, viDate } from '../calendar/dates'
import { loadMarket, type MarketData, type Product } from './marketFeed'
import PriceChart from './PriceChart.vue'
const props=defineProps<{product:Product}>()
const data=ref<MarketData>(),busy=ref(false),error=ref(false),zone=ref(1),selected=ref(''),revision=ref(0)
const visible=computed(()=>data.value?.items.filter(r=>!r.zone||r.zone===zone.value)??[])
const fmt=(n:number)=>n.toLocaleString('vi-VN')
watch(visible,rows=>{if(!rows.some(r=>r.name===selected.value))selected.value=rows[0]?.name??''})
let active=true
onBeforeUnmount(()=>{active=false})
async function load(force=false) {
  if(busy.value)return
  busy.value=true;error.value=false
  try {const next=await loadMarket(props.product,false,force);if(active){data.value=next;if(force)revision.value++}}
  catch {if(active)error.value=true}
  finally {if(active)busy.value=false}
}
onMounted(()=>load())
</script>
<template>
  <div class="market">
    <div v-if="product==='fuel'" class="zones">
      <v-btn v-for="n in [1,2]" :key="n" :variant="zone===n?'flat':'tonal'" color="primary" @click="zone=n">Vùng {{ n }}</v-btn>
    </div>
    <small v-if="busy" role="status">Đang lấy bảng giá…</small>
    <v-alert v-if="!busy&&error&&!visible.length" type="warning" variant="tonal">Nguồn giá đang tạm thời chưa phản hồi. Bạn có thể thử lại.</v-alert>
    <v-alert v-else-if="data?.stale || error" type="info" variant="tonal" density="compact">Đang hiển thị bản giá gần nhất đã lấy được.</v-alert>
    <small v-if="data?.partial">Một số khu vực chưa phản hồi, các giá đã lấy được vẫn hiển thị.</small>
    <template v-if="visible.length">
      <strong>{{ visible[0].date===today()?'Hôm nay':'Giá gần nhất' }} · {{ viDate(visible[0].date) }}</strong>
      <div class="line header"><span>₫/{{ product==='gold'?'lượng':product==='fuel'?'lít':'kg' }}</span><span v-if="product==='gold'">Mua</span><span>{{ product==='gold'?'Bán':'Giá' }}</span></div>
      <div v-for="r in visible" :key="r.name" class="line">
        <span>{{ r.name }}<small v-if="r.date!==visible[0].date">{{ viDate(r.date) }}</small></span>
        <span v-if="r.buy">{{ fmt(r.buy) }}</span>
        <b>{{ fmt(r.price) }}<small v-if="r.change!=null">{{ r.change>0?'↑ +':r.change<0?'↓ ':'' }}{{ fmt(r.change) }}</small></b>
      </div>
      <small v-if="product!=='gold'">Biến động so với mốc trước có dữ liệu. Giá tham khảo theo nguồn.</small>
    </template>
    <v-select v-if="product!=='gold'&&visible.length" v-model="selected" :items="visible.map(r=>r.name)" label="Xem biểu đồ giá" density="compact" hide-details />
    <PriceChart v-if="product==='gold'||selected" :product="product" :zone="zone" :name="selected" :revision="revision" />
    <div class="sources">
      <a v-if="data" :href="data.source" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">{{ data.label }} ↗</a>
      <v-btn variant="text" :disabled="busy" @click="load(true)">Làm mới</v-btn>
    </div>
  </div>
</template>
<style scoped>
.market{display:grid;gap:10px;font-size:14px}
.line,.sources,.zones{display:flex;align-items:center;justify-content:space-between;gap:8px}
.line{border-bottom:1px solid var(--line);padding:6px 0 10px;font-variant-numeric:tabular-nums}
.line>*{flex:1;text-align:right}
.line>:first-child{text-align:left;overflow-wrap:anywhere}
small,.header{display:block;color:var(--muted);font-size:12px}
.header{display:flex}
b,a{color:var(--accent)}
.zones .v-btn{flex:1}
.v-btn,a{min-height:44px;display:inline-flex;align-items:center}
@media(max-width:400px){.line{font-size:12px;gap:4px}.sources{flex-wrap:wrap}}
</style>
