<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { VProgressLinear } from 'vuetify/components'
import { mdiMagnify, mdiRefresh } from '@mdi/js'
import { plus, today, viDate } from '../calendar/dates'
import { calculate } from '../tools/calculate'
import { money } from '../finance/ledger'

type Rate = { bank: string; term_months: number; deposit_rate: number; date: string; source: string; channel: string | null }
const channels = [
  { title: 'Tổng hợp', value: 'all' },
  { title: 'Trực tuyến', value: 'online' },
  { title: 'Tại quầy', value: 'tai-quay' },
]
const rows = ref<Rate[]>([])
const channel = ref('all')
const term = ref(12)
const query = ref('')
const amount = ref('')
const busy = ref(false)
const failed = ref(false)
const refresh = ref(0)
const page = ref(1)
const size = 8
const normalize = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f\s]/g, '').toLowerCase().replaceAll('đ', 'd')
const terms = computed(() => [...new Set(rows.value.map(r => r.term_months))].sort((a, b) => a - b)
  .map(value => ({ value, title: value ? value + ' tháng' : 'Không kỳ hạn' })))
const visible = computed(() => rows.value.filter(r => r.term_months === term.value && normalize(r.bank).includes(normalize(query.value)))
  .sort((a, b) => b.deposit_rate - a.deposit_rate || a.bank.localeCompare(b.bank, 'vi')))
const last = computed(() => Math.ceil(visible.value.length / size))
const slice = computed(() => visible.value.slice((page.value - 1) * size, page.value * size))
const validAmount = computed(() => /^[1-9]\d{0,11}$/.test(amount.value))
const percent = new Intl.NumberFormat('vi-VN', { minimumFractionDigits: 2, maximumFractionDigits: 4 })
const channelLabel = (code: string | null) => channels.find(c => c.value === code)?.title ?? 'Chưa rõ kênh'
function interest(r: Rate) {
  const result = calculate(amount.value, String(r.deposit_rate), String(term.value), '1')
  return result ? money(result.simple) : '—'
}
watch([query, term], () => { page.value = 1 })
watch([channel, refresh], async ([mode], _, cleanup) => {
  const ctrl = new AbortController()
  let disposed = false
  const timeout = window.setTimeout(() => ctrl.abort(), 12000)
  cleanup(() => { disposed = true; ctrl.abort(); clearTimeout(timeout) })
  busy.value = true
  failed.value = false
  rows.value = []
  page.value = 1
  const end = today()
  const start = plus(end, -7)
  const params = new URLSearchParams({ from: start, to: end, limit: '5000' })
  // The aggregate feed can omit the channel. Only use explicit channel data for filtered comparisons.
  if (mode !== 'all') params.set('source', 'vnexpress.net')
  try {
    const response = await fetch('https://dulieu.dev/api/interest?' + params, {
      signal: ctrl.signal, credentials: 'omit', referrerPolicy: 'no-referrer', cache: 'no-store',
    })
    if (!response.ok) throw new Error()
    const { data } = await response.json()
    if (disposed) return
    if (!Array.isArray(data)) throw new Error()
    const latest = new Map<string, Rate>()
    for (const r of data as Rate[]) {
      if (!r || typeof r.bank !== 'string' || !r.bank.trim() || typeof r.source !== 'string' ||
        !Number.isInteger(r.term_months) || r.term_months < 0 || r.term_months > 600 ||
        !Number.isFinite(r.deposit_rate) || r.deposit_rate < 0 || r.deposit_rate > 30 ||
        !/^\d{4}-\d{2}-\d{2}$/.test(r.date) || r.date < start || r.date > end ||
        (mode !== 'all' && mode !== r.channel)) continue
      const key = normalize(r.bank) + ':' + r.term_months
      const old = latest.get(key)
      if (!old || old.date < r.date) latest.set(key, r)
    }
    rows.value = [...latest.values()]
    if (!rows.value.length) throw new Error()
    if (!terms.value.some(t => t.value === term.value)) term.value = terms.value[0].value
  } catch {
    if (!disposed) failed.value = true
  } finally {
    clearTimeout(timeout)
    if (!disposed) busy.value = false
  }
}, { immediate: true })
</script>

