<script setup lang="ts">
import { VDialog, VCard } from "vuetify/components";
import { mdiClose } from "@mdi/js";
defineProps<{
  dialog: boolean;
  modelValue: boolean;
  title: string;
  busy: boolean;
}>();
const emit = defineEmits<{ "update:modelValue": [value: boolean] }>();
</script>

<template>
  <v-dialog
    v-if="dialog"
    :model-value="modelValue"
    max-width="1040"
    class="vehicle-detail-dialog"
    attach=".v-application"
    :persistent="busy"
    aria-label="Chi tiết xe"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <v-card class="vehicle-detail-card">
      <header class="vehicle-detail-header">
        <div>
          <span>Hồ sơ xe</span>
          <h2>{{ title }}</h2>
        </div>
        <v-btn
          icon
          variant="text"
          :disabled="busy"
          aria-label="Đóng chi tiết xe"
          @click="emit('update:modelValue', false)"
          ><v-icon :icon="mdiClose"
        /></v-btn>
      </header>
      <div class="vehicle-detail-content"><slot /></div>
      <footer class="vehicle-detail-footer">
        <v-btn
          :disabled="busy"
          variant="tonal"
          @click="emit('update:modelValue', false)"
          >Đóng chi tiết</v-btn
        >
      </footer>
    </v-card>
  </v-dialog>
  <section v-else><slot /></section>
</template>

<style>
.vehicle-detail-dialog.v-dialog > .v-overlay__content {
  margin: 12px;
  width: min(1040px, calc(100% - 24px));
  max-height: calc(100dvh - 24px);
}
.vehicle-detail-card.v-card {
  display: flex;
  flex-direction: column;
  max-height: calc(100dvh - 24px);
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 16px;
}
.vehicle-detail-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
  gap: 16px;
  padding: 20px 24px;
  border-bottom: 1px solid var(--line);
}
.vehicle-detail-header span {
  font-size: 12px;
  color: var(--muted);
}
.vehicle-detail-header h2 {
  margin: 4px 0 0;
  font-size: 21px;
  overflow-wrap: anywhere;
}
.vehicle-detail-content {
  min-height: 0;
  overflow: auto;
  padding: 24px;
}
.vehicle-detail-content h3 {
  margin: 24px 0 12px;
  font-size: 16px;
}
.vehicle-detail-content p {
  margin: 10px 0;
  overflow-wrap: anywhere;
}
.vehicle-detail-content article {
  padding: 16px;
  margin: 12px 0;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--shade);
}
.vehicle-detail-content article.vehicle-log-record {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(150px, auto) auto;
  align-items: center;
  gap: 4px 14px;
  padding: 10px 4px;
  margin: 0;
  border: 0;
  border-bottom: 1px solid var(--line);
  border-radius: 0;
  background: transparent;
}
.vehicle-log-record > b { min-width: 0; }
.vehicle-log-record > p { margin: 0; color: var(--muted); font-size: 13px; }
.vehicle-log-record > p:nth-of-type(2) { grid-column: 1 / 3; }
.vehicle-log-record > .actions { grid-column: 3; grid-row: 1 / span 2; flex-wrap: nowrap; }
.vehicle-history-pagination,
.registry-pagination { align-items: center; justify-content: flex-end; gap: 8px; margin: 14px 0; }
.vehicle-history-pagination > span,
.registry-pagination > span { margin-right: auto; color: var(--muted); font-size: 13px; }
.vehicle-detail-content .actions {
  gap: 8px;
}
.vehicle-detail-footer {
  display: flex;
  justify-content: flex-end;
  padding: 14px 24px;
  border-top: 1px solid var(--line);
  flex-shrink: 0;
}
@media (max-width: 599px) {
  .vehicle-detail-header,
  .vehicle-detail-content {
    padding: 18px;
  }
  .vehicle-detail-footer {
    padding: 12px 18px;
  }
  .vehicle-detail-content article.vehicle-log-record { grid-template-columns: minmax(0, 1fr) auto; }
  .vehicle-log-record > p:nth-of-type(2) { grid-column: 1 / -1; }
  .vehicle-log-record > .actions { grid-column: 1 / -1; grid-row: auto; flex-wrap: wrap; }
}
</style>
