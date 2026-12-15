<script setup lang="ts">
import { ref, defineAsyncComponent } from 'vue'
import { useDate } from 'vuetify'
import { VDialog } from 'vuetify/components'
import { mdiCalendarMonthOutline } from '@mdi/js'
import { min, max, viDate, today } from './dates'
const VDatePicker = defineAsyncComponent(() =>
  import('vuetify/components/VDatePicker').then((module) => module.VDatePicker),
)
withDefaults(
  defineProps<{ label: string; earliest?: string; latest?: string }>(),
  {
    earliest: min,
    latest: max,
  },
)
const day = defineModel<string>({ required: true })
const adapter = useDate()
const open = ref(false)
function pick(value: unknown) {
  if (value) day.value = adapter.toISO(value)
  open.value = false
}
</script>
<template>
  <v-dialog
    v-model="open"
    class="date-dialog"
    :aria-label="'Chọn ngày · ' + label"
    width="380"
  >
    <template #activator="{ props }">
      <v-text-field
        v-bind="props"
        :label="label"
        :model-value="viDate(day)"
        :append-inner-icon="mdiCalendarMonthOutline"
        readonly
        variant="outlined"
        color="primary"
        hide-details
        class="mb-3"
        @keydown.enter.prevent="open = true"
        @keydown.space.prevent="open = true"
      />
    </template>
    <v-date-picker
      :model-value="adapter.parseISO(day)"
      :min="earliest"
      :max="latest"
      :first-day-of-week="1"
      color="primary"
      width="100%"
      hide-header
      @update:model-value="pick"
    >
      <template #actions>
        <v-btn @click="pick(adapter.parseISO(today()))">Hôm nay</v-btn>
        <v-btn @click="open = false">Đóng</v-btn>
      </template>
    </v-date-picker>
  </v-dialog>
</template>
<style>
.date-dialog.v-dialog > .v-overlay__content {
  max-width: calc(100% - 16px);
  margin: 8px;
}
.date-dialog .v-date-picker-month__days {
  grid-template-columns: repeat(7, minmax(0, 1fr));
  column-gap: 0;
  justify-items: center;
}
.date-dialog .v-date-picker-month__day {
  max-width: 100%;
  height: 44px;
}
</style>
