<script setup lang="ts">
import InstallGuide from './InstallGuide.vue'
import { ref, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import { mdiCellphoneArrowDown, mdiBellRingOutline } from '@mdi/js'
import { api } from '../account/store'
import { currentDevice, fingerprint } from './device'
withDefaults(defineProps<{ showInstall?: boolean }>(), { showInstall: true })
const url = '/push-subscriptions'
const enabled = ref(false), busy = ref(false), message = ref(''), key = ref('')
const supported = ref(false)
const status = ref<{ enabled: boolean; schedulerActive: boolean; automationEnabled: boolean; sendHour: number }>()
const controller = new AbortController()
let registration: ServiceWorkerRegistration | undefined
onUnmounted(() => controller.abort())
async function refresh() {
  busy.value = true
  message.value = ''
  try {
    const { data } = await api.get<{ publicKey: string | null; devices: string[]; status?: typeof status.value }>(url, { signal: controller.signal })
    key.value = data.publicKey ?? ''
    status.value = data.status
    supported.value = window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window
    if (!supported.value) {
      message.value = window.isSecureContext ? 'Thiết bị chưa hỗ trợ thông báo ở chế độ này. Trên iPhone/iPad, thêm vào Màn hình chính rồi mở từ biểu tượng app.' : 'Thông báo cần mở app qua HTTPS. Địa chỉ IP Wi-Fi dùng HTTP chưa nhận được Push.'
      enabled.value = false
      return
    }
    registration = await navigator.serviceWorker.getRegistration()
    const sub = await currentDevice()
    enabled.value = Notification.permission === 'granted' && !!sub && data.devices.includes(await fingerprint(sub))
    if (!key.value) message.value = 'Máy chủ chưa bật hoặc chưa cấu hình đầy đủ Push. Lời nhắc trong app vẫn hoạt động.'
    else if (!registration?.active) message.value = 'Ứng dụng chưa có Service Worker hoạt động. Cập nhật app rồi kiểm tra lại.'
    else if (Notification.permission === 'denied') message.value = 'Thông báo đang bị chặn. Cho phép thông báo trong cài đặt trình duyệt/điện thoại rồi kiểm tra lại.'
    else if (!enabled.value) message.value = 'Thiết bị này chưa đăng ký nhận thông báo với tài khoản hiện tại. Bấm “Bật thông báo” để đăng ký.'
  } catch (e) {
    if (!axios.isCancel(e)) message.value = 'Chưa kiểm tra được trạng thái. Kiểm tra kết nối rồi thử lại.'
  } finally { busy.value = false }
}
onMounted(refresh)
async function toggle() {
  if (busy.value || !registration || !supported.value) return
  busy.value = true
  try {
    if (enabled.value) {
      const sub = await currentDevice()
      if (sub) {
        await api.delete(url, { data: { fingerprint: await fingerprint(sub) }, signal: controller.signal })
        await sub.unsubscribe()
      }
      enabled.value = false
      message.value = 'Đã tắt thông báo trên thiết bị này.'
      return
    }
    if (!key.value) return
    // Permission must follow the button gesture, before other awaited work.
    if ((await Notification.requestPermission()) !== 'granted') {
      message.value = 'Chưa được cấp quyền. Bạn có thể đổi quyền trong cài đặt trình duyệt.'
      return
    }
    let sub = await registration.pushManager.getSubscription()
    if (sub?.options.applicationServerKey) {
      const previous = btoa(String.fromCharCode(...new Uint8Array(sub.options.applicationServerKey))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
      if (previous !== key.value) { await sub.unsubscribe(); sub = null }
    }
    let created = false
    if (!sub) {
      sub = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key.value })
      created = true
    }
    try { await api.post(url, sub.toJSON(), { signal: controller.signal }) }
    catch (e) { if (created) await sub.unsubscribe(); throw e }
    enabled.value = true
    message.value = 'Đã bật Push cho thiết bị này. Bạn có thể gửi thông báo thử bên dưới.'
  } catch (e) {
    message.value = axios.isAxiosError(e) && e.response?.status === 409
      ? 'Thiết bị đang đăng ký với tài khoản khác. Đăng xuất tài khoản cũ trên thiết bị rồi bật lại.'
      : 'Chưa thay đổi được thông báo. Kiểm tra kết nối và quyền thiết bị.'
  } finally { busy.value = false }
}
async function sendTest() {
  if (busy.value || !enabled.value) return
  busy.value = true
  try {
    const sub = await currentDevice()
    if (!sub) { enabled.value = false; message.value = 'Đăng ký thiết bị đã hết. Hãy bật thông báo lại.'; return }
    await api.post(url + '/test', { fingerprint: await fingerprint(sub) }, { signal: controller.signal })
    message.value = 'Dịch vụ đã nhận yêu cầu gửi thử tới thiết bị này. Kiểm tra khay thông báo của điện thoại.'
  } catch (e) {
    const code = axios.isAxiosError(e) ? e.response?.status : 0
    if (code === 404 || code === 410) enabled.value = false
    message.value = code === 429 ? 'Bạn gửi thử quá nhanh. Chờ một phút rồi thử lại.' : code === 404 || code === 410 ? 'Đăng ký thiết bị hết hạn. Hãy bật thông báo lại.' : 'Chưa gửi được thông báo thử. Kiểm tra kết nối và cấu hình máy chủ.'
  } finally { busy.value = false }
}
</script>
<template>
  <div class="device-settings">
    <section>
      <div class="device-heading">
        <h2><v-icon :icon="mdiBellRingOutline" /> Thông báo thiết bị</h2>
        <span class="device-state" :class="{ 'is-enabled': enabled }">{{ enabled ? 'Đã bật' : 'Chưa bật' }}</span>
      </div>
      <p v-if="status?.enabled && !status.schedulerActive" class="push-status-warning">Lịch gửi tự động đang gián đoạn. Bạn vẫn có thể gửi thử.</p>
      <p v-else-if="status?.schedulerActive && status.enabled" class="device-caption">Nhắc theo giờ của từng sự kiện · Giờ Việt Nam</p>
      <p v-if="message" class="device-message" role="status">{{ message }}</p>
      <div class="actions">
      <v-btn
        v-if="supported && (key || enabled)"
        :disabled="busy || !registration?.active"
        :loading="busy"
        color="primary"
        variant="tonal"
        @click="toggle"
        >{{ enabled ? 'Tắt thông báo' : 'Bật thông báo' }}</v-btn
      >
      <v-btn v-if="enabled" :disabled="busy" variant="tonal" @click="sendTest">Gửi thử</v-btn>
      <v-btn :disabled="busy" variant="text" @click="refresh">Kiểm tra lại</v-btn>
      </div>
      <details class="device-help">
        <summary>Cách nhận lời nhắc</summary>
        <p>Nhận thông báo kể cả khi đóng app. Chọn số ngày nhắc trước, giờ nhắc và nhắc lại trong sự kiện. Mặc định 08:00 giờ Việt Nam; máy chủ xử lý mỗi 5 phút nên có thể đến trễ. Nhắc lại dừng khi bạn đánh dấu Hoàn thành.</p>
        <p>Thông báo có thể hiện tiêu đề sự kiện/nhật ký, tên bé và ngày nhắc. Điện thoại quyết định cách hiển thị trên màn hình khóa.</p>
        <p>Bật/tắt ở đây chỉ áp dụng cho thiết bị này. Lời nhắc trong ứng dụng vẫn được giữ.</p>
      </details>
    </section>
    <section v-if="showInstall" class="install-section">
      <details class="install-help">
      <summary><v-icon :icon="mdiCellphoneArrowDown" /> Cài ứng dụng <span>Hướng dẫn</span></summary>
      <InstallGuide />
      <p>
        <strong>Máy tính</strong> · Chọn biểu tượng cài đặt trên thanh địa chỉ
        Chrome.
      </p>
      </details>
    </section>
  </div>
