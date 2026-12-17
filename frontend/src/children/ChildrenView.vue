<script setup lang="ts">
import { ref, computed, onUnmounted } from 'vue'
import { VDialog, VTextarea } from 'vuetify/components'
import axios from 'axios'
import { api, useAccount } from '../account/store'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
type Child = {
  id: number
  name: string
  birth_on: string
  note: string | null
  version: number
  can_manage: boolean
  can_edit_records: boolean
  editor_ids: number[]
  shared_household_id: number | null
  shared_household_name: string | null
  shared_family_group_id: number | null
  shared_family_group_name: string | null
  linked_account_user_id: number | null
  linked_account_avatar_url: string | null
  is_linked_account: boolean
}
type Entry = {
  id: number
  kind: string
  status: string
  recorded_on: string
  title: string
  height_cm: string | null
  weight_kg: string | null
  note: string | null
}
const account = useAccount(),
  children = ref<Child[]>([]),
  child = ref<Child>(),
  rows = ref<Entry[]>([]),
  page = ref(1),
  last = ref(1),
  busy = ref(false),
  loaded = ref(false),
  error = ref(''),
  notice = ref('')
const active = account.profile!.active
const context =
  active.type === 'household'
    ? { household: active.id }
    : active.type === 'family_group'
      ? { family_group: active.id }
      : {}
const households = ref<
  {
    id: number
    name: string
    members: { user_id: number; name: string; role: string }[]
  }[]
>([])
const familyGroups = ref<{ id: number; name: string }[]>([])
const linkAccounts = ref<{ user_id: number; name: string }[]>([])
const editorIds = ref<number[]>([])
const sharingMembers = computed(
  () =>
    households.value.find((h) => h.id === sharedHousehold.value)?.members ?? [],
)
function setEditor(id: number, value: string) {
  editorIds.value = editorIds.value.filter((x) => x !== id)
  if (value === 'editor') editorIds.value.push(id)
}
function sharingLabel(profile: Child) {
  if (active.type === 'family_group') return '👪 Đại gia đình'
  const spaces = [
    profile.shared_household_name ? '🏠 ' + profile.shared_household_name : '',
    profile.shared_family_group_name ? '👪 ' + profile.shared_family_group_name : '',
  ].filter(Boolean)
  if (spaces.length) return spaces.join(' · ')
  return profile.is_linked_account ? '🔐 Liên kết tài khoản bé' : '🔒 Chỉ mình tôi'
}
function roleLabel(profile: Child) {
  if (active.type === 'family_group') return 'Chỉ xem'
  if (profile.is_linked_account) return 'Tài khoản của bé · Chỉ xem'
  if (profile.can_manage) return 'Bạn quản lý'
  if (profile.can_edit_records) return 'Cùng cập nhật'
  return 'Chỉ xem'
}
const sharedHousehold = ref<number | null>(null)
const sharedFamilyGroup = ref<number | null>(null)
const linkedAccountUserId = ref<number | null>(null)
const open = ref(false),
  mode = ref<'profile' | 'record' | 'delete'>('profile'),
  editingChild = ref<Child>(),
  editingRecord = ref<Entry>(),
  name = ref(''),
  birth = ref(today()),
  note = ref(''),
  kind = ref('milestone'),
  status = ref('done'),
  date = ref(today()),
  title = ref(''),
  height = ref(''),
  weight = ref(''),
  confirmation = ref('')
const kinds = [
  { value: 'milestone', title: '🌟 Cột mốc' },
  { value: 'growth', title: '📏 Chiều cao / cân nặng' },
  { value: 'school', title: '🎒 Lịch học' },
  { value: 'vaccine', title: '💉 Lịch tiêm tự nhập' },
]
const controller = new AbortController(),
  signal = controller.signal
