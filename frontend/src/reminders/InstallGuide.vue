<script setup lang="ts">
import { computed, ref } from 'vue'
import { mdiExportVariant, mdiDotsVertical, mdiPlusBoxOutline, mdiCellphoneArrowDown, mdiCheckCircleOutline } from '@mdi/js'
const ios = ref(/iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1))
const step = ref(0)
const steps = computed(() => ios.value ? [
  [mdiExportVariant,'Chia sẻ','Mở trang này bằng Safari. Nhấn biểu tượng Chia sẻ hoặc mở menu trang rồi chọn Chia sẻ.'],
  [mdiPlusBoxOutline,'Thêm vào Màn hình chính','Cuộn xuống trong bảng chia sẻ. Nếu thiếu mục này, chọn Sửa tác vụ để thêm.'],
  [mdiCheckCircleOutline,'Thêm','Bật “Mở dưới dạng ứng dụng web” nếu có. Nhấn Thêm ở góc trên rồi mở Nhà Mình Nè từ màn hình chính.'],
] : [
  [mdiDotsVertical,'Menu Chrome','Mở trang này bằng Chrome trên Android. Nhấn ba chấm ở góc trên bên phải.'],
  [mdiCellphoneArrowDown,'Thêm vào màn hình chính','Chọn Thêm vào màn hình chính rồi chọn Cài đặt. Một số máy hiển thị ngay mục Cài ứng dụng.'],
  [mdiCheckCircleOutline,'Cài đặt','Xác nhận Cài đặt và mở Nhà Mình Nè từ danh sách ứng dụng. Nếu chỉ thấy Tạo lối tắt, hãy kiểm tra xem app đã cài chưa.'],
])
</script>
<template>
  <div class="walk">
    <div class="platform">
      <v-btn v-for="platform in [true,false]" :key="String(platform)" color="primary" :variant="ios===platform?'flat':'text'"
        :aria-pressed="ios===platform" @click="ios=platform; step=0">{{ platform ? 'iPhone / iPad' : 'Android' }}</v-btn>
    </div>
    <div class="mock" aria-hidden="true">
      <div class="bar"><span>● ● ●</span> {{ ios ? 'Safari' : 'Chrome' }}
        <v-icon v-if="!ios && !step" color="primary" :icon="mdiDotsVertical" />
      </div>
      <strong>Nhà Mình Nè!</strong>
      <div class="choice"><v-icon :icon="steps[step][0]" /> {{ steps[step][1] }}</div>
    </div>
    <div aria-live="polite"><b>Bước {{ step+1 }} · {{ steps[step][1] }}</b><br>{{ steps[step][2] }}</div>
    <div class="navigation">
      <v-btn variant="text" :disabled="step===0" @click="step--">Trước</v-btn>
      <span>{{ step+1 }} / 3</span>
      <v-btn variant="tonal" color="primary" @click="step=(step+1)%3">{{ step===2?'Xem lại':'Tiếp' }}</v-btn>
    </div>
  </div>
</template>
<style scoped>
.walk { display:grid; gap:12px; margin-top:12px; font-size:14px; line-height:1.55 }
.navigation,.platform,.bar,.choice { display:flex; justify-content:space-between; align-items:center; gap:6px }
.platform .v-btn { flex:1; padding-inline:5px }
.mock { background:var(--soft); border-radius:14px; border:1px solid var(--line); text-align:center; overflow:hidden }
.bar { background:var(--shade); padding:6px 12px; font-size:12px; margin-bottom:12px }
.choice { margin:10px; padding:10px; background:var(--surface,white); color:var(--accent); justify-content:center; border:1px solid currentColor; border-radius:9px; font-weight:600 }
</style>
