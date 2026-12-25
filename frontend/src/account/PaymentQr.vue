<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { isAxiosError } from 'axios'
import { VCard, VDialog } from 'vuetify/components'
import { mdiQrcode, mdiUpload, mdiDeleteOutline, mdiClose, mdiDownload, mdiChevronRight } from '@mdi/js'
import { api, useAccount } from './store'
import { useConfirmation } from '../shared/confirmation'
import { paymentQrImage } from './paymentQrImage'

const props = defineProps<{ editor?: boolean }>()
const emit = defineEmits<{ configure: [] }>()
const account = useAccount(), ask = useConfirmation()
const ready = ref(false), busy = ref(false), hasImage = ref(false), version = ref(0)
const imageUrl = ref(''), open = ref(false), error = ref(''), notice = ref('')
const picker = ref<HTMLInputElement>()
const controller = new AbortController()
function clearImage() {
  if (imageUrl.value) URL.revokeObjectURL(imageUrl.value)
  imageUrl.value = ''
}
onUnmounted(() => { controller.abort(); clearImage() })
function apply(data: { has_image: boolean; version: number }) {
  hasImage.value = data.has_image
  version.value = data.version
  ready.value = true
}
async function fetchImage() {
  if (!hasImage.value || imageUrl.value) return
  const result = await api.get<Blob>('/me/payment-qr/image', { responseType: 'blob', signal: controller.signal })
  if (controller.signal.aborted) return
  const url = URL.createObjectURL(result.data)
  try {
    const image = new Image()
    image.src = url
    await image.decode()
    if (controller.signal.aborted) { URL.revokeObjectURL(url); return }
    imageUrl.value = url
  } catch {
    URL.revokeObjectURL(url)
    throw new Error('Chưa mở được ảnh QR. Hãy thử tải lại.')
  }
}
async function run(work: () => Promise<void>) {
  if (busy.value) return
  busy.value = true
  error.value = notice.value = ''
  try {
      try { await work() }
      catch (e) {
        if (controller.signal.aborted) return
        const status = isAxiosError(e) ? e.response?.status : 0
        if (status === 401 || status === 419) {
          await account.run(async () => { throw e })
          return
        }
        if (status === 409) {
          clearImage()
          ready.value = false
          error.value = 'Ảnh QR đã đổi ở nơi khác. Nhấn Tải lại rồi thử lại.'
        } else {
          error.value = !isAxiosError(e) && e instanceof Error ? e.message : status === 422 || status === 413
            ? 'Chọn ảnh JPG, PNG hoặc WebP tối đa 5 MB, cạnh từ 64 đến 3072 px.'
            : 'Chưa tải được QR. Kiểm tra kết nối rồi thử lại.'
        }
      }
  } finally { busy.value = false }
}
function load() {
  return run(async () => {
    clearImage()
    apply((await api.get('/me/payment-qr', { signal: controller.signal })).data)
    if (props.editor) await fetchImage()
  })
}
onMounted(load)
async function upload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file || !ready.value) return
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
    error.value = 'Chọn ảnh JPG, PNG hoặc WebP tối đa 5 MB.'
    return
  }
  if (hasImage.value && !await ask('Thay thế', 'Thay ảnh QR nhận tiền đang dùng bằng ảnh mới?')) return
  await run(async () => {
    const body = new FormData()
    body.append('image', await paymentQrImage(file))
    body.append('version', String(version.value))
    const result = await api.post('/me/payment-qr', body, { signal: controller.signal })
    clearImage()
    apply(result.data)
    notice.value = 'Đã lưu ảnh QR nhận tiền.'
    await fetchImage()
  })
}
async function remove() {
  if (!await ask('Xóa', 'Gỡ ảnh QR nhận tiền khỏi tài khoản của bạn?')) return
  await run(async () => {
    const result = await api.delete('/me/payment-qr', { data: { version: version.value }, signal: controller.signal })
    clearImage()
    apply(result.data)
    notice.value = 'Đã gỡ ảnh QR.'
  })
}
function show() {
  open.value = true
  run(fetchImage)
}
function activate() {
  if (props.editor || !ready.value) return
  if (hasImage.value) show()
  else emit('configure')
}
</script>

