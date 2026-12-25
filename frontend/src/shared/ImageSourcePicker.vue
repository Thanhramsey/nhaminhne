<script setup lang="ts">
import { ref, nextTick, watch, onBeforeUnmount } from 'vue'
import { VDialog, VCard, VCardTitle, VCardText, VCardActions, VSpacer } from 'vuetify/components'
import { mdiCameraOutline, mdiImagePlusOutline } from '@mdi/js'
const props = withDefaults(defineProps<{ disabled?: boolean; library?: boolean; media?: boolean }>(), { library: true, media: false })
const emit = defineEmits<{ files: [files: File[]] }>()
const camera = ref<HTMLInputElement>(), libraryInput = ref<HTMLInputElement>()
const video = ref<HTMLVideoElement>(), opened = ref(false), ready = ref(false), taking = ref(false), message = ref('')
let stream: MediaStream | undefined, epoch = 0
function stop() {
  epoch++
  stream?.getTracks().forEach(track => track.stop()); stream = undefined
  if (video.value) video.value.srcObject = null
  ready.value = false; opened.value = false
}
async function openCamera() {
  if (props.disabled || opened.value) return
  message.value = ''
  if (window.matchMedia('(pointer: coarse)').matches || !window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
    camera.value?.click()
    return
  }
  opened.value = true
  const request = ++epoch
  try {
    const incoming = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false })
    if (request !== epoch || !opened.value || props.disabled) { incoming.getTracks().forEach(track => track.stop()); return }
    stream = incoming
    await nextTick()
    if (!video.value || request !== epoch) return stop()
    video.value.srcObject = incoming
    await video.value.play()
    ready.value = video.value.videoWidth > 0
  } catch {
    if (request !== epoch) return
    stop(); message.value = 'Chưa mở được camera. Cho phép camera trong trình duyệt hoặc chọn ảnh từ tệp.'
  }
}
async function capture() {
  if (!ready.value || !video.value || taking.value) return
  taking.value = true
  const request = epoch
  try {
    const source = video.value
    const ratio = Math.min(1, 1600 / Math.max(source.videoWidth, source.videoHeight))
    const canvas = document.createElement('canvas')
    canvas.width = Math.max(1, Math.round(source.videoWidth * ratio)); canvas.height = Math.max(1, Math.round(source.videoHeight * ratio))
    const context = canvas.getContext('2d')
    if (!context) throw new Error('canvas')
    context.drawImage(source, 0, 0, canvas.width, canvas.height)
    const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/jpeg', .85))
    canvas.width = canvas.height = 1
    if (request !== epoch) return
    if (!blob) throw new Error('capture')
    emit('files', [new File([blob], 'anh-chup-' + Date.now() + '.jpg', { type: 'image/jpeg' })])
    stop()
  } catch { if (request === epoch) message.value = 'Chưa chụp được ảnh. Thử lại hoặc chọn ảnh từ tệp.' }
  finally { taking.value = false }
}
watch(() => props.disabled, disabled => { if (disabled) stop() })
onBeforeUnmount(stop)
function selected(event: Event) {
  const input = event.target as HTMLInputElement
  const files = Array.from(input.files ?? [])
  if (files.length) emit('files', files)
  input.value = ''
}
</script>
<template>
  <div class="image-source-picker">
    <input ref="camera" class="native-image-input" type="file" accept="image/*" capture="environment" :disabled="disabled" tabindex="-1" aria-hidden="true" @change="selected" />
    <input v-if="library" ref="libraryInput" class="native-image-input" type="file" :accept="media ? 'image/*,video/mp4,video/webm,video/quicktime,.mov' : 'image/*'" multiple :disabled="disabled" tabindex="-1" aria-hidden="true" @change="selected" />
    <v-btn type="button" variant="tonal" color="primary" :prepend-icon="mdiCameraOutline" :disabled="disabled" @click="openCamera">Chụp ảnh</v-btn>
    <v-btn v-if="library" type="button" variant="tonal" :prepend-icon="mdiImagePlusOutline" :disabled="disabled" @click="libraryInput?.click()">Thư viện</v-btn>
    <small v-if="message" role="status">{{ message }} <button type="button" :disabled="disabled" @click="camera?.click()">Chọn tệp ảnh</button></small>
    <v-dialog :model-value="opened" max-width="680" scrollable attach=".v-application" aria-label="Chụp ảnh đính kèm" @update:model-value="!$event && stop()">
      <v-card><v-card-title>Chụp ảnh</v-card-title><v-card-text><video ref="video" class="camera-preview" autoplay playsinline muted @loadedmetadata="ready = true" /><p v-if="!ready">Đang mở camera…</p><p v-if="message" role="alert">{{ message }}</p></v-card-text><v-card-actions><v-btn type="button" @click="stop">Hủy</v-btn><v-spacer /><v-btn type="button" color="primary" :prepend-icon="mdiCameraOutline" :disabled="!ready || taking" @click="capture">Chụp và đính kèm</v-btn></v-card-actions></v-card>
    </v-dialog>
  </div>
</template>
<style scoped>
.native-image-input { display:none; }.image-source-picker { display:flex; gap:8px; flex-wrap:wrap; }.image-source-picker .v-btn { min-height:44px; font-size:13px; }
.camera-preview { display:block; width:100%; max-height:55dvh; object-fit:contain; background:#101c24; border-radius:10px; }.image-source-picker small { font-size:12px; color:var(--muted); }.image-source-picker small button { color:var(--accent); text-decoration:underline; padding:8px; }
</style>
