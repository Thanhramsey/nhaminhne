<script setup lang="ts">
import { computed, ref } from 'vue'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
import { useAccount } from '../account/store'
import { type Plan, type Send, type Summary } from './types'
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const props = defineProps<{
  info: Plan
  busy: boolean
  send: Send
  groups: Summary[]
}>()
defineEmits<{ create: []; group: [id: number] }>()
const account = useAccount()
const role = account.profile!.active.role
const user = account.profile!.user.id
const write = role !== 'viewer'
const day = ref(today()),
  hour = ref('09:00'),
  place = ref(''),
  task = ref('')
const responses = { yes: 'Tham gia', maybe: 'Chưa chắc', no: 'Không tham gia' }
const me = computed(
  () => props.info.participants.find((p) => p.user_id === user)?.status,
)
const name = (id: number) =>
  account.details?.members.find((m) => m.user_id === id)?.name ?? 'Thành viên'
async function propose() {
  if (
    await props.send('post', '/options', {
      day: day.value,
      hour: hour.value,
      place: place.value,
    })
  )
    place.value = ''
}
async function add() {
  if (await props.send('post', '/tasks', { title: task.value })) task.value = ''
}
async function choose(id: number) {
  if (await ask('Xác nhận', 'Chốt phương án này và kết thúc bình chọn?'))
    props.send('put', '/choose', { option_id: id })
}
</script>
<template>
  <div class="activity-grid">
    <div>
      <section>
        <h2>Thời gian & địa điểm</h2>
        <p v-if="!info.options.length">
          Chưa có đề xuất. Hãy chọn một buổi phù hợp nhé!
        </p>
        <p v-else-if="!info.plan.chosen_option_id && write">
          Mỗi người một phiếu. Bạn có thể đổi trước khi chốt.
        </p>
        <article
          v-for="option in info.options"
          :key="option.id"
          :class="{ picked: info.plan.chosen_option_id === option.id }"
        >
          <div class="activity-row">
            <strong>{{ viDate(option.day) }} · {{ option.hour }}</strong
            ><span>{{ option.votes }} phiếu</span>
          </div>
          <p>{{ option.place }}</p>
          <strong v-if="info.plan.chosen_option_id === option.id"
            >Đã chốt</strong
          >
          <div v-if="write && !info.plan.chosen_option_id" class="actions">
            <v-btn
              color="primary"
              :disabled="busy"
              :variant="info.vote === option.id ? 'flat' : 'tonal'"
              :aria-pressed="info.vote === option.id"
              @click="send('put', '/vote', { option_id: option.id })"
              >{{
                info.vote === option.id ? 'Đã bình chọn' : 'Bình chọn'
              }}</v-btn
            >
            <v-btn
              v-if="role === 'owner' || info.plan.created_by === user"
              :disabled="busy"
              @click="choose(option.id)"
              >Chốt</v-btn
            >
          </div>
        </article>
        <form
          v-if="write && !info.plan.chosen_option_id"
          @submit.prevent="propose"
        >
          <h3>Thêm đề xuất</h3>
          <DateField v-model="day" label="Ngày hẹn" />
          <v-text-field
            v-model="hour"
            label="Giờ hẹn (HH:mm)"
            required
            pattern="([01][0-9]|2[0-3]):[0-5][0-9]"
            maxlength="5"
            hide-details
          />
          <v-text-field
            v-model.trim="place"
            maxlength="120"
            label="Địa điểm"
            required
            hide-details
          />
          <v-btn type="submit" color="primary" :disabled="busy || !place"
            >Gửi đề xuất</v-btn
          >
        </form>
      </section>
      <section>
        <h2>Nhóm chi của kèo</h2>
        <p v-if="!groups.length">Bạn chưa tham gia nhóm chi nào của kèo này.</p>
        <div class="actions">
          <v-btn
            v-for="g in groups"
            :key="g.id"
            variant="tonal"
            @click="$emit('group', g.id)"
            >{{ g.title }}</v-btn
          >
          <v-btn v-if="write" color="primary" @click="$emit('create')"
            >Tạo nhóm chi cho kèo</v-btn
          >
        </div>
      </section>
    </div>
    <div>
      <section>
        <h2>Ai sẽ tham gia?</h2>
        <div v-if="write" class="actions">
          <v-btn
            v-for="(label, key) in responses"
            :key="key"
            :aria-pressed="me === key"
            :variant="me === key ? 'flat' : 'tonal'"
            :disabled="busy"
            color="primary"
            @click="send('put', '/attendance', { status: key })"
            >{{ label }}</v-btn
          >
        </div>
        <p v-if="!info.participants.length">Chưa có ai phản hồi.</p>
        <div
          v-for="p in info.participants"
          :key="p.user_id"
          class="activity-row"
        >
          <strong>{{ name(p.user_id) }}</strong><span>{{
            responses[p.status]
          }}</span>
        </div>
      </section>
      <section>
        <h2>Việc cần chuẩn bị</h2>
        <p v-if="!info.tasks.length">Danh sách đang trống.</p>
        <button
          type="button"
          v-for="item in info.tasks"
          :key="item.id"
          class="todo"
          :aria-pressed="!!item.done"
          :disabled="busy || !write"
          @click="send('put', '/tasks/' + item.id, { done: !item.done })"
        >
          {{ item.done ? '✓' : '○' }} {{ item.title }}
        </button>
        <form v-if="write" @submit.prevent="add">
          <v-text-field
            label="Việc cần làm"
            v-model.trim="task"
            required
            maxlength="120"
            hide-details
          />
          <v-btn
            type="submit"
            variant="tonal"
            color="primary"
            :disabled="busy || !task"
            >Thêm việc</v-btn
          >
        </form>
      </section>
    </div>
  </div>
</template>
