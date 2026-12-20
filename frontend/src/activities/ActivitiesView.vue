<script setup lang="ts">
import { ref, computed, onUnmounted } from 'vue'
import axios from 'axios'
import { api, useAccount } from '../account/store'
import type { Index, Plan, Group, Send } from './types'
import PlanView from './PlanView.vue'
import GroupView from './GroupView.vue'
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const account = useAccount()
const active = account.profile!.active
const user = account.profile!.user.id
const write = active.role !== 'viewer'
const homes = account.profile!.spaces.filter(
  (s) => s.type === 'household' && s.role === 'owner',
)
const root = '/families/' + active.id
const tab = ref<'plans' | 'expense-groups'>('plans')
const index = ref<Index>({ plans: [], groups: [], people: [] })
const items = computed(() =>
  tab.value === 'plans' ? index.value.plans : index.value.groups,
)
const id = ref<number>(),
  plan = ref<Plan>(),
  group = ref<Group>()
const current = computed(() => root + '/' + tab.value + '/' + id.value)
const link = computed(
  () => index.value.groups.find((g) => g.id === id.value)?.plan_id,
)
const options = computed(() =>
  index.value.people.flatMap((p) => [
    { title: p.name, value: String(p.id) },
    ...(p.household_id
      ? [
          {
            title: p.household + ' · ' + p.name + ' đại diện',
            value: p.id + '-' + p.household_id,
          },
        ]
      : []),
  ]),
)
const busy = ref(false),
  error = ref(''),
  creating = ref(false),
  title = ref(''),
  participants = ref<string[]>([]),
  planId = ref<number | null>(null),
  home = ref<number | null>(null)
const valid = computed(() => {
  const ids = participants.value.map((p) => Number(p.split('-')[0]))
  return (
    ids.includes(user) && ids.length >= 2 && new Set(ids).size === ids.length
  )
})
const controller = new AbortController()
const signal = controller.signal
onUnmounted(() => controller.abort())
async function run(work: () => Promise<void>) {
  if (busy.value) return false
  busy.value = true
  error.value = ''
  try {
    await work()
    return true
  } catch (e) {
    if (signal.aborted) return false
    const code = axios.isAxiosError(e) ? e.response?.status : 0
    if (code === 401 || code === 419) {
      account.$reset()
      account.error = 'Hãy đăng nhập lại.'
      return false
    }
    if (code === 404 || code === 403) {
      group.value = undefined
      plan.value = undefined
      index.value = { plans: [], groups: [], people: [] }
      creating.value = false
    }
    error.value =
      code === 409
        ? 'Thông tin đã thay đổi hoặc bị trùng. Bấm Làm mới để kiểm tra.'
        : code === 422
          ? 'Hãy kiểm tra lựa chọn và dữ liệu vừa nhập.'
          : code === 404 || code === 403
            ? 'Bạn không còn quyền hoặc dữ liệu không tồn tại.'
            : 'Không kết nối được. Hãy làm mới trước khi thử lại.'
    return false
  } finally {
    busy.value = false
  }
}
async function details() {
  if (!id.value) return
  const { data } = await api.get(current.value, { signal })
  if (tab.value === 'plans') plan.value = data
  else group.value = data
}
async function reload(next?: number) {
  index.value = (await api.get<Index>(root + '/activities', { signal })).data
  home.value =
    index.value.people.find((p) => p.id === user)?.household_id ?? null
  id.value = items.value.find((i) => i.id === next)?.id ?? items.value[0]?.id
  plan.value = undefined
  group.value = undefined
  await details()
}
function show(key: typeof tab.value, next?: number) {
  if (busy.value) return
  creating.value = false
  tab.value = key
  run(() => reload(next))
}
function pickMembers(values: string[]) {
  // A representative can hold only one share. The latest selection wins.
  participants.value = Array.from(
    new Map(values.map((value) => [value.split('-')[0], value])).values(),
  )
}
function start(key: typeof tab.value, forPlan: number | null = null) {
  if (busy.value) return
  title.value = ''
  participants.value = [String(user)]
  planId.value = forPlan
  tab.value = key
  creating.value = true
  error.value = ''
}
async function create() {
  await run(async () => {
    const members = participants.value.map((p) => {
      const [person, h] = p.split('-')
      return { user_id: Number(person), household_id: h ? Number(h) : null }
    })
    const { data } = await api.post(
      root + '/' + tab.value,
      {
        title: title.value,
        ...(tab.value === 'plans' ? {} : { plan_id: planId.value, members }),
      },
      { signal },
    )
    creating.value = false
    await reload(data.id)
  })
}
async function share() {
  if (
    !await ask('Lưu thay đổi',
      'Cập nhật tên hộ bạn đại diện trong đại gia đình này? Việc này không thay đổi nhóm chi cũ.',
    )
  )
    return
  run(async () => {
    await api.put(root + '/delegate', { household_id: home.value }, { signal })
    await reload(id.value)
  })
}
const send: Send = (method, path, body) =>
  run(async () => {
    await api.request({ method, url: current.value + path, data: body, signal })
    await details()
  })
