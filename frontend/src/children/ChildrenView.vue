<script setup lang="ts">
import HistoryControls from "../shared/HistoryControls.vue"
import { mdiPencilOutline, mdiTrashCanOutline, mdiChevronDown } from '@mdi/js'
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from '../shared/UtilityToolbar.vue'
import RecordView from '../shared/RecordView.vue'
import { ref, computed, onMounted, onUnmounted, watch, defineAsyncComponent } from 'vue'
import { VDialog, VTextarea, VFileInput, VCard, VCardActions, VExpandTransition } from 'vuetify/components'
import axios from 'axios'
import BiggerPicture from '@twistedandy/bigger-picture'
import '@twistedandy/bigger-picture/css'
import { api, useAccount } from '../account/store'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
type Child = {
  id: number
  name: string
  birth_on: string
  note: string | null
  version: number
  can_manage: boolean
  can_edit_records: boolean
  editor_ids: number[]
  shared_household_id: number | null
  shared_household_name: string | null
  shared_family_group_id: number | null
  shared_family_group_name: string | null
  linked_account_user_id: number | null
  linked_account_avatar_url: string | null
  is_linked_account: boolean
}
type Photo = { id: number; url: string; mime: string }
type Entry = {
  photos: Photo[]
  id: number
  kind: string
  status: string
  recorded_on: string
  title: string
  height_cm: string | null
  weight_kg: string | null
  note: string | null
}
const props = defineProps<{ initialSelection?: { childId: number; date: string; title: string } }>()
let initialSelectionHandled = false
const account = useAccount(),
  children = ref<Child[]>([]),
  child = ref<Child>(),
  rows = ref<Entry[]>([]),
  page = ref(1),
  last = ref(1),
  busy = ref(false),
  loaded = ref(false),
  error = ref(''),
  notice = ref('')
const filterYear = ref<number | null>(null)
const filterMonth = ref<number | null>(null)
const journalQuery = ref('')
const filterKind = ref<string | null>(null)
const recordCount = ref(0)
const expandedRecords = ref<number[]>([])
const JournalExportDialog = defineAsyncComponent(() => import('./JournalExportDialog.vue'))
const exportChild = ref<Child | null>(null)
const timelineTop = ref<HTMLElement>()
const sortOrder = ref('desc')
const periods = ref<{ year: number; month: number; count: number }[]>([])
const yearChoices = computed(() => [...new Set(periods.value.map((p) => p.year))].sort((a, b) => b - a))
const selectedPhotos = ref<File[]>([])
const removedPhotos = ref<number[]>([])
const previewUrls = ref<string[]>([])
let photoGallery: ReturnType<typeof BiggerPicture> | null = null
onMounted(() => { photoGallery = BiggerPicture({ dialog: true }) })
function openPhoto(entry: Entry, element: HTMLAnchorElement) {
  if (!photoGallery) return
  const anchors = Array.from(element.closest('.child-record')?.querySelectorAll<HTMLAnchorElement>('[data-child-media]') ?? [])
  const items = entry.photos.map((photo, index) => {
    const downloadUrl = photo.url + (photo.url.includes('?') ? '&' : '?') + 'download=1'
    const item: {
      link: string
      type: 'image' | 'video'
      width: number
      height: number
      element?: HTMLAnchorElement
      thumb?: HTMLImageElement
      download: string
      alt: string
    } = {
      link: photo.url,
      type: isVideo(photo.mime) ? 'video' : 'image',
      width: 1600,
      height: 1200,
      element: anchors[index],
      download: downloadUrl,
      alt: 'Ảnh hoặc video nhật ký của bé',
    }
    const image = anchors[index]?.querySelector('img')
    if (image) {
      item.thumb = image
      item.width = image.naturalWidth || item.width
      item.height = image.naturalHeight || item.height
    }
    return item
  })
  photoGallery.open({
    items,
    current: element,
    imageSize: 'fit',
    maxZoom: 4,
    thumbs: items.length > 1,
    download: true,
    onOpen: (container, item) => {
      if (item.type === 'image' && ((item.width ?? 0) > container.clientWidth || (item.height ?? 0) > container.clientHeight))
        item.zoom = true
    },
    labels: { close: 'Đóng', download: 'Tải xuống', prev: 'Trước', next: 'Tiếp', thumb: 'Mở tệp', gallery: 'Nhật ký của bé' },
  })
}
const uploadProgress = ref('')
const contentSaved = ref(false)
const mediaLimits = ref({ image_bytes: 20 * 1024 * 1024, video_bytes: 100 * 1024 * 1024 })
const uploadIds = new WeakMap<File, string>()
const isVideo = (mime: string) => mime.startsWith('video/')
const fileLimit = (file: File) => isVideo(file.type) ? mediaLimits.value.video_bytes : mediaLimits.value.image_bytes
function mediaValidationMessage() {
  const mb = (bytes: number) => Math.floor(bytes / 1024 / 1024)
  return `Chọn ảnh JPEG/PNG/WebP tối đa ${mb(mediaLimits.value.image_bytes)} MB hoặc video MP4/WebM/MOV tối đa ${mb(mediaLimits.value.video_bytes)} MB mỗi tệp.`
}
const retainedPhotos = computed(() => (editingRecord.value?.photos ?? []).filter((p) => !removedPhotos.value.includes(p.id)))
watch(selectedPhotos, (files) => {
  previewUrls.value.forEach((url) => URL.revokeObjectURL(url))
  previewUrls.value = files.map((file) => URL.createObjectURL(file))
})
const active = account.profile!.active
const context =
  active.type === 'household'
    ? { household: active.id }
    : active.type === 'family_group'
      ? { family_group: active.id }
      : {}
