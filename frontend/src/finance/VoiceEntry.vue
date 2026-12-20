<script setup lang="ts">
import { computed, ref, onBeforeUnmount } from 'vue'
import { mdiMicrophoneOutline, mdiStop } from '@mdi/js'
import { spokenEntry } from './spokenEntry'
import { viDate } from '../calendar/dates'
import { money } from './ledger'

interface Recognition {
  lang: string
  onresult: (event: { results: { 0: { 0: { transcript: string } } } }) => void
  onerror: (event: { error: string }) => void
  onend: () => void
  start(): void
  abort(): void
}
type Engine = new () => Recognition
const isSecureContext = window.isSecureContext
const browser = window as Window & { SpeechRecognition?: Engine; webkitSpeechRecognition?: Engine }
const EngineClass = browser.SpeechRecognition ?? browser.webkitSpeechRecognition
const emit = defineEmits<{ apply: [data: NonNullable<ReturnType<typeof spokenEntry>>] }>()
const phrase = ref('')
const preview = computed(() => spokenEntry(phrase.value))
const listening = ref(false)
const message = ref('')
const expanded = ref(false)
let current: Recognition | undefined
function stop() {
  const old = current
  current = undefined
  listening.value = false
  old?.abort()
}
function listen() {
  if (listening.value) return stop()
  if (!EngineClass) return
  message.value = ''
  try {
    const r = current = new EngineClass()
    r.lang = 'vi-VN'
    r.onresult = event => { if (current === r) phrase.value = event.results[0][0].transcript }
    r.onerror = event => {
      if (current !== r) return
      message.value = ['not-allowed','service-not-allowed'].includes(event.error)
        ? 'Micro bị chặn. Kiểm tra quyền hoặc dùng micro trên bàn phím.'
        : 'Chưa nghe rõ. Thử lại hoặc nhập câu bên dưới.'
      stop()
    }
    r.onend = () => { if (current === r) { listening.value = false; current = undefined } }
    listening.value = true
    r.start()
  } catch { stop(); message.value = 'Không mở được micro. Hãy dùng bàn phím.' }
}
onBeforeUnmount(stop)
</script>
<template>
  <div class="voice-entry">
    <v-btn type="button" color="primary" variant="tonal" :prepend-icon="mdiMicrophoneOutline"
      :aria-expanded="expanded" @click="stop(); expanded = !expanded">Nhập bằng giọng nói</v-btn>
    <div v-if="expanded" class="voice-box" aria-live="polite">
      <small v-if="EngineClass && isSecureContext">Trình duyệt có thể gửi giọng nói đến dịch vụ nhận dạng. Chỉ bật nếu bạn đồng ý.</small>
      <small v-else>Dùng micro trên bàn phím để đọc vào ô bên dưới.</small>
      <v-btn v-if="EngineClass && isSecureContext" type="button" :prepend-icon="listening ? mdiStop : mdiMicrophoneOutline"
        color="primary" @click="listen">{{ listening ? 'Đang nghe · Dừng' : 'Bật micro' }}</v-btn>
      <small v-if="message">{{ message }}</small>
      <v-text-field v-model="phrase" label="Ví dụ: Hôm qua đổ xăng 500 nghìn" :disabled="listening"
        maxlength="180" hide-details autocomplete="off" @keydown.enter.prevent />
      <template v-if="preview && !listening">
        <strong>{{ preview.kind === 'income' ? 'Thu' : 'Chi' }} · {{ money(preview.amount) }} · {{ viDate(preview.day) }}</strong>
        <v-btn type="button" variant="tonal" color="primary" @click="emit('apply',preview); expanded = false; phrase = ''">Điền vào giao dịch</v-btn>
      </template>
      <small v-else-if="phrase && !listening">Hãy đọc một số tiền rõ đơn vị, ví dụ “nhận lương 12 triệu”.</small>
    </div>
  </div>
</template>
<style scoped>
.voice-box { display:grid; gap:12px; background:var(--soft); padding:14px; border-radius:12px; margin-top:8px; grid-template-columns:minmax(0,1fr); }
</style>
