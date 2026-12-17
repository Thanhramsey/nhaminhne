<script setup lang="ts">
import FamilyTree from './FamilyTree.vue'
import {
  mdiArrowDownRight,
  mdiHeartOutline,
  mdiLinkOff,
  mdiLinkPlus,
  mdiClose,
} from '@mdi/js'
import { vehicleTypes, plateLabel, vehicleIcon } from './vehicles'
import { VDialog } from 'vuetify/components'
import { ref, computed, onUnmounted, watch } from 'vue'
const props = defineProps<{ initialModule?: Module }>()
const emit = defineEmits<{ 'module-change': [module: Module] }>()
import { api, useAccount } from '../account/store'
import axios from 'axios'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
import { money } from '../finance/ledger'
import {
  modules,
  fields,
  dates,
  logKinds,
  type Module,
  type RecordItem,
  type Detail,
  type Edge,
} from './config'
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id
const choices = (Object.keys(modules) as Module[]).filter((m) =>
  space.type === 'family_group'
    ? m === 'people'
    : space.type === 'household'
      ? m !== 'people'
      : m === 'bills',
)
const module = ref<Module>(
  props.initialModule && choices.includes(props.initialModule)
    ? props.initialModule
    : choices[0],
)
const base = computed(
  () => '/tools/' + space.type + '/' + space.id + '/' + module.value,
)
const genderLabels: Record<string, string> = {
  male: 'Nam',
  female: 'Nữ',
  other: 'Khác',
  unspecified: 'Không tiết lộ',
}
const accountCandidates = ref<{ id: number; name: string }[]>([]),
  linkedUser = ref<number | null>(null)
const rows = ref<RecordItem[]>([]),
  edges = ref<Edge[]>([]),
  detail = ref<Detail>(),
  busy = ref(false),
  error = ref(''),
  editing = ref(false)
const editingId = ref<number>(),
  logEditing = ref(false)
const id = ref<number>(),
  name = ref(''),
  values = ref<Record<string, string | number>>({})
const extra = ref<{ label: string; date: string; recurrence: string }[]>([])
const remind = ref(false),
  remindDay = ref(today()),
  recurrence = ref('once')
const day = ref(today()),
  kind = ref('fuel'),
  amount = ref('0'),
  odo = ref('0'),
  litres = ref(''),
  full = ref(false),
  note = ref('')
const from = ref<number>(),
  to = ref<number>(),
  relation = ref('parent')
const linkEditing = ref(false)
function openRelationship() {
  from.value = id.value
  to.value = undefined
  relation.value = 'parent'
  error.value = ''
  linkEditing.value = true
}
watch(from, () => {
  if (to.value === from.value) to.value = undefined
})
if (module.value === 'bills') kind.value = 'payment'
const controller = new AbortController(),
  signal = controller.signal
onUnmounted(() => controller.abort())
const write = computed(
  () =>
    space.role === 'owner' ||
    (space.role === 'member' &&
      (!detail.value || detail.value.record.created_by === user)),
)
async function run(work: () => Promise<void>) {
  if (busy.value) return
  busy.value = true
  error.value = ''
  try {
    await work()
  } catch (e) {
    if (signal.aborted) return
    const code = axios.isAxiosError(e) ? e.response?.status : 0
    if (code === 401 || code === 419) {
      account.$reset()
      return
    }
    error.value =
      code === 422
        ? 'Kiểm tra ngày, quan hệ, số tiền hoặc số km.'
        : code === 409
          ? 'Dữ liệu đã thay đổi hoặc yêu cầu bị trùng. Hãy làm mới.'
          : 'Không cập nhật được. Kiểm tra kết nối và quyền.'
    if (code === 403 || code === 404) {
      detail.value = undefined
      rows.value = []
      editing.value = false
      logEditing.value = false
    }
  } finally {
    busy.value = false
  }
}
async function list() {
  const all: RecordItem[] = []
  let page = 1,
    last = 1
  do {
    const { data } = await api.get(base.value, { params: { page }, signal })
    all.push(...data.items)
    edges.value = data.relationships
    accountCandidates.value = data.account_candidates ?? []
    last = data.last_page
    page++
  } while (page <= last)
  rows.value = all
}
function load() {
  run(async () => {
    await list()
    if (id.value) await show(id.value)
  })
}
async function show(key: number) {
  detail.value = (
    await api.get<Detail>(base.value + '/' + key, { signal })
  ).data
  id.value = key
  linkedUser.value = detail.value.record.linked_user_id ?? null
  odo.value = String(detail.value.record.details.odo ?? 0)
  if (
    detail.value.record.vehicle_type === 'electric_motorcycle' &&
    kind.value === 'fuel'
  )
    kind.value = 'maintenance'
}
function linkAccount() {
  run(async () => {
    await api.put(
      base.value + '/' + id.value + '/account',
      { user_id: linkedUser.value, version: detail.value!.record.version },
      { signal },
    )
    await list()
    await show(id.value!)
  })
}
function switchModule(m: Module) {
  if (busy.value) return
  logEditing.value = false
  module.value = m
  emit('module-change', m)
  detail.value = undefined
  id.value = undefined
  editing.value = false
  kind.value = m === 'bills' ? 'payment' : 'fuel'
  load()
}
const vehicleType = ref<RecordItem['vehicle_type']>(null),
  licensePlate = ref('')
