<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import axios from 'axios'
import { VDialog, VCard, VCardText, VCardActions, VSpacer } from 'vuetify/components'
import { mdiFileDocumentOutline, mdiPencilOutline, mdiTrashCanOutline, mdiPlus, mdiRefresh, mdiMagnify } from '@mdi/js'
import { api, useAccount } from '../account/store'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
import UtilityToolbar from '../shared/UtilityToolbar.vue'
import RecordView from '../shared/RecordView.vue'
type Paper = { id: number; name: string; category: string; expires_on: string; lead_days: number[]; reminder_time: string; note: string | null; version: number; can_manage: boolean }
const account = useAccount(), space = account.profile!.active
const base = `/documents/${space.type}/${space.id}`
const rows = ref<Paper[]>([]), page = ref(1), last = ref(1), count = ref(0), query = ref(''), category = ref<string | null>(null), status = ref('all'), serverToday = ref(today())
const open = ref(false), removing = ref<Paper | null>(null), editing = ref<Paper | null>(null), busy = ref(false), error = ref('')
const draft = reactive({ name: '', category: 'insurance', expires_on: today(), lead_days: [30, 7, 0], reminder_time: '08:00', note: '' })
const controller = new AbortController()
onBeforeUnmount(() => controller.abort())
const categories = [{ title: 'Bảo hiểm', value: 'insurance' }, { title: 'Đăng kiểm', value: 'inspection' }, { title: 'Hộ chiếu', value: 'passport' }, { title: 'Giấy tờ khác', value: 'other' }]
const leadChoices = Array.from({ length: 31 }, (_, i) => ({ title: i === 0 ? 'Đúng ngày' : `Trước ${i} ngày`, value: i }))
const hours = Array.from({ length: 96 }, (_, i) => { const time = `${String(Math.floor(i / 4)).padStart(2, '0')}:${String(i % 4 * 15).padStart(2, '0')}`; return { title: time, value: time } })
const selectedCategory = computed(() => [{ title: 'Tất cả giấy tờ', value: null }, ...categories])
async function load(n = 1) {
  const { data } = await api.get(base, { params: { q: query.value || undefined, category: category.value || undefined, status: status.value, page: n }, signal: controller.signal })
  rows.value = data.items; page.value = n; last.value = data.last_page; count.value = data.count; serverToday.value = data.today
}
async function run(work: () => Promise<void>) {
  if (busy.value) return
  busy.value = true; error.value = ''
  try { await work() } catch (e) {
    if (axios.isCancel(e)) return
    const response = axios.isAxiosError(e) ? e.response : null
    error.value = response?.status === 422 ? (Object.values(response.data.errors || {}).flat().join(' ') || response.data.message)
      : response?.status === 409 ? 'Giấy tờ đã thay đổi. Đóng hộp và tải lại danh sách.'
      : response?.status === 403 || response?.status === 404 ? 'Bạn không còn quyền quản lý giấy tờ này. Hãy tải lại.'
      : 'Chưa hoàn tất thao tác. Hãy tải lại trước khi thử tiếp.'
  } finally { busy.value = false }
}
function edit(row?: Paper) {
  editing.value = row || null
  Object.assign(draft, row ? { name: row.name, category: row.category, expires_on: row.expires_on, lead_days: [...row.lead_days], reminder_time: row.reminder_time, note: row.note || '' } : { name: '', category: 'insurance', expires_on: today(), lead_days: [30, 7, 0], reminder_time: '08:00', note: '' })
  error.value = ''; open.value = true
}
function save() { run(async () => { await api.request({ url: base + (editing.value ? '/' + editing.value.id : ''), method: editing.value ? 'put' : 'post', data: { ...draft, lead_days: [...draft.lead_days], version: editing.value?.version }, signal: controller.signal }); open.value = false; await load() }) }
function remove() { run(async () => { const row = removing.value!; await api.delete(base + '/' + row.id, { data: { version: row.version }, signal: controller.signal }); removing.value = null; await load() }) }
onMounted(() => run(() => load()))
</script>
<template>
  <div class="documents-view utility-compact">
    <section class="utility-controls-panel">
      <UtilityToolbar class="document-toolbar"><form @submit.prevent="run(() => load())"><v-text-field v-model.trim="query" label="Tìm giấy tờ" maxlength="100" :disabled="busy" /><v-btn type="submit" variant="tonal" color="primary" :icon="mdiMagnify" aria-label="Tìm giấy tờ" title="Tìm giấy tờ" :disabled="busy" /></form><div class="actions"><v-btn v-if="space.role !== 'viewer'" color="primary" :prepend-icon="mdiPlus" :disabled="busy" @click="edit()">Thêm giấy tờ</v-btn><CompactAction :icon="mdiRefresh" label="Làm mới" :disabled="busy" @click="run(() => load())" /></div></UtilityToolbar>
      <UtilityToolbar><div class="utility-toolbar-fields"><v-select v-model="category" label="Loại giấy tờ" :items="selectedCategory" :disabled="busy" @update:model-value="run(() => load())" /><v-select v-model="status" label="Hạn sử dụng" :items="[{ title: 'Tất cả', value: 'all' }, { title: 'Đến hạn trong 30 ngày', value: 'soon' }, { title: 'Đã hết hạn', value: 'expired' }]" :disabled="busy" @update:model-value="run(() => load())" /></div></UtilityToolbar>
      <small>{{ space.type === 'personal' ? 'Chỉ mình bạn xem.' : 'Chia sẻ với thành viên trong hộ.' }} Nhắc lúc đã chọn theo giờ Việt Nam; thông báo điện thoại cần bật Push trên thiết bị.</small>
    </section>
    <v-alert v-if="error && !open && !removing" type="error" class="my-3">{{ error }}</v-alert>
    <div class="document-pages"><small>{{ count }} giấy tờ phù hợp</small><div v-if="last > 1"><v-btn variant="text" :disabled="busy || page <= 1" @click="run(() => load(page - 1))">Trước</v-btn><span>{{ page }} / {{ last }}</span><v-btn variant="text" :disabled="busy || page >= last" @click="run(() => load(page + 1))">Sau</v-btn></div></div>
    <p v-if="!rows.length && !busy">Chưa có giấy tờ phù hợp.</p>
    <RecordView preference="documents"><div data-records class="document-grid"><section v-for="row in rows" :key="row.id" class="document-card">
      <div class="document-heading"><v-icon :icon="mdiFileDocumentOutline" color="primary" /><div><h3>{{ row.name }}</h3><small>{{ categories.find(c => c.value === row.category)?.title }}</small></div><div v-if="row.can_manage" class="document-actions"><v-btn :icon="mdiPencilOutline" variant="text" color="primary" :aria-label="'Sửa ' + row.name" :disabled="busy" @click="edit(row)" /><v-btn :icon="mdiTrashCanOutline" variant="text" color="error" :aria-label="'Xóa ' + row.name" :disabled="busy" @click="removing = row; error = ''" /></div></div>
      <p :class="{ 'text-error': row.expires_on < serverToday }">{{ row.expires_on < serverToday ? 'Đã hết hạn' : 'Hết hạn' }} · <strong>{{ viDate(row.expires_on) }}</strong></p>
      <div class="document-leads"><span v-for="days in row.lead_days" :key="days">{{ days ? `Trước ${days} ngày` : 'Đúng ngày' }}</span><small>{{ row.lead_days.length ? row.reminder_time : 'Không nhắc' }}</small></div>
      <p v-if="row.note" class="document-note">{{ row.note }}</p>
    </section></div></RecordView>
    <v-dialog v-model="open" max-width="960" scrollable :persistent="busy"><v-card><v-card-text><h2 class="mb-5">{{ editing ? 'Sửa giấy tờ' : 'Thêm giấy tờ' }}</h2><form id="document-editor" class="document-form" :inert="busy" :aria-busy="busy" @submit.prevent="save"><v-text-field v-model.trim="draft.name" label="Tên giấy tờ / người sử dụng" maxlength="100" required variant="outlined" hide-details="auto" /><v-select v-model="draft.category" :items="categories" label="Loại giấy tờ" variant="outlined" hide-details="auto" /><DateField v-model="draft.expires_on" label="Ngày hết hạn" /><v-select v-model="draft.lead_days" :items="leadChoices" label="Nhắc trước (chọn nhiều mốc)" multiple chips closable-chips variant="outlined" hint="Tối đa 8 mốc, bỏ hết để tắt nhắc." persistent-hint /><v-select v-model="draft.reminder_time" :items="hours" label="Giờ nhắc (Việt Nam)" variant="outlined" hide-details="auto" /><v-text-field v-model="draft.note" label="Ghi chú (không cần nhập số giấy tờ)" maxlength="500" variant="outlined" hide-details="auto" /><v-alert v-if="editing" type="info" variant="tonal">Đổi ngày, giờ hoặc mốc nhắc sẽ đặt lại trạng thái nhắc của giấy tờ cho mọi người trong không gian.</v-alert><v-alert v-if="error" type="error">{{ error }}</v-alert></form></v-card-text><v-card-actions class="pa-4"><v-spacer /><v-btn :disabled="busy" @click="open = false">Hủy</v-btn><v-btn type="submit" form="document-editor" color="primary" variant="flat" :loading="busy">Lưu giấy tờ</v-btn></v-card-actions></v-card></v-dialog>
    <v-dialog :model-value="!!removing" max-width="460" :persistent="busy" @update:model-value="v => { if (!v) removing = null }"><v-card><v-card-text><h2>Xóa giấy tờ?</h2><p>{{ removing?.name }} và các mốc nhắc đi kèm sẽ bị xóa.</p><v-alert v-if="error" type="error">{{ error }}</v-alert></v-card-text><v-card-actions class="pa-4"><v-spacer /><v-btn :disabled="busy" @click="removing = null">Hủy</v-btn><v-btn color="error" variant="flat" :loading="busy" @click="remove">Xóa giấy tờ</v-btn></v-card-actions></v-card></v-dialog>
  </div>
