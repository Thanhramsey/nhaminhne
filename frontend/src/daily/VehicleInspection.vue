<script setup lang="ts">
import { ref } from 'vue'
import { mdiOpenInNew } from '@mdi/js'

const portal = 'https://gcndangkiem.vr.org.vn/'
const loaded = ref(false)
</script>

<template>
  <div class="inspection">
    <p>Nhập biển đăng ký và 6 ký tự cuối số khung trực tiếp trên cổng Cục Đăng kiểm Việt Nam. Nhà Mình Nè không lưu thông tin tra cứu.</p>
    <div class="portal-link">
      <small>Nếu không hiện mã xác thực hoặc kết quả, mở cổng riêng.</small>
      <a :href="portal" target="_blank" rel="noopener noreferrer">Mở cổng đăng kiểm <v-icon :icon="mdiOpenInNew" size="16" /></a>
    </div>
    <small v-if="!loaded" role="status">Đang mở biểu mẫu…</small>
    <iframe title="Tra cứu giấy chứng nhận kiểm định điện tử" :src="portal" referrerpolicy="no-referrer"
      sandbox="allow-forms allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-downloads"
      @load="loaded = true" />
  </div>
</template>

<style scoped>
.inspection { display:grid; gap:10px; font-size:14px; }
.inspection p { margin:0; }
.portal-link { display:flex; flex-wrap:wrap; gap:6px; align-items:center; justify-content:space-between; color:var(--muted); }
.portal-link a { color:var(--accent); font-weight:600; padding:6px 0; }
.inspection iframe { width:100%; height:clamp(340px,60dvh,690px); border:1px solid var(--line); border-radius:12px; background:white; }
</style>