function edit(row?: RecordItem) {
  vehicleType.value = row?.vehicle_type ?? null
  licensePlate.value = row?.license_plate ?? ''
  if (busy.value) return
  editingId.value = row?.id
  name.value = row?.name ?? ''
  values.value = { ...(row?.details ?? {}) }
  remind.value = !!detail.value?.reminder && !!row
  remindDay.value = detail.value?.reminder?.starts_on ?? today()
  recurrence.value = detail.value?.reminder?.recurrence ?? 'once'
  extra.value =
    (row ? detail.value?.reminders : [])?.map((r) => ({ ...r })) ?? []
  editing.value = true
}
function dateToggle(key: string, checked: boolean) {
  if (checked) values.value[key] = today()
  else delete values.value[key]
}
async function save() {
  await run(async () => {
    const body = {
      reminders: extra.value,
      name: name.value,
      details: values.value,
      ...(module.value === 'vehicles'
        ? {
            vehicle_type: vehicleType.value,
            license_plate: licensePlate.value.trim() || null,
          }
        : {}),
      version: detail.value?.record.version,
      reminder: remind.value
        ? {
            date: remindDay.value,
            label: module.value === 'people' ? 'Ngày giỗ' : 'Nhắc hạn',
            recurrence: recurrence.value,
          }
        : null,
    }
    if (editingId.value) {
      await api.put(base.value + '/' + editingId.value, body, { signal })
      id.value = editingId.value
    } else id.value = (await api.post(base.value, body, { signal })).data.id
    editing.value = false
    await list()
    await show(id.value!)
  })
}
function remove() {
  if (
    !detail.value ||
    !confirm(
      'Xóa vĩnh viễn hồ sơ, quan hệ, nhật ký, hóa đơn và mọi nhắc lịch liên kết?',
    )
  )
    return
  run(async () => {
    await api.delete(base.value + '/' + id.value, {
      data: { version: detail.value!.record.version },
      signal,
    })
    detail.value = undefined
    id.value = undefined
    await list()
  })
}
function changeLog(item: Detail['logs'][number], drop = false) {
  if (
    !confirm(
      drop
        ? 'Xóa nhật ký? Chỉ hoàn kỳ hóa đơn mới nhất khi hạn chưa bị sửa.'
        : 'Sửa số tiền và ghi chú?',
    )
  )
    return
  const cost = drop ? null : prompt('Số tiền nguyên VND', String(item.amount))
  if (!drop && cost === null) return
  run(async () => {
    await api.request({
      method: drop ? 'delete' : 'put',
      url: base.value + '/' + id.value + '/logs/' + item.id,
      data: { version: item.version, amount: cost, note: item.note },
      signal,
    })
    await show(id.value!)
  })
}
function link() {
  run(async () => {
    await api.post(
      base.value + '/relationships',
      {
        from_person_id: from.value,
        to_person_id: to.value,
        kind: relation.value,
      },
      { signal },
    )
    await list()
    linkEditing.value = false
  })
}
function unlink(edge: Edge) {
  if (confirm('Gỡ quan hệ này?'))
    run(async () => {
      await api.delete(base.value + '/relationships/' + edge.id, { signal })
      await list()
    })
}
const logId = ref(crypto.randomUUID())
function log() {
  run(async () => {
    const ml = /^\d+(?:[.,]\d{1,3})?$/.test(litres.value)
      ? Math.round(Number(litres.value.replace(',', '.')) * 1000)
      : null
    await api.post(
      base.value + '/' + id.value + '/logs',
      {
        day: day.value,
        kind: kind.value,
        amount: amount.value,
        ...(module.value === 'vehicles'
          ? { odo: odo.value, millilitres: ml, full: full.value }
          : {}),
        note: note.value,
        request_id: logId.value,
      },
      { signal },
    )
    logEditing.value = false
    logId.value = crypto.randomUUID()
    await show(id.value!)
  })
}
function upload(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file) return
  run(async () => {
    const data = new FormData()
    data.append('file', file)
    await api.post(base.value + '/' + id.value + '/attachments', data, {
      signal,
    })
    await show(id.value!)
  })
}
function download(file: number) {
  run(async () => {
    const data = (
      await api.get(base.value + '/' + id.value + '/attachments/' + file, {
        signal,
        responseType: 'blob',
      })
    ).data
    const a = document.createElement('a')
    a.href = URL.createObjectURL(data)
    a.download = 'hoa-don'
    a.click()
    setTimeout(() => URL.revokeObjectURL(a.href), 1000)
  })
}
const label = (key: number) =>
  rows.value.find((r) => r.id === key)?.name ?? 'Thành viên'
