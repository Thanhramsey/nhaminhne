<script setup lang="ts">
import DateField from './DateField.vue'
import { reactive, ref, watch } from 'vue'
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
})
watch(
  () => data.starts_on,
  (date) => {
    if (date >= min && date <= max && data.leap_policy !== 'both')
      data.leap_policy = lunar(date).isLeap ? 'leap' : 'regular'
  },
)
const busy = ref(false),
  error = ref('')
async function save(remove = false) {
  if (busy.value) return
  if (remove && !confirm('Xóa sự kiện và tất cả lần lặp cùng lời nhắc?')) return
  if (
    e &&
    !remove &&
    (
      [
        'recurrence',
        'starts_on',
        'lead_days',
        'leap_policy',
        'missing_policy',
      ] as const
    ).some((k) => data[k] !== e[k]) &&
    !confirm(
      'Đổi lịch sẽ đặt lại trạng thái nhắc của mọi người trong chuỗi. Tiếp tục?',
    )
  )
    return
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
    <form @submit.prevent="save()">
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
        Nhắc khi mở ứng dụng</label
      >
      <label v-if="data.lead_days !== null"
        >Nhắc trước (0–30 ngày)<input
          v-model.number="data.lead_days"
          type="number"
          min="0"
          max="30"
          required
      /></label>
      <p v-if="error" role="alert">{{ error }}</p>
      <div class="actions">
        <v-btn color="primary" type="submit" :loading="busy">Lưu sự kiện</v-btn
        ><v-btn :disabled="busy" @click="emit('close')">Hủy</v-btn
        ><v-btn v-if="e" color="error" variant="text" @click="save(true)"
          >Xóa</v-btn
        >
      </div>
    </form>
  </section>
</template>
