<script setup lang="ts">
import DateField from './DateField.vue'
import { reactive, ref, watch } from 'vue'
import { VDialog, VCard } from 'vuetify/components'
import { api } from '../account/store'
import { min, max, lunar, lunarLabel } from './dates'
import { repeats, type Draft, type Item } from './events'
const props = defineProps<{
  day: string
  event?: Item
  path: string
  space: string
}>()
const emit = defineEmits<{ close: []; saved: [string] }>()
const e = props.event
const data = reactive<Draft>({
  title: e?.title ?? '',
  starts_on: e?.starts_on ?? props.day,
  recurrence: e?.recurrence ?? 'once',
  leap_policy: e?.leap_policy ?? (lunar(props.day).isLeap ? 'leap' : 'regular'),
  missing_policy: e?.missing_policy ?? 'last',
  lead_days: e ? e.lead_days : 0,
  reminder_time: e?.reminder_time ?? '08:00',
  reminder_repeat_days: e?.reminder_repeat_days ?? 0,
})
watch(
  () => data.starts_on,
  (date) => {
    if (date >= min && date <= max && data.leap_policy !== 'both')
      data.leap_policy = lunar(date).isLeap ? 'leap' : 'regular'
  },
)
const busy = ref(false),
  error = ref(''), confirmOpen = ref(false), pendingRemove = ref(false)
function reminderChanged() {
  return !!e && ((['recurrence', 'starts_on', 'lead_days', 'leap_policy', 'missing_policy'] as const)
    .some((k) => data[k] !== e[k]) || data.reminder_time !== (e.reminder_time ?? '08:00') || data.reminder_repeat_days !== (e.reminder_repeat_days ?? 0))
}
function requestSave(remove = false) {
  if (busy.value) return
  pendingRemove.value = remove
  if (remove || reminderChanged()) { confirmOpen.value = true; return }
  void save()
}
async function confirmSave() {
  confirmOpen.value = false
  await save(pendingRemove.value)
}
async function save(remove = false) {
  if (busy.value) return
  busy.value = true
  try {
    if (e) {
      if (remove) await api.delete(props.path + '/' + e.id)
      else await api.put(props.path + '/' + e.id, data)
    } else await api.post(props.path, data)
    emit('saved', remove || e ? props.day : data.starts_on)
  } catch {
    error.value =
      'Không lưu được. Kiểm tra thông tin, kết nối và quyền sửa lịch.'
  } finally {
    busy.value = false
  }
}
</script>
<template>
  <section class="editor">
    <h2>{{ e ? 'Sửa sự kiện' : 'Thêm sự kiện' }}</h2>
    <p class="mb-4">{{ space }}</p>
    <form @submit.prevent="requestSave()">
      <v-text-field
        v-model.trim="data.title"
        required
        maxlength="120"
        label="Tên sự kiện"
        placeholder="Ví dụ: Giỗ ông, sinh nhật, lịch hẹn"
      />
      <DateField v-model="data.starts_on" label="Ngày bắt đầu" />
      <p v-if="data.starts_on >= min && data.starts_on <= max" class="mb-3">
        Âm lịch · {{ lunarLabel(data.starts_on) }}
      </p>
      <v-select
        v-model="data.recurrence"
        label="Lặp lại"
        :items="
          Object.entries(repeats).map(([value, title]) => ({ value, title }))
        "
      />
      <p
        v-if="
          data.recurrence === 'lunar' &&
          data.starts_on >= min &&
          data.starts_on <= max &&
          data.leap_policy !== 'both' &&
          (data.leap_policy === 'leap') !== lunar(data.starts_on).isLeap
        "
        class="mb-3"
      >
        Quy tắc này bỏ qua ngày bắt đầu. Lịch sẽ hiện từ lần khớp tiếp theo.
      </p>
      <v-select
        v-if="data.recurrence === 'lunar'"
        label="Tháng âm lịch"
        v-model="data.leap_policy"
        :items="[
          { title: 'Chỉ tháng thường', value: 'regular' },
          { title: 'Chỉ tháng nhuận (có thể cách nhiều năm)', value: 'leap' },
          { title: 'Cả tháng thường và tháng nhuận', value: 'both' },
        ]"
      />
      <v-select
        v-if="['lunar', 'yearly', 'monthly'].includes(data.recurrence)"
        label="Nếu không có ngày này"
        v-model="data.missing_policy"
        :items="[
          { title: 'Dùng ngày cuối tháng', value: 'last' },
          { title: 'Bỏ qua lần này', value: 'skip' },
        ]"
      />
      <label
        ><input
          type="checkbox"
          :checked="data.lead_days !== null"
          @change="data.lead_days = data.lead_days === null ? 0 : null"
        />
        Bật nhắc sự kiện</label
      >
      <label v-if="data.lead_days !== null"
        >Nhắc trước (0–30 ngày)<input
          v-model.number="data.lead_days"
          type="number"
          min="0"
          max="30"
          required
      /></label>
      <div v-if="data.lead_days !== null" class="event-reminder-options">
        <v-select v-model="data.reminder_time" label="Giờ nhắc · Việt Nam" :items="Array.from({ length: 96 }, (_, i) => { const value = String(Math.floor(i / 4)).padStart(2, '0') + ':' + String(i % 4 * 15).padStart(2, '0'); return { title: value, value } })" :disabled="busy" />
        <v-select v-model="data.reminder_repeat_days" label="Nhắc lại khi chưa hoàn thành" :items="[{ title: 'Không nhắc lại', value: 0 }, { title: 'Mỗi ngày', value: 1 }, { title: 'Mỗi 3 ngày', value: 3 }, { title: 'Mỗi 7 ngày', value: 7 }]" :disabled="busy" />
        <small>Nhắc trước 0 ngày là nhắc đúng ngày sự kiện. Push gửi theo giờ đã chọn, có thể trễ vài phút. Nhắc lại tối đa đến 7 ngày sau sự kiện hoặc trước lần nhắc của kỳ kế tiếp; bấm Hoàn thành để dừng. Thiết bị cần bật thông báo.</small>
      </div>
      <p v-if="error" role="alert">{{ error }}</p>
      <div class="actions">
        <v-btn color="primary" type="submit" :loading="busy">Lưu sự kiện</v-btn
        ><v-btn :disabled="busy" @click="emit('close')">Hủy</v-btn
        ><v-btn v-if="e" color="error" variant="text" @click="requestSave(true)"
          >Xóa</v-btn
        >
      </div>
    </form>
    <VDialog v-model="confirmOpen" attach=".v-application" max-width="440" aria-label="Xác nhận thay đổi lịch">
      <v-card class="pa-5">
        <h3>{{ pendingRemove ? 'Xóa sự kiện?' : 'Đổi lịch nhắc?' }}</h3>
        <p class="my-4">{{ pendingRemove ? 'Sự kiện và toàn bộ lời nhắc liên quan sẽ bị xóa.' : 'Thay đổi ngày, chu kỳ, giờ hoặc cách nhắc sẽ đặt lại trạng thái nhắc của mọi người trong chuỗi.' }}</p>
        <div class="actions">
          <v-btn color="primary" :loading="busy" @click="confirmSave">{{ pendingRemove ? 'Xóa sự kiện' : 'Xác nhận lưu' }}</v-btn>
          <v-btn :disabled="busy" @click="confirmOpen = false">Quay lại</v-btn>
        </div>
      </v-card>
    </VDialog>
  </section>
</template>
<style scoped>
.event-reminder-options { display: grid; gap: 12px; margin: 16px 0; }
.event-reminder-options small { color: var(--muted); font-size: 12px; line-height: 1.6; }
</style>
