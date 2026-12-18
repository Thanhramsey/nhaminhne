<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import axios from 'axios'
import { VDialog, VCard, VCardText, VCardActions, VCheckbox, VProgressLinear, VSpacer } from 'vuetify/components'
import { mdiDownload, mdiFilePdfBox, mdiShareVariant } from '@mdi/js'
import { api } from '../account/store'
import DateField from '../calendar/DateField.vue'
import { today } from '../calendar/dates'
import type { ExportData } from './journalPdf'
const props = defineProps<{ child: { id: number; name: string }; context: { household?: number; family_group?: number } }>()
const emit = defineEmits<{ close: [] }>()
const mode = ref('year'), year = ref(Number(today().slice(0, 4))), from = ref(today().slice(0, 4) + '-01-01'), to = ref(today()), images = ref(true)
const busy = ref(false), error = ref(''), progress = ref(''), url = ref(''), pdf = ref<Blob | null>(null)
const filename = ref('nhat-ky-be.pdf')
const years = Array.from({ length: Number(today().slice(0, 4)) - 1999 }, (_, i) => Number(today().slice(0, 4)) - i)
const controller = new AbortController()
const range = computed(() => mode.value === 'year' ? { from: `${year.value}-01-01`, to: `${year.value}-12-31` } : { from: from.value, to: to.value })
function clear() { if (url.value) URL.revokeObjectURL(url.value); url.value = ''; pdf.value = null }
watch([mode, year, from, to, images], () => { clear(); progress.value = ''; error.value = '' })
onBeforeUnmount(() => { controller.abort(); clear() })
async function generate() {
  if (busy.value) return
  clear(); error.value = ''; busy.value = true; progress.value = 'Đang lấy nhật ký…'
  const params = { ...props.context, ...range.value, images: images.value ? 1 : 0 }
  try {
    if (!params.from || !params.to || params.from > params.to) throw new Error('Chọn khoảng ngày hợp lệ.')
    const path = `/children/${props.child.id}/export`
    const { data } = await api.get<ExportData>(path, { params, signal: controller.signal })
    if (!data.items.length) throw new Error('Không có nhật ký trong khoảng ngày đã chọn.')
    const { createJournalPdf } = await import('./journalPdf')
    const blob = await createJournalPdf(data, params.from, params.to, controller.signal, text => { progress.value = text })
    // Recheck membership and profile version after asynchronous media loading/rendering.
    progress.value = 'Đang kiểm tra quyền xem và phiên bản nhật ký…'
    const final = await api.get<ExportData>(path, { params, signal: controller.signal })
    if (final.data.version !== data.version) throw new Error('Nhật ký vừa thay đổi. Hãy tạo lại PDF để lấy dữ liệu mới nhất.')
    filename.value = `nhat-ky-be-${params.from}-${params.to}.pdf`
    pdf.value = blob; url.value = URL.createObjectURL(blob)
    progress.value = `Đã tạo PDF gồm ${data.items.length} nhật ký.`
  } catch (e) {
    if (axios.isCancel(e) || controller.signal.aborted) return
    error.value = axios.isAxiosError(e) ? (e.response?.status === 422 ? e.response.data.message : 'Chưa tải đủ dữ liệu hoặc quyền xem đã thay đổi. Hãy thử lại.') : e instanceof Error ? e.message : 'Chưa tạo được PDF.'
  } finally { busy.value = false }
}
async function share() {
  if (!pdf.value) return
  const file = new File([pdf.value], filename.value, { type: 'application/pdf' })
  try { if (navigator.canShare?.({ files: [file] })) await navigator.share({ files: [file], title: 'Nhật ký lớn khôn' }); else error.value = 'Thiết bị chưa hỗ trợ chia sẻ tệp. Chọn Tải PDF hoặc Mở / in.' } catch (e) { if (e instanceof Error && e.name !== 'AbortError') error.value = 'Chưa chia sẻ được tệp. Bạn có thể tải PDF về máy.' }
}
</script>
<template>
  <v-dialog :model-value="true" max-width="640" scrollable @update:model-value="v => { if (!v) emit('close') }"><v-card><v-card-text>
    <h2 class="mb-2"><v-icon :icon="mdiFilePdfBox" color="primary" /> Xuất nhật ký thành PDF</h2><p class="mb-5">{{ child.name }}</p>
    <div class="export-fields"><v-select v-model="mode" label="Khoảng xuất" :items="[{ title: 'Theo năm', value: 'year' }, { title: 'Khoảng ngày', value: 'range' }]" :disabled="busy" variant="outlined" hide-details="auto" />
      <v-select v-if="mode === 'year'" v-model="year" :items="years" label="Năm" :disabled="busy" variant="outlined" hide-details="auto" />
      <template v-else><DateField v-model="from" label="Từ ngày" :disabled="busy" /><DateField v-model="to" label="Đến ngày" :disabled="busy" /></template>
      <v-checkbox v-model="images" label="Kèm hình ảnh nhật ký" :disabled="busy" hide-details />
    </div>
    <p class="export-hint">Tối đa 600 nhật ký và 200 ảnh mỗi lần. Video được ghi số lượng trong PDF; xem video tại nhật ký gốc. PDF có thể chứa thông tin riêng tư của bé.</p>
    <v-progress-linear v-if="busy" indeterminate color="primary" class="my-4" /><p role="status" class="export-hint">{{ progress }}</p><v-alert v-if="error" type="error" class="my-3">{{ error }}</v-alert>
    <div v-if="url" class="export-downloads"><v-btn :href="url" :download="filename" color="primary" variant="flat" :prepend-icon="mdiDownload">Tải PDF</v-btn><v-btn :href="url" target="_blank" rel="noopener">Mở / in</v-btn><v-btn :prepend-icon="mdiShareVariant" @click="share">Chia sẻ</v-btn></div>
  </v-card-text><v-card-actions class="pa-4"><v-btn @click="emit('close')">{{ busy ? 'Hủy tạo PDF' : 'Đóng' }}</v-btn><v-spacer /><v-btn color="primary" variant="tonal" :loading="busy" @click="generate">{{ url ? 'Tạo lại PDF' : 'Tạo PDF' }}</v-btn></v-card-actions></v-card></v-dialog>
</template>
<style scoped>
.export-fields { display: grid; gap: 20px; }
.export-hint { color: var(--muted); font-size: 13px; line-height: 1.6; }
.export-downloads { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px; }
</style>