onUnmounted(() => controller.abort())
async function list() {
  const { data } = await api.get('/children', { params: context, signal })
  children.value = data.items
  households.value = data.households
  familyGroups.value = data.family_groups ?? []
  linkAccounts.value = data.link_accounts ?? []
  loaded.value = true
}
async function detail(id: number, n = 1) {
  const { data } = await api.get('/children/' + id + '/records', {
    params: { ...context, page: n },
    signal,
  })
  child.value = data.child
  rows.value = data.items
  page.value = n
  last.value = data.last_page
}
async function run(work: () => Promise<void>) {
  if (busy.value) return
  busy.value = true
  error.value = notice.value = ''
  try {
    await work()
  } catch (e) {
    if (signal.aborted) return
    const code = axios.isAxiosError(e) ? e.response?.status : 0
    if (code === 401 || code === 419) {
      account.$reset()
      return
    }
    if (code === 403 || code === 404) {
      child.value = undefined
      rows.value = []
      children.value = []
      open.value = false
    }
    error.value =
      code === 409
        ? 'Hồ sơ đã thay đổi. Làm mới rồi mở lại biểu mẫu.'
        : code === 503
          ? 'Chưa tải hoặc lưu được hồ sơ bé. Hãy làm mới danh sách; nếu lỗi tiếp tục, liên hệ người quản lý ứng dụng.'
        : code === 422
          ? 'Kiểm tra tên, ngày, trạng thái và số đo. Không đổi ngày sinh khi đã có nhật ký.'
          : 'Không cập nhật được hồ sơ. Kiểm tra kết nối và quyền.'
  } finally {
    busy.value = false
  }
}
function load() {
  run(async () => {
    await list()
    if (child.value && children.value.some((c) => c.id === child.value!.id))
      await detail(child.value.id)
    else {
      child.value = undefined
      rows.value = []
    }
  })
}
function pick(id: number, n = 1) {
  run(() => detail(id, n))
}
function profile(r?: Child) {
  if (!loaded.value || busy.value) return
  mode.value = 'profile'
  editingChild.value = r
  name.value = r?.name ?? ''
  birth.value = r?.birth_on ?? today()
  note.value = r?.note ?? ''
  sharedHousehold.value = r
    ? r.shared_household_id
    : active.type === 'household'
      ? active.id
      : null
  sharedFamilyGroup.value = r?.shared_family_group_id ?? null
  linkedAccountUserId.value = r?.linked_account_user_id ?? null
  editorIds.value = r?.editor_ids.slice() ?? []
  error.value = ''
  open.value = true
}
function record(r?: Entry) {
  mode.value = 'record'
  editingRecord.value = r
  kind.value = r?.kind ?? 'milestone'
  status.value = r?.status ?? 'done'
  date.value = r?.recorded_on ?? today()
  title.value = r?.title ?? ''
  height.value = r?.height_cm ?? ''
  weight.value = r?.weight_kg ?? ''
  note.value = r?.note ?? ''
  error.value = ''
  open.value = true
}
function askDelete() {
  mode.value = 'delete'
  confirmation.value = ''
  error.value = ''
  open.value = true
}
function save() {
  run(async () => {
    if (mode.value === 'profile') {
      const r = editingChild.value
      await api.request({
        method: r ? 'put' : 'post',
        url: '/children' + (r ? '/' + r.id : ''),
        data: {
          name: name.value,
          birth_on: birth.value,
          shared_household_id: sharedHousehold.value,
          shared_family_group_id: sharedFamilyGroup.value,
          linked_account_user_id: linkedAccountUserId.value,
          editor_ids: editorIds.value,
          note: note.value,
          version: r?.version,
        },
        params: context,
        signal,
      })
      await list()
      if (r && child.value?.id === r.id) {
        if (children.value.some((c) => c.id === r.id)) await detail(r.id)
        else {
          child.value = undefined
          rows.value = []
        }
      }
    } else if (mode.value === 'delete') {
      await api.delete('/children/' + child.value!.id, {
        data: {
          version: child.value!.version,
          confirmation: confirmation.value,
        },
        params: context,
        signal,
      })
      child.value = undefined
      rows.value = []
      await list()
    } else {
      const r = editingRecord.value
      await api.request({
        method: r ? 'put' : 'post',
        url:
          '/children/' + child.value!.id + '/records' + (r ? '/' + r.id : ''),
        data: {
          version: child.value!.version,
          kind: kind.value,
          status:
            kind.value === 'growth' || kind.value === 'milestone'
              ? 'done'
              : status.value,
          recorded_on: date.value,
          title: title.value,
          height_cm: kind.value === 'growth' ? height.value || null : null,
          weight_kg: kind.value === 'growth' ? weight.value || null : null,
          note: note.value,
        },
        params: context,
        signal,
      })
      await detail(child.value!.id)
      await list()
    }
    open.value = false
    notice.value = 'Đã cập nhật sổ của bé.'
  })
}
function removeRecord(r: Entry) {
  if (!confirm('Xóa vĩnh viễn mục nhật ký này?')) return
  run(async () => {
    await api.delete('/children/' + child.value!.id + '/records/' + r.id, {
      data: { version: child.value!.version },
      params: context,
      signal,
    })
    await detail(child.value!.id)
    await list()
  })
}
load()
</script>
<template>
  <div class="children-module">
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p v-if="busy || notice" class="children-status" role="status">
      {{ busy ? 'Đang cập nhật…' : notice }}
    </p>
    <div class="children-toolbar">
      <div class="actions">
        <v-btn
          v-if="active.type !== 'family_group' && (active.type === 'personal' || active.role !== 'viewer')"
          color="primary"
          :disabled="busy || !loaded"
          @click="profile()"
          >Thêm hồ sơ bé</v-btn
        ><v-btn :disabled="busy" @click="load()">Làm mới</v-btn>
      </div>
    </div>
    <div class="children-layout" :class="{ 'has-child': !!child }">
      <section>
        <h2 class="children-section-title">
          <span>Hồ sơ bé</span>
          <span class="children-count">{{ children.length }}</span>
        </h2>
        <p v-if="!children.length" class="children-empty">
          🧸 Thêm hồ sơ bằng tên gọi ở nhà để bắt đầu.
        </p>
        <div class="children-list">
          <button
            v-for="r in children"
            :key="r.id"
            :aria-pressed="child?.id === r.id"
            :disabled="busy"
            @click="pick(r.id)"
          >
            <img
              v-if="r.linked_account_avatar_url"
              class="children-card-avatar"
              :src="r.linked_account_avatar_url"
              alt=""
            />
            <span v-else class="children-card-icon" aria-hidden="true">🧸</span>
            <span class="children-card-copy">
              <strong>{{ r.name }}</strong>
              <span class="children-card-date">Sinh {{ viDate(r.birth_on) }}</span>
              <small class="children-card-access"
                >{{ sharingLabel(r) }} · {{ roleLabel(r) }}</small
              >
            </span>
            <span class="children-card-arrow" aria-hidden="true">›</span>
          </button>
        </div>
      </section>
      <section v-if="child" class="child-detail">
        <h2 class="child-detail-title">
          <img
            v-if="child.linked_account_avatar_url"
            class="child-detail-avatar"
            :src="child.linked_account_avatar_url"
            alt=""
          />
          {{ child.name }}
        </h2>
        <p class="child-detail-meta">
          Sinh {{ viDate(child.birth_on)
          }}{{ child.note ? ' · ' + child.note : '' }}
        </p>
        <div v-if="child.can_edit_records && active.type !== 'family_group'" class="actions">
          <v-btn color="primary" :disabled="busy" @click="record()"
            aria-label="Thêm nhật ký"
            >Thêm nhật ký</v-btn
          ><v-btn
            v-if="child.can_manage && active.type !== 'family_group'"
            :disabled="busy"
            @click="profile(child)"
            aria-label="Sửa hồ sơ"
            >Sửa hồ sơ</v-btn
          ><v-btn
            color="error"
            variant="text"
            :disabled="busy"
            v-if="child.can_manage && active.type !== 'family_group'"
            @click="askDelete()"
            aria-label="Xóa hồ sơ bé"
            >Xóa hồ sơ</v-btn
          >
        </div>
        <p v-if="!rows.length">Chưa có nhật ký.</p>
        <article class="child-record" v-for="r in rows" :key="r.id">
          <span
            >{{ kinds.find((k) => k.value === r.kind)?.title }} ·
            {{ r.status === 'planned' ? 'Dự kiến' : 'Đã ghi nhận' }}</span
          >
          <h3>{{ r.title }}</h3>
          <p>{{ viDate(r.recorded_on) }}</p>
          <p v-if="r.height_cm || r.weight_kg">
            {{ r.height_cm ? r.height_cm + ' cm' : ''
            }}{{ r.weight_kg ? ' · ' + r.weight_kg + ' kg' : '' }}
          </p>
          <p v-if="r.note">{{ r.note }}</p>
          <div v-if="child.can_edit_records && active.type !== 'family_group'" class="actions">
            <v-btn
              variant="text"
              :disabled="busy"
              :aria-label="'Sửa nhật ký ' + r.title"
              @click="record(r)"
              >Sửa</v-btn
            ><v-btn
              variant="text"
              color="error"
              :disabled="busy"
              :aria-label="'Xóa nhật ký ' + r.title"
              @click="removeRecord(r)"
              >Xóa</v-btn
            >
          </div>
        </article>
        <div v-if="last > 1" class="actions">
          <v-btn
            :disabled="busy || page === 1"
            @click="pick(child.id, page - 1)"
            >Trước</v-btn
          >{{ page }}/{{ last
          }}<v-btn
            :disabled="busy || page === last"
            @click="pick(child.id, page + 1)"
            >Sau</v-btn
          >
        </div>
      </section>
    </div>
    <v-dialog
      v-model="open"
      class="child-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Biểu mẫu của bé"
      ><section>
        <h2>
          {{
            mode === 'delete'
              ? 'Xóa hồ sơ và nhật ký'
              : mode === 'profile'
                ? 'Hồ sơ của bé'
                : 'Nhật ký của bé'
          }}
        </h2>
        <p>
          {{
            mode === 'profile'
              ? 'Chọn hộ/đại gia đình được xem hồ sơ và liên kết tài khoản của bé.'
              : child?.shared_household_name
                ? '🏠 Chia sẻ với ' + child.shared_household_name
                : '🔒 Riêng tư trong tài khoản này.'
          }}
        </p>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <template v-if="mode === 'profile'"
              ><v-text-field
                label="Tên gọi của bé"
                v-model.trim="name"
                required
                maxlength="100" /><DateField
                label="Ngày sinh của bé"
                v-model="birth"
                :latest="today()" />
              <v-select
                label="Chia sẻ với một hộ"
                v-model="sharedHousehold"
                @update:model-value="editorIds = []"
                :items="[
                  { title: 'Không chia sẻ hộ', value: null },
                  ...households.map((h) => ({
                    title: '🏠 ' + h.name,
                    value: h.id,
                  })),
                ]"
                hint="Chia sẻ hồ sơ và nhật ký với thành viên hộ; người tạo vẫn quản lý hồ sơ."
                persistent-hint />
              <v-select
                label="Chia sẻ với đại gia đình"
                v-model="sharedFamilyGroup"
                :items="[
                  { title: '🔒 Không chia sẻ', value: null },
                  ...familyGroups.map((f) => ({
                    title: '👪 ' + f.name,
                    value: f.id,
                  })),
                ]"
                hint="Thành viên đại gia đình chỉ xem hồ sơ và nhật ký."
                persistent-hint
              />
              <v-select
                label="Liên kết tài khoản của bé"
                v-model="linkedAccountUserId"
                :items="[
                  { title: 'Chưa liên kết tài khoản', value: null },
                  ...linkAccounts.map((u) => ({
                    title: u.name,
                    value: u.user_id,
                  })),
                ]"
                hint="Tài khoản được liên kết xem hồ sơ và nhật ký của bé ở mọi không gian. Bố mẹ vẫn quản lý nội dung; avatar lấy từ tài khoản này."
                persistent-hint
              />
              <div v-if="sharedHousehold" class="child-access-options">
                <h3>Ai cùng ghi nhật ký bé?</h3>
                <p>
                  Thành viên hộ vẫn được xem. Chọn người được thêm, sửa và xóa
                  nhật ký; vai trò Chỉ xem của hộ không được cấp quyền cập nhật.
                </p>
                <v-select
                  v-for="m in sharingMembers"
                  :key="m.user_id"
                  :label="'Quyền của ' + m.name"
                  :model-value="
                    editorIds.includes(m.user_id) ? 'editor' : 'viewer'
                  "
                  :items="[
                    { title: 'Chỉ xem', value: 'viewer' },
                    {
                      title: 'Cùng cập nhật',
                      value: 'editor',
                      props: { disabled: m.role === 'viewer' },
                    },
                  ]"
                  @update:model-value="setEditor(m.user_id, $event)"
                />
              </div>
              <v-textarea
                label="Ghi chú hồ sơ bé"
                v-model.trim="note"
                maxlength="240"
                rows="2"
            /></template>
            <template v-else-if="mode === 'record'"
              ><v-select
                label="Nhóm nhật ký bé"
                v-model="kind"
                :items="kinds" /><v-text-field
                label="Tiêu đề nhật ký bé"
                v-model.trim="title"
                required
                maxlength="100" /><DateField
                label="Ngày nhật ký bé"
                v-model="date"
                :earliest="child?.birth_on" /><v-select
                v-if="kind === 'school' || kind === 'vaccine'"
                label="Trạng thái nhật ký bé"
                v-model="status"
                :items="[
                  { title: 'Dự kiến', value: 'planned' },
                  { title: 'Đã ghi nhận', value: 'done' },
                ]" />
              <div v-if="kind === 'growth'" class="child-pair">
                <v-text-field
                  label="Chiều cao (cm)"
                  v-model.trim="height"
                  inputmode="decimal"
                  hint="Dùng dấu chấm, tối đa 1 số lẻ"
                  persistent-hint
                /><v-text-field
                  label="Cân nặng (kg)"
                  v-model.trim="weight"
                  inputmode="decimal"
                  hint="Dùng dấu chấm, tối đa 3 số lẻ"
                  persistent-hint
                />
              </div>
              <v-textarea
                label="Ghi chú nhật ký bé"
                v-model.trim="note"
                maxlength="500"
                rows="3"
            /></template>
            <template v-else
              ><p>
                Xóa vĩnh viễn hồ sơ và toàn bộ nhật ký, số đo, lịch học/lịch
                tiêm của {{ child?.name }}. Không có thùng rác.
              </p>
              <v-text-field
                label="Nhập lại tên bé để xóa"
                v-model="confirmation"
                required
                maxlength="100"
            /></template>
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn
                type="submit"
                :color="mode === 'delete' ? 'error' : 'primary'"
                >{{
                  mode === 'delete' ? 'Xóa vĩnh viễn hồ sơ' : 'Lưu sổ của bé'
                }}</v-btn><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section></v-dialog
    >
  </div>
