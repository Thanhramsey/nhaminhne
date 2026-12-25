<script setup lang="ts">
import { ref, onBeforeUnmount } from 'vue'
import { VDialog, VCard, VCardTitle, VCardText, VCardActions, VChip, VSpacer } from 'vuetify/components'
import { mdiCheck, mdiPaletteOutline } from '@mdi/js'
import { api, useAccount } from './store'
import { palettes, paletteFor, previewColor, type ColorKey } from './appearance'
const emit = defineEmits<{ close: [] }>()
const account = useAccount()
const selected = ref<ColorKey>(paletteFor(account.profile?.user.color_theme).key)
const busy = ref(false), error = ref('')
function select(key: ColorKey) { selected.value = key; previewColor.value = key }
onBeforeUnmount(() => { previewColor.value = null })
async function save() {
  if (busy.value || !account.profile) return
  busy.value = true; error.value = ''
  const userId = account.profile.user.id
  try {
    await api.put('/me/appearance', { color_theme: selected.value })
    if (account.profile?.user.id === userId) account.profile.user.color_theme = selected.value
    emit('close')
  } catch { error.value = 'Chưa lưu được màu giao diện. Hãy kiểm tra kết nối và thử lại.' }
  finally { busy.value = false }
}
</script>
<template>
  <v-dialog :model-value="true" :persistent="busy" max-width="480" scrollable attach=".v-application" aria-label="Màu giao diện" @update:model-value="!$event && emit('close')">
    <v-card class="appearance-settings">
      <v-card-title><v-icon :icon="mdiPaletteOutline" /> Màu giao diện</v-card-title>
      <v-card-text>
        <p class="appearance-help">Chọn màu để xem trước. Lưu để dùng cho tài khoản trên web và app.</p>
        <div class="palette-grid" role="group" aria-label="Chọn màu chủ đạo">
          <button v-for="palette in palettes" :key="palette.key" type="button" :disabled="busy" :aria-pressed="selected === palette.key" @click="select(palette.key)">
            <span class="palette-swatch" :style="{ background: palette.primary }"><v-icon v-if="selected === palette.key" :icon="mdiCheck" size="22" /></span><span>{{ palette.name }}</span>
          </button>
        </div>
        <div class="palette-preview"><strong>Xem trước</strong><div class="palette-preview-row"><v-chip color="primary" variant="tonal">Đang chọn</v-chip><v-btn color="primary" tabindex="-1" aria-hidden="true">Nút thao tác</v-btn></div></div>
        <p class="appearance-help">Màu lỗi, cảnh báo và thu chi giữ nguyên để dễ phân biệt. Giao diện sáng/tối vẫn dùng cài đặt hiện tại.</p>
        <v-alert v-if="error" type="error" density="compact">{{ error }}</v-alert>
      </v-card-text>
      <v-card-actions><v-btn variant="text" :disabled="busy" @click="select('jade')">Mặc định</v-btn><v-spacer /><v-btn :disabled="busy" @click="emit('close')">Hủy</v-btn><v-btn color="primary" variant="flat" :loading="busy" @click="save">Lưu màu</v-btn></v-card-actions>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.appearance-help { font-size:13px; color:var(--muted); line-height:1.6; margin:0 0 14px; }
.palette-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; }
.palette-grid button { display:grid; justify-items:center; gap:8px; padding:12px 4px; min-width:0; border:1px solid var(--line); border-radius:12px; color:var(--ink); font-size:12px; background:var(--card); }
.palette-grid button[aria-pressed=true] { border-color:var(--accent); background:var(--soft); }
.palette-swatch { width:40px; height:40px; border-radius:50%; display:grid; place-items:center; color:white; }
.palette-preview { padding:14px; margin:16px 0; border-radius:12px; background:var(--soft); }
.palette-preview-row { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-top:12px; }
@media(max-width:350px) { .palette-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
</style>
