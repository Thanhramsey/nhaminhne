<script setup lang="ts">
import { computed, onMounted, onBeforeUnmount, reactive, ref, watch } from 'vue'
import axios from 'axios'
import FamilyAccountEditor from './FamilyAccountEditor.vue'
import {
  VDialog,
  VCard,
  VCardTitle,
  VCardText,
  VCardActions,
  VAvatar,
  VChip,
  VProgressLinear,
  VForm,
  VSpacer,
} from 'vuetify/components'
import {
  mdiAccountPlus,
  mdiAccountGroup,
  mdiShieldAccount,
  mdiHomeOutline,
} from '@mdi/js'
import { api, roles, useAccount } from './store'

type Role = keyof typeof roles
type Home = { id: number; name: string; approved_by?: number }
type Member = {
  id: number
  name: string
  email: string
  role: Role
  account_admin: boolean
  can_manage?: boolean
  revision?: string
  birth_on?: string | null
  gender?: string | null
  nickname?: string | null
  avatar_url?: string | null
  must_change_password?: boolean
  households: { household_id: number; role: Role }[]
}
type Directory = {
  can_admin: boolean
  is_owner: boolean
  owned_households: Home[]
  households: Home[]
  members: Member[]
}
const props = defineProps<{ family: number }>()
const account = useAccount()
const directory = ref<Directory | null>(null)
const busy = ref(false),
  error = ref(''),
  notice = ref(''),
  creating = ref(false)
const target = ref<Member | null>(null)
const managed = ref<Member | null>(null),
  manageMode = ref<'profile' | 'password'>('profile')
function manage(member: Member, mode: 'profile' | 'password') {
  managed.value = member
  manageMode.value = mode
}
function managedSaved() {
  managed.value = null
  run(async () => {
    await load()
    await account.load()
  }, 'Đã cập nhật tài khoản. Nếu đổi mật khẩu/email, người nhận cần đăng nhập lại.')
}
const controller = new AbortController()
const base = '/family-administration/' + props.family
const permissions = [
  { title: 'Thành viên · cùng cập nhật', value: 'member' },
  { title: 'Chỉ xem', value: 'viewer' },
]
const draft = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  family_role: 'member',
  household_id: null as number | 'new' | null,
  household_role: 'member',
  new_household_name: '',
})
const assignment = reactive({
  household_id: null as number | null,
  role: 'member',
})
const choices = computed(() => [
  { title: 'Chỉ vào đại gia đình', value: null },
  ...(directory.value?.households || []).map((h) => ({
    title: h.name,
    value: h.id,
  })),
  { title: 'Tạo hộ gia đình mới', value: 'new' },
])
const available = computed(() =>
  (directory.value?.households || [])
    .filter(
      (h) => !target.value?.households.some((m) => m.household_id === h.id),
    )
    .map((h) => ({ title: h.name, value: h.id })),
)
function clearSecrets() {
  draft.password = draft.password_confirmation = ''
}
watch(creating, (open) => {
  if (!open) clearSecrets()
})
onBeforeUnmount(() => {
  clearSecrets()
  controller.abort()
})
async function load() {
  directory.value = (
    await api.get<Directory>(base, { signal: controller.signal })
  ).data
}
async function run(work: () => Promise<void>, success = '') {
  if (busy.value) return
  busy.value = true
  error.value = notice.value = ''
  try {
    await work()
    notice.value = success
  } catch (e) {
    if (axios.isCancel(e)) return
    const status = axios.isAxiosError(e) ? e.response?.status : 0
    error.value =
      status === 409
        ? 'Email đã có hoặc người này đã thuộc hộ. Dùng mã mời cho tài khoản có sẵn; không ghi đè quyền hiện tại.'
        : status === 422
          ? 'Kiểm tra email, tên và mật khẩu xác nhận (12–72 ký tự).'
          : status === 403 || status === 404
            ? 'Bạn chưa có quyền hoặc hộ chưa cho phép đại gia đình thêm thành viên. Hãy tải lại danh sách.'
            : status === 429
              ? 'Bạn thao tác quá nhanh. Hãy chờ một phút.'
              : 'Chưa hoàn tất thao tác. Hãy tải lại trước khi thử tiếp.'
  } finally {
    busy.value = false
  }
}
function openCreate() {
  Object.assign(draft, {
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    family_role: 'member',
    household_id: null,
    household_role: 'member',
    new_household_name: '',
  })
  error.value = ''
  creating.value = true
}
function create() {
  run(async () => {
    await api.post(
      base + '/accounts',
      {
        ...draft,
        household_id:
          typeof draft.household_id === 'number' ? draft.household_id : null,
        new_household_name:
          draft.household_id === 'new' ? draft.new_household_name : null,
      },
      { signal: controller.signal },
    )
    clearSecrets()
    creating.value = false
    await load()
    await account.load()
  }, 'Đã tạo tài khoản. Người nhận cần đổi mật khẩu ban đầu khi đăng nhập.')
}
function openAssignment(member: Member) {
  target.value = member
  assignment.household_id = null
  assignment.role = 'member'
  error.value = ''
}
function assign() {
  if (!target.value) return
  const user = target.value.id
  run(async () => {
    await api.post(
      base + '/assignments',
      { user_id: user, ...assignment },
      { signal: controller.signal },
    )
    target.value = null
    await load()
  }, 'Đã gán thành viên vào hộ.')
}
function update(path: string, enabled: boolean) {
  run(async () => {
    await api.put(base + path, { enabled }, { signal: controller.signal })
    await load()
  }, 'Đã cập nhật quyền quản lý tài khoản.')
}
onMounted(() => run(load))
</script>

