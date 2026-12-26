<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import axios from 'axios'
import { VDialog, VCard, VCardText, VCardActions, VSpacer, VFileInput, VSwitch } from 'vuetify/components'
import { mdiFileDocumentOutline, mdiPencilOutline, mdiTrashCanOutline, mdiPlus, mdiRefresh, mdiMagnify, mdiDownloadOutline, mdiEyeOutline, mdiPaperclip, mdiShareVariantOutline } from '@mdi/js'
import { api, useAccount } from '../account/store'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
import UtilityToolbar from '../shared/UtilityToolbar.vue'
import RecordView from '../shared/RecordView.vue'
import { useConfirmation } from '../shared/confirmation'

type DocumentFile = { id: number; mime: string; size: number }
type Paper = {
  id: number
  name: string
  category: string
  expires_on: string | null
  lead_days: number[]
  reminder_time: string
  note: string | null
  version: number
  can_manage: boolean
  shared_family_group_id: number | null
  shared_family_group_name: string | null
  files: DocumentFile[]
}
type ShareOption = { id: number; name: string }
type ExternalShare = { id: number; expires_at: string }

const account = useAccount(), space = account.profile!.active
const base = `/documents/${space.type}/${space.id}`
const rows = ref<Paper[]>([]), page = ref(1), last = ref(1), count = ref(0), query = ref(''), category = ref<string | null>(null), status = ref('all'), serverToday = ref(today())
const shareOptions = ref<ShareOption[]>([])
const open = ref(false), removing = ref<Paper | null>(null), editing = ref<Paper | null>(null), busy = ref(false), error = ref('')
const uploads = ref<File[]>([]), removeFileIds = ref<number[]>([])
const shareTarget = ref<{ row: Paper; file: DocumentFile } | null>(null)
const externalShares = ref<ExternalShare[]>([])
const shareBusy = ref(false), shareError = ref(''), shareNotice = ref('')
const shareListLoaded = ref(false)
const newShare = ref<{ id: number; url: string } | null>(null)
const canShare = typeof navigator.share === 'function'
const confirm = useConfirmation()
const draft = reactive({
  name: '',
  category: 'other',
  expires_on: today() as string | null,
  lead_days: [30, 7, 0],
  reminder_time: '08:00',
  note: '',
  shared_family_group_id: null as number | null,
})
const controller = new AbortController()
onBeforeUnmount(() => controller.abort())
const categories = [
  { title: 'Bảo hiểm', value: 'insurance' },
  { title: 'Đăng kiểm', value: 'inspection' },
  { title: 'Hộ chiếu', value: 'passport' },
  { title: 'Giấy khai sinh', value: 'birth_certificate' },
  { title: 'Giấy tờ khác', value: 'other' },
]
const leadChoices = Array.from({ length: 31 }, (_, i) => ({ title: i === 0 ? 'Đúng ngày' : `Trước ${i} ngày`, value: i }))
const hours = Array.from({ length: 96 }, (_, i) => {
  const time = `${String(Math.floor(i / 4)).padStart(2, '0')}:${String(i % 4 * 15).padStart(2, '0')}`
  return { title: time, value: time }
})
const selectedCategory = computed(() => [{ title: 'Tất cả giấy tờ', value: null }, ...categories])
const shareChoices = computed(() => [
  { title: 'Không chia sẻ', value: null },
  ...shareOptions.value.map(group => ({ title: group.name, value: group.id })),
])
const hasExpiry = computed({
  get: () => draft.expires_on !== null,
  set: (enabled: boolean) => {
    if (enabled && draft.expires_on === null) {
      draft.expires_on = today()
      draft.lead_days = [30, 7, 0]
    } else if (!enabled) {
      draft.expires_on = null
      draft.lead_days = []
    }
  },
})
const expiryDate = computed({
  get: () => draft.expires_on ?? today(),
  set: (value: string) => { draft.expires_on = value },
})
const existingFiles = computed(() => editing.value?.files.filter(file => !removeFileIds.value.includes(file.id)) ?? [])