const relatives = computed(() =>
  id.value
    ? edges.value.filter(
        (e) => e.from_person_id === id.value || e.to_person_id === id.value,
      )
    : edges.value,
)
load()
</script>
<template>
  <div class="tool-module">
    <div class="tool-toolbar">
      <div class="tool-toolbar-heading">
        <h2>🏡 {{ modules[module] }}</h2>
        <p>{{ space.name }} · Hồ sơ và những điều cần nhớ.</p>
      </div>
      <div class="tool-picker">
        <v-select
          :model-value="module"
          label="Phân hệ"
          :items="choices.map((value) => ({ value, title: modules[value] }))"
          :disabled="busy"
          @update:model-value="switchModule"
        />
        <div class="actions">
          <v-btn :disabled="busy" @click="load">Làm mới</v-btn
          ><v-btn
            v-if="space.role !== 'viewer'"
            color="primary"
            :disabled="busy"
            @click="edit()"
            >Thêm mới</v-btn
          >
        </div>
      </div>
    </div>
    <v-alert v-if="error && !editing && !logEditing" type="error">{{
      error
    }}</v-alert>
    <p v-if="busy" role="status">Đang xử lý…</p>
    <v-dialog
      v-model="editing"
      class="tool-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Biểu mẫu hồ sơ"
      ><section class="tools-form">
        <h2>
          {{ editingId ? 'Chỉnh sửa' : 'Thêm mới' }} · {{ modules[module] }}
        </h2>
        <form @submit.prevent="save">
          <fieldset :disabled="busy" class="tool-fields">
            <v-text-field
              v-model.trim="name"
              required
              maxlength="100"
              :label="module === 'people' ? 'Họ tên' : 'Tên'"
            />
            <template v-if="module === 'vehicles'">
              <v-select
                v-model="vehicleType"
                label="Loại xe"
                :items="vehicleTypes"
              />
              <v-text-field
                v-model.trim="licensePlate"
                label="Biển số xe"
                maxlength="20"
                autocomplete="off"
                hint="Có thể nhập dấu cách, chấm hoặc gạch ngang; bỏ trống nếu chưa có."
                persistent-hint
              />
            </template>
            <template v-for="(label, key) in fields[module]" :key="key">
              <template v-if="dates.includes(key)">
                <label
                  ><input
                    type="checkbox"
                    :checked="key in values"
                    @change="
                      dateToggle(
                        key,
                        ($event.target as HTMLInputElement).checked,
                      )
                    "
                  />
                  {{ label }}</label
                >
                <DateField
                  v-if="key in values"
                  v-model="values[key] as string"
                  :label="label"
                  :earliest="module === 'people' ? '1900-01-01' : '2000-01-01'"
                />
              </template>
              <v-text-field
                v-else
                v-model="values[key]"
                :label="label"
                :inputmode="
                  ['odo', 'amount', 'period', 'next_km'].includes(key)
                    ? 'numeric'
                    : 'text'
                "
              />
            </template>
            <v-text-field
              v-model="values.note"
              label="Ghi chú chia sẻ trong không gian này"
              maxlength="240"
            />
            <label
              ><input type="checkbox" v-model="remind" /> Liên kết lời nhắc vào
              lịch chung</label
            >
            <template v-if="remind"
              ><DateField v-model="remindDay" label="Ngày nhắc" /><v-select
                v-model="recurrence"
                label="Lặp nhắc"
                :items="[
                  { title: 'Một lần', value: 'once' },
                  { title: 'Hằng tháng', value: 'monthly' },
                  { title: 'Hằng năm dương', value: 'yearly' },
                  { title: 'Hằng năm âm (tháng thường)', value: 'lunar' },
                ]"
            /></template>
            <p v-if="remind">
              Nhắc trước 3 ngày. Ngày nhắc là ngày dương đối chiếu, chọn lặp âm
              để giữ ngày âm tương ứng. Có thể tra bằng tiện ích đổi ngày.
            </p>
            <h3>Các hạn nhắc bổ sung</h3>
            <div v-for="(r, i) in extra" :key="i" class="tool-fields">
              <v-text-field
                v-model="r.label"
                label="Tên hạn nhắc"
                maxlength="30"
              />
              <DateField v-model="r.date" label="Ngày hạn" />
              <v-select
                v-model="r.recurrence"
                label="Chu kỳ nhắc"
                :items="[
                  { title: 'Một lần', value: 'once' },
                  { title: 'Hằng tháng', value: 'monthly' },
                  { title: 'Hằng năm', value: 'yearly' },
                  { title: 'Hằng năm âm', value: 'lunar' },
                ]"
              />
              <v-btn @click="extra.splice(i, 1)" color="error" variant="text"
                >Gỡ hạn nhắc</v-btn
              >
            </div>
            <v-btn
              :disabled="extra.length >= 8"
              @click="
                extra.push({
                  label: module === 'bills' ? 'Hạn thanh toán' : 'Hạn nhắc',
                  date: today(),
                  recurrence: 'once',
                })
              "
              >Thêm hạn nhắc</v-btn
            >
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn type="submit" color="primary" :disabled="busy || !name"
                >Lưu hồ sơ</v-btn
              ><v-btn @click="editing = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section></v-dialog
    >
    <div
      class="tool-grid"
      :class="{ 'has-detail': !!detail, 'people-grid': module === 'people' }"
    >
      <section>
        <h2>{{ module === 'people' ? '🌳 Cây gia đình' : modules[module] }}</h2>
        <FamilyTree
          v-if="module === 'people'"
          :people="rows"
          :edges="edges"
          :selected="id"
          @pick="run(() => show($event))"
        />
        <p v-if="!rows.length">
          Chưa có dữ liệu. Chỉ nhập thông tin giả khi thử nghiệm.
        </p>
        <details v-if="module === 'people'" class="family-directory">
          <summary>Danh sách thành viên</summary>
          <div class="tool-record-list">
            <button
              v-for="row in rows"
              :key="row.id"
              class="tool-person"
              :aria-pressed="id === row.id"
              @click="run(() => show(row.id))"
            >
              {{ row.name }}
            </button>
          </div>
        </details>
        <div v-else class="tool-record-list">
          <button
            v-for="row in rows"
            :key="row.id"
            class="tool-person"
            :aria-pressed="id === row.id"
            @click="run(() => show(row.id))"
          >
            {{
              module === 'vehicles'
                ? vehicleIcon(row.vehicle_type)
                : module === 'assets'
                  ? '🏡'
                  : '🧾'
            }}
            {{ row.name }}
            <small v-if="module === 'vehicles'"
              >{{
                vehicleTypes.find((t) => t.value === row.vehicle_type)?.title ??
                'Chưa phân loại'
              }}
              · {{ plateLabel(row.license_plate, row.vehicle_type) }}</small
            >
          </button>
        </div>
        <template v-if="module === 'people'">
          <div class="family-relations-heading">
            <h3>Quan hệ trong gia đình</h3>
            <span
              >{{ relatives.length }} mối quan hệ{{
                id ? ' · Của người đang chọn' : ''
              }}</span
            ><v-btn
              v-if="space.role !== 'viewer' && rows.length > 1"
              color="primary"
              variant="tonal"
              :prepend-icon="mdiLinkPlus"
              :disabled="busy"
              @click="openRelationship"
              >Thêm quan hệ</v-btn
            >
          </div>
          <div v-if="relatives.length" class="family-relations">
            <article
              v-for="edge in relatives"
              :key="edge.id"
              class="family-edge"
            >
              <v-icon
                size="18"
                aria-hidden="true"
                :icon="
                  edge.kind === 'parent' ? mdiArrowDownRight : mdiHeartOutline
                "
              />
              <div class="family-edge-people">
                <button @click="run(() => show(edge.from_person_id))">
                  {{ label(edge.from_person_id) }}
                </button>
                <span>{{
                  edge.kind === 'parent' ? 'là cha/mẹ của' : 'là vợ/chồng của'
                }}</span>
                <button @click="run(() => show(edge.to_person_id))">
                  {{ label(edge.to_person_id) }}
                </button>
              </div>
              <v-btn
                v-if="space.role !== 'viewer'"
                :icon="mdiLinkOff"
                size="small"
                variant="text"
                color="error"
                :disabled="busy"
                :aria-label="
                  'Gỡ quan hệ giữa ' +
                  label(edge.from_person_id) +
                  ' và ' +
                  label(edge.to_person_id)
                "
                title="Gỡ quan hệ"
                @click="unlink(edge)"
              />
            </article>
          </div>
          <p v-else class="family-relations-empty">
            Chưa có quan hệ nào. Hãy liên kết các thành viên để hoàn thiện cây
            gia phả.
          </p>
          <v-dialog
            v-model="linkEditing"
            class="tool-dialog"
            :persistent="busy"
            scrollable
            aria-labelledby="family-link-title"
          >
            <section class="family-link-dialog">
              <header class="family-link-header">
                <div>
                  <h2 id="family-link-title">Liên kết hai người</h2>
                  <p>Chọn đúng chiều cha/mẹ → con khi tạo quan hệ.</p>
                </div>
                <v-btn
                  :icon="mdiClose"
                  variant="text"
                  aria-label="Đóng liên kết"
                  :disabled="busy"
                  @click="linkEditing = false"
                />
              </header>
              <form @submit.prevent="link">
                <fieldset class="family-link-fields" :disabled="busy">
                  <v-select
                    v-model="from"
                    label="Người thứ nhất"
                    :items="rows"
                    item-title="name"
                    item-value="id"
                    variant="outlined"
                    density="compact"
                    hide-details="auto"
                    :disabled="busy"
                  />
                  <v-select
                    v-model="relation"
                    label="Quan hệ"
                    :items="[
                      { title: 'Cha/mẹ → con', value: 'parent' },
                      { title: 'Vợ/chồng', value: 'spouse' },
                    ]"
                    variant="outlined"
                    density="compact"
                    hide-details="auto"
                    :disabled="busy"
                  />
                  <v-select
                    v-model="to"
                    label="Người thứ hai"
                    :items="rows.filter((r) => r.id !== from)"
                    item-title="name"
                    item-value="id"
                    variant="outlined"
                    density="compact"
                    hide-details="auto"
                    :disabled="busy"
                  />
                </fieldset>
                <p v-if="from && to" class="family-link-preview">
                  <b>{{ label(from) }}</b>
                  {{
                    relation === 'parent' ? 'là cha/mẹ của' : 'là vợ/chồng của'
                  }}
                  <b>{{ label(to) }}</b>
                </p>
                <v-alert v-if="error" type="error">{{ error }}</v-alert>
                <div class="actions family-link-actions">
                  <v-btn
                    variant="text"
                    :disabled="busy"
                    @click="linkEditing = false"
                    >Hủy</v-btn
                  ><v-btn
                    type="submit"
                    color="primary"
                    :prepend-icon="mdiLinkPlus"
                    :loading="busy"
                    :disabled="busy || !from || !to || from === to"
                    >Tạo quan hệ</v-btn
                  >
                </div>
              </form>
            </section>
          </v-dialog>
        </template>
      </section>
      <section v-if="detail">
        <h2>{{ detail.record.name }}</h2>
        <div
          v-if="module === 'people' && detail.record.account_profile"
          class="linked-profile-card"
        >
          <img
            v-if="detail.record.account_profile.avatar_url"
            :src="detail.record.account_profile.avatar_url"
            alt=""
            width="64"
            height="64"
            style="border-radius: 50%; object-fit: cover"
          />
          <p v-if="detail.record.account_profile.nickname">
            Tên gọi: {{ detail.record.account_profile.nickname }}
          </p>
          <p v-if="detail.record.account_profile.birth_on">
            Ngày sinh chia sẻ:
            {{ viDate(detail.record.account_profile.birth_on) }}
          </p>
          <p v-if="detail.record.account_profile.gender">
            Giới tính: {{ genderLabels[detail.record.account_profile.gender] }}
          </p>
        </div>
        <form
          v-if="module === 'people' && space.role === 'owner'"
          @submit.prevent="linkAccount"
        >
          <h3>Liên kết tài khoản</h3>
          <v-select
            v-model="linkedUser"
            label="Tài khoản của người này"
            :disabled="busy"
            :items="[{ id: null, name: 'Chưa liên kết' }, ...accountCandidates]"
            item-title="name"
            item-value="id"
          />
          <p>
            Chỉ hiện thông tin người đó tự chia sẻ trong hồ sơ. CCCD không xuất
            hiện ở gia phả.
          </p>
          <v-btn type="submit" :disabled="busy">Lưu liên kết tài khoản</v-btn>
        </form>
        <p v-if="module === 'vehicles'" class="vehicle-metadata">
          {{ vehicleIcon(detail.record.vehicle_type) }}
          {{
            vehicleTypes.find((t) => t.value === detail?.record.vehicle_type)
              ?.title ?? 'Chưa phân loại'
          }}
          · Biển số:
          {{
            plateLabel(detail.record.license_plate, detail.record.vehicle_type)
          }}
        </p>
        <p v-for="(value, key) in detail.record.details" :key="key">
          {{ key === 'note' ? 'Ghi chú' : fields[module][key] }} ·
          {{ dates.includes(key) ? viDate(String(value)) : value }}
        </p>
        <p v-if="detail.reminder">
          🔔 Lịch nhắc {{ viDate(detail.reminder.starts_on) }} ·
          {{ detail.reminder.recurrence }}
        </p>
        <v-btn
          v-if="write"
          variant="tonal"
          color="primary"
          :disabled="busy"
          @click="edit(detail.record)"
          >Sửa hồ sơ</v-btn
        >
        <v-btn
          v-if="write"
          color="error"
          variant="text"
          :disabled="busy"
          @click="remove"
          >Xóa hồ sơ</v-btn
        >
        <p v-for="r in detail.reminders" :key="r.label + r.date">
          🔔 {{ r.label }} · {{ viDate(r.date) }}
        </p>
        <template v-if="module === 'assets'">
          <h3>Hóa đơn riêng tư</h3>
          <p>PDF, PNG hoặc JPEG, tối đa 2 MB mỗi tệp và 5 tệp.</p>
          <input
            v-if="write"
            type="file"
            accept=".pdf,.jpg,.jpeg,.png"
            aria-label="Tải hóa đơn"
            :disabled="busy"
            @change="upload"
          />
          <v-btn
            v-for="file in detail.attachments"
            :key="file.id"
            variant="text"
            @click="download(file.id)"
            >Tải hóa đơn #{{ file.id }} ·
            {{ Math.ceil(file.size / 1024) }} KB</v-btn
          >
        </template>
        <template v-if="module === 'vehicles' || module === 'bills'">
          <p v-if="module === 'vehicles' && detail.record.details.next_km">
            🔧
            {{
              Number(detail.record.details.odo || 0) >=
              Number(detail.record.details.next_km)
                ? 'Đã đến mốc bảo dưỡng'
                : 'Mốc bảo dưỡng'
            }}
            · {{ detail.record.details.next_km }} km
          </p>
          <h3>Lịch sử</h3>
          <p
            v-if="
              module === 'vehicles' &&
              detail.record.vehicle_type !== 'electric_motorcycle'
            "
          >
            {{
              detail.consumption === null
                ? 'Cần hai lần đổ đầy và số km tăng để tính tiêu hao.'
                : detail.consumption + ' L/100 km (hai mốc đầy gần nhất)'
            }}
          </p>
          <article v-for="item in [...detail.logs].reverse()" :key="item.id">
            <b
              >{{ logKinds[item.kind as keyof typeof logKinds] }} ·
              {{ money(item.amount) }}</b
            >
            <p>
              {{ viDate(item.day) }}
              {{ item.odo ? ' · ' + item.odo + ' km' : '' }}
              {{
                item.millilitres ? ' · ' + item.millilitres / 1000 + ' L' : ''
              }}
              {{ item.full ? ' · Đầy bình' : '' }}
            </p>
            <p>{{ item.note }}</p>
            <div v-if="write" class="actions">
              <v-btn :disabled="busy" @click="changeLog(item)"
                >Sửa chi phí</v-btn
              ><v-btn
                :disabled="busy"
                color="error"
                @click="changeLog(item, true)"
                >Xóa nhật ký</v-btn
              >
            </div>
          </article>
          <v-btn
            v-if="write"
            color="primary"
            :disabled="busy"
            @click="logEditing = true"
            >{{
              module === 'bills' ? 'Ghi nhận thanh toán' : 'Ghi nhật ký xe'
            }}</v-btn
          >
          <v-dialog
            v-model="logEditing"
            class="tool-dialog"
            attach=".v-application"
            :persistent="busy"
            aria-label="Biểu mẫu nhật ký"
            ><section>
              <form @submit.prevent="log">
                <fieldset :disabled="busy" class="tool-fields">
                  <h3>
                    {{
                      module === 'bills'
                        ? 'Ghi nhận thanh toán'
                        : 'Ghi nhật ký xe'
                    }}
                  </h3>
                  <DateField v-model="day" label="Ngày ghi nhận" />
                  <v-select
                    v-if="module === 'vehicles'"
                    v-model="kind"
                    label="Loại nhật ký"
                    :items="
                      Object.entries(logKinds)
                        .filter(
                          ([k]) =>
                            k !== 'payment' &&
                            !(
                              k === 'fuel' &&
                              detail?.record.vehicle_type ===
                                'electric_motorcycle'
                            ),
                        )
                        .map(([value, title]) => ({ value, title }))
                    "
                  />
                  <v-text-field
                    v-model="amount"
                    label="Chi phí (₫)"
                    inputmode="numeric"
                    required
                  />
                  <template v-if="module === 'vehicles'"
                    ><v-text-field
                      v-model="odo"
                      label="Số km"
                      inputmode="numeric"
                      required
                    /><v-text-field
                      v-if="kind === 'fuel'"
                      v-model="litres"
                      label="Số lít"
                      inputmode="decimal"
                      required
                    /><label v-if="kind === 'fuel'"
                      ><input type="checkbox" v-model="full" /> Đổ đầy
                      bình</label
                    ></template
                  >
                  <v-text-field
                    v-model="note"
                    label="Ghi chú nhật ký"
                    maxlength="240"
                  />
                  <v-alert v-if="error" type="error">{{ error }}</v-alert>
                  <div class="actions">
                    <v-btn type="submit" color="primary" :disabled="busy"
                      >Lưu nhật ký</v-btn
                    ><v-btn @click="logEditing = false">Hủy</v-btn>
                  </div>
                </fieldset>
              </form>
            </section></v-dialog
          ></template
        >
      </section>
    </div>
  </div>
