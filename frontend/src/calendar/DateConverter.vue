<script setup lang="ts">
import { computed, ref } from 'vue'
import { VCard, VCheckbox, VDialog } from 'vuetify/components'
import { mdiClose } from '@mdi/js'
import DateField from './DateField.vue'
import { lunar, lunarLabel, solar, viDate } from './dates'
const props = defineProps<{ initial: string }>()
const emit = defineEmits<{ close: []; pick: [day: string] }>()
const day = ref(props.initial)
const fromLunar = ref(false)
const input = ref(lunar(day.value))
const result = computed(() => fromLunar.value
  ? solar(input.value.date, input.value.month, input.value.year, input.value.isLeap)
  : day.value)
function change(isLunar: boolean) {
  if (isLunar === fromLunar.value) return
  if (isLunar) input.value = lunar(day.value)
  else if (result.value) day.value = result.value
  fromLunar.value = isLunar
}
</script>
<template>
  <v-dialog :model-value="true" attach=".v-application" max-width="480" aria-label="Đổi ngày âm dương" @update:model-value="emit('close')">
    <v-card class="date-converter">
      <header><h2>Đổi ngày âm dương</h2><v-btn variant="text" icon aria-label="Đóng" @click="emit('close')"><v-icon :icon="mdiClose" /></v-btn></header>
      <div class="directions">
        <v-btn v-for="direction in [false,true]" :key="String(direction)" :aria-pressed="fromLunar === direction" color="primary"
          :variant="fromLunar === direction ? 'flat' : 'tonal'" @click="change(direction)">{{ direction ? 'Âm → Dương' : 'Dương → Âm' }}</v-btn>
      </div>
      <DateField v-if="!fromLunar" v-model="day" label="Ngày dương lịch" />
      <div v-else>
        <div class="lunar-fields">
          <v-text-field v-model.number="input.date" label="Ngày" type="number" inputmode="numeric" min="1" max="30" hide-details variant="outlined" />
          <v-text-field v-model.number="input.month" label="Tháng" type="number" inputmode="numeric" min="1" max="12" hide-details variant="outlined" />
          <v-text-field v-model.number="input.year" label="Năm" type="number" inputmode="numeric" min="1999" max="2099" hide-details variant="outlined" />
        </div>
        <v-checkbox v-model="input.isLeap" label="Tháng nhuận" color="primary" hide-details />
      </div>
      <output aria-live="polite">{{ result ? (fromLunar ? 'Dương lịch · ' + viDate(result) : 'Âm lịch · ' + lunarLabel(result)) : 'Ngày không tồn tại hoặc ngoài khoảng 2000–2099.' }}</output>
      <v-btn color="primary" :disabled="!result" @click="result && emit('pick', result)">Mở trên lịch</v-btn>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.date-converter { padding: 12px 16px 18px; gap: 18px; }
header { display: flex; align-items: center; justify-content: space-between; }
h2 { font-size: 18px; margin: 0; }
.directions, .lunar-fields { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 8px; }
.directions .v-btn { padding: 0 3px; font-size: 13px; }
.lunar-fields { grid-template-columns: minmax(0,1fr) minmax(0,1fr) minmax(0,1.25fr); }
output { text-align: center; font-weight: 600; background: var(--soft); color: var(--accent); border-radius: 10px; padding: 14px; }
</style>
