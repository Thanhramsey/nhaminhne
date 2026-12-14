<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { mdiCellphoneArrowDown, mdiBellRingOutline } from '@mdi/js'
import { api } from '../account/store'
import { currentDevice, fingerprint } from './device'
const url = '/push-subscriptions'
const enabled = ref(false),
  busy = ref(true),
  message = ref(''),
  key = ref('')
let registration: ServiceWorkerRegistration | undefined
onMounted(async () => {
  try {
    registration = await navigator.serviceWorker?.getRegistration()
    const { data } = await api.get<{
      publicKey: string | null
      devices: string[]
    }>(url)
    const sub = await currentDevice()
    enabled.value = !!sub && data.devices.includes(await fingerprint(sub))
    if (!data.publicKey)
      message.value =
        'Máy chủ đang tắt thông báo đẩy. Bạn vẫn nhận lời nhắc tại đây.'
    else if (
      !registration?.active ||
      !registration.pushManager ||
      !('Notification' in window)
    )
      message.value = 'Hãy mở bản cài trên trình duyệt hỗ trợ thông báo.'
    else key.value = data.publicKey
  } catch {
    message.value = 'Không kiểm tra được thiết bị. Hãy mở lại hộp thông báo.'
  } finally {
    busy.value = false
  }
})
async function toggle() {
  if (busy.value || !registration) return
  busy.value = true
  try {
    if (enabled.value) {
      const sub = await currentDevice()
      if (sub) {
        await api.delete(url, { data: { fingerprint: await fingerprint(sub) } })
        await sub.unsubscribe()
      }
      enabled.value = false
      message.value = 'Đã tắt thông báo trên thiết bị này.'
    } else {
      if ((await Notification.requestPermission()) !== 'granted') {
        message.value =
          'Chưa được cấp quyền. Bạn có thể đổi quyền trong cài đặt trình duyệt.'
        return
      }
      const sub = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: key.value,
      })
      try {
        await api.post(url, sub.toJSON())
      } catch (error) {
        await sub.unsubscribe()
        throw error
      }
      enabled.value = true
      message.value = 'Đã bật thông báo trên thiết bị này.'
    }
  } catch {
    message.value =
      'Không thay đổi được thông báo. Kiểm tra mạng và quyền của trình duyệt.'
  } finally {
    busy.value = false
  }
}
</script>
<template>
  <div class="device-settings">
    <section>
      <h2><v-icon :icon="mdiBellRingOutline" /> Trên thiết bị này</h2>
      <p>
        Nhận lời nhắc từ các không gian của bạn từ 8 giờ sáng. Thông báo có thể
        đến muộn tùy kết nối và lịch chạy máy chủ.
      </p>
      <p v-if="message" role="status">{{ message }}</p>
      <v-btn
        v-if="key || enabled"
        :loading="busy"
        color="primary"
        variant="tonal"
        @click="toggle"
        >{{ enabled ? 'Tắt thông báo' : 'Bật thông báo' }}</v-btn
      >
    </section>
    <section>
      <h2><v-icon :icon="mdiCellphoneArrowDown" /> Cài Nhà Mình Nè!</h2>
      <p>
        <strong>Android</strong> · Mở Chrome, chọn menu ⋮ rồi Cài đặt ứng dụng
        hoặc Thêm vào màn hình chính.
      </p>
      <p>
        <strong>iPhone, iPad</strong> · Mở Safari, chọn Chia sẻ rồi Thêm vào Màn
        hình chính. Từ iOS 16.4, hãy mở ứng dụng từ biểu tượng mới để bật thông
        báo.
      </p>
      <p>
        <strong>Máy tính</strong> · Chọn biểu tượng cài đặt trên thanh địa chỉ
        Chrome.
      </p>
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
</style>