</template>
<style>
.tool-grid {
  display: grid;
  gap: 18px;
  grid-template-columns: minmax(0, 1fr);
}
.tools-form {
  max-width: none;
}
.tool-module form {
  display: grid;
  gap: 14px;
  margin: 18px 0;
}
.tool-person {
  display: block;
  width: 100%;
  text-align: left;
  padding: 14px;
  border-bottom: 1px solid var(--line);
}
.tool-person[aria-pressed='true'] {
  background: var(--soft);
  color: var(--accent);
}
.family-relations-heading {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-top: 24px;
}
.family-relations-heading h3 {
  margin: 0;
}
.family-relations-heading > span,
.family-edge-people span,
.family-relations-empty {
  color: var(--muted);
}
.family-relations-heading > span {
  font-size: 13px;
}
.family-relations {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(310px, 100%), 1fr));
  gap: 8px;
  margin-top: 12px;
}
.family-edge {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  min-height: 54px;
  padding: 6px 8px 6px 12px;
  border: 1px solid var(--line);
  border-left: 3px solid var(--accent);
  border-radius: 8px;
  background: var(--card);
}
.family-edge-people button {
  color: var(--accent);
  font-weight: 600;
  text-align: left;
}
.family-edge-people {
  display: flex;
  align-items: baseline;
  flex: 1;
  flex-wrap: wrap;
  gap: 3px 6px;
  min-width: 0;
  font-size: 13px;
}
.family-relations-empty {
  margin: 12px 0;
  padding: 14px 16px;
  border-radius: 8px;
  background: var(--shade);
}
@media (max-width: 599px) {
  .family-relations {
    grid-template-columns: 1fr;
  }
  .family-edge {
    min-height: 48px;
  }
}
.tool-module h3 {
  margin: 20px 0 12px;
}
.tool-module p {
  margin: 12px 0;
  overflow-wrap: anywhere;
}
@media (min-width: 960px) {
  .tool-grid.has-detail {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr);
  }
}
</style>