const households = ref<
  {
    id: number
    name: string
    members: { user_id: number; name: string; role: string }[]
  }[]
>([])
const familyGroups = ref<{ id: number; name: string }[]>([])
const linkAccounts = ref<{ user_id: number; name: string; username?: string }[]>([])
const linkSearch = ref('')
const editorIds = ref<number[]>([])
const sharingMembers = computed(
  () =>
    households.value.find((h) => h.id === sharedHousehold.value)?.members ?? [],
)
function setEditor(id: number, value: string) {
  editorIds.value = editorIds.value.filter((x) => x !== id)
  if (value === 'editor') editorIds.value.push(id)
}
function sharingLabel(profile: Child) {
  if (active.type === 'family_group') return '👪 Đại gia đình'
  const spaces = [
    profile.shared_household_name ? '🏠 ' + profile.shared_household_name : '',
    profile.shared_family_group_name ? '👪 ' + profile.shared_family_group_name : '',
  ].filter(Boolean)
  if (spaces.length) return spaces.join(' · ')
  return profile.is_linked_account ? '🔐 Liên kết tài khoản bé' : '🔒 Chỉ mình tôi'
}
function roleLabel(profile: Child) {
  if (active.type === 'family_group') return 'Chỉ xem'
  if (profile.is_linked_account) return 'Tài khoản của bé · Chỉ xem'
  if (profile.can_manage) return 'Bạn quản lý'
  if (profile.can_edit_records) return 'Cùng cập nhật'
  return 'Chỉ xem'
}
const sharedHousehold = ref<number | null>(null)
const sharedFamilyGroup = ref<number | null>(null)
const linkedAccountUserId = ref<number | null>(null)
const open = ref(false),
  mode = ref<'profile' | 'record' | 'delete'>('profile'),
  editingChild = ref<Child>(),
  editingRecord = ref<Entry>(),
  name = ref(''),
  birth = ref(today()),
  note = ref(''),
  kind = ref('milestone'),
  status = ref('done'),
  date = ref(today()),
  title = ref(''),
  height = ref(''),
  weight = ref(''),
  confirmation = ref('')
watch(open, (value) => { if (!value) selectedPhotos.value = [] })
const kinds = [
  { value: 'milestone', title: '🌟 Cột mốc' },
  { value: 'growth', title: '📏 Chiều cao / cân nặng' },
  { value: 'school', title: '🎒 Lịch học' },
  { value: 'vaccine', title: '💉 Lịch tiêm tự nhập' },
  { value: 'memory', title: '💛 Kỷ niệm' },
  { value: 'outing', title: '🌳 Đi chơi / du lịch' },
  { value: 'birthday', title: '🎂 Sinh nhật' },
  { value: 'daily', title: '🏡 Sinh hoạt hằng ngày' },
  { value: 'other', title: '📝 Khác' },
]
const controller = new AbortController(),
  signal = controller.signal
