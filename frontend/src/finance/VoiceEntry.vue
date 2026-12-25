<script setup lang="ts">
import { computed, ref, onBeforeUnmount } from 'vue'
import { mdiMicrophoneOutline, mdiStop, mdiClose } from '@mdi/js'
import { spokenEntry } from './spokenEntry'
import { viDate } from '../calendar/dates'
import { money } from './ledger'

interface Recognition {
  lang: string
  interimResults: boolean
  continuous: boolean
  onspeechend: () => void
  onresult: (event: { results: ArrayLike<{ 0: { transcript: string }; isFinal:boolean }> }) => void
  onerror: (event: { error: string }) => void
  onend: () => void
  start(): void
  stop(): void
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
const finishing = ref(false)
const message = ref('')
const expanded = ref(false)
let current: Recognition | undefined
let timer = 0
function cancel() {
  clearTimeout(timer)
  const old = current
  current = undefined
  finishing.value = false
  listening.value = false
  old?.abort()
}
function finish() {
  if (!current || finishing.value) return
  finishing.value = true
  clearTimeout(timer)
  timer = window.setTimeout(() => {
    cancel()
    message.value = phrase.value ? 'Chỉ nhận được một phần. Hãy kiểm tra câu bên dưới.' : 'Chưa nhận được lời nói. Thử micro trên bàn phím.'
  },5000)
  try { current.stop() } catch { cancel(); message.value = 'Hãy kiểm tra câu vừa nhập.' }
}
function listen() {
  if (listening.value) return finish()
  if (!EngineClass) return
  message.value = ''
  try {
    const r = current = new EngineClass()
    r.lang = 'vi-VN'
    r.interimResults = true
    r.continuous = false
    r.onspeechend = () => { if (current === r) finish() }
    let final = false
    r.onresult = event => {
      if (current !== r) return
      const parts = Array.from(event.results)
      const text = parts.map(p => p[0].transcript.trim()).join(' ').trim()
      if (text) phrase.value = text
      final = !!text && parts.every(p => p.isFinal)
      if (final) finish()
    }
    r.onerror = event => {
      if (current !== r) return
      const errors:Record<string,string> = {
        'not-allowed':'Cho phép trang này dùng micro trong cài đặt trình duyệt và quyền ứng dụng.',
        'service-not-allowed':'Thiết bị đang chặn dịch vụ nhận dạng giọng nói.',
        'audio-capture':'Không mở được micro. Hãy đóng ứng dụng khác đang dùng micro.',
        network:'Không kết nối được dịch vụ nhận dạng. Kiểm tra mạng.',
        'language-not-supported':'Thiết bị chưa hỗ trợ nhận dạng tiếng Việt.',
      }
      message.value = (errors[event.error] ?? 'Chưa nghe rõ.') + ' Bạn có thể dùng micro trên bàn phím.'
      cancel()
    }
    r.onend = () => {
      if (current !== r) return
      current = undefined
      cancel()
      if (!final) message.value = phrase.value ? 'Hãy kiểm tra lại câu nhận dạng tạm thời.' : 'Chưa nghe được câu nào. Thử micro trên bàn phím.'
    }
    phrase.value = ''
    listening.value = true
    timer = window.setTimeout(finish,20000)
    r.start()
  } catch { cancel(); message.value = 'Không mở được micro. Hãy dùng bàn phím.' }
}
function activate() {
  if (finishing.value) return
  expanded.value = true
  if (listening.value) finish()
  else if (EngineClass && isSecureContext) listen()
}
function close() {
  cancel()
  expanded.value = false
}
onBeforeUnmount(cancel)
</script>
<template>
  <div class="voice-entry">
    <div class="voice-toolbar">
      <v-btn type="button" color="primary" variant="tonal" :icon="listening ? mdiStop : mdiMicrophoneOutline"
        :loading="finishing" :disabled="finishing" :aria-expanded="expanded" :aria-pressed="listening"
        :aria-label="listening ? 'Dừng nghe' : 'Nhập thu chi bằng giọng nói'"
        :title="listening ? 'Dừng nghe' : 'Nhập bằng giọng nói · Trình duyệt có thể xử lý giọng nói qua dịch vụ nhận dạng'"
        @click="activate" />
      <span v-if="listening || finishing" class="voice-state" role="status">{{ finishing ? 'Đang nhận kết quả…' : 'Đang nghe… Nói xong sẽ tự dừng.' }}</span>
    </div>
    <div v-if="expanded" class="voice-box" aria-live="polite">
      <div class="voice-box-header"><strong>{{ listening ? 'Đọc khoản thu hoặc chi' : 'Kiểm tra lời vừa nói' }}</strong><v-btn type="button" variant="text" :icon="mdiClose" size="small" aria-label="Đóng nhập giọng nói" @click="close" /></div>
      <small v-if="EngineClass && isSecureContext">Trình duyệt có thể xử lý giọng nói qua dịch vụ nhận dạng. Chạm micro để đọc lại.</small>
      <small v-else>Dùng micro trên bàn phím để đọc vào ô bên dưới.</small>
      <small v-if="message">{{ message }}</small>
      <v-text-field v-model="phrase" label="Ví dụ: Hôm qua đổ xăng 500 nghìn" :disabled="listening"
        maxlength="180" hide-details autocomplete="off" @keydown.enter.prevent />
      <template v-if="preview && !listening">
        <strong>{{ preview.kind === 'income' ? 'Thu' : 'Chi' }} · {{ money(preview.amount) }} · {{ viDate(preview.day) }}</strong>
        <v-btn type="button" variant="tonal" color="primary" @click="emit('apply',preview); close(); phrase = ''">Điền vào giao dịch</v-btn>
      </template>
      <small v-else-if="phrase && !listening">Hãy đọc một số tiền rõ đơn vị, ví dụ “nhận lương 12 triệu”.</small>
    </div>
  </div>
</template>
<style scoped>
.voice-toolbar { display:flex; align-items:center; gap:10px; }
.voice-toolbar > .v-btn { width:44px; height:44px; flex-shrink:0; }
.voice-state { font-size:13px; color:var(--accent); }
.voice-box-header { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.voice-box { display:grid; gap:12px; background:var(--soft); padding:14px; border-radius:12px; margin-top:8px; grid-template-columns:minmax(0,1fr); }
</style>