show('plans')
</script>
<template>
  <div class="activities">
    <p class="scope-caption">{{ active.name }}</p>
    <div class="activity-row">
      <div class="calendar-tabs">
        <button
          :disabled="busy"
          :aria-pressed="tab === 'plans'"
          @click="show('plans')"
        >
          Lên kèo</button
        ><button
          :disabled="busy"
          :aria-pressed="tab === 'expense-groups'"
          @click="show('expense-groups')"
        >
          Chia tiền
        </button>
      </div>
      <v-btn variant="text" :disabled="busy" @click="show(tab, id)"
        >Làm mới</v-btn
      >
    </div>
    <v-alert v-if="error" type="error" role="alert">{{ error }}</v-alert>
    <p role="status" v-if="busy">Đang cập nhật…</p>
    <section v-if="creating">
      <form class="activity-create-form" @submit.prevent="create">
        <h2>
          {{ tab === 'plans' ? 'Tạo kèo' : 'Tạo nhóm chi' }} · {{ active.name }}
        </h2>
        <template v-if="tab === 'expense-groups'">
          <div class="expense-group-fields">
            <div class="expense-group-primary">
              <v-text-field
                v-model.trim="title"
                label="Tên nhóm chi"
                maxlength="100"
                required
                hide-details
              />
              <v-select
                label="Liên kết với kèo"
                v-model="planId"
                :items="index.plans"
                item-value="id"
                clearable
                no-data-text="Chưa có kèo"
              />
            </div>
            <div class="expense-group-participants">
              <v-select
                label="Người hoặc hộ tham gia"
                :model-value="participants"
                @update:model-value="pickMembers"
                :items="options"
                multiple
                chips
                closable-chips
              />
              <p>
                Chọn ít nhất hai người, gồm cả bạn. Mỗi tài khoản chỉ đại diện một
                phần, cá nhân hoặc hộ đã đăng ký. Danh sách cố định sau khi tạo.
                Chỉ người được chọn còn trong đại gia đình mới xem được khoản chi.
              </p>
            </div>
          </div>
        </template>
        <template v-else>
          <v-text-field
            v-model.trim="title"
            label="Tên kèo"
            maxlength="100"
            required
            hide-details
          />
        </template>
        <div class="actions">
          <v-btn
            color="primary"
            type="submit"
            :disabled="busy || !title || (tab === 'expense-groups' && !valid)"
            >Tạo</v-btn
          ><v-btn :disabled="busy" @click="show(tab)">Hủy</v-btn>
        </div>
      </form>
    </section>
    <template v-else>
      <section class="activity-row">
        <v-select
          v-if="items.length"
          :model-value="id"
          :label="tab === 'plans' ? 'Kèo đang xem' : 'Nhóm chi đang xem'"
          :disabled="busy"
          :items="items"
          item-value="id"
          @update:model-value="show(tab, $event)"
        />
        <p v-else>
          {{
            tab === 'plans'
              ? 'Chưa có kèo trong đại gia đình.'
              : 'Bạn chưa tham gia nhóm chi nào.'
          }}
        </p>
        <v-btn
          v-if="write"
          color="primary"
          :disabled="busy"
          @click="start(tab)"
          >{{ tab === 'plans' ? 'Tạo kèo' : 'Tạo nhóm chi' }}</v-btn
        >
      </section>
      <PlanView
        v-if="tab === 'plans' && plan"
        :key="plan.plan.id"
        :info="plan"
        :busy="busy"
        :send="send"
        :groups="index.groups.filter((g) => g.plan_id === id)"
        @create="start('expense-groups', id)"
        @group="show('expense-groups', $event)"
      />
      <GroupView
        v-if="tab === 'expense-groups' && group"
        :key="id"
        :info="group"
        :busy="busy"
        :send="send"
        :plan="index.plans.find((p) => p.id === link)"
        @plan="show('plans', $event)"
      />
      <section v-if="tab === 'expense-groups' && write && homes.length">
        <details>
          <summary>Đại diện hộ khi chia tiền</summary>
          <p>
            Bạn có thể chia sẻ tên một hộ do bạn quản lý để mọi người chọn khi
            tạo nhóm. Sổ thu chi và danh sách thành viên hộ vẫn riêng tư. Xóa
            lựa chọn rồi lưu để ngừng chia sẻ.
          </p>
          <v-select
            label="Hộ đại diện"
            v-model="home"
            :items="homes"
            item-title="name"
            item-value="id"
            clearable
          />
          <v-btn color="primary" variant="tonal" :disabled="busy" @click="share"
            >Lưu lựa chọn</v-btn
          >
        </details>
      </section>
    </template>
  </div>
