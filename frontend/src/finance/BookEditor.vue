<script setup lang="ts">
import { ref, computed, onBeforeUnmount } from 'vue'
import { VCheckbox, VProgressLinear } from 'vuetify/components'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
import { money, kinds, type Kind, type Entry, type Report, type Category, type WalletMeta } from './ledger'
import { useConfirmation } from '../shared/confirmation'
import { suggestExpense } from './expenseSuggestion'
import VoiceEntry from './VoiceEntry.vue'
import type { spokenEntry } from './spokenEntry'
import ImageSourcePicker from '../shared/ImageSourcePicker.vue'
import { receiptImage } from './receiptImage'
import { mdiClose } from '@mdi/js'
import { useAccount } from '../account/store'
import { isTransactionVideo, stageTransactionVideo, type PendingMedia } from './transactionVideo'

const ask = useConfirmation()
const props = defineProps<{
  mode: 'wallet' | 'category' | 'entry' | 'budget'
  report: Report
  entry?: Entry
  duplicate?: Entry
  category?: Category
  wallet?: WalletMeta
  busy: boolean
  error: string
  space: string
}>()
const emit = defineEmits<{
  save: [method: 'post' | 'put', path: string, data: object, day?: string]
  close: []
}>()
const e = props.entry
const pendingPhotos = ref<PendingMedia[]>([]), removedPhotos = ref<number[]>([])
const retainedPhotos = computed(() => (e?.photos ?? []).filter(photo => !removedPhotos.value.includes(photo.id)))
const preparingPhotos = ref(false), photoError = ref('')
const uploadingVideo = ref(false), videoProgress = ref(0)
const activeSpace = useAccount().profile!.active
const mediaBase = `/finance/${activeSpace.type}/${activeSpace.id}`
let videoController: AbortController | undefined
let alive = true
onBeforeUnmount(() => { alive = false; videoController?.abort(); for (const photo of pendingPhotos.value) URL.revokeObjectURL(photo.url) })
async function addPhotos(files: File[]) {
  if (props.busy || preparingPhotos.value || uploadingVideo.value) return
  preparingPhotos.value = true; photoError.value = ''
  for (const file of files) {
    if (!alive) break
    if (pendingPhotos.value.length + retainedPhotos.value.length >= 6) { photoError.value = 'Mỗi giao dịch tối đa 6 ảnh/video.'; break }
    try {
      const video = isTransactionVideo(file)
      if (video && (!props.report.media_limits?.part_bytes || !file.size || file.size > props.report.media_limits.video_bytes)) throw new Error('Video tối đa 100 MB. Nếu chưa chọn được, tải lại sổ để cập nhật cấu hình.')
      const normalized = video ? file : await receiptImage(file)
      if (!alive) break
      pendingPhotos.value.push({ file: normalized, url: URL.createObjectURL(normalized), uploadId: crypto.randomUUID(), offset: 0 })
    } catch (error) { photoError.value = error instanceof Error ? error.message : 'Không đọc được ảnh. Hãy chọn JPEG/PNG/WebP.' }
  }
  preparingPhotos.value = false
}
function removePending(index: number) { URL.revokeObjectURL(pendingPhotos.value[index].url); pendingPhotos.value.splice(index, 1) }
const seed = e ?? props.duplicate
const editCategory = props.category
const editWallet = props.wallet
const title = {
  wallet: editWallet ? 'Sửa ví' : 'Thêm ví',
  category: editCategory ? 'Sửa danh mục' : 'Thêm danh mục',
  entry: e ? 'Sửa giao dịch' : props.duplicate ? 'Nhân bản giao dịch' : 'Ghi nhanh',
  budget: 'Ngân sách tháng',
}
const name = ref(editCategory?.name ?? editWallet?.name ?? ''),
  walletType = ref(editWallet?.kind ?? 'cash'),
  kind = ref<Kind>(editCategory?.kind ?? seed?.kind ?? 'expense')
const activeWallet = (id?: number | null) => props.report.wallets.find(w => w.id === id)?.id
const wallet = ref(props.duplicate ? activeWallet(seed?.wallet_id) : e?.wallet_id ?? props.report.wallets[0]?.id)
const target = ref(props.duplicate ? activeWallet(seed?.to_wallet_id) ?? null : e?.to_wallet_id)
const categories = computed(() =>
  props.report.categories.filter((c) => c.kind === kind.value),
)
const chosen = ref(props.duplicate ? categories.value.find(c => c.id === seed?.category_id)?.id : e?.category_id ?? categories.value[0]?.id)
const manual = ref(false)
const note = ref(seed?.note ?? ''),
  day = ref(e?.occurred_on ?? today()),
  monthly = ref(false)