<style>
.tool-fields {
  border: 0;
  display: grid;
  gap: 14px;
  min-width: 0;
}
</style>

<style>
.tool-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}
.tool-toolbar-heading h2 {
  margin-bottom: 8px;
}
.tool-picker {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  min-width: 0;
}
.tool-picker > .v-input {
  width: 300px;
  max-width: 100%;
}
.tool-picker .actions {
  margin: 0;
}
.tool-grid > section {
  min-width: 0;
  margin: 0;
}
.tool-record-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
  gap: 12px;
}
.tool-record-list .tool-person {
  border: 1px solid var(--line);
  border-radius: 8px;
  min-height: 56px;
  overflow-wrap: anywhere;
}
.tool-dialog.v-dialog > .v-overlay__content {
  width: min(960px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.tool-dialog section {
  margin: 0;
  overflow: auto;
}
.tool-dialog form {
  margin: 18px 0 0;
}
.tool-dialog .tool-fields {
  border: 0;
  display: grid;
  gap: 14px;
  min-width: 0;
}
.tool-dialog input[type='checkbox'] {
  width: 20px;
  height: 20px;
  vertical-align: middle;
  margin-right: 8px;
}
@media (max-width: 599px) {
  .tool-picker {
    width: 100%;
  }
  .tool-picker > .v-input {
    width: 100%;
  }
}
</style>

<style>
.tool-grid.people-grid {
  grid-template-columns: minmax(0, 1fr) !important;
}
.linked-profile-card {
  background: var(--soft);
  border-radius: 8px;
  padding: 16px;
  margin: 16px 0;
}
</style>

<style>
.family-directory {
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 0 14px;
  margin-top: 16px;
}
.family-directory summary {
  cursor: pointer;
  padding: 14px 0;
  font-size: 14px;
  font-weight: 600;
}
.family-directory .tool-record-list {
  padding-bottom: 14px;
  grid-template-columns: repeat(auto-fit, minmax(min(170px, 100%), 1fr));
  gap: 8px;
}
.family-directory .tool-person {
  min-height: 44px;
  padding: 8px 12px;
  font-size: 13px;
}
.family-relations-heading {
  flex-wrap: wrap;
}
.tool-module .family-relations-heading h3 {
  margin: 0;
}
.family-relations-heading > .v-btn {
  margin-left: auto;
  min-height: 44px;
}
.family-edge > .v-icon {
  color: var(--accent);
  flex-shrink: 0;
}
.family-edge > .v-btn {
  width: 44px;
  height: 44px;
  flex-shrink: 0;
}
.family-edge-people button {
  min-height: 28px;
  overflow-wrap: anywhere;
}
.family-edge-people button:hover {
  text-decoration: underline;
}
.family-link-dialog {
  --card: rgb(var(--v-theme-surface));
  --ink: rgb(var(--v-theme-on-surface));
  --accent: rgb(var(--v-theme-primary));
  --line: rgba(var(--v-theme-on-surface), 0.16);
  --soft: rgba(var(--v-theme-primary), 0.08);
  background: var(--card);
  color: var(--ink);
  overflow-y: auto;
}
.family-link-header p {
  margin: 8px 0 16px;
  font-size: 14px;
  opacity: 0.75;
}
.family-link-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}
.family-link-header h2 {
  margin: 0;
}
.family-link-fields {
  display: grid;
  gap: 16px;
  border: 0;
  padding: 8px 0;
  min-width: 0;
}
.family-link-fields .v-input,
.family-link-fields .v-input * {
  box-sizing: border-box;
}
.family-link-preview {
  padding: 12px 16px;
  background: var(--soft);
  border-radius: 6px;
  color: var(--accent);
}
.family-link-actions {
  justify-content: flex-end;
}
@media (min-width: 700px) {
  .family-link-fields {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  }
  .family-link-fields > :nth-child(2) {
    grid-column: 1 / -1;
    grid-row: 2;
  }
}
@media (max-width: 599px) {
  .family-relations-heading > .v-btn {
    margin-left: 0;
  }
}
</style>