onUnmounted(() => {
  controller.abort()
  photoGallery?.close()
  previewUrls.value.forEach((url) => URL.revokeObjectURL(url))
})
async function list() {
  const { data } = await api.get('/children', { params: context, signal })
  children.value = data.items
  households.value = data.households
  familyGroups.value = data.family_groups ?? []
  linkAccounts.value = data.link_accounts ?? []
  mediaLimits.value = data.media_limits ?? mediaLimits.value
  loaded.value = true
}
async function detail(id: number, n = 1) {
  const { data } = await api.get('/children/' + id + '/records', {
    params: { ...context, page: n, q: journalQuery.value || undefined, kind: filterKind.value, year: filterYear.value, month: filterMonth.value, order: sortOrder.value },
    signal,
  })
  child.value = data.child
  rows.value = data.items
  recordCount.value = data.count
  expandedRecords.value = []
  periods.value = data.periods ?? []
  page.value = n
  last.value = data.last_page
}
async function run(work: () => Promise<void>) {
  if (busy.value) return
  busy.value = true
  error.value = notice.value = ''
  try {
    await work()
  } catch (e) {
    if (signal.aborted) return
    const code = axios.isAxiosError(e) ? e.response?.status : 0
    if (code === 401 || code === 419) {
      account.$reset()
      return
    }
    if (code === 403 || code === 404) {
      child.value = undefined
      rows.value = []
      children.value = []
      open.value = false
    }
    error.value =
      code === 409
        ? 'Hồ sơ đã thay đổi. Làm mới rồi mở lại biểu mẫu.'
        : code === 503
          ? 'Chưa tải hoặc lưu được hồ sơ bé. Hãy làm mới danh sách; nếu lỗi tiếp tục, liên hệ người quản lý ứng dụng.'
        : code === 413
          ? 'Tệp vượt giới hạn tải lên của máy chủ. Hãy giảm dung lượng tệp.'
        : code === 422
          ? mode.value === 'record'
            ? 'Kiểm tra ngày, trạng thái, số đo. ' + mediaValidationMessage()
            : 'Kiểm tra tên, ngày sinh và quyền chia sẻ. Không đổi ngày sinh khi đã có nhật ký.'
          : 'Không cập nhật được hồ sơ. Kiểm tra kết nối và quyền.'
    if (code === 422 && mode.value === 'profile' && axios.isAxiosError(e) && !e.response?.data?.errors && e.response?.data?.message)
      error.value = e.response.data.message
    if (contentSaved.value && mode.value === 'record') {
      error.value = 'Nội dung nhật ký đã lưu. Còn tệp chưa tải xong; các tệp còn lại được giữ để bạn bấm Lưu thử lại. ' + error.value
    }
  } finally {
    busy.value = false
  }
}
function load() {
  run(async () => {
    await list()
    if (!initialSelectionHandled && props.initialSelection) {
      initialSelectionHandled = true
      const target = props.initialSelection
      if (children.value.some((c) => c.id === target.childId)) {
        filterYear.value = Number(target.date.slice(0, 4))
        filterMonth.value = Number(target.date.slice(5, 7))
        journalQuery.value = target.title
        await detail(target.childId)
        return
      }
    }
    if (child.value && children.value.some((c) => c.id === child.value!.id))
      await detail(child.value.id)
    else {
      child.value = undefined
      rows.value = []
    }
  })
}
function pick(id: number, n = 1) {
  if (id !== child.value?.id) {
    filterYear.value = filterMonth.value = null
    filterKind.value = null
    journalQuery.value = ''
    photoGallery?.close()
  }
  run(async () => {
    await detail(id, n)
    if (n !== 1) timelineTop.value?.scrollIntoView({ block: 'start' })
  })
}
function profile(r?: Child) {
  if (!loaded.value || busy.value) return
  linkSearch.value = ''
  mode.value = 'profile'
  editingChild.value = r
  name.value = r?.name ?? ''
  birth.value = r?.birth_on ?? today()
  note.value = r?.note ?? ''
  sharedHousehold.value = r
    ? r.shared_household_id
    : active.type === 'household'
      ? active.id
      : null
  sharedFamilyGroup.value = r?.shared_family_group_id ?? null
  linkedAccountUserId.value = r?.linked_account_user_id ?? null
  editorIds.value = r?.editor_ids.slice() ?? []
  error.value = ''
  open.value = true
}
function record(r?: Entry) {
  contentSaved.value = false
  mode.value = 'record'
  editingRecord.value = r
  selectedPhotos.value = []
  removedPhotos.value = []
  kind.value = r?.kind ?? 'milestone'
  status.value = r?.status ?? 'done'
  date.value = r?.recorded_on ?? today()
  title.value = r?.title ?? ''
  height.value = r?.height_cm ?? ''
  weight.value = r?.weight_kg ?? ''
  note.value = r?.note ?? ''
  error.value = ''
  open.value = true
}
function askDelete() {
  mode.value = 'delete'
  confirmation.value = ''
  error.value = ''
  open.value = true
}
function save() {
  run(async () => {
    if (mode.value === 'profile') {
      const r = editingChild.value
      await api.request({
        method: r ? 'put' : 'post',
        url: '/children' + (r ? '/' + r.id : ''),
        data: {
          name: name.value,
          birth_on: birth.value,
          shared_household_id: sharedHousehold.value,
          shared_family_group_id: sharedFamilyGroup.value,
          linked_account_user_id: linkedAccountUserId.value,
          editor_ids: editorIds.value,
          note: note.value,
          version: r?.version,
        },
        params: context,
        signal,
      })
      await list()
      if (r && child.value?.id === r.id) {
        if (children.value.some((c) => c.id === r.id)) await detail(r.id)
        else {
          child.value = undefined
          rows.value = []
        }
      }
    } else if (mode.value === 'delete') {
      await api.delete('/children/' + child.value!.id, {
        data: {
          version: child.value!.version,
          confirmation: confirmation.value,
        },
        params: context,
        signal,
      })
      child.value = undefined
      rows.value = []
      await list()
    } else {
      const r = editingRecord.value
      const files = selectedPhotos.value
      if (files.some((file) => !['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm', 'video/quicktime'].includes(file.type) || file.size > fileLimit(file))) {
        error.value = mediaValidationMessage()
        return
      }
      const body = new FormData()
      if (r) body.append('_method', 'PUT')
      const fields = {
        version: child.value!.version,
        kind: kind.value,
        status: ['school', 'vaccine'].includes(kind.value) ? status.value : 'done',
        recorded_on: date.value,
        title: title.value,
        height_cm: kind.value === 'growth' ? height.value : '',
        weight_kg: kind.value === 'growth' ? weight.value : '',
        note: note.value,
      }
      Object.entries(fields).forEach(([key, value]) => body.append(key, String(value)))
      removedPhotos.value.forEach((id) => body.append('remove_photo_ids[]', String(id)))
      const saved = await api.request<{ record_id: number; version: number }>({
        method: 'post',
        url:
          '/children/' + child.value!.id + '/records' + (r ? '/' + r.id : ''),
        data: body,
        params: context,
        signal,
      })
      child.value!.version = saved.data.version
      contentSaved.value = true
      editingRecord.value = {
        id: saved.data.record_id, photos: retainedPhotos.value,
        kind: kind.value, status: fields.status, recorded_on: date.value,
        title: title.value, height_cm: height.value || null, weight_kg: weight.value || null, note: note.value,
      }
      removedPhotos.value = []
      let uploaded = 0
      try {
        for (const file of files) {
          uploadProgress.value = `${uploaded + 1}/${files.length}`
          let requestId = uploadIds.get(file)
          if (!requestId) {
            requestId = crypto.randomUUID()
            uploadIds.set(file, requestId)
          }
          const media = new FormData()
          media.append('media', file)
          media.append('version', String(child.value!.version))
          media.append('request_id', requestId)
          const result = await api.post<{ version: number; photo: Photo }>(`/children/${child.value!.id}/records/${saved.data.record_id}/media`, media, {
            params: context, signal, timeout: 300000,
          })
          child.value!.version = result.data.version
          if (!editingRecord.value.photos.some((photo) => photo.id === result.data.photo.id)) {
            editingRecord.value.photos.push(result.data.photo)
          }
          uploaded++
        }
      } catch (e) {
        selectedPhotos.value = files.slice(uploaded)
        try {
          await detail(child.value!.id)
          editingRecord.value = rows.value.find((entry) => entry.id === saved.data.record_id) ?? editingRecord.value
        } catch { /* Preserve pending files and record identity for manual retry. */ }
        throw e
      } finally {
        uploadProgress.value = ''
      }
      selectedPhotos.value = []
      contentSaved.value = false
      await detail(child.value!.id)
      await list()
    }
    open.value = false
    notice.value = 'Đã cập nhật sổ của bé.'
  })
}
function removeRecord(r: Entry) {
  if (!confirm('Xóa vĩnh viễn mục nhật ký này?')) return
  run(async () => {
    await api.delete('/children/' + child.value!.id + '/records/' + r.id, {
      data: { version: child.value!.version },
      params: context,
      signal,
    })
    await detail(child.value!.id)
    await list()
  })
}
load()
</script>
<template>
  <div class="children-module utility-compact">
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p v-if="busy || notice" class="children-status" role="status">
      {{ busy ? 'Đang cập nhật…' : notice }}
    </p>
    <UtilityToolbar>
      <div class="actions">
        <v-btn
          v-if="active.type !== 'family_group' && (active.type === 'personal' || active.role !== 'viewer')"
          color="primary"
          :disabled="busy || !loaded"
          @click="profile()"
          >Thêm hồ sơ bé</v-btn
        ><v-btn :disabled="busy" @click="load()">Làm mới</v-btn>
      </div>
    </UtilityToolbar>
    <div class="children-layout" :class="{ 'has-child': !!child }">
      <section>
        <h2 class="children-section-title">
          <span>Hồ sơ bé</span>
          <span class="children-count">{{ children.length }}</span>
        </h2>
        <p v-if="!children.length" class="children-empty">
          🧸 Thêm hồ sơ bằng tên gọi ở nhà để bắt đầu.
        </p>
        <RecordView preference="children">
          <div data-records class="children-list">
            <button
              v-for="r in children"
              :key="r.id"
              :aria-pressed="child?.id === r.id"
              :disabled="busy"
              @click="pick(r.id)"
            >
              <img
                v-if="r.linked_account_avatar_url"
                class="children-card-avatar"
                :src="r.linked_account_avatar_url"
                alt=""
              />
              <span v-else class="children-card-icon" aria-hidden="true">🧸</span>
              <span class="children-card-copy">
                <strong>{{ r.name }}</strong>
                <span class="children-card-date">Sinh {{ viDate(r.birth_on) }}</span>
                <small class="children-card-access"
                  >{{ sharingLabel(r) }} · {{ roleLabel(r) }}</small
                >
              </span>
              <span class="children-card-arrow" aria-hidden="true">›</span>
            </button>
          </div>
        </RecordView>
      </section>
      <section v-if="child" class="child-detail utility-controls-panel">
        <JournalExportDialog v-if="exportChild" :child="exportChild" :context="context" @close="exportChild = null" />
        <h2 class="child-detail-title">
          <img
            v-if="child.linked_account_avatar_url"
            class="child-detail-avatar"
            :src="child.linked_account_avatar_url"
            alt=""
          />
          {{ child.name }}
        </h2>
        <UtilityHelp><p class="child-detail-meta">
          Sinh {{ viDate(child.birth_on)
          }}{{ child.note ? ' · ' + child.note : '' }}
        </p></UtilityHelp>
        <div v-if="child.can_edit_records && active.type !== 'family_group'" class="actions">
          <v-btn color="primary" :disabled="busy" @click="record()"
            aria-label="Thêm nhật ký"
            >Thêm nhật ký</v-btn
          ><v-btn
            v-if="child.can_manage"
            :disabled="busy"
            @click="profile(child)"
            aria-label="Sửa hồ sơ"
            >Sửa hồ sơ</v-btn
          ><v-btn
            color="error"
            variant="text"
            :disabled="busy"
            v-if="child.can_manage"
            @click="askDelete()"
            aria-label="Xóa hồ sơ bé"
            >Xóa hồ sơ</v-btn
          >
        </div>
        <div ref="timelineTop" class="child-journal-top"></div>
        <div class="d-flex justify-end my-3"><v-btn variant="tonal" color="primary" :disabled="busy" @click="exportChild = child">Xuất nhật ký PDF</v-btn></div>
        <HistoryControls v-model:query="journalQuery" :page="page" :last="last" :count="recordCount" :busy="busy" label="Tìm tiêu đề, ghi chú nhật ký" @search="pick(child.id)" @page="pick(child.id, $event)" />
        <UtilityToolbar><div class="utility-toolbar-fields child-journal-filters">
          <v-select v-model="filterKind" label="Nhóm nhật ký" :disabled="busy" :items="[{ title: 'Tất cả nhóm', value: null }, ...kinds]" @update:model-value="pick(child.id)" hide-details />
          <v-select v-model="filterYear" label="Năm" :disabled="busy" :items="[{ title: 'Tất cả năm', value: null }, ...yearChoices.map((y) => ({ title: String(y), value: y }))]" @update:model-value="pick(child.id)" hide-details />
          <v-select v-model="filterMonth" label="Tháng" :disabled="busy" :items="[{ title: 'Tất cả tháng', value: null }, ...Array.from({ length: 12 }, (_, i) => ({ title: 'Tháng ' + (i + 1), value: i + 1 }))]" @update:model-value="pick(child.id)" hide-details />
          <v-select v-model="sortOrder" label="Thứ tự" :disabled="busy" :items="[{ title: 'Mới nhất trước', value: 'desc' }, { title: 'Từ khi bé còn nhỏ', value: 'asc' }]" @update:model-value="pick(child.id)" hide-details />
        </div></UtilityToolbar>
        <p v-if="!rows.length">Không có nhật ký phù hợp với bộ lọc.</p>
        <div class="child-timeline">
        <template v-for="(r, index) in rows" :key="r.id">
        <h3 v-if="index === 0 || rows[index - 1]?.recorded_on.slice(0, 7) !== r.recorded_on.slice(0, 7)" class="child-timeline-month">Tháng {{ Number(r.recorded_on.slice(5, 7)) }} · {{ r.recorded_on.slice(0, 4) }}</h3>
        <article class="child-record-shell">
        <div class="child-record" :class="{ 'is-expanded': expandedRecords.includes(r.id) }">
          <button type="button" class="child-record-summary" :aria-expanded="expandedRecords.includes(r.id)" :aria-controls="'child-record-body-' + r.id" @click="expandedRecords = expandedRecords.includes(r.id) ? expandedRecords.filter(id => id !== r.id) : [...expandedRecords, r.id]">
            <time :datetime="r.recorded_on">{{ viDate(r.recorded_on) }}</time>
            <span class="child-record-copy"><strong>{{ r.title }}</strong><small>{{ kinds.find((k) => k.value === r.kind)?.title }}<span v-if="r.status === 'planned'"> · Dự kiến</span><span v-if="r.photos?.length"> · {{ r.photos.length }} ảnh/video</span></small></span>
            <span class="child-record-chevron" aria-hidden="true"><v-icon :icon="mdiChevronDown" size="22" /></span>
          </button>
          <v-expand-transition>
          <div v-if="expandedRecords.includes(r.id)" :id="'child-record-body-' + r.id" class="child-record-body">
          <p v-if="r.height_cm || r.weight_kg">
            {{ r.height_cm ? r.height_cm + ' cm' : ''
            }}{{ r.weight_kg ? ' · ' + r.weight_kg + ' kg' : '' }}
          </p>
          <p v-if="r.note">{{ r.note }}</p>
          <div v-if="r.photos?.length" class="child-photo-grid">
            <a
              v-for="photo in r.photos"
              :key="photo.id"
              class="child-media-thumb"
              :data-child-media="photo.id"
              :href="photo.url"
              :aria-label="(isVideo(photo.mime) ? 'Xem video nhật ký ' : 'Xem ảnh nhật ký ') + r.title"
              @click.prevent="openPhoto(r, $event.currentTarget as HTMLAnchorElement)"
            >
              <video v-if="isVideo(photo.mime)" :src="photo.url" muted playsinline preload="none" />
              <img v-else :src="photo.url" :alt="r.title" loading="lazy" />
              <span v-if="isVideo(photo.mime)" class="child-video-play" aria-hidden="true">▶</span>
            </a>
          </div>
          </div>
          </v-expand-transition>
        </div>
          <div v-if="child.can_edit_records && active.type !== 'family_group'" class="child-inline-actions">
            <v-btn
              icon
              variant="text"
              color="primary"
              :disabled="busy"
              :aria-label="'Sửa nhật ký ' + r.title"
              @click="record(r)"
              ><v-icon :icon="mdiPencilOutline" size="18" /></v-btn
            ><v-btn
              icon
              variant="text"
              color="error"
              :disabled="busy"
              :aria-label="'Xóa nhật ký ' + r.title"
              @click="removeRecord(r)"
              ><v-icon :icon="mdiTrashCanOutline" size="18" /></v-btn
            >
          </div>
        </article>
        </template>
        </div>
        <div v-if="last > 1" class="actions">
          <v-btn
            :disabled="busy || page === 1"
            @click="pick(child.id, page - 1)"
            >Trước</v-btn
          >{{ page }}/{{ last
          }}<v-btn
            :disabled="busy || page === last"
            @click="pick(child.id, page + 1)"
            >Sau</v-btn
          >
        </div>
      </section>
    </div>
    <v-dialog
      v-model="open"
      class="child-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Biểu mẫu của bé"
      ><section>
        <h2>
          {{
            mode === 'delete'
              ? 'Xóa hồ sơ và nhật ký'
              : mode === 'profile'
                ? 'Hồ sơ của bé'
                : 'Nhật ký của bé'
          }}
        </h2>
        <p>
          {{
            mode === 'profile'
              ? 'Chọn hộ/đại gia đình được xem hồ sơ và liên kết tài khoản của bé.'
              : child?.shared_household_name
                ? '🏠 Chia sẻ với ' + child.shared_household_name
                : '🔒 Riêng tư trong tài khoản này.'
          }}
        </p>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <template v-if="mode === 'profile'"
              ><v-text-field
                label="Tên gọi của bé"
                v-model.trim="name"
                required
                maxlength="100" /><DateField
                label="Ngày sinh của bé"
                v-model="birth"
                :latest="today()" />
              <v-select
                label="Chia sẻ với một hộ"
                v-model="sharedHousehold"
                @update:model-value="editorIds = []"
                :items="[
                  { title: 'Không chia sẻ hộ', value: null },
                  ...households.map((h) => ({
                    title: '🏠 ' + h.name,
                    value: h.id,
                  })),
                ]"
                hint="Chia sẻ hồ sơ và nhật ký với thành viên hộ; người tạo vẫn quản lý hồ sơ."
                persistent-hint />
              <v-select
                label="Chia sẻ với đại gia đình"
                v-model="sharedFamilyGroup"
                :items="[
                  { title: '🔒 Không chia sẻ', value: null },
                  ...familyGroups.map((f) => ({
                    title: '👪 ' + f.name,
                    value: f.id,
                  })),
                ]"
                hint="Thành viên đại gia đình chỉ xem hồ sơ và nhật ký."
                persistent-hint
              />
              <v-text-field v-model="linkSearch" label="Tìm tài khoản theo tên hoặc tên đăng nhập" clearable density="compact" hide-details="auto" />
              <v-select
                label="Liên kết tài khoản của bé"
                v-model="linkedAccountUserId"
                :items="[
                  { title: 'Chưa liên kết tài khoản', value: null },
                  ...(linkedAccountUserId && !linkAccounts.some(u => u.user_id === linkedAccountUserId) ? [{ title: 'Tài khoản đang liên kết (không khả dụng)', value: linkedAccountUserId }] : []),
                  ...linkAccounts.filter((u) => u.user_id === linkedAccountUserId || !linkSearch || (u.name + ' ' + (u.username || '')).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').toLowerCase().includes(linkSearch.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').toLowerCase())).map((u) => ({
                    title: u.name + (u.username ? ' · @' + u.username : ''),
                    value: u.user_id,
                  })),
                ]"
                hint="Tài khoản được liên kết xem hồ sơ và nhật ký của bé ở mọi không gian. Bố mẹ vẫn quản lý nội dung; avatar lấy từ tài khoản này."
                persistent-hint
              />
              <div v-if="sharedHousehold" class="child-access-options">
                <h3>Ai cùng ghi nhật ký bé?</h3>
                <p>
                  Thành viên hộ vẫn được xem. Chọn người được thêm, sửa và xóa
                  nhật ký; vai trò Chỉ xem của hộ không được cấp quyền cập nhật.
                </p>
                <v-select
                  v-for="m in sharingMembers"
                  :key="m.user_id"
                  :label="'Quyền của ' + m.name"
                  :model-value="
                    editorIds.includes(m.user_id) ? 'editor' : 'viewer'
                  "
                  :items="[
                    { title: 'Chỉ xem', value: 'viewer' },
                    {
                      title: 'Cùng cập nhật',
                      value: 'editor',
                      props: { disabled: m.role === 'viewer' },
                    },
                  ]"
                  @update:model-value="setEditor(m.user_id, $event)"
                />
              </div>
              <v-textarea
                label="Ghi chú hồ sơ bé"
                v-model.trim="note"
                maxlength="240"
                rows="2"
            /></template>
            <template v-else-if="mode === 'record'"
              ><v-select
                label="Nhóm nhật ký bé"
                v-model="kind"
                :items="kinds" /><v-text-field
                label="Tiêu đề nhật ký bé"
                :hint="!editingRecord ? 'Nếu hồ sơ chia sẻ với đại gia đình, nhật ký mới sẽ báo cho các thành viên khác.' : undefined"
                :persistent-hint="!editingRecord"
                v-model.trim="title"
                required
                maxlength="100" /><DateField
                label="Ngày nhật ký bé"
                v-model="date"
                :earliest="child?.birth_on" /><v-select
                v-if="kind === 'school' || kind === 'vaccine'"
                label="Trạng thái nhật ký bé"
                v-model="status"
                :items="[
                  { title: 'Dự kiến', value: 'planned' },
                  { title: 'Đã ghi nhận', value: 'done' },
                ]" />
              <div v-if="kind === 'growth'" class="child-pair">
                <v-text-field
                  label="Chiều cao (cm)"
                  v-model.trim="height"
                  inputmode="decimal"
                  hint="Dùng dấu chấm, tối đa 1 số lẻ"
                  persistent-hint
                /><v-text-field
                  label="Cân nặng (kg)"
                  v-model.trim="weight"
                  inputmode="decimal"
                  hint="Dùng dấu chấm, tối đa 3 số lẻ"
                  persistent-hint
                />
              </div>
              <v-textarea
                label="Ghi chú nhật ký bé"
                v-model.trim="note"
                maxlength="500"
                rows="3"
              />
              <v-file-input v-model="selectedPhotos" label="Thêm ảnh / video nhật ký" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime,.mov" multiple show-size clearable :hint="mediaValidationMessage() + ' Có thể thêm nhiều tệp và bổ sung về sau; tải lần lượt từng tệp.'" persistent-hint />
              <p v-if="uploadProgress" role="status">Đang tải tệp {{ uploadProgress }}…</p>
              <div class="child-photo-grid child-photo-editor">
                <div v-for="photo in retainedPhotos" :key="photo.id">
                  <video v-if="isVideo(photo.mime)" :src="photo.url" controls playsinline preload="metadata" />
                  <img v-else :src="photo.url" alt="Ảnh nhật ký hiện có" />
                  <v-btn variant="text" color="error" @click="removedPhotos.push(photo.id)">Gỡ tệp</v-btn>
                </div>
                <div v-for="(url, index) in previewUrls" :key="url">
                  <video v-if="isVideo(selectedPhotos[index]?.type ?? '')" :src="url" controls playsinline preload="metadata" />
                  <img v-else :src="url" alt="Ảnh mới chọn" />
                  <v-btn variant="text" @click="selectedPhotos = selectedPhotos.filter((_, i) => i !== index)">Bỏ chọn</v-btn>
                </div>
              </div>
            </template>
            <template v-else
              ><p>
                Xóa vĩnh viễn hồ sơ và toàn bộ nhật ký, số đo, lịch học/lịch
                tiêm của {{ child?.name }}. Không có thùng rác.
              </p>
              <v-text-field
                label="Nhập lại tên bé để xóa"
                v-model="confirmation"
                required
                maxlength="100"
            /></template>
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn
                type="submit"
                :color="mode === 'delete' ? 'error' : 'primary'"
                >{{
                  mode === 'delete' ? 'Xóa vĩnh viễn hồ sơ' : 'Lưu sổ của bé'
                }}</v-btn><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section></v-dialog
    >
  </div>