async function load(n = 1) {
  const { data } = await api.get(base, { params: { q: query.value || undefined, category: category.value || undefined, status: status.value, page: n }, signal: controller.signal })
  rows.value = data.items
  page.value = n
  last.value = data.last_page
  count.value = data.count
  serverToday.value = data.today
  shareOptions.value = data.share_options || []
}

async function run(work: () => Promise<void>) {
  if (busy.value) return
  busy.value = true
  error.value = ''
  try {
    await work()
  } catch (e) {
    if (axios.isCancel(e)) return
    const response = axios.isAxiosError(e) ? e.response : null
    error.value = response?.status === 422 ? (Object.values(response.data.errors || {}).flat().join(' ') || response.data.message)
      : response?.status === 409 ? 'Giấy tờ đã thay đổi. Đóng hộp và tải lại danh sách.'
        : response?.status === 403 || response?.status === 404 ? 'Bạn không còn quyền quản lý hoặc xem giấy tờ này. Hãy tải lại.'
          : 'Chưa hoàn tất thao tác. Hãy tải lại trước khi thử tiếp.'
  } finally {
    busy.value = false
  }
}

function edit(row?: Paper) {
  editing.value = row || null
  uploads.value = []
  removeFileIds.value = []
  Object.assign(draft, row ? {
    name: row.name,
    category: row.category,
    expires_on: row.expires_on,
    lead_days: [...row.lead_days],
    reminder_time: row.reminder_time,
    note: row.note || '',
    shared_family_group_id: row.shared_family_group_id,
  } : {
    name: '',
    category: 'other',
    expires_on: today(),
    lead_days: [30, 7, 0],
    reminder_time: '08:00',
    note: '',
    shared_family_group_id: null,
  })
  error.value = ''
  open.value = true
}

function makeFormData(): FormData {
  const form = new FormData()
  form.append('name', draft.name)
  form.append('category', draft.category)
  form.append('expires_on', draft.expires_on || '')
  form.append('lead_days_json', JSON.stringify(draft.lead_days))
  form.append('reminder_time', draft.reminder_time)
  form.append('note', draft.note)
  if (space.type === 'household') form.append('shared_family_group_id', draft.shared_family_group_id === null ? '' : String(draft.shared_family_group_id))
  if (editing.value) {
    form.append('_method', 'PUT')
    form.append('version', String(editing.value.version))
  }
  for (const file of uploads.value) form.append('files[]', file)
  for (const id of removeFileIds.value) form.append('remove_file_ids[]', String(id))

  return form
}

function save() {
  run(async () => {
    const url = base + (editing.value ? `/${editing.value.id}` : '')
    if (uploads.value.length || removeFileIds.value.length) {
      await api.post(url, makeFormData(), { signal: controller.signal })
    } else {
      await api.request({
        url,
        method: editing.value ? 'put' : 'post',
        data: {
          ...draft,
          lead_days: [...draft.lead_days],
          version: editing.value?.version,
        },
        signal: controller.signal,
      })
    }
    open.value = false
    await load()
  })
}

function remove() {
  run(async () => {
    const row = removing.value!
    await api.delete(base + '/' + row.id, { data: { version: row.version }, signal: controller.signal })
    removing.value = null
    await load()
  })
}

function fileUrl(row: Paper, file: DocumentFile, download = false) {
  return api.getUri({
    url: `${base}/${row.id}/files/${file.id}`,
    params: download ? { download: 1 } : undefined,
  })
}

function fileDescription(file: DocumentFile) {
  const label = file.mime === 'application/pdf' ? 'PDF' : file.mime === 'image/jpeg' ? 'JPG' : 'PNG'
  const size = file.size < 1024 * 1024 ? `${Math.max(1, Math.round(file.size / 1024))} KB` : `${(file.size / (1024 * 1024)).toFixed(1)} MB`

  return `${label} · ${size}`
}

function toggleFileRemoval(id: number) {
  removeFileIds.value = removeFileIds.value.includes(id)
    ? removeFileIds.value.filter(fileId => fileId !== id)
    : [...removeFileIds.value, id]
}

