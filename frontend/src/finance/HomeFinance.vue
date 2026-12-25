<script setup lang="ts">
import { computed, ref, watch, onBeforeUnmount } from 'vue'
import { mdiArrowDownLeft, mdiArrowUpRight, mdiRefresh, mdiWalletOutline } from '@mdi/js'
import axios from 'axios'
import { api } from '../account/store'
import { money } from './ledger'
type Totals = { enabled: true; today: string; month_from: string; income_today: string; expense_today: string; income_yesterday: string; expense_yesterday: string; income_month: string; expense_month: string }
const props = defineProps<{ scope: 'personal' | 'household'; spaceId: number; day: string; name: string; writable: boolean }>()
defineEmits<{ open: []; add: [] }>()
const data = ref<Totals | { enabled: false }>(), busy = ref(false), error = ref('')
let controller: AbortController | undefined
const totals = computed(() => data.value?.enabled ? data.value : undefined)
function comparison(kind: 'income' | 'expense') {
  const row = totals.value
  if (!row) return ''
  const current = BigInt(row[`${kind}_today`]), previous = BigInt(row[`${kind}_yesterday`]), delta = current - previous
  if (!delta) return 'Bằng hôm qua'
  const amount = delta < 0n ? -delta : delta
  const ratio = previous > 0n ? amount * 100n / previous : null
  const percent = ratio === null ? '' : ratio === 0n ? ' (dưới 1%)' : ` (${ratio}%)`
  return `${delta > 0n ? 'Tăng' : 'Giảm'} ${money(amount)}${percent} so với hôm qua`
}
async function load() {
  controller?.abort()
  const request = controller = new AbortController()
  data.value = undefined; busy.value = true; error.value = ''
  try {
    const response = await api.get<Totals | { enabled: false }>(`/finance/${props.scope}/${props.spaceId}/home-summary`, { signal: request.signal })
    if (controller === request) data.value = response.data
  } catch (e) { if (!axios.isCancel(e) && controller === request) error.value = 'Chưa tải được tổng quan thu chi. Hãy thử lại.' }
  finally { if (controller === request) busy.value = false }
}
watch(() => [props.scope, props.spaceId, props.day], load, { immediate: true })
onBeforeUnmount(() => controller?.abort())
</script>
<template>
  <div class="home-finance">
    <div class="finance-context"><small>{{ name }}</small><v-btn :icon="mdiRefresh" variant="text" size="small" aria-label="Làm mới tổng quan thu chi" :disabled="busy" @click="load" /></div>
    <p v-if="busy" role="status">Đang lấy số liệu…</p>
    <p v-else-if="error" role="alert">{{ error }}</p>
    <template v-else-if="totals">
      <div class="finance-today">
        <article><span><v-icon :icon="mdiArrowDownLeft" size="18" /> Thu hôm nay</span><strong class="income">{{ money(totals.income_today) }}</strong><small>{{ comparison('income') }}</small></article>
        <article><span><v-icon :icon="mdiArrowUpRight" size="18" /> Chi hôm nay</span><strong class="expense">{{ money(totals.expense_today) }}</strong><small>{{ comparison('expense') }}</small></article>
      </div>
      <div class="finance-month"><div><small>Đã chi từ đầu tháng {{ Number(totals.today.slice(5, 7)) }}</small><strong>{{ money(totals.expense_month) }}</strong></div><div><small>Thu từ đầu tháng</small><b>{{ money(totals.income_month) }}</b></div></div>
      <p class="finance-note">Tính đến {{ totals.today.split('-').reverse().join('/') }} · Chỉ các khoản đã ghi, không tính chuyển ví.</p>
    </template>
    <p v-else-if="data && !data.enabled">Sổ Thu chi chưa được bật. Mở Thu chi để thiết lập.</p>
    <div class="finance-home-actions"><v-btn variant="tonal" color="primary" :prepend-icon="mdiWalletOutline" @click="$emit('open')">Mở thu chi</v-btn><v-btn v-if="totals && writable" color="primary" @click="$emit('add')">Ghi giao dịch</v-btn></div>
  </div>
</template>
<style scoped>
.finance-context { display:flex; align-items:center; justify-content:space-between; gap:8px; color:var(--muted); }.finance-context small { overflow-wrap:anywhere; }
.finance-today { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
.finance-today article { display:grid; gap:7px; min-width:0; margin:0; padding:13px; background:var(--shade); border-radius:12px; }
.finance-today article > span { display:flex; align-items:center; gap:5px; font-size:12px; }.finance-today strong { font-size:clamp(17px,2vw,24px); overflow-wrap:anywhere; }
.finance-today small,.finance-note { font-size:11px; color:var(--muted); line-height:1.6; }.income { color:var(--finance-income); }.expense { color:rgb(var(--v-theme-error)); }
.finance-month { display:flex; flex-wrap:wrap; gap:14px; padding:14px; margin-top:12px; border-radius:12px; background:var(--soft); }.finance-month > div { display:grid; gap:5px; flex:1 1 140px; min-width:0; }.finance-month small { font-size:12px; color:var(--muted); }.finance-month strong { font-size:22px; color:var(--accent); }.finance-month :is(strong,b) { overflow-wrap:anywhere; }
.finance-home-actions { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:8px; }.finance-note { margin:10px 0; }
@media(max-width:380px) { .finance-today { gap:6px; }.finance-today article { padding:9px; }.finance-home-actions .v-btn { flex:1; font-size:12px; padding-inline:8px; } }
</style>