</template>
<style>
.activities .calendar-tabs {
  flex: 1;
  max-width: 460px;
  margin: 0;
}
.activity-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
}
.activity-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
  padding-block: 10px;
}
section.activity-row {
  padding: 18px;
}
.activity-row h2 {
  margin: 0;
}
.activity-row > .v-input {
  min-width: min(100%, 210px);
}
.activities form:not(.activity-create-form) {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 14px;
  margin-top: 14px;
  max-width: 740px;
}
.activities .activity-create-form {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 14px;
  margin-top: 14px;
}
.activities .activity-create-form h2,
.activities .activity-create-form > .actions {
  grid-column: 1 / -1;
}
.activities .expense-group-fields {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
  align-items: start;
  gap: 24px;
}
.activities .expense-group-primary,
.activities .expense-group-participants {
  display: grid;
  align-content: start;
  gap: 14px;
  min-width: 0;
}
.activities form .mb-3,
.activities form h2 {
  margin: 0 !important;
}
.activities p {
  color: var(--muted);
  font-size: 14px;
  margin: 10px 0;
}
.activities .picked {
  background: var(--soft);
  padding: 14px;
  border-radius: 8px;
}
.activities .todo {
  display: block;
  min-height: 44px;
  text-align: left;
  width: 100%;
}
.activities .todo[aria-pressed='true'] {
  color: var(--accent);
  text-decoration: line-through;
}
.activities .v-btn__content {
  white-space: normal;
  overflow-wrap: anywhere;
}
.activities .v-btn {
  max-width: 100%;
  height: auto !important;
}
.activities > .v-alert {
  position: sticky;
  top: var(--bar);
  z-index: 3;
}
@media (min-width: 960px) {
  .activity-grid {
    grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
    gap: 18px;
  }
}
@media (max-width: 480px) {
  .activities > .activity-row > .calendar-tabs {
    flex-basis: 100%;
  }
  .activities .calendar-tabs button {
    font-size: 14px;
  }
}
@media (max-width: 900px) {
  .activities .expense-group-fields {
    grid-template-columns: minmax(0, 1fr);
    gap: 14px;
  }
}
</style>
