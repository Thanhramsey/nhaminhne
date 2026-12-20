<script setup lang="ts">
import { computed } from 'vue'
import { VProgressLinear } from 'vuetify/components'
import { mdiClose, mdiPause, mdiPlay, mdiRefresh, mdiCheckCircle } from '@mdi/js'
import type { Upload } from './journalUploads'

const props = defineProps<{ items: Upload[]; busy: boolean; saved: boolean; invalid: (item: Upload) => string }>()
defineEmits<{ pause: [item: Upload]; remove: [item: Upload]; retry: [item: Upload] }>()
const done = computed(() => props.items.filter(t => t.status === 'done').length)
const labels = {
  waiting: 'Chờ tải', preparing: 'Chuẩn bị', sending: 'Đang tải', processing: 'Đang lưu',
  done: 'Đã tải', paused: 'Tạm dừng', failed: 'Chưa tải xong',
}
function size(bytes: number) {
  return bytes < 1024 ** 2 ? Math.ceil(bytes / 1024) + ' KB' : (bytes / 1024 ** 2).toFixed(1) + ' MB'
}
</script>

<template>
  <div v-if="items.length" class="pending-media">
    <strong role="status">{{ saved ? 'Đã lưu nhật ký · ' + done + '/' + items.length + ' tệp hoàn tất' : items.length + ' tệp đã chọn' }}</strong>
    <div v-for="item in items" :key="item.id" class="upload-row">
      <video v-if="item.file.type.startsWith('video/')" :src="item.preview" preload="metadata" muted playsinline />
      <img v-else :src="item.preview" loading="lazy" alt="" />
      <div class="file-info">
        <strong>{{ item.file.name }}</strong>
        <small :class="{ 'text-error': invalid(item) || item.message }">
          {{ size(item.optimized?.size ?? item.file.size) }} · {{ invalid(item) || item.message || labels[item.status] }}
          {{ item.status === 'sending' || item.status === 'paused' ? item.progress + '%' : '' }}
        </small>
        <v-progress-linear v-if="saved" :model-value="item.progress" :indeterminate="item.status === 'processing'"
          :color="item.status === 'failed' ? 'error' : 'primary'" rounded height="5" />
      </div>
      <div class="file-buttons">
        <v-icon v-if="item.status === 'done'" :icon="mdiCheckCircle" color="primary" />
        <v-btn type="button" v-else-if="busy && saved && ['sending', 'preparing', 'waiting'].includes(item.status)" icon variant="text"
          :aria-label="'Tạm dừng ' + item.file.name" @click="$emit('pause', item)"><v-icon :icon="mdiPause" /></v-btn>
        <template v-else-if="!busy">
          <v-btn type="button" v-if="saved" icon variant="text" color="primary"
            :aria-label="'Tải lại ' + item.file.name" @click="$emit('retry', item)">
            <v-icon :icon="item.status === 'failed' ? mdiRefresh : mdiPlay" />
          </v-btn>
          <v-btn type="button" icon variant="text" color="error" :aria-label="'Bỏ tệp ' + item.file.name"
            @click="$emit('remove', item)"><v-icon :icon="mdiClose" /></v-btn>
        </template>
      </div>
    </div>
    <small v-if="saved && done < items.length">Giữ biểu mẫu mở để tiếp tục tải. Đóng biểu mẫu sẽ bỏ các tệp chưa xong.</small>
  </div>
</template>
<style scoped>
.pending-media { margin: 14px 0; font-size: 14px; }
.upload-row { display: grid; grid-template-columns: 52px minmax(0,1fr) auto; align-items: center; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--line); }
.upload-row img, .upload-row video { width: 52px; height: 52px; object-fit: cover; border-radius: 10px; background: var(--shade); }
.file-info strong { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 13px; }
small { display: block; margin: 4px 0; color: var(--muted); }
.file-buttons { display: flex; align-items: center; }
.file-buttons .v-btn { width: 44px; height: 44px; }
</style>