function shareBase() {
  const target = shareTarget.value!
  return `${base}/${target.row.id}/files/${target.file.id}/shares`
}

async function loadShares() {
  shareListLoaded.value = false
  const { data } = await api.get<{ items: ExternalShare[] }>(shareBase(), { signal: controller.signal })
  externalShares.value = data.items
  shareListLoaded.value = true
}

async function runShare(work: () => Promise<void>) {
  if (shareBusy.value) return
  shareBusy.value = true
  shareError.value = shareNotice.value = ''
  try {
    await work()
  } catch (e) {
    if (axios.isCancel(e)) return
    const response = axios.isAxiosError(e) ? e.response : null
    const message = typeof response?.data?.message === 'string' ? response.data.message : ''
    shareError.value = response?.status === 422 ? (response.data.message || 'Không thể tạo thêm link.')
      : response?.status === 403 ? (message.startsWith('Chia sẻ tệp yêu cầu HTTPS') ? message : 'Bạn không có quyền quản lý giấy tờ này.')
      : response?.status === 404 ? 'Không còn quyền quản lý hoặc tệp không còn tồn tại.'
        : 'Chưa xác nhận được thao tác. Tải lại danh sách link trước khi thử lại.'
  } finally {
    shareBusy.value = false
  }
}

function openShares(row: Paper, file: DocumentFile) {
  shareTarget.value = { row, file }
  externalShares.value = []
  shareListLoaded.value = false
  newShare.value = null
  void runShare(loadShares)
}

function closeShares() {
  if (shareBusy.value) return
  shareTarget.value = null
  newShare.value = null
  shareError.value = shareNotice.value = ''
}

function createShare() {
  if (window.location.protocol !== 'https:') {
    shareError.value = 'Cần mở ứng dụng qua HTTPS để tạo link chia sẻ.'
    return
  }
  void runShare(async () => {
    const { data } = await api.post<{ id: number; token: string; expires_at: string }>(shareBase(), {}, { signal: controller.signal })
    const url = new URL('/', window.location.origin)
    url.hash = new URLSearchParams({ document_share: data.token }).toString()
    newShare.value = { id: data.id, url: url.href }
    externalShares.value.unshift({ id: data.id, expires_at: data.expires_at })
  })
}

async function revokeShare(id: number) {
  if (!await confirm('Gỡ', 'Thu hồi link này? Người nhận sẽ không thể mở lại, nhưng vẫn giữ được bản đã tải.')) return
  if (!shareTarget.value) return
  void runShare(async () => {
    await api.delete(`${shareBase()}/${id}`, { signal: controller.signal })
    externalShares.value = externalShares.value.filter(share => share.id !== id)
    if (newShare.value?.id === id) newShare.value = null
    shareNotice.value = 'Đã thu hồi link.'
  })
}

async function copyShare() {
  if (!newShare.value) return
  try {
    await navigator.clipboard.writeText(newShare.value.url)
    shareNotice.value = 'Đã sao chép link.'
    shareError.value = ''
  } catch {
    shareError.value = 'Không sao chép được. Hãy chọn và sao chép link bên dưới.'
  }
}

async function sendShare() {
  if (!newShare.value || !canShare) return
  try {
    await navigator.share({ title: 'Tệp giấy tờ được chia sẻ', url: newShare.value.url })
  } catch (e) {
    if (e instanceof Error && e.name === 'AbortError') return
    shareError.value = 'Không mở được menu chia sẻ. Hãy sao chép link để gửi.'
  }
}

function shareTime(value: string) {
  return new Intl.DateTimeFormat('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh', dateStyle: 'short', timeStyle: 'short' }).format(new Date(value))
}

onMounted(() => run(() => load()))
</script>