</template>
<style>
.children-toolbar {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  padding: 0;
  margin-bottom: 14px;
}
.children-toolbar .actions {
  margin: 0;
}
.children-status {
  margin: 0 0 12px !important;
  color: var(--muted);
  font-size: 14px;
}
.children-section-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.children-count {
  display: grid;
  min-width: 28px;
  height: 28px;
  place-items: center;
  padding: 0 8px;
  border-radius: 99px;
  background: var(--soft);
  color: var(--accent);
  font-size: 13px;
}
.children-empty {
  padding: 14px 16px;
  border: 1px dashed var(--line);
  border-radius: 9px;
  background: var(--shade);
  color: var(--muted);
}
.children-module p {
  margin: 12px 0;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}
.children-layout {
  display: grid;
  gap: 16px;
  grid-template-columns: minmax(0, 1fr);
}
.children-layout > section {
  margin: 0;
  min-width: 0;
}
.children-list {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(auto-fill, minmax(min(280px, 100%), 360px));
  align-content: start;
  justify-content: start;
}
.children-list button {
  display: grid;
  grid-template-columns: 46px minmax(0, 1fr) 16px;
  align-items: center;
  gap: 12px;
  min-height: 98px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: linear-gradient(135deg, var(--card), var(--soft));
  text-align: left;
  transition:
    transform 140ms ease,
    border-color 140ms ease,
    box-shadow 140ms ease;
}
.children-card-icon {
  display: grid;
  width: 46px;
  height: 46px;
  place-items: center;
  border-radius: 13px;
  background: var(--soft);
  font-size: 25px;
}
.children-card-avatar {
  width: 46px;
  height: 46px;
  border: 1px solid var(--line);
  border-radius: 13px;
  object-fit: cover;
}
.children-card-copy {
  display: grid;
  gap: 5px;
  min-width: 0;
}
.children-card-copy strong,
.children-card-date,
.children-card-access {
  overflow-wrap: anywhere;
}
.children-card-date {
  color: var(--muted);
  font-size: 13px;
}
.children-card-access {
  color: var(--muted);
  font-size: 12px;
}
.children-card-arrow {
  color: var(--accent);
  font-size: 26px;
  line-height: 1;
}
.children-list button:hover {
  transform: translateY(-2px);
  border-color: var(--accent);
  box-shadow: 0 5px 16px #14354812;
}
.children-list button[aria-pressed='true'] {
  border-color: var(--accent);
  box-shadow: inset 0 0 0 1px var(--accent);
}
.child-detail-title {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-left: 12px;
  border-left: 4px solid var(--accent);
}
.child-detail-avatar {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  object-fit: cover;
}
.child-detail-meta {
  color: var(--muted);
}
.child-record {
  padding: 20px 0;
  border-bottom: 1px solid var(--line);
}
.child-record h3 {
  margin: 12px 0;
}
.child-dialog.v-dialog > .v-overlay__content {
  width: min(960px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.child-dialog section {
  margin: 0;
  overflow: auto;
}
.child-dialog fieldset {
  display: grid;
  gap: 14px;
  border: 0;
  min-width: 0;
}
.child-access-options {
  display: grid;
  gap: 12px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--shade);
}
.child-access-options h3,
.child-access-options p {
  margin: 0;
}
.child-access-options > .v-input {
  margin: 0;
}
.child-pair {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1fr);
}
@media (min-width: 960px) {
  .children-layout.has-child {
    grid-template-columns: minmax(320px, 0.38fr) minmax(0, 1.62fr);
  }
  .children-layout.has-child > section {
    padding: 20px;
  }
  .child-pair {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
