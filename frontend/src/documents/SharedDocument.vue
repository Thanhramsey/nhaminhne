<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const loading = ref(true)
const error = ref('')
const fileUrl = ref('')
const mime = ref('')
const controller = new AbortController()

onMounted(async () => {
  if (window.location.protocol !== 'https:') {
    error.value = 'Cần mở link bằng kết nối HTTPS an toàn.'
    loading.value = false
    return
  }
  const token = new URLSearchParams(route.hash.slice(1)).get('document_share')
  if (!token || !/^[a-f0-9]{64}$/.test(token)) {
    error.value = 'Link không hợp lệ, đã hết hạn hoặc đã bị thu hồi.'
    loading.value = false
    return
  }
  try {
    const response = await fetch('/api/v1/document-shares/view', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ token }),
      credentials: 'omit',
      cache: 'no-store',
      referrerPolicy: 'no-referrer',
      signal: controller.signal,
    })
    if (!response.ok) {
      error.value = response.status === 404
        ? 'Link không hợp lệ, đã hết hạn hoặc đã bị thu hồi.'
        : response.status === 403
          ? 'Máy chủ chưa xác nhận kết nối HTTPS an toàn. Hãy liên hệ người quản lý.'
          : response.status === 429
            ? 'Có quá nhiều lượt mở. Vui lòng thử lại sau.'
        : 'Chưa tải được tệp. Hãy kiểm tra kết nối rồi thử lại.'
      return
    }
    const blob = await response.blob()
    if (!['application/pdf', 'image/jpeg', 'image/png'].includes(blob.type)) {
      error.value = 'Định dạng tệp không được hỗ trợ.'
      return
    }
    if (controller.signal.aborted) return
    mime.value = blob.type
    fileUrl.value = URL.createObjectURL(blob)
  } catch {
    if (!controller.signal.aborted) error.value = 'Chưa tải được tệp. Hãy kiểm tra kết nối rồi thử lại.'
  } finally {
    loading.value = false
  }
})

onBeforeUnmount(() => {
  controller.abort()
  if (fileUrl.value) URL.revokeObjectURL(fileUrl.value)
})
</script>

<template>
  <v-app>
    <main class="shared-document">
      <header>
        <p>Nhà Mình Nè!</p>
        <h1>Tệp giấy tờ được chia sẻ</h1>
      </header>
      <p v-if="loading" role="status">Đang tải tệp…</p>
      <v-alert v-else-if="error" type="error">{{ error }}</v-alert>
      <template v-else-if="fileUrl">
        <p>Đây là tệp riêng được người gửi chia sẻ. Vui lòng không chuyển tiếp nếu chưa được đồng ý.</p>
        <img v-if="mime.startsWith('image/')" :src="fileUrl" alt="Tệp giấy tờ được chia sẻ" />
        <iframe v-else :src="fileUrl" title="Tệp PDF được chia sẻ" />
        <a :href="fileUrl" target="_blank" rel="noopener noreferrer">Mở tệp trong tab mới</a>
        <small>Nếu PDF không hiển thị đầy đủ trên điện thoại, hãy mở tệp trong tab mới.</small>
      </template>
    </main>
  </v-app>
</template>

<style scoped>
.shared-document { width: min(100% - 24px, 960px); margin: 24px auto; display: grid; gap: 16px; }
.shared-document header p { color: rgb(var(--v-theme-primary)); font-weight: 700; }
.shared-document h1 { font-size: 22px; }
.shared-document p { line-height: 1.5; }
.shared-document img { display: block; max-width: 100%; height: auto; margin: auto; }
.shared-document iframe { width: 100%; height: 70dvh; min-height: 360px; border: 1px solid #dce5e9; border-radius: 8px; }
.shared-document a { color: rgb(var(--v-theme-primary)); min-height: 44px; display: inline-flex; align-items: center; font-weight: 600; }
</style>
