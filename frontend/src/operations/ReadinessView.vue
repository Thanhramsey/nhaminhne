<script setup lang="ts">
import { ref, onUnmounted } from 'vue'
import { api } from '../account/store'
const busy = ref(false),
  checked = ref(false),
  connected = ref(false),
  cachedApi = ref(false),
  cacheReadable = ref(true),
  installed = ref(false)
const secure = window.isSecureContext,
  https = location.protocol === 'https:',
  supports = 'serviceWorker' in navigator
const controller = new AbortController()
onUnmounted(() => controller.abort())
async function check() {
  if (busy.value) return
  busy.value = true
  checked.value = false
  cachedApi.value = false
  cacheReadable.value = true
  try {
    connected.value =
      (await api.get('/health', { signal: controller.signal })).data.status ===
      'ok'
  } catch {
    connected.value = false
  }
  installed.value = window.matchMedia('(display-mode: standalone)').matches
  try {
    if ('caches' in window)
      for (const name of await caches.keys()) {
        const cache = await caches.open(name)
        if (
          (await cache.keys()).some((r) =>
            /^\/(api|sanctum)(\/|$)/.test(new URL(r.url).pathname),
          )
        )
          cachedApi.value = true
      }
  } catch {
    cacheReadable.value = false
  }
  if (!controller.signal.aborted) {
    checked.value = true
    busy.value = false
  }
}
check()
</script>
<template>
  <div class="readiness-view">
    <section class="readiness-hero">
      <span aria-hidden="true">🛡️</span>
      <div>
        <h2>Kiểm tra ứng dụng</h2>
        <p>Xem kết nối và khả năng dùng ứng dụng trên thiết bị này.</p>
      </div>
    </section>
    <div class="actions">
      <v-btn color="primary" :loading="busy" @click="check">Kiểm tra lại</v-btn>
    </div>
    <p v-if="busy" role="status">Đang kiểm tra thiết bị và kết nối…</p>
    <div v-if="checked" class="readiness-grid">
      <section>
        <h3>🌐 Kết nối dữ liệu</h3>
        <p>
          {{
            connected
              ? 'API phản hồi bình thường.'
              : 'Chưa kết nối được. Dữ liệu mới cần có mạng và máy chủ hoạt động.'
          }}
        </p>
      </section>
      <section>
        <h3>🔐 Kết nối trình duyệt</h3>
        <p>
          {{
            https
              ? 'Đang dùng HTTPS.'
              : secure
                ? 'Đang dùng môi trường cục bộ của trình duyệt. Khi đưa lên hosting cần HTTPS.'
                : 'Chưa dùng kết nối an toàn. PWA có thể bị giới hạn.'
          }}
        </p>
      </section>
      <section>
        <h3>📱 Ứng dụng trên thiết bị</h3>
        <p>
          {{
            supports
              ? 'Trình duyệt hỗ trợ service worker.'
              : 'Trình duyệt chưa hỗ trợ service worker.'
          }}
          {{
            installed
              ? 'Đang mở ở chế độ ứng dụng.'
              : 'Đang mở trong trình duyệt.'
          }}
        </p>
        <p>
          Cài đặt và thông báo trên Android/iPhone cần kiểm tra trên thiết bị
          thật.
        </p>
      </section>
      <section>
        <h3>🔒 Dữ liệu riêng và ngoại tuyến</h3>
        <p>
          {{
            !cacheReadable
              ? 'Không đọc được bộ nhớ đệm để kiểm tra.'
              : cachedApi
                ? 'Phát hiện yêu cầu API trong cache. Cần người vận hành kiểm tra trước khi dùng dữ liệu thật.'
                : 'Không thấy yêu cầu API trong bộ nhớ đệm.'
          }}
        </p>
        <p>Ngoại tuyến chỉ mở giao diện; chưa ghi dữ liệu khi mất mạng.</p>
      </section>
      <section>
        <h3>💾 Sao lưu và khôi phục</h3>
        <p>
          Người vận hành cần sao lưu mã hóa, giữ khóa riêng và thử khôi phục
          trước khi dùng dữ liệu thật. Trang này không tải bản sao toàn hệ thống
          hoặc hiển thị dữ liệu của hộ khác.
        </p>
      </section>
      <section>
        <h3>✅ Dùng thử cùng gia đình</h3>
        <p>
          Dùng dữ liệu giả để kiểm tra đăng nhập, đổi không gian, lời nhắc và
          biểu mẫu trên thiết bị của bạn. Kết quả ở đây không thay cho nghiệm
          thu hosting hoặc kiểm tra bảo mật toàn hệ thống.
        </p>
      </section>
    </div>
  </div>
</template>
<style>
.readiness-hero {
  display: flex;
  gap: 20px;
  align-items: center;
  background: var(--soft);
}
.readiness-hero > span {
  font-size: 44px;
}
.readiness-grid {
  display: grid;
  gap: 20px;
  grid-template-columns: repeat(auto-fit, minmax(min(320px, 100%), 1fr));
}
.readiness-grid section {
  margin: 0;
  min-width: 0;
}
.readiness-view p {
  margin: 12px 0;
  overflow-wrap: anywhere;
}
</style>