</template>
<style>
.child-history-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px; margin: 24px 0; }
.child-timeline { border-left: 2px solid var(--line); margin-left: 8px; padding-left: 22px; }
.child-timeline-month { color: var(--accent); margin: 24px 0 6px; }
.child-timeline .child-record { position: relative; }
.child-timeline .child-record::before { content: ''; position: absolute; left: -29px; top: 25px; width: 12px; height: 12px; border-radius: 50%; background: var(--accent); border: 2px solid var(--card); }
.child-photo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(130px, 100%), 1fr)); gap: 10px; margin: 14px 0; }
.child-photo-grid img { width: 100%; height: 150px; object-fit: cover; border-radius: 8px; display: block; }
.child-media-thumb { position: relative; display: block; min-width: 0; border-radius: 8px; overflow: hidden; background: #101c24; }
.child-media-thumb img, .child-media-thumb video { width: 100%; height: 150px; object-fit: cover; display: block; }
.child-media-thumb:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
.child-video-play { position: absolute; inset: 0; display: grid; place-items: center; color: #fff; font-size: 28px; text-shadow: 0 2px 8px #000; background: #0002; pointer-events: none; }

.children-toolbar {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  padding: 0;
  margin-bottom: 14px;
}
.children-toolbar .actions {
  margin: 0;
}
.children-status {
  margin: 0 0 12px !important;
  color: var(--muted);
  font-size: 14px;
}
.children-section-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.children-count {
  display: grid;
  min-width: 28px;
  height: 28px;
  place-items: center;
  padding: 0 8px;
  border-radius: 99px;
  background: var(--soft);
  color: var(--accent);
  font-size: 13px;
}
.children-empty {
  padding: 14px 16px;
  border: 1px dashed var(--line);
  border-radius: 9px;
  background: var(--shade);
  color: var(--muted);
}
.children-module p {
  margin: 12px 0;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}
.children-layout {
  display: grid;
  gap: 16px;
  grid-template-columns: minmax(0, 1fr);
}
.children-layout > section {
  margin: 0;
  min-width: 0;
}
.children-list {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(auto-fill, minmax(min(280px, 100%), 360px));
  align-content: start;
  justify-content: start;
}
.children-list button {
  display: grid;
  grid-template-columns: 46px minmax(0, 1fr) 16px;
  align-items: center;
  gap: 12px;
  min-height: 98px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: linear-gradient(135deg, var(--card), var(--soft));
  text-align: left;
  transition:
    transform 140ms ease,
    border-color 140ms ease,
    box-shadow 140ms ease;
}
.children-card-icon {
  display: grid;
  width: 46px;
  height: 46px;
  place-items: center;
  border-radius: 13px;
  background: var(--soft);
  font-size: 25px;
}
.children-card-avatar {
  width: 46px;
  height: 46px;
  border: 1px solid var(--line);
  border-radius: 13px;
  object-fit: cover;
}
.children-card-copy {
  display: grid;
  gap: 5px;
  min-width: 0;
}
.children-card-copy strong,
.children-card-date,
.children-card-access {
  overflow-wrap: anywhere;
}
.children-card-date {
  color: var(--muted);
  font-size: 13px;
}
.children-card-access {
  color: var(--muted);
  font-size: 12px;
}
.children-card-arrow {
  color: var(--accent);
  font-size: 26px;
  line-height: 1;
}
.children-list button:hover {
  transform: translateY(-2px);
  border-color: var(--accent);
  box-shadow: 0 5px 16px #14354812;
}
.children-list button[aria-pressed='true'] {
  border-color: var(--accent);
  box-shadow: inset 0 0 0 1px var(--accent);
}
.child-detail-title {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-left: 12px;
  border-left: 4px solid var(--accent);
}
.child-detail-avatar {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  object-fit: cover;
}
.child-detail-meta {
  color: var(--muted);
}
.child-detail > .actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  margin: 18px 0 22px;
}
.child-detail > .utility-toolbar {
  margin: 0 0 22px;
}
.child-detail > .utility-toolbar .utility-toolbar-fields {
  gap: 12px;
}
.child-detail > .child-timeline {
  margin-top: 18px;
}
.child-record {
  padding: 0;
  border-bottom: 1px solid var(--line);
}
.child-record-shell { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px; border-bottom: 1px solid var(--line); margin: 0; padding: 0; }
.child-record-shell > .child-record { min-width: 0; border-bottom: 0; }
.child-inline-actions { display: flex; align-items: flex-start; padding-top: 6px; }
.child-inline-actions .v-btn { width: 44px; height: 44px; }
.child-journal-top { scroll-margin-top: 88px; }
.child-journal-nav, .child-page-buttons { display: flex; align-items: center; gap: 10px; }
.child-journal-nav { justify-content: space-between; color: var(--muted); font-size: 13px; flex-wrap: wrap; }
.child-record-summary { display: flex; align-items: center; gap: 16px; padding: 14px 0; cursor: pointer; width: 100%; border: 0; background: transparent; color: inherit; font: inherit; text-align: left; }
.child-record-summary::-webkit-details-marker { display: none; }
.child-record-summary:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }
.child-record-summary time { font-size: 13px; color: var(--muted); flex: 0 0 86px; }
.child-record-copy { display: grid; gap: 4px; min-width: 0; flex: 1; overflow-wrap: anywhere; }
.child-record-copy small { color: var(--muted); font-size: 12px; }
.child-record-chevron { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 36px; height: 36px; border-radius: 50%; color: var(--accent); background: #167c680c; transition: background-color 180ms ease, box-shadow 180ms ease; }
.child-record-chevron .v-icon { transition: transform 220ms ease; }
.child-record-summary:hover .child-record-chevron, .child-record-summary:focus-visible .child-record-chevron { background: #167c6820; box-shadow: 0 0 0 3px #167c6808; }
.child-record.is-expanded .child-record-chevron { background: #167c681a; }
.child-record.is-expanded .child-record-chevron .v-icon { transform: rotate(180deg); }
.child-record-body { padding: 0 0 16px; }
@media (prefers-reduced-motion: reduce) {
  .child-record-chevron, .child-record-chevron .v-icon, .child-record-body { transition: none !important; }
}
@media (max-width: 599px) {
  .child-detail .child-journal-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .child-detail .child-journal-filters > .v-input:first-child { grid-column: 1 / -1; }
  .child-record-summary { gap: 10px; align-items: flex-start; }
  .child-record-summary time { flex-basis: 72px; font-size: 12px; }
  .child-record-copy strong { font-size: 14px; }
}
.child-record h3 {
  margin: 12px 0;
}
.child-dialog.v-dialog > .v-overlay__content {
  width: min(960px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.child-dialog section {
  margin: 0;
  overflow: auto;
}
.child-dialog fieldset {
  display: grid;
  gap: 14px;
  border: 0;
  min-width: 0;
}
.child-access-options {
  display: grid;
  gap: 12px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--shade);
}
.child-access-options h3,
.child-access-options p {
  margin: 0;
}
.child-access-options > .v-input {
  margin: 0;
}
.child-pair {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1fr);
}
@media (min-width: 960px) {
  .children-layout.has-child {
    grid-template-columns: minmax(320px, 0.38fr) minmax(0, 1.62fr);
  }
  .children-layout.has-child > section {
    padding: 20px;
  }
  .child-pair {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
