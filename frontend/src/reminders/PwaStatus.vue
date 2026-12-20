<script setup lang="ts">
import { ref, onMounted, onUnmounted, shallowRef } from 'vue'
import { useHealth } from '../health'
import InstallPrompt from './InstallPrompt.vue'
import { VDialog, VCard, VCardText, VCardActions } from 'vuetify/components'
const health = useHealth()
const offline = ref(!navigator.onLine)
const waiting = shallowRef<ServiceWorker>()
const failed = ref(false)
const confirmUpdate = ref(false)
let registration: ServiceWorkerRegistration | undefined
let deferred: ServiceWorker | undefined
let lastCheck = 0
let checking = false
let timer: number | undefined
const listeners = new AbortController()
function checkWaiting() {
  const next = registration?.waiting
  if (next && next !== deferred && navigator.serviceWorker.controller)
    waiting.value = next
}
async function checkUpdate() {
  if (!registration || document.hidden || offline.value || checking) return
  checkWaiting()
  if (registration.installing || Date.now() - lastCheck < 60000) return
  checking = true
  lastCheck = Date.now()
  try {
    await registration.update()
    checkWaiting()
  } catch {
    // A network interruption must not discard the current working version.
    lastCheck = 0
  } finally {
    checking = false
  }
}
function postpone() {
  deferred = waiting.value
  waiting.value = undefined
}
function network() {
  offline.value = !navigator.onLine
  if (!offline.value) {
    health.check()
    lastCheck = 0
    if (registration) void checkUpdate()
    else if (failed.value) void register()
  }
}
async function register() {
  if (!import.meta.env.PROD || !navigator.serviceWorker) return
  try {
    const reg = await navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' })
    if (listeners.signal.aborted) return
    registration = reg
    failed.value = false
    const options = { signal: listeners.signal }
    function observe() {
      reg.installing?.addEventListener('statechange', checkWaiting, options)
    }
    observe()
    reg.addEventListener('updatefound', observe, options)
    document.addEventListener('visibilitychange', checkUpdate, options)
    window.addEventListener('pageshow', checkUpdate, options)
    window.addEventListener('focus', checkUpdate, options)
    timer = window.setInterval(checkUpdate, 5 * 60000)
    await checkUpdate()
  } catch {
    failed.value = true
  }
}
function refresh() {
  if (!waiting.value) return
  confirmUpdate.value = false
  if (waiting.value?.state === 'activated') {
    location.reload()
    return
  }
  navigator.serviceWorker.addEventListener(
    'controllerchange',
    () => location.reload(),
    { once: true },
  )
  waiting.value?.postMessage({ type: 'SKIP_WAITING' })
}
onMounted(() => {
  window.addEventListener('online', network)
  window.addEventListener('offline', network)
  register()
})
onUnmounted(() => {
  listeners.abort()
  window.clearInterval(timer)
  window.removeEventListener('online', network)
  window.removeEventListener('offline', network)
})
</script>
<template>
  <InstallPrompt
    :suspended="offline || health.unavailable || !!waiting || failed"
  />
  <div
    class="pwa-status"
    role="status"
    v-if="offline || health.unavailable || waiting || failed"
  >
    <span v-if="offline || health.unavailable"
      >Đang ngoại tuyến hoặc máy chủ chưa phản hồi. Kết nối lại để tải lịch và
      lưu thay đổi.</span
    >
    <span v-else-if="failed"
      >Chưa cài được chế độ ngoại tuyến. Thử lại khi có mạng.</span
    >
    <template v-else
      >Có bản mới. <v-btn variant="text" @click="confirmUpdate = true">Cập nhật</v-btn
      ><v-btn variant="text" @click="postpone"
        >Để sau</v-btn
      ></template
    >
  </div>
  <v-dialog v-model="confirmUpdate" max-width="420" scrollable aria-labelledby="pwa-update-title">
    <v-card class="update-card">
      <v-card-text class="update-content">
        <h2 id="pwa-update-title">Cập nhật ứng dụng?</h2>
        <p>Hãy lưu nội dung đang nhập trước. Ứng dụng sẽ tải lại để mở phiên bản mới.</p>
      </v-card-text>
      <v-card-actions class="update-actions">
        <v-btn variant="text" @click="confirmUpdate = false">Để sau</v-btn>
        <v-btn color="primary" variant="flat" @click="refresh">Cập nhật ngay</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.pwa-status {
  position: fixed;
  z-index: 1000;
  bottom: calc(84px + env(safe-area-inset-bottom, 0px));
  left: 50%;
  transform: translateX(-50%);
  padding: 12px 16px;
  border-radius: 8px;
  background: #193a40;
  color: white;
  width: max-content;
  max-width: 94vw;
  box-shadow: 0 6px 20px #0002;
}
.update-card {
  background: #fff;
  color: #183648;
  border-radius: 12px;
}
.update-content {
  padding: 24px 24px 16px;
}
.update-content h2 {
  margin: 0 0 12px;
  font-size: 20px;
  line-height: 1.4;
}
.update-content p {
  margin: 0;
  font-size: 14px;
  line-height: 1.6;
}
.update-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  flex-wrap: wrap;
  padding: 0 20px 20px;
}
@media (max-width: 959px) {
  .pwa-status {
    font-size: 13px;
    padding: 8px 12px;
    line-height: 1.5;
  }
}
</style>
