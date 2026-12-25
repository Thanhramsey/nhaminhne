<script setup lang="ts">
import { VDialog, VCard, VCardTitle, VCardText, VCardActions, VSpacer } from 'vuetify/components'
import { mdiBellOutline, mdiCellphoneArrowDown, mdiClose } from '@mdi/js'
import DeviceSettings from '../reminders/DeviceSettings.vue'
import InstallGuide from '../reminders/InstallGuide.vue'
defineProps<{ section: 'notifications' | 'install' }>()
defineEmits<{ close: []; section: [value: 'notifications' | 'install'] }>()
</script>
<template>
  <v-dialog :model-value="true" max-width="640" scrollable attach=".v-application" aria-label="Cài đặt thiết bị" @update:model-value="!$event && $emit('close')">
    <v-card class="device-preferences">
      <v-card-title class="preferences-heading"><span>Cài đặt thiết bị</span><v-btn :icon="mdiClose" variant="text" aria-label="Đóng cài đặt" @click="$emit('close')" /></v-card-title>
      <v-card-text>
        <div class="preferences-tabs" role="group" aria-label="Nhóm cài đặt">
          <v-btn :variant="section === 'notifications' ? 'flat' : 'tonal'" color="primary" :prepend-icon="mdiBellOutline" :aria-pressed="section === 'notifications'" @click="$emit('section', 'notifications')">Thông báo</v-btn>
          <v-btn :variant="section === 'install' ? 'flat' : 'tonal'" color="primary" :prepend-icon="mdiCellphoneArrowDown" :aria-pressed="section === 'install'" @click="$emit('section', 'install')">Cài ứng dụng</v-btn>
        </div>
        <DeviceSettings v-if="section === 'notifications'" :show-install="false" />
        <div v-else class="install-preferences"><InstallGuide /><p>Trên máy tính: chọn biểu tượng cài đặt trên thanh địa chỉ Chrome hoặc Edge.</p></div>
      </v-card-text>
      <v-card-actions><v-spacer /><v-btn @click="$emit('close')">Đóng</v-btn></v-card-actions>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.preferences-heading { display:flex; align-items:center; justify-content:space-between; gap:8px; font-size:18px; }
.preferences-tabs { display:flex; gap:8px; margin:0 0 16px; }
.preferences-tabs .v-btn { flex:1; min-width:0; font-size:13px; }
.install-preferences p { font-size:13px; color:var(--muted); line-height:1.6; }
.device-preferences :deep(.device-settings > section) { padding:0; margin:0; box-shadow:none; border:0; }
@media(max-width:380px) { .preferences-tabs { gap:4px; }.preferences-tabs .v-btn { padding-inline:8px; font-size:12px; } }
</style>