</template>
<style scoped>
.document-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(320px, 100%), 1fr)); gap: 12px; }
.documents-view :deep(.document-toolbar) { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 8px 12px; }
.documents-view :deep(.document-toolbar form) { display: flex; flex-wrap: nowrap; align-items: center; gap: 8px; }
.documents-view :deep(.document-toolbar form .v-input) { flex: 1 1 0; }
.documents-view :deep(.document-toolbar .v-btn) { min-height: 44px; height: 44px; }
.documents-view :deep(.document-toolbar form > .v-btn) { width: 44px; flex: 0 0 44px; border-radius: 7px; }
.documents-view :deep(.document-toolbar > .actions) { margin: 0; gap: 8px; }
.document-pages { display: flex; justify-content: space-between; align-items: center; margin: 12px 0; gap: 8px; }
.document-card { margin: 0; padding: 16px; min-width: 0; }
.documents-view .document-grid > .document-card { gap: 10px; padding: 16px; }
.document-card > p { margin: 0; }
.document-heading { display: flex; align-items: center; gap: 10px; }
.document-heading > div:first-of-type { min-width: 0; flex: 1; }
.document-heading h3 { margin: 0; font-size: 15px; overflow-wrap: anywhere; }
.document-heading small { color: var(--muted); }
.document-actions { display: flex; margin-left: auto; }
.document-actions .v-btn { width: 44px; height: 44px; }
.document-leads { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 12px; }
.document-leads span { background: var(--soft); color: var(--accent); border-radius: 6px; padding: 4px 8px; }
.document-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px 16px; padding-top: 8px; }
.document-form .v-alert { grid-column: 1 / -1; }
.document-note { color: var(--muted); white-space: pre-wrap; font-size: 13px; }
@media(max-width: 599px) { .document-form { grid-template-columns: minmax(0, 1fr); gap: 20px; } }
@media(max-width: 599px) {
  .documents-view :deep(.document-toolbar) { grid-template-columns: minmax(0, 1fr); }
  .documents-view :deep(.document-toolbar > .actions) { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%; }
  .documents-view :deep(.document-toolbar > .actions > .v-btn:only-child) { grid-column: 1 / -1; }
}
</style>
