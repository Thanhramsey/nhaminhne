<script lang="ts">
type Line = { name: string; price: number; date: string; buy?: number; change?: number; zone?: number }
const recent = new Map<string, { at: number; rows: Line[] }>()
</script>
<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { plus, today, viDate } from '../calendar/dates'

type Product = 'fuel' | 'coffee' | 'gold'
type Quote = { region: string; price: number; date: string; zone: number; source: string; fuel_type: string; unit: string; type: string }
const props = defineProps<{ product: Product }>()
const sources = { gold: 'https://vang.today/vi/', fuel: 'https://dulieu.dev/gia-xang', coffee: 'https://dulieu.dev/gia-ca-phe' }
const rows = ref<Line[]>([]), busy = ref(false), error = ref(false), zone = ref(1)
const visible = computed(() => rows.value.filter(r => !r.zone || r.zone === zone.value))
const fmt = (n: number) => n.toLocaleString('vi-VN')
const price = (n: unknown): n is number => Number.isSafeInteger(n) && Number(n) > 0
const validDay = (d: string) => /^\d{4}-\d{2}-\d{2}$/.test(d) && d <= today()
let request: AbortController | undefined
onUnmounted(() => request?.abort())
async function load() {
  if (busy.value) return
  busy.value = true; error.value = false
  const kind = props.product
  const url = kind === 'gold' ? 'https://vang.today/api/prices' :
    'https://dulieu.dev/api/' + kind + '?from=' + plus(today(), kind === 'coffee' ? -7 : -30) + '&to=' + today() + '&limit=1000'
  const current = request = new AbortController()
  const timer = window.setTimeout(() => current.abort(), 12000)
  try {
    const response = await fetch(url, { signal: current.signal, credentials: 'omit', referrerPolicy: 'no-referrer', cache: 'no-store' })
    if (!response.ok) throw Error()
    const body = await response.json()
    const next: Line[] = []
    if (kind === 'gold') {
      for (const [code,name] of Object.entries({ SJL1L10:'SJC 9999', SJ9999:'Nhẫn SJC', DOHNL:'DOJI Hà Nội', DOHCML:'DOJI TP.HCM', BT9999NTT:'Bảo Tín 9999' })) {
        const q = body.prices?.[code]
        if (q?.currency === 'VND' && price(q.buy) && price(q.sell) && validDay(body.date))
          next.push({ name, buy:q.buy, price:q.sell, date:body.date, change: Number.isSafeInteger(q.change_sell) ? q.change_sell : undefined })
      }
    } else {
      const quotes: Quote[] = body.data.filter((q: Quote) => price(q.price) && validDay(q.date) &&
        (kind === 'coffee' ? q.type === 'domestic' && q.source === 'giacaphe.com' && q.unit === 'VND/kg' && q.region :
          q.source === 'webgia.com' && [1,2].includes(q.zone) && /^(Xăng|Dầu (DO|hỏa))/.test(q.fuel_type)))
      quotes.sort((a,b) => b.date.localeCompare(a.date))
      for (const q of quotes) {
        if (q.date !== quotes[0].date) break
        const name = kind === 'coffee' ? q.region : q.fuel_type
        if (next.some(r => r.name === name && r.zone === q.zone)) continue
        const prior = quotes.find(p => p.date < q.date && (kind === 'coffee' ? p.region === name :
          p.zone === q.zone && p.fuel_type === name && p.price !== q.price))
        next.push({ name, date:q.date, zone:q.zone, price:q.price, change:prior ? q.price - prior.price : undefined })
      }
      next.sort((a,b) => Number(/^(Gia Lai|Xăng)/.test(b.name)) - Number(/^(Gia Lai|Xăng)/.test(a.name)))
    }
    if (!next.length) throw Error()
    rows.value = next
    recent.set(kind, { at: Date.now(), rows: next })
  } catch { error.value = true }
  finally { clearTimeout(timer); busy.value = false }
}
onMounted(() => {
  const last = recent.get(props.product)
  if (last && Date.now() - last.at < 10 * 60000) rows.value = last.rows
  else load()
})
</script>
<template>
  <div class="market">
    <div v-if="product === 'fuel'" class="zones">
      <v-btn v-for="n in [1,2]" :key="n" :variant="zone === n ? 'flat' : 'tonal'" color="primary" @click="zone = n">Vùng {{ n }}</v-btn>
    </div>
    <small v-if="busy" role="status">Đang lấy bảng giá…</small>
    <v-alert v-else-if="error || !visible.length" type="warning" variant="tonal">Chưa cập nhật được. Bạn có thể mở nguồn bên dưới.</v-alert>
    <template v-if="visible.length">
      <strong>{{ visible[0].date === today() ? 'Hôm nay' : 'Dữ liệu gần nhất' }} · {{ viDate(visible[0].date) }}</strong>
      <div class="line header"><span>₫/{{ product === 'gold' ? 'lượng' : product === 'fuel' ? 'lít' : 'kg' }}</span><span v-if="product === 'gold'">Mua</span><span>{{ product === 'gold' ? 'Bán' : 'Giá' }}</span></div>
      <div v-for="r in visible" :key="r.name" class="line">
        <span>{{ r.name }}</span>
        <span v-if="r.buy">{{ fmt(r.buy) }}</span>
        <b>{{ fmt(r.price) }}<small v-if="r.change != null">{{ r.change > 0 ? '↑ +' : r.change < 0 ? '↓ ' : '' }}{{ fmt(r.change) }}</small></b>
      </div>
      <small>{{ product === 'fuel' ? 'So với mức giá khác gần nhất trong 30 ngày.' : product === 'coffee' ? 'So với ngày có dữ liệu trước đó trong 7 ngày.' : 'Thay đổi giá bán theo nguồn.' }} Giá tham khảo.</small>
    </template>
    <div class="sources">
      <a :href="sources[product]" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">{{ product === 'gold' ? 'Vang.today' : product === 'fuel' ? 'DuLieu.dev · Webgia' : 'DuLieu.dev · Giacaphe' }} ↗</a>
      <v-btn variant="text" :disabled="busy" @click="load">Làm mới</v-btn>
    </div>
  </div>
</template>
<style scoped>
.market { display: grid; gap: 10px; font-size: 14px; }
.line, .sources, .zones { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.line { border-bottom: 1px solid var(--line); padding: 6px 0 10px; font-variant-numeric: tabular-nums; }
.line > * { flex: 1; text-align: right; }
.line > :first-child { text-align: left; overflow-wrap: anywhere; }
small, .header { display:block; color:var(--muted); font-size: 12px; }
.header { display: flex; }
b, a { color: var(--accent); }
.zones .v-btn { flex: 1; }
.v-btn, a { min-height: 44px; display: inline-flex; align-items: center; }
@media(max-width:400px){ .line { font-size: 12px; gap: 4px; } .sources { flex-wrap: wrap; } }
</style>
