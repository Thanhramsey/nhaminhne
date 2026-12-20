<script setup lang="ts">
import { computed } from 'vue'
import { VCard, VDialog } from 'vuetify/components'
import { mdiAlertOutline, mdiHelpCircleOutline } from '@mdi/js'
import { pendingConfirmation as request, answerConfirmation as answer } from './confirmation'

const caution = computed(() =>
  ['Xóa', 'Gỡ', 'Dừng', 'Tắt sổ', 'Xác nhận hủy'].includes(request.value?.action ?? ''),
)
</script>
<template>
  <v-dialog
    :model-value="!!request"
    attach=".v-application"
    max-width="420"
    aria-labelledby="confirmation-title"
    aria-describedby="confirmation-message"
    @update:model-value="!$event && answer(false)"
  >
    <v-card v-if="request" class="confirmation-sheet">
      <h2 id="confirmation-title">
        <v-icon :icon="caution ? mdiAlertOutline : mdiHelpCircleOutline"
          :color="caution ? 'error' : 'primary'" size="24" />
        {{ request.action === 'Xác nhận' ? 'Xác nhận thao tác' : request.action }}
      </h2>
      <p id="confirmation-message">{{ request.message }}</p>
      <div class="confirmation-buttons">
        <v-btn variant="text" @click="answer(false)">Quay lại</v-btn>
        <v-btn :color="caution ? 'error' : 'primary'" variant="flat" @click="answer(true)">
          {{ request.action }}
        </v-btn>
      </div>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.confirmation-sheet { padding: 22px; border-radius: 16px; overflow-y: auto; background: var(--card); }
h2 { display: flex; align-items: center; gap: 10px; font-size: 18px; margin: 0; }
p { margin: 14px 0 22px; font-size: 15px; line-height: 1.6; overflow-wrap: anywhere; }
.confirmation-buttons { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 8px; }
.confirmation-buttons .v-btn { min-height: 44px; }
@media (max-width: 420px) {
  .confirmation-sheet { padding: 16px; }
  .confirmation-buttons .v-btn { padding-inline: 10px; }
}
</style>