<template>
  <section class="family-accounts">
    <div class="family-heading">
      <div>
        <h2><v-icon :icon="mdiAccountGroup" /> Tài khoản đại gia đình</h2>
        <p>Tạo tài khoản và sắp xếp người thân vào đúng hộ.</p>
      </div>
      <div class="d-flex ga-2">
        <v-btn variant="text" :disabled="busy" @click="run(load)">Tải lại</v-btn
        ><v-btn
          v-if="directory?.can_admin"
          color="primary"
          :prepend-icon="mdiAccountPlus"
          :disabled="busy"
          @click="openCreate"
          >Thêm tài khoản</v-btn
        >
      </div>
    </div>
    <v-alert v-if="notice" type="success" class="my-3">{{ notice }}</v-alert>
    <v-alert v-if="error && !creating && !target" type="error" class="my-3">{{
      error
    }}</v-alert>
    <v-progress-linear v-if="busy" indeterminate color="primary" />
    <template v-if="directory">
      <v-alert
        v-if="!directory.can_admin"
        type="info"
        variant="tonal"
        class="my-3"
        >Chủ đại gia đình có thể cấp quyền admin tài khoản cho thành viên để tạo
        và gán tài khoản.</v-alert
      >
      <p v-else class="my-3">
        <v-icon :icon="mdiShieldAccount" size="20" />
        {{ directory.is_owner ? 'Chủ đại gia đình' : 'Admin tài khoản' }} · Quản
        lý tài khoản không tự cấp quyền chủ hộ hoặc quyền đọc sổ riêng.
      </p>
      <div v-if="directory.can_admin" class="family-member-grid">
        <v-card
          v-for="m in directory.members"
          :key="m.id"
          variant="outlined"
          class="pa-4"
        >
          <div class="d-flex align-center ga-3 mb-3">
            <v-avatar color="primary" variant="tonal"
              ><img
                v-if="m.avatar_url"
                :src="m.avatar_url"
                alt=""
                class="managed-card-avatar"
              /><span v-else>{{
                m.name.trim().charAt(0).toUpperCase()
              }}</span></v-avatar
            >
            <div class="member-identity">
              <strong>{{ m.name }}</strong>
              <div class="text-body-2">{{ m.email }}</div>
            </div>
          </div>
          <v-chip size="small" variant="tonal" class="mr-1 mb-2">{{
            roles[m.role]
          }}</v-chip>
          <v-chip
            v-if="m.account_admin"
            size="small"
            color="primary"
            class="mb-2"
            :prepend-icon="mdiShieldAccount"
            >Admin tài khoản</v-chip
          >
          <v-chip
            v-if="m.must_change_password"
            size="small"
            color="warning"
            class="mb-2"
            >Cần đổi mật khẩu khi đăng nhập</v-chip
          >
          <div class="d-flex flex-wrap ga-1 my-2">
            <v-chip
              v-for="h in m.households"
              :key="h.household_id"
              size="small"
              :prepend-icon="mdiHomeOutline"
              variant="outlined"
              >{{
                directory.households.find((x) => x.id === h.household_id)?.name
              }}
              · {{ roles[h.role] }}</v-chip
            >
          </div>
          <div class="d-flex flex-wrap ga-1 mt-3">
            <v-btn
              v-if="m.can_manage"
              size="small"
              variant="tonal"
              :disabled="busy"
              @click="manage(m, 'profile')"
              >Sửa tài khoản</v-btn
            >
            <v-btn
              v-if="m.can_manage"
              size="small"
              variant="text"
              :disabled="busy"
              @click="manage(m, 'password')"
              >Đặt lại mật khẩu</v-btn
            >
            <v-btn
              v-if="m.id !== account.profile?.user.id"
              size="small"
              variant="tonal"
              :disabled="
                busy ||
                !directory.households.some(
                  (h) => !m.households.some((x) => x.household_id === h.id),
                )
              "
              @click="openAssignment(m)"
              >Gán vào hộ</v-btn
            >
            <v-btn
              v-if="directory.is_owner && m.role === 'member'"
              size="small"
              variant="text"
              :disabled="busy"
              @click="update('/admins/' + m.id, !m.account_admin)"
              >{{
                m.account_admin ? 'Thu hồi admin' : 'Cấp admin tài khoản'
              }}</v-btn
            >
          </div>
        </v-card>
      </div>
      <div v-if="directory.owned_households.length" class="mt-6">
        <h3>Hộ bạn làm chủ</h3>
        <p class="my-2">
          Khi cho phép, admin đại gia đình có thể thêm người vào hộ với quyền
          thành viên hoặc chỉ xem. Người được thêm sẽ truy cập dữ liệu dùng
          chung theo quyền đó. Thu hồi chỉ dừng việc thêm mới, không gỡ thành
          viên đã thêm.
        </p>
        <div
          v-for="h in directory.owned_households"
          :key="h.id"
          class="household-delegation"
        >
          <strong>{{ h.name }}</strong><v-btn
            variant="tonal"
            :disabled="busy"
            @click="
              update(
                '/households/' + h.id,
                !directory.households.some((x) => x.id === h.id),
              )
            "
            >{{
              directory.households.some((x) => x.id === h.id)
                ? 'Dừng cho phép thêm người'
                : 'Cho phép đại gia đình thêm người'
            }}</v-btn
          >
        </div>
      </div>
      <p
        v-if="directory.can_admin && !directory.households.length"
        class="my-3"
      >
        Chưa có hộ cho phép thêm thành viên. Chủ hộ có thể bật tại đây, hoặc bạn
        tạo hộ mới cùng tài khoản đầu tiên.
      </p>
    </template>
    <FamilyAccountEditor
      v-if="managed"
      :key="managed.id + manageMode"
      :family="family"
      :member="managed"
      :mode="manageMode"
      @close="managed = null"
      @saved="managedSaved"
    />
    <v-dialog
      v-model="creating"
      max-width="960"
      scrollable
      :persistent="busy"
      content-class="family-account-dialog"
    >
      <v-card
        ><v-card-title class="pa-5">Thêm tài khoản người thân</v-card-title
        ><v-card-text>
          <v-alert v-if="error" type="error" class="mb-4">{{ error }}</v-alert>
          <v-form id="family-create-account" @submit.prevent="create">
            <div class="family-form-grid">
              <v-text-field
                v-model.trim="draft.name"
                label="Họ tên"
                required
                maxlength="80"
                autocomplete="off"
              /><v-text-field
                v-model.trim="draft.email"
                label="Email đăng nhập"
                type="email"
                required
                maxlength="255"
                autocomplete="off"
              />
              <v-text-field
                v-model="draft.password"
                label="Mật khẩu ban đầu (12–72 ký tự)"
                type="password"
                required
                minlength="12"
                maxlength="72"
                autocomplete="new-password"
              /><v-text-field
                v-model="draft.password_confirmation"
                label="Nhập lại mật khẩu ban đầu"
                type="password"
                required
                minlength="12"
                maxlength="72"
                autocomplete="new-password"
              />
              <v-select
                v-model="draft.family_role"
                label="Quyền trong đại gia đình"
                :items="permissions"
              /><v-select
                v-model="draft.household_id"
                label="Gán vào hộ"
                :items="choices"
              />
            </div>
            <v-select
              v-if="typeof draft.household_id === 'number'"
              v-model="draft.household_role"
              label="Quyền trong hộ"
              :items="permissions"
            />
            <v-text-field
              v-if="draft.household_id === 'new'"
              v-model.trim="draft.new_household_name"
              label="Tên hộ gia đình mới"
              required
              maxlength="80"
            />
            <v-alert variant="tonal" type="info"
              >{{
                draft.household_id === 'new'
                  ? 'Tài khoản mới là chủ hộ mới. Admin không tự trở thành thành viên hộ.'
                  : 'Không thay đổi tài khoản đã có. Tài khoản có sẵn dùng mã mời; tài khoản thuộc đại gia đình này có thể gán trực tiếp vào hộ.'
              }}
              Không gửi email tự động. Chia sẻ mật khẩu ban đầu riêng với người
              nhận; họ phải đổi khi đăng nhập lần đầu.</v-alert
            >
          </v-form> </v-card-text
        ><v-card-actions class="pa-4"
          ><v-spacer /><v-btn :disabled="busy" @click="creating = false"
            >Hủy</v-btn
          ><v-btn
            color="primary"
            variant="flat"
            form="family-create-account"
            type="submit"
            :loading="busy"
            >Tạo tài khoản</v-btn
          ></v-card-actions
        ></v-card
      >
    </v-dialog>
    <v-dialog
      :model-value="!!target"
      max-width="960"
      scrollable
      :persistent="busy"
      content-class="family-account-dialog"
      @update:model-value="
        (value) => {
          if (!value) target = null
        }
      "
    >
      <v-card
        ><v-card-title class="pa-5">Gán thành viên vào hộ</v-card-title
        ><v-card-text>
          <p class="mb-4">
            {{ target?.name }} · Giữ nguyên quyền ở các hộ đã tham gia.
          </p>
          <v-alert v-if="error" type="error" class="mb-4">{{ error }}</v-alert>
          <v-form id="family-assign-account" @submit.prevent="assign"
            ><v-select
              v-model="assignment.household_id"
              label="Hộ đã cho phép thêm người"
              :items="available" /><v-select
              v-model="assignment.role"
              label="Quyền trong hộ"
              :items="permissions"
          /></v-form> </v-card-text
        ><v-card-actions class="pa-4"
          ><v-spacer /><v-btn :disabled="busy" @click="target = null">Hủy</v-btn
          ><v-btn
            color="primary"
            variant="flat"
            form="family-assign-account"
            type="submit"
            :disabled="!assignment.household_id"
            :loading="busy"
            >Gán vào hộ</v-btn
          ></v-card-actions
        ></v-card
      >
    </v-dialog>
  </section>
</template>
<style scoped>
.managed-card-avatar {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.family-heading,
.household-delegation {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: center;
  flex-wrap: wrap;
}
.family-heading p {
  margin-top: 8px;
}
.family-member-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr));
  gap: 16px;
}
.family-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 16px;
}
.member-identity {
  min-width: 0;
  overflow-wrap: anywhere;
}
.household-delegation {
  padding: 12px 0;
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}
:global(.family-account-dialog) {
  margin: 12px !important;
  max-width: min(960px, calc(100% - 24px)) !important;
}
@media (max-width: 600px) {
  .family-form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