<template>
  <section class="payment-qr" :class="{ 'payment-qr-editor': editor, 'payment-qr-home': !editor }">
    <component :is="editor ? 'div' : 'button'" class="qr-heading" :type="editor ? undefined : 'button'"
      :disabled="!editor && !ready" :aria-label="editor ? undefined : hasImage ? 'Mở QR nhận tiền' : 'Thêm QR nhận tiền'"
      :aria-haspopup="!editor && hasImage ? 'dialog' : undefined" @click="activate">
      <span class="qr-symbol"><v-icon :icon="mdiQrcode" size="24" /></span>
      <span class="qr-heading-copy"><strong>QR nhận tiền</strong><span>{{ editor ? 'Lưu QR ngân hàng để mở nhanh khi cần.' : ready && !hasImage ? 'Chạm để thêm ảnh QR' : account.profile?.user.name }}</span></span>
      <v-icon v-if="!editor" :icon="mdiChevronRight" size="20" class="qr-open-icon" aria-hidden="true" />
    </component>
    <p v-if="busy" role="status" class="qr-status">Đang tải…</p>
    <p v-if="error" role="alert" class="text-error qr-status">{{ error }}</p>
    <p v-if="notice" role="status" class="text-primary qr-status">{{ notice }}</p>
    <template v-if="editor">
      <button v-if="imageUrl" class="qr-preview" type="button" aria-label="Xem lớn QR nhận tiền" @click="show"><img :src="imageUrl" alt="Ảnh QR chuyển khoản của bạn" /></button>
      <p v-else-if="ready && !hasImage" class="qr-status">Chưa có ảnh QR.</p>
      <div class="qr-actions">
        <v-btn color="primary" variant="tonal" :disabled="busy || !ready || account.busy" :prepend-icon="mdiUpload" @click="picker?.click()">{{ hasImage ? 'Đổi ảnh QR' : 'Tải ảnh QR' }}</v-btn>
        <v-btn v-if="hasImage" color="error" variant="text" :icon="mdiDeleteOutline" aria-label="Gỡ ảnh QR" title="Gỡ ảnh QR" :disabled="busy || !ready || account.busy" @click="remove" />
      </div>
      <input ref="picker" type="file" accept="image/jpeg,image/png,image/webp" class="qr-file" aria-label="Chọn ảnh QR chuyển khoản" @change="upload" />
      <small>JPG, PNG, WebP · tối đa 5 MB. Ảnh chỉ bạn xem; có thể bật mục QR nhận tiền trong Tùy chỉnh Trang chủ.</small>
    </template>
    <v-btn v-if="!busy && (error || !ready)" variant="text" color="primary" @click="load">Tải lại</v-btn>
    <v-dialog v-model="open" attach=".v-application" max-width="520" scrollable transition="qr-popup" class="payment-qr-overlay" aria-label="QR nhận tiền của bạn">
      <v-card class="qr-dialog">
        <header><div><h3>QR nhận tiền</h3><small>{{ account.profile?.user.name }}</small></div><v-btn :icon="mdiClose" variant="text" aria-label="Đóng QR" @click="open = false" /></header>
        <div class="qr-image-area" :class="{ 'qr-image-loading': !imageUrl }"><img v-if="imageUrl" :src="imageUrl" alt="QR chuyển khoản — nhờ người gửi kiểm tra tên người nhận trong ứng dụng ngân hàng" /><p v-else role="status">{{ error || 'Đang tải ảnh QR…' }}</p></div>
        <footer><small>Người gửi kiểm tra tên người nhận trước khi chuyển.</small><v-btn v-if="imageUrl" :href="imageUrl" download="qr-nhan-tien.png" :prepend-icon="mdiDownload" variant="tonal" color="primary">Tải ảnh</v-btn><v-btn v-else-if="error && !busy" @click="run(fetchImage)">Thử lại</v-btn></footer>
      </v-card>
    </v-dialog>
  </section>
</template>

<style scoped>
.payment-qr { padding:16px; border:1px solid var(--line); border-radius:14px; background:var(--card); display:grid; gap:12px; min-width:0; }
.qr-heading { display:flex; align-items:center; gap:10px; min-width:0; }
.qr-heading-copy { display:grid; flex:1; min-width:0; gap:3px; }
.qr-heading strong,.qr-dialog h3 { font-size:16px; margin:0; }
.qr-heading-copy > span { font-size:12px; color:var(--muted); overflow-wrap:anywhere; }
.payment-qr-home { padding:0; overflow:hidden; gap:0; }
.payment-qr-home > .qr-heading { width:100%; padding:16px; text-align:left; color:inherit; font:inherit; background:transparent; border:0; cursor:pointer; transition:background-color .15s ease; }
.payment-qr-home > .qr-heading:hover,.payment-qr-home > .qr-heading:active { background:var(--soft); }
.payment-qr-home > .qr-heading:disabled { cursor:wait; }
.payment-qr-home > .qr-heading:focus-visible { outline:2px solid var(--accent); outline-offset:-3px; border-radius:12px; }
.payment-qr-home > .qr-status { padding:0 16px 12px; }
.qr-open-icon { flex-shrink:0; color:var(--accent); }
.qr-symbol { display:grid; place-items:center; width:44px; height:44px; flex-shrink:0; color:var(--accent); background:var(--soft); border-radius:12px; }
.qr-actions { display:flex; align-items:center; gap:8px; }
.payment-qr small,.qr-dialog small,.qr-status { font-size:12px; color:var(--muted); }
.qr-status { margin:0; }
.qr-preview { display:block; justify-self:start; width:160px; padding:10px; background:#fff; border:1px solid var(--line); border-radius:12px; }
.qr-preview img { width:100%; max-height:200px; object-fit:contain; display:block; }
.qr-preview:focus-visible { outline:2px solid var(--accent); outline-offset:3px; }
.qr-file { display:none; }
.qr-dialog { color:var(--ink); border-radius:16px !important; max-height:calc(100dvh - 32px); }
.qr-dialog header { display:flex; align-items:center; justify-content:space-between; padding:12px 16px; border-bottom:1px solid var(--line); flex-shrink:0; }
.qr-image-area { padding:16px; min-height:0; overflow:auto; background:#fff; text-align:center; }
.qr-image-loading { min-height:min(65vw,320px); display:grid; place-items:center; }
.qr-image-area img { display:block; width:100%; height:auto; max-height:calc(100dvh - 230px); object-fit:contain; }
.qr-dialog footer { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; padding:12px 16px; border-top:1px solid var(--line); flex-shrink:0; }
.qr-dialog footer small { flex:1 1 160px; }
</style>
<style>
.payment-qr-overlay .qr-popup-enter-active,.payment-qr-overlay .qr-popup-leave-active { transition:opacity .16s ease-out !important; }
.payment-qr-overlay .qr-popup-enter-from,.payment-qr-overlay .qr-popup-leave-to { opacity:0; }
@media(prefers-reduced-motion:reduce) {
  .payment-qr-overlay .qr-popup-enter-active,.payment-qr-overlay .qr-popup-leave-active { transition:none !important; }
}
</style>