<template>
  <div class="documents-view utility-compact">
    <section class="utility-controls-panel">
      <UtilityToolbar class="document-toolbar">
        <form @submit.prevent="run(() => load())">
          <v-text-field v-model.trim="query" label="Tìm giấy tờ" maxlength="100" :disabled="busy" />
          <v-btn type="submit" variant="tonal" color="primary" :icon="mdiMagnify" aria-label="Tìm giấy tờ" title="Tìm giấy tờ" :disabled="busy" />
        </form>
        <div class="actions">
          <v-btn v-if="space.type !== 'family_group' && space.role !== 'viewer'" color="primary" :prepend-icon="mdiPlus" :disabled="busy" @click="edit()">Thêm giấy tờ</v-btn>
          <CompactAction :icon="mdiRefresh" label="Làm mới" :disabled="busy" @click="run(() => load())" />
        </div>
      </UtilityToolbar>
      <UtilityToolbar>
        <div class="utility-toolbar-fields">
          <v-select v-model="category" label="Loại giấy tờ" :items="selectedCategory" :disabled="busy" @update:model-value="run(() => load())" />
          <v-select v-model="status" label="Hạn sử dụng" :items="[{ title: 'Tất cả', value: 'all' }, { title: 'Đến hạn trong 30 ngày', value: 'soon' }, { title: 'Đã hết hạn', value: 'expired' }]" :disabled="busy" @update:model-value="run(() => load())" />
        </div>
      </UtilityToolbar>
      <small v-if="space.type === 'family_group'">Chỉ hiển thị giấy tờ được hộ chia sẻ với đại gia đình này. Bạn chỉ có thể xem hoặc tải tệp.</small>
      <small v-else>{{ space.type === 'personal' ? 'Chỉ mình bạn xem.' : 'Chia sẻ với thành viên trong hộ; giấy tờ chỉ sang đại gia đình khi được chọn chia sẻ.' }} Tệp được lưu riêng tư và kiểm tra quyền khi mở.</small>
    </section>
    <v-alert v-if="error && !open && !removing" type="error" class="my-3">{{ error }}</v-alert>
    <div class="document-pages">
      <small>{{ count }} giấy tờ phù hợp</small>
      <div v-if="last > 1">
        <v-btn variant="text" :disabled="busy || page <= 1" @click="run(() => load(page - 1))">Trước</v-btn>
        <span>{{ page }} / {{ last }}</span>
        <v-btn variant="text" :disabled="busy || page >= last" @click="run(() => load(page + 1))">Sau</v-btn>
      </div>
    </div>
    <p v-if="!rows.length && !busy">Chưa có giấy tờ phù hợp.</p>
    <RecordView preference="documents">
      <div data-records class="document-grid">
        <section v-for="row in rows" :key="row.id" class="document-card">
          <div class="document-heading">
            <v-icon :icon="mdiFileDocumentOutline" color="primary" />
            <div>
              <h3>{{ row.name }}</h3>
              <small>{{ categories.find(c => c.value === row.category)?.title }}</small>
            </div>
            <div v-if="row.can_manage" class="document-actions">
              <v-btn :icon="mdiPencilOutline" variant="text" color="primary" :aria-label="'Sửa ' + row.name" :disabled="busy" @click="edit(row)" />
              <v-btn :icon="mdiTrashCanOutline" variant="text" color="error" :aria-label="'Xóa ' + row.name" :disabled="busy" @click="removing = row; error = ''" />
            </div>
          </div>
          <p v-if="row.expires_on" :class="{ 'text-error': row.expires_on < serverToday }">
            {{ row.expires_on < serverToday ? 'Đã hết hạn' : 'Hết hạn' }} · <strong>{{ viDate(row.expires_on) }}</strong>
          </p>
          <p v-else>Không có hạn sử dụng</p>
          <div v-if="row.lead_days.length" class="document-leads">
            <span v-for="days in row.lead_days" :key="days">{{ days ? `Trước ${days} ngày` : 'Đúng ngày' }}</span>
            <small>{{ row.reminder_time }}</small>
          </div>
          <p v-else class="document-no-reminder">Không nhắc hạn</p>
          <small v-if="space.type === 'household' && row.shared_family_group_name" class="document-share-status">Đã chia sẻ với {{ row.shared_family_group_name }}</small>
          <p v-if="row.note" class="document-note">{{ row.note }}</p>
          <div v-if="row.files.length" class="document-files">
            <strong>Tệp đính kèm</strong>
            <div v-for="file in row.files" :key="file.id" class="document-file">
              <span>{{ fileDescription(file) }}</span>
              <div>
                <a :href="fileUrl(row, file)" target="_blank" rel="noopener noreferrer" :aria-label="'Xem ' + fileDescription(file)">
                  <v-icon :icon="mdiEyeOutline" /> Xem
                </a>
                <a :href="fileUrl(row, file, true)" :aria-label="'Tải xuống ' + fileDescription(file)">
                  <v-icon :icon="mdiDownloadOutline" /> Tải
                </a>
                <v-btn v-if="row.can_manage" type="button" variant="text" color="primary" :prepend-icon="mdiShareVariantOutline" :aria-label="'Chia sẻ ' + fileDescription(file)" :disabled="busy" @click="openShares(row, file)">Chia sẻ</v-btn>
              </div>
            </div>
          </div>
        </section>
      </div>
    </RecordView>
    <v-dialog v-model="open" class="document-dialog" max-width="800" scrollable :persistent="busy">
      <v-card>
        <v-card-text class="document-dialog-content">
          <div class="document-dialog-heading">
            <h2>{{ editing ? 'Sửa giấy tờ' : 'Thêm giấy tờ' }}</h2>
            <p>{{ space.type === 'household' ? 'Mọi thành viên trong hộ đều có thể xem giấy tờ này.' : 'Giấy tờ này chỉ hiển thị trong không gian cá nhân của bạn.' }}</p>
          </div>
          <form id="document-editor" class="document-form" :inert="busy" :aria-busy="busy" @submit.prevent="save">
            <section class="document-form-section" aria-labelledby="document-details-title">
              <h3 id="document-details-title">Thông tin giấy tờ</h3>
              <div class="document-form-grid">
                <v-text-field v-model.trim="draft.name" label="Tên giấy tờ / người sử dụng" maxlength="100" required variant="outlined" hide-details="auto" />
                <v-select v-model="draft.category" :items="categories" label="Loại giấy tờ" variant="outlined" hide-details="auto" />
                <v-text-field v-model="draft.note" class="document-form-wide" label="Ghi chú (không nhập số giấy tờ)" maxlength="500" variant="outlined" hide-details="auto" />
              </div>
            </section>

            <section class="document-form-section" aria-labelledby="document-files-title">
              <div>
                <h3 id="document-files-title">Tệp đính kèm</h3>
                <p class="document-section-hint">PDF, JPG hoặc PNG · Tối đa 5 tệp, 10 MiB mỗi tệp.</p>
              </div>
              <v-file-input v-model="uploads" label="Chọn tệp giấy tờ" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple show-size variant="outlined" prepend-icon="" :prepend-inner-icon="mdiPaperclip" hide-details="auto" />
              <div v-if="editing?.files.length" class="document-existing-files">
                <strong>Tệp đã lưu</strong>
                <div v-for="file in existingFiles" :key="file.id" class="document-file">
                  <span>{{ fileDescription(file) }}</span>
                  <v-btn type="button" variant="text" color="error" :disabled="busy" @click="toggleFileRemoval(file.id)">Gỡ</v-btn>
                </div>
                <div v-for="file in editing.files.filter(item => removeFileIds.includes(item.id))" :key="`removed-${file.id}`" class="document-file text-medium-emphasis">
                  <span>{{ fileDescription(file) }} · sẽ gỡ khi lưu</span>
                  <v-btn type="button" variant="text" :disabled="busy" @click="toggleFileRemoval(file.id)">Hoàn tác</v-btn>
                </div>
              </div>
            </section>

            <section class="document-form-section" aria-labelledby="document-expiry-title">
              <h3 id="document-expiry-title">Hạn sử dụng và nhắc hạn</h3>
              <div class="document-expiry-toggle">
                <v-switch v-model="hasExpiry" label="Giấy tờ có hạn sử dụng" color="primary" inset hide-details />
                <p class="document-section-hint">{{ hasExpiry ? 'Tắt nếu giấy tờ không có hạn sử dụng.' : 'Giấy tờ không có hạn sẽ không tạo lịch nhắc.' }}</p>
              </div>
              <div v-if="hasExpiry" class="document-form-grid">
                <DateField v-model="expiryDate" label="Ngày hết hạn" />
                <v-select v-model="draft.reminder_time" :items="hours" label="Giờ nhắc (Việt Nam)" variant="outlined" hide-details="auto" />
                <v-select v-model="draft.lead_days" class="document-form-wide" :items="leadChoices" label="Nhắc trước (chọn nhiều mốc)" multiple chips closable-chips variant="outlined" hint="Tối đa 8 mốc; bỏ hết để tắt nhắc." persistent-hint />
              </div>
              <p v-if="editing" class="document-section-hint">Đổi hạn hoặc lịch nhắc sẽ đặt lại trạng thái các lời nhắc cũ.</p>
            </section>

            <section v-if="space.type === 'household'" class="document-form-section" aria-labelledby="document-sharing-title">
              <div>
                <h3 id="document-sharing-title">Chia sẻ với đại gia đình</h3>
                <p class="document-section-hint">Mặc định không chia sẻ. Chọn một đại gia đình đã liên kết nếu muốn họ xem giấy tờ này.</p>
              </div>
              <v-select v-model="draft.shared_family_group_id" :items="shareChoices" label="Đại gia đình được xem" variant="outlined" hide-details="auto" />
            </section>
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
          </form>
        </v-card-text>
        <v-card-actions class="document-dialog-actions">
          <v-spacer />
          <v-btn :disabled="busy" @click="open = false">Hủy</v-btn>
          <v-btn type="submit" form="document-editor" color="primary" variant="flat" :loading="busy">Lưu giấy tờ</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
    <v-dialog :model-value="!!shareTarget" max-width="560" scrollable :persistent="shareBusy" @update:model-value="value => { if (!value) closeShares() }">
      <v-card>
        <v-card-text class="document-dialog-content">
          <div class="document-dialog-heading">
            <h2>Chia sẻ tệp ra bên ngoài</h2>
            <p v-if="shareTarget">{{ fileDescription(shareTarget.file) }} · Link có hiệu lực 24 giờ.</p>
          </div>
          <v-alert type="warning" class="mb-4">Bất kỳ ai có link đều có thể xem, tải và chuyển tiếp tệp mà không cần đăng nhập. Thu hồi không xóa được bản đã tải.</v-alert>
          <v-alert v-if="shareError" type="error" class="mb-4">{{ shareError }}</v-alert>
          <v-alert v-if="shareNotice" type="success" class="mb-4">{{ shareNotice }}</v-alert>
          <v-btn color="primary" variant="flat" :loading="shareBusy" :disabled="!shareListLoaded" @click="createShare">Tạo link mới</v-btn>
          <div v-if="newShare" class="external-share-new">
            <v-text-field :model-value="newShare.url" label="Link vừa tạo" readonly variant="outlined" hint="Link chỉ hiện lần này; hãy sao chép hoặc chia sẻ ngay." persistent-hint />
            <div class="external-share-actions">
              <v-btn variant="tonal" color="primary" @click="copyShare">Sao chép link</v-btn>
              <v-btn v-if="canShare" variant="tonal" color="primary" @click="sendShare">Chia sẻ qua ứng dụng</v-btn>
            </div>
          </div>
          <div class="external-share-list">
            <div class="external-share-list-heading">
              <strong>Link chưa hết hạn</strong>
              <v-btn variant="text" :disabled="shareBusy" @click="runShare(loadShares)">Làm mới</v-btn>
            </div>
            <p v-if="shareListLoaded && !externalShares.length && !shareBusy">Chưa có link nào.</p>
            <div v-for="share in externalShares" :key="share.id" class="external-share-row">
              <span>Hết hạn {{ shareTime(share.expires_at) }}</span>
              <v-btn type="button" variant="text" color="error" :disabled="shareBusy" @click="revokeShare(share.id)">Thu hồi</v-btn>
            </div>
          </div>
        </v-card-text>
        <v-card-actions class="document-dialog-actions">
          <v-spacer />
          <v-btn :disabled="shareBusy" @click="closeShares">Đóng</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
    <v-dialog :model-value="!!removing" max-width="460" :persistent="busy" @update:model-value="v => { if (!v) removing = null }">
      <v-card>
        <v-card-text>
          <h2>Xóa giấy tờ?</h2>
          <p>{{ removing?.name }}, các tệp đính kèm và mốc nhắc sẽ bị xóa.</p>
          <v-alert v-if="error" type="error">{{ error }}</v-alert>
        </v-card-text>
        <v-card-actions class="pa-4">
          <v-spacer />
          <v-btn :disabled="busy" @click="removing = null">Hủy</v-btn>
          <v-btn color="error" variant="flat" :loading="busy" @click="remove">Xóa giấy tờ</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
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
.document-no-reminder, .document-share-status { color: var(--muted); font-size: 13px; }
.document-files, .document-existing-files { display: grid; gap: 8px; border-top: 1px solid var(--border); padding-top: 10px; min-width: 0; }
.document-file { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-width: 0; font-size: 13px; }
.document-file > span { overflow-wrap: anywhere; }
.document-file > div { display: flex; flex-wrap: wrap; justify-content: flex-end; align-items: center; gap: 4px 12px; }
.document-file a { display: inline-flex; align-items: center; gap: 4px; min-height: 44px; color: var(--accent); text-decoration: none; }
.document-file a:hover { text-decoration: underline; }
.document-dialog-content { padding: 24px !important; }
.document-dialog-heading { margin-bottom: 24px; }
.document-dialog-heading h2 { font-size: 21px; line-height: 1.35; }
.document-dialog-heading p, .document-section-hint { color: var(--muted, rgba(var(--v-theme-on-surface), .7)); font-size: 13px; line-height: 1.5; margin: 4px 0 0; }
.document-form { display: grid; gap: 24px; }
.document-form-section { display: grid; gap: 14px; min-width: 0; }
.document-form-section + .document-form-section { border-top: 1px solid var(--line, rgba(var(--v-theme-on-surface), .15)); padding-top: 20px; }
.document-form-section h3 { font-size: 15px; line-height: 1.4; margin: 0; }
.document-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; gap: 16px; }
.document-form-wide { grid-column: 1 / -1; }
.document-expiry-toggle { border-radius: 8px; background: var(--soft, rgba(var(--v-theme-primary), .1)); padding: 4px 12px 10px; }
.document-expiry-toggle .document-section-hint { margin: 0 0 0 8px; }
.document-dialog-actions { padding: 12px 24px 20px; border-top: 1px solid var(--line, rgba(var(--v-theme-on-surface), .15)); }
.document-dialog-actions .v-btn { min-height: 44px; }
.external-share-new { display: grid; gap: 12px; margin-top: 16px; }
.external-share-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.external-share-list { border-top: 1px solid var(--line, rgba(var(--v-theme-on-surface), .15)); margin-top: 20px; padding-top: 12px; }
.external-share-list-heading, .external-share-row { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.external-share-list p, .external-share-row { font-size: 13px; }
.document-note { color: var(--muted); white-space: pre-wrap; font-size: 13px; }
@media(max-width: 599px) {
  .document-dialog-content { padding: 20px 16px !important; }
  .document-dialog-heading { margin-bottom: 20px; }
  .document-dialog-heading h2 { font-size: 19px; }
  .document-form { gap: 20px; }
  .document-form-section + .document-form-section { padding-top: 16px; }
  .document-form-grid { grid-template-columns: minmax(0, 1fr); gap: 14px; }
  .document-form-wide { grid-column: auto; }
  .document-dialog-actions { padding: 10px 16px calc(12px + env(safe-area-inset-bottom)); }
  .documents-view :deep(.document-toolbar) { grid-template-columns: minmax(0, 1fr); }
  .documents-view :deep(.document-toolbar > .actions) { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%; }
  .documents-view :deep(.document-toolbar > .actions > .v-btn:only-child) { grid-column: 1 / -1; }
}
</style>
