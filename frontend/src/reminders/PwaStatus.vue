<script setup lang="ts">
import { ref, onMounted, onUnmounted, shallowRef } from 'vue'
import { useHealth } from '../health'
import InstallPrompt from './InstallPrompt.vue'
import { VDialog } from 'vuetify/components'
const health = useHealth()
const offline = ref(!navigator.onLine)
const waiting = shallowRef<ServiceWorker>()
const failed = ref(false)
const confirmUpdate = ref(false)
function network() {
  offline.value = !navigator.onLine
  if (!offline.value) health.check()
}
async function register() {
  if (!import.meta.env.PROD || !navigator.serviceWorker) return
  try {
    const reg = await navigator.serviceWorker.register('/sw.js')
    function check() {
      if (reg.waiting && navigator.serviceWorker.controller)
        waiting.value = reg.waiting
    }
    check()
    function observe() {
      reg.installing?.addEventListener('statechange', check)
    }
    observe()
    reg.addEventListener('updatefound', observe)
    // Check on app reopen; still require the user to confirm before reloading.
    await reg.update().catch(() => undefined)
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
      ><v-btn variant="text" @click="waiting = undefined"
        >Để sau</v-btn
      ></template
    >
  </div>
  <v-dialog v-model="confirmUpdate" max-width="420" aria-label="Cập nhật ứng dụng">
    <section>
      <h2>Cập nhật ứng dụng?</h2>
      <p>Hãy lưu nội dung đang nhập trước. Ứng dụng sẽ tải lại để mở phiên bản mới.</p>
      <div class="update-actions">
        <v-btn variant="text" @click="confirmUpdate = false">Để sau</v-btn>
        <v-btn color="primary" @click="refresh">Cập nhật ngay</v-btn>
      </div>
    </section>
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
.update-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 16px;
}
@media (max-width: 959px) {
  .pwa-status {
    font-size: 13px;
    padding: 8px 12px;
    line-height: 1.5;
  }
}
</style>