const suggestion = computed(() => props.mode === 'entry' && kind.value === 'expense' && !manual.value &&
  (!seed || note.value !== (seed.note ?? '')) ? suggestExpense(note.value, categories.value) : undefined)
const category = computed({
  get: () => !seed && suggestion.value ? suggestion.value.id : chosen.value,
  set: (id: number | undefined) => { manual.value = true; chosen.value = id },
})
const amount = ref(
  String(
    seed?.amount ??
      (props.mode === 'wallet'
        ? 0
        : props.mode === 'budget'
          ? (props.report.budget ?? '')
          : ''),
  ),
)
const request_id = crypto.randomUUID()
const valid = computed(() => {
  if (preparingPhotos.value || uploadingVideo.value) return false
  if (props.mode === 'category') return !!name.value.trim()
  if (props.mode === 'wallet')
    return !!name.value.trim() && (editWallet !== undefined || /^-?\d{1,12}$/.test(amount.value))
  if (!/^[1-9]\d{0,11}$/.test(amount.value)) return false
  if (props.mode === 'budget') return true
  return (
    day.value <= today() &&
    !!wallet.value &&
    (kind.value === 'transfer'
      ? !!target.value && wallet.value !== target.value
      : !!category.value)
  )
})
function switchType(k: Kind) {
  if (k === kind.value) return
  kind.value = k
  chosen.value = categories.value[0]?.id
  manual.value = false
  monthly.value = false
}
function fillVoice(data: NonNullable<ReturnType<typeof spokenEntry>>) {
  if (props.busy || seed) return
  switchType(data.kind)
  amount.value = data.amount
  day.value = data.day
  note.value = data.note
}
async function save() {
  if (!valid.value || props.busy) return
  if (props.mode === 'wallet')
    return emit('save', editWallet ? 'put' : 'post', editWallet ? '/wallets/' + editWallet.id : '/wallets', editWallet ? {
      name: name.value,
      kind: walletType.value,
      version: editWallet.version,
    } : {
      name: name.value,
      kind: walletType.value,
      opening: amount.value,
    })
  if (props.mode === 'category')
    return emit('save', editCategory ? 'put' : 'post', editCategory ? '/categories/' + editCategory.id : '/categories', {
      name: name.value,
      kind: kind.value,
      version: editCategory?.version,
    })
  if (props.mode === 'budget')
    return emit('save', 'put', '/budgets', {
      month: props.report.month,
      amount: amount.value,
    })
  if (e && !await ask('Lưu thay đổi', 'Lưu thay đổi cho giao dịch này?')) return
  if (
    monthly.value &&
    day.value.slice(0, 7) < today().slice(0, 7) &&
    !await ask('Ghi nhận', 'Ghi cả các kỳ hằng tháng đã đến hạn từ ngày này?')
  )
    return
  const videos = pendingPhotos.value.filter(item => isTransactionVideo(item.file))
  if (videos.length) {
    uploadingVideo.value = true; photoError.value = ''; videoProgress.value = 0
    videoController = new AbortController()
    const total = videos.reduce((sum, item) => sum + item.file.size, 0)
    try {
      for (const item of videos) {
        await stageTransactionVideo(item, mediaBase, props.report.media_limits?.part_bytes ?? 0, videoController.signal, () => {
          videoProgress.value = Math.round(videos.reduce((sum, video) => sum + video.offset, 0) * 100 / total)
        })
      }
    } catch (error) {
      if (alive) photoError.value = (error instanceof Error ? error.message : 'Chưa tải được video.') + ' Giữ form rồi bấm Lưu để tiếp tục tải; giao dịch chưa được ghi.'
      return
    } finally { uploadingVideo.value = false }
    if (!alive) return
  }
  const payload = {
    request_id, version: e?.version, amount: amount.value, kind: kind.value, wallet_id: wallet.value,
    category_id: kind.value === 'transfer' ? null : category.value,
    to_wallet_id: kind.value === 'transfer' ? target.value : null,
    occurred_on: day.value, note: note.value, monthly: monthly.value,
  }
  let body: object = payload
  if (pendingPhotos.value.length || removedPhotos.value.length) {
    const form = new FormData()
    for (const [key, value] of Object.entries(payload)) if (value !== undefined && value !== null) form.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : String(value))
    if (e) form.append('_method', 'PUT')
    for (const photo of pendingPhotos.value.filter(item => !isTransactionVideo(item.file))) form.append('photos[]', photo.file)
    videos.forEach((item, index) => { form.append(`video_uploads[${index}][id]`, item.uploadId); form.append(`video_uploads[${index}][total]`, String(item.file.size)) })
    for (const id of removedPhotos.value) form.append('remove_photo_ids[]', String(id))
    body = form
  }
  emit(
    'save',
    body instanceof FormData ? 'post' : e ? 'put' : 'post',
    e ? '/transactions/' + e.id : '/transactions',
    body,
    day.value,
  )
}
</script>
<template>
  <section class="book-editor">
    <h2>{{ title[mode] }}</h2>
    <p>
      {{ props.space }}
      <span v-if="mode === 'budget'">
        · {{ viDate(report.month).slice(3) }}</span
      >
    </p>
    <form @submit.prevent="save">
      <div v-if="mode === 'entry' || mode === 'category'" class="calendar-tabs">
        <button
          v-for="k in (Object.keys(kinds) as Kind[]).filter(
            (k) => k !== 'transfer' || mode === 'entry',
          )"
          type="button"
          :key="k"
          :aria-pressed="kind === k"
          :disabled="!!editCategory"
          @click="switchType(k)"
        >
          {{ kinds[k] }}
        </button>
      </div>
      <VoiceEntry v-if="mode === 'entry' && !seed && kind !== 'transfer' && !busy" @apply="fillVoice" />
      <p v-if="mode === 'category' && editCategory" class="category-kind-hint">
        Loại thu hoặc chi được giữ nguyên để không thay đổi ý nghĩa của giao dịch cũ.
      </p>
      <v-text-field
        v-if="mode === 'wallet' || mode === 'category'"
        v-model.trim="name"
        required
        maxlength="60"
        :label="mode === 'wallet' ? 'Tên ví' : 'Tên danh mục'"
        hide-details
      />
      <v-select
        v-if="mode === 'wallet'"
        label="Loại ví"
        v-model="walletType"
        :items="[
          { title: 'Tiền mặt', value: 'cash' },
          { title: 'Tài khoản', value: 'account' },
        ]"
      />
      <v-text-field
        v-if="mode !== 'category' && !(mode === 'wallet' && editWallet)"
        v-model="amount"
        inputmode="numeric"
        maxlength="13"
        required
        :label="mode === 'wallet' ? 'Số dư ban đầu (₫)' : 'Số tiền (₫)'"
        :hint="
          /^-?\d{1,12}$/.test(amount)
            ? money(amount)
            : 'Nhập số nguyên, tối đa 12 chữ số'
        "
        persistent-hint
      />
      <template v-if="mode === 'entry'">
        <small v-if="duplicate" class="category-hint">
          Tạo giao dịch mới vào hôm nay. Kiểm tra ví, danh mục và ngày trước khi lưu.
        </small>
        <v-select
          v-if="kind !== 'transfer'"
          label="Danh mục"
          v-model="category"
          :items="categories"
          item-title="name"
          item-value="id"
          no-data-text="Chưa có danh mục phù hợp"
        />
        <v-select
          label="Ví"
          v-model="wallet"
          @update:model-value="target = null"
          :items="report.wallets"
          item-title="name"
          item-value="id"
        />
        <v-select
          v-if="kind === 'transfer'"
          label="Ví nhận"
          v-model="target"
          :items="report.wallets.filter((w) => w.id !== wallet)"
          item-title="name"
          item-value="id"
          no-data-text="Hãy thêm ví thứ hai trước khi chuyển"
        />
        <DateField v-model="day" label="Ngày giao dịch" />
        <p v-if="day > today()" role="alert">
          Ngày giao dịch không được sau hôm nay.
        </p>
        <v-text-field
          v-model.trim="note"
          label="Ghi chú"
          maxlength="240"
          hide-details
        />
        <div v-if="suggestion" class="category-hint" role="status">
          <template v-if="!seed">Tự chọn <strong>{{ suggestion.name }}</strong> theo ghi chú.
            <v-btn size="small" variant="text" @click="manual = true">Bỏ gợi ý</v-btn>
          </template>
          <v-btn v-else-if="category !== suggestion.id" size="small" variant="tonal" color="primary"
            @click="category = suggestion.id">Dùng danh mục {{ suggestion.name }}</v-btn>
        </div>
        <v-checkbox
          v-if="!e && kind !== 'transfer'"
          v-model="monthly"
          label="Lặp hằng tháng"
          hide-details
          color="primary"
        />
        <p v-if="monthly">
          Tháng thiếu ngày sẽ ghi vào cuối tháng. Sổ tự ghi các kỳ đến hạn khi
          người có quyền ghi mở sổ.
        </p>
        <p v-if="e?.rule_id">Thay đổi chỉ áp dụng cho lần này.</p>
        <div class="transaction-attachments">
          <strong>Ảnh / video đính kèm <small>{{ retainedPhotos.length + pendingPhotos.length }}/6</small></strong>
          <ImageSourcePicker media :disabled="busy || preparingPhotos || uploadingVideo || retainedPhotos.length + pendingPhotos.length >= 6" @files="addPhotos" />
          <small v-if="preparingPhotos" role="status">Đang chuẩn bị ảnh…</small>
          <small v-else>Ảnh và video lưu cùng giao dịch khi bấm Lưu. Video MP4/WebM/MOV tối đa 100 MB/tệp, giữ bản gốc. Giao dịch định kỳ/nhân bản không sao chép tệp.</small>
          <div v-if="uploadingVideo" role="status"><small>Đang tải video · {{ videoProgress }}%</small><v-progress-linear :model-value="videoProgress" color="primary" /><v-btn type="button" size="small" variant="text" @click="videoController?.abort()">Dừng tải</v-btn></div>
          <div class="transaction-photo-grid">
            <div v-for="photo in retainedPhotos" :key="photo.id"><video v-if="photo.mime.startsWith('video/')" :src="photo.url" controls playsinline preload="metadata" /><img v-else :src="photo.url" alt="Ảnh giao dịch đã lưu" /><v-btn type="button" variant="text" color="error" :disabled="busy || uploadingVideo" :icon="mdiClose" aria-label="Gỡ tệp đã lưu khỏi giao dịch" @click="removedPhotos.push(photo.id)" /></div>
            <div v-for="(photo, index) in pendingPhotos" :key="photo.url"><video v-if="isTransactionVideo(photo.file)" :src="photo.url" controls playsinline preload="metadata" /><img v-else :src="photo.url" alt="Ảnh giao dịch chờ lưu" /><v-btn type="button" variant="text" color="error" :disabled="busy || preparingPhotos || uploadingVideo" :icon="mdiClose" aria-label="Bỏ tệp chờ lưu" @click="removePending(index)" /></div>
          </div>
          <v-alert v-if="photoError" type="warning" density="compact">{{ photoError }}</v-alert>
        </div>
      </template>
      <p v-if="mode === 'wallet'">
        {{ editWallet ? 'Số dư ban đầu được giữ nguyên; hãy dùng giao dịch để điều chỉnh số dư.' : 'Số dư ban đầu được giữ cố định sau khi tạo ví.' }}
      </p>
      <v-alert v-if="error" type="error">{{ error }}</v-alert>
      <div class="actions">
        <v-btn
          color="primary"
          type="submit"
          :disabled="!valid"
          :loading="busy || uploadingVideo"
          >{{ mode === 'entry' ? 'Lưu giao dịch' : 'Lưu' }}</v-btn><v-btn
          :disabled="busy || uploadingVideo"
          @click="emit('close')"
          >Hủy</v-btn
        >
      </div>
    </form>
  </section>
</template>
<style scoped>
.transaction-attachments { display:grid; gap:10px; min-width:0; border-top:1px solid var(--line); padding-top:14px; }
.transaction-attachments small { color:var(--muted); font-size:12px; }
.transaction-photo-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(110px,100%),1fr)); gap:8px; }
.transaction-photo-grid > div { min-width:0; position:relative; }
.transaction-photo-grid :is(img,video) { display:block; width:100%; max-width:100%; height:110px; object-fit:contain; background:var(--shade); border-radius:8px; }
.transaction-photo-grid .v-btn { position:absolute; top:0; right:0; background:var(--card); width:36px; height:36px; min-height:36px; }
.category-hint { font-size:13px; color:var(--muted); overflow-wrap:anywhere; }
.book-editor {
  overflow: auto;
  margin: 0;
  max-height: calc(100dvh - 32px);
}
form {
  display: grid;
  gap: 14px;
  margin-top: 16px;
  grid-template-columns: minmax(0, 1fr);
}
form .calendar-tabs,
form .actions,
form :deep(.mb-3) {
  margin: 0 !important;
}
</style>