</template>
<style scoped>
.device-settings {
  display: grid;
  gap: 16px;
  align-content: start;
}
.device-settings p {
  margin: 12px 0;
  line-height: 1.65;
}
.device-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.device-heading h2 { display: flex; align-items: center; gap: 8px; margin: 0; }
.device-state { font-size: 12px; font-weight: 600; padding: 4px 8px; border-radius: 6px; background: var(--surface-soft, rgba(127, 127, 127, .08)); color: var(--muted); }
.device-state.is-enabled { color: var(--accent); background: color-mix(in srgb, var(--accent) 10%, transparent); }
.device-caption { color: var(--muted); font-size: 13px; }
.device-message { padding: 10px 12px; border-radius: 8px; background: color-mix(in srgb, var(--accent) 6%, transparent); overflow-wrap: anywhere; }
.device-help { margin-top: 12px; border-top: 1px solid var(--border, rgba(127, 127, 127, .2)); padding-top: 4px; }
summary { cursor: pointer; min-height: 44px; align-content: center; font-weight: 600; }
summary:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; border-radius: 4px; }
.device-help summary { color: var(--muted); font-size: 13px; }
.install-help summary { font-size: 16px; }
.install-help summary .v-icon { margin-right: 6px; }
.install-help summary span { float: right; font-size: 12px; font-weight: 400; color: var(--muted); }
@media (max-width: 959px) {
  .device-settings { gap: 12px; }
  .device-settings > section { padding: 16px; min-width: 0; }
  .device-settings h2 { font-size: 16px; line-height: 1.4; }
  .device-settings h2 .v-icon { font-size: 22px; }
  .device-settings p { font-size: 14px; line-height: 1.55; margin: 10px 0; }
  .device-settings .device-caption { font-size: 12px; }
  .device-settings .actions { gap: 6px; margin-top: 12px; }
  .device-settings .actions .v-btn { font-size: 12px; padding-inline: 10px; min-width: 0; }
  .device-settings .install-section { padding-block: 8px; }
}
</style>
