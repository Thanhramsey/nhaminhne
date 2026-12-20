<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted, watch } from 'vue'
import { api } from '../account/store'
import { today, viDate } from '../calendar/dates'

type Outage = { day: string; start: string; end: string; provider: string; area: string; status: string }
const items = ref<Outage[]>([]), checked = ref(''), query = ref(''), provider = ref(''), page = ref(1)
const loading = ref(true), failed = ref(false)
const controller = new AbortController()
const normalize = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replaceAll('đ','d')
const providers = computed(() => [...new Set(items.value.map(r => r.provider))].sort((a,b) => a.localeCompare(b,'vi')))
const options = computed(() => [{ title: 'Toàn tỉnh Gia Lai', value: '' }, ...providers.value.map(value => ({ title: value, value }))])
const filtered = computed(() => {
  const words = normalize(query.value.trim()).split(/\s+/)
  return items.value.filter(r => (!provider.value || r.provider === provider.value) &&
    words.every(word => normalize(r.area + ' ' + r.provider).includes(word)))
})
const last = computed(() => Math.ceil(filtered.value.length / 6))
watch([provider, query], () => { page.value = 1 })
async function load() {
  loading.value = true; failed.value = false
  try {
    const { data } = await api.get('/outages/gia-lai', { signal: controller.signal })
    items.value = data.items
    checked.value = data.checked
    provider.value = providers.value.find(v => /pleiku/i.test(v)) ?? ''
  } catch { failed.value = true }
  finally { loading.value = false }
}
onMounted(load)
onUnmounted(() => controller.abort())
</script>
<template>
  <div class="outage-schedule">
    <small v-if="loading" role="status">Đang lấy lịch điện Gia Lai…</small>
    <v-alert v-else-if="failed" type="warning" variant="tonal">
      Chưa lấy được lịch. Có thể nguồn chưa đăng lịch mới.
      <v-btn variant="text" @click="load">Thử lại</v-btn>
    </v-alert>
    <template v-else>
      <v-select v-model="provider" label="Khu vực điện lực" :items="options" density="comfortable" />
      <v-text-field v-model="query" label="Tìm đường, thôn hoặc trạm điện" variant="outlined" density="comfortable" hide-details maxlength="100" />
      <small>{{ filtered.length }} lịch · Kiểm tra lúc {{ checked }}</small>
      <p v-if="!filtered.length">Chưa thấy lịch phù hợp. <v-btn variant="text" @click="provider = ''; query = ''">Xem toàn tỉnh</v-btn></p>
      <article v-for="(r,i) in filtered.slice((page-1)*6,page*6)" :key="i">
        <header><strong>{{ r.day === today() ? 'Hôm nay' : viDate(r.day) }}</strong><b>{{ r.start }} – {{ r.end }}</b></header>
        <p>{{ r.area }}</p>
        <small>{{ r.provider }} · {{ r.status }}</small>
      </article>
      <header v-if="last > 1">
        <v-btn variant="text" :disabled="page === 1" @click="page--">Trước</v-btn>
        {{ page }}/{{ last }}
        <v-btn variant="text" :disabled="page === last" @click="page++">Sau</v-btn>
      </header>
    </template>
    <small>Lịch dự kiến từ LichCupDien.org · Giờ Việt Nam. Lịch có thể thay đổi hoặc chưa đầy đủ.</small>
  </div>
</template>
<style scoped>
.outage-schedule { display: grid; gap: 14px; grid-template-columns: minmax(0, 1fr); font-size: 14px; }
header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px; }
article { border-top: 1px solid var(--line); padding-top: 10px; overflow-wrap: anywhere; }
article b { color: var(--accent); background: var(--soft); padding: 4px 8px; border-radius: 6px; }
article p { margin: 6px 0; }
small { color: var(--muted); }
</style>