<template>
  <div class="deposit-board">
    <div class="rate-filters">
      <v-select v-model="channel" label="Kênh gửi" :items="channels" density="compact" hide-details />
      <v-select v-model="term" label="Kỳ hạn" :items="terms" :disabled="!rows.length" density="compact" hide-details />
      <v-text-field v-model="query" label="Tìm ngân hàng" :prepend-inner-icon="mdiMagnify" density="compact" hide-details />
      <v-text-field v-if="term" :model-value="amount" label="Gửi thử (₫)" inputmode="numeric" density="compact"
        :hint="validAmount ? money(amount) : 'Tùy chọn · Chỉ tính trên máy'" persistent-hint
        :error-messages="amount && !validAmount ? 'Nhập từ 1 đến 12 chữ số.' : ''"
        @update:model-value="amount = String($event ?? '').replace(/[.\s]/g, '')" />
    </div>
    <div class="rate-head">
      <strong>Tiết kiệm VND · %/năm</strong>
      <v-btn icon variant="text" aria-label="Làm mới lãi suất" :disabled="busy" @click="refresh++"><v-icon :icon="mdiRefresh" /></v-btn>
    </div>
    <small>{{ channel === 'all' ? 'Bản ghi mới nhất mỗi ngân hàng theo kỳ hạn. Có thể khác kênh gửi.' : 'Chỉ gồm ngân hàng có dữ liệu ghi rõ kênh gửi trên bảng VnExpress.' }}</small>
    <small v-if="validAmount && term">Ước tính lãi đơn theo số tháng, chưa tính điều kiện áp dụng riêng.</small>
    <v-progress-linear v-if="busy" color="primary" indeterminate class="my-3" />
    <p v-else-if="failed" role="alert">Chưa lấy được dữ liệu trong 7 ngày qua. Hãy thử làm mới hoặc đổi kênh gửi.</p>
    <p v-else-if="!visible.length" role="status">Không có ngân hàng phù hợp. Thử đổi kỳ hạn hoặc kênh gửi.</p>
    <template v-else>
      <div v-for="r in slice" :key="r.bank" class="rate-row">
        <div>
          <strong>{{ r.bank }}</strong>
          <small>{{ channelLabel(r.channel) }} · {{ r.source }}</small>
          <small :class="{ old: r.date < plus(today(), -2) }">{{ r.date < plus(today(), -2) ? 'Dữ liệu cũ · ' : '' }}{{ viDate(r.date) }}</small>
        </div>
        <div class="rate-number">
          <strong>{{ percent.format(r.deposit_rate) }}%</strong>
          <small v-if="term && validAmount">Lãi ≈ {{ interest(r) }}</small>
        </div>
      </div>
      <div class="rate-pages" v-if="last > 1">
        <v-btn variant="text" :disabled="page === 1" @click="page--">Trước</v-btn>
        <span aria-live="polite">{{ page }}/{{ last }} · {{ visible.length }} ngân hàng</span>
        <v-btn variant="text" :disabled="page === last" @click="page++">Sau</v-btn>
      </div>
    </template>
    <small class="rate-credit">Nguồn <a href="https://dulieu.dev/lai-suat" target="_blank" rel="noreferrer">DuLieu.dev</a> · Tham khảo biểu lãi suất của ngân hàng trước khi gửi.</small>
  </div>
</template>

<style scoped>
.deposit-board { font-size:14px; overflow-wrap:anywhere; }
.rate-filters { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px 10px; align-items:start; padding-top:8px; }
.rate-filters > * { min-width:0; }
.rate-head,.rate-row,.rate-pages { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.rate-head { margin-top:4px; }
.rate-row { border-bottom:1px solid var(--line); padding:10px 0; }
.rate-number { text-align:right; max-width:50%; font-variant-numeric:tabular-nums; }
.rate-number strong,.rate-credit a { color:var(--accent); font-size:16px; }
.deposit-board small { display:block; margin-top:3px; color:var(--muted); font-size:12px; }
.deposit-board .old { color:var(--gold); font-weight:600; }
.rate-pages { font-size:12px; text-align:center; }
.rate-credit { padding-top:8px; }
.rate-credit a { font-size:inherit; }
@media(max-width:480px){.rate-filters > :nth-child(n+3){grid-column:1/-1;}}
@media(max-width:370px){.rate-filters {grid-template-columns:1fr;}}
</style>
