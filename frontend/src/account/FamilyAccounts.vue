<script setup lang="ts">
import { computed, onMounted, onBeforeUnmount, reactive, ref, watch } from 'vue'
import axios from 'axios'
import FamilyAccountEditor, {
  type ManagedMember,
} from './FamilyAccountEditor.vue'
import ContactFields from './ContactFields.vue'
import AccountStateDialog from './AccountStateDialog.vue'
import RenameSpaceDialog from './RenameSpaceDialog.vue'
import { contactDraft } from './contactFields'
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
  VMenu,
  VList,
  VListItem,
} from 'vuetify/components'
import {
  mdiAccountPlus,
  mdiAccountGroup,
  mdiShieldAccount,
  mdiHomeOutline,
  mdiDotsHorizontal,
  mdiAccountEditOutline,
  mdiLockReset,
  mdiShieldOffOutline,
  mdiHomePlusOutline,
  mdiRefresh,
  mdiAccountCheckOutline,
  mdiEyeOutline,
  mdiDeleteOutline,
  mdiRestore,
  mdiPencilOutline,
} from '@mdi/js'
import { api, roles, useAccount } from './store'

type Role = keyof typeof roles
type Home = { id: number; name: string; approved_by?: number }
type Member = ManagedMember & {
  deleted?: boolean
  can_change_state?: boolean
  id: number
  name: string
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
const stateTarget = ref<Member | null>(null)
const showDeleted = ref(false)
const renameHome = ref<Home | null>(null)
function homeRenamed() {
  renameHome.value = null
  run(async () => { await load(); await account.load() }, 'Đã đổi tên hộ gia đình.')
}
const visibleMembers = computed(() => (directory.value?.members || []).filter(m => !!m.deleted === showDeleted.value))
function stateSaved() {
  stateTarget.value = null
  run(load, 'Đã cập nhật trạng thái tài khoản.')
}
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
  }, 'Đã cập nhật tài khoản. Nếu đổi tên đăng nhập/email/mật khẩu, người nhận cần đăng nhập lại.')
}
const controller = new AbortController()
const base = '/family-administration/' + props.family
const permissions = [
  { title: 'Thành viên · cùng cập nhật', value: 'member' },
  { title: 'Chỉ xem', value: 'viewer' },
]
const createContacts = ref(contactDraft())
const draft = reactive({
  username: '',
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
        ? 'Tên đăng nhập/email đã có hoặc người này đã thuộc hộ. Dùng mã mời cho tài khoản có sẵn; không ghi đè quyền hiện tại.'
        : status === 422
          ? 'Kiểm tra tên đăng nhập/email không trùng, thông tin liên hệ và mật khẩu xác nhận (12–72 ký tự).'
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
    username: '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    family_role: 'member',
    household_id: null,
    household_role: 'member',
    new_household_name: '',
  })
  createContacts.value = contactDraft()
  error.value = ''
  creating.value = true
}
function create() {
  run(async () => {
    await api.post(
      base + '/accounts',
      {
        ...draft,
        ...createContacts.value,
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
function initials(name: string) {
  return name
    .replace(/\([^)]*\)/g, '')
    .trim()
    .split(/\s+/)
    .slice(-2)
    .map((word) => Array.from(word)[0])
    .join('')
    .toUpperCase()
}
function canAssign(member: Member) {
  return (
    member.id !== account.profile?.user.id &&
    !!directory.value?.households.some(
      (h) => !member.households.some((x) => x.household_id === h.id),
    )
  )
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
    <RenameSpaceDialog v-if="renameHome" :name="renameHome.name" :path="base + '/households/' + renameHome.id + '/name'" title="Đổi tên hộ gia đình" @close="renameHome = null" @saved="homeRenamed" />
    <AccountStateDialog v-if="stateTarget" :family="family" :member="stateTarget" @close="stateTarget = null" @saved="stateSaved" />
    <div class="family-heading">
      <div>
        <h2><v-icon :icon="mdiAccountGroup" /> Tài khoản đại gia đình</h2>
        <p>Tạo tài khoản và sắp xếp người thân vào đúng hộ.</p>
      </div>
      <div class="d-flex ga-2">
        <v-btn
          variant="text"
          :prepend-icon="mdiRefresh"
          :disabled="busy"
          @click="run(load)"
          >Tải lại</v-btn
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
      <details v-if="directory.can_admin && directory.households.length" class="family-household-names">
        <summary>Quản lý tên các hộ · {{ directory.households.length }}</summary>
        <div v-for="h in directory.households" :key="h.id" class="family-household-name"><strong>{{ h.name }}</strong><v-btn :icon="mdiPencilOutline" color="primary" variant="tonal" size="small" :aria-label="'Đổi tên hộ ' + h.name" :title="'Đổi tên hộ ' + h.name" :disabled="busy" @click="renameHome = h" /></div>
      </details>
      <v-alert
        v-if="!directory.can_admin"
        type="info"
        variant="tonal"
        class="my-3"
        >Chủ đại gia đình có thể cấp quyền admin tài khoản cho thành viên để tạo
        và gán tài khoản.</v-alert
      >

      <div v-else class="account-context">
        <span class="account-context-role"
          ><v-icon :icon="mdiShieldAccount" size="18" />{{
            directory.is_owner ? 'Chủ đại gia đình' : 'Admin tài khoản'
          }}</span
        >
        <span
          >{{ directory.members.length }} người nhà · Quản lý hồ sơ và quyền
          truy cập</span
        >
      </div>
      <div v-if="directory.can_admin" class="d-flex ga-2 my-4 flex-wrap">
        <v-btn :variant="!showDeleted ? 'tonal' : 'text'" color="primary" @click="showDeleted = false">Đang hoạt động · {{ directory.members.filter(m => !m.deleted).length }}</v-btn>
        <v-btn :variant="showDeleted ? 'tonal' : 'text'" color="primary" @click="showDeleted = true">Đã xóa mềm · {{ directory.members.filter(m => m.deleted).length }}</v-btn>
      </div>
      <p v-if="directory.can_admin && !visibleMembers.length" class="my-4">Không có tài khoản trong mục này.</p>
      <div v-if="directory.can_admin" class="family-member-grid">
        <v-card
          v-for="m in visibleMembers"
          :key="m.id"
          variant="flat"
          class="member-card"
          :class="{ 'member-card-self': m.id === account.profile?.user.id }"
        >
          <div class="member-card-head">
            <v-avatar
              color="primary"
              variant="tonal"
              size="48"
              class="member-avatar"
              ><img
                v-if="m.avatar_url"
                :src="m.avatar_url"
                alt=""
                class="managed-card-avatar"
              /><span v-else>{{ initials(m.name) }}</span></v-avatar
            >
            <div class="member-identity">
              <strong>{{ m.name }}</strong>
              <div class="member-email">{{ m.username }}</div>
            </div>
            <span v-if="m.id === account.profile?.user.id" class="member-you"
              >Bạn</span
            >
          </div>
          <div class="member-badges">
            <v-chip v-if="m.deleted" color="error" size="small" variant="tonal">Đã xóa mềm</v-chip>
            <v-chip
              size="small"
              variant="tonal"
              :color="m.role === 'owner' ? 'primary' : undefined"
              :prepend-icon="
                m.role === 'viewer' ? mdiEyeOutline : mdiAccountCheckOutline
              "
              >{{
                m.role === 'owner' ? 'Chủ đại gia đình' : roles[m.role]
              }}</v-chip
            >
            <v-chip
              v-if="m.account_admin && m.role !== 'owner'"
              size="small"
              variant="tonal"
              color="primary"
              :prepend-icon="mdiShieldAccount"
              >Admin</v-chip
            >
            <v-chip
              v-if="m.must_change_password"
              size="small"
              variant="tonal"
              color="warning"
              :prepend-icon="mdiLockReset"
              >Cần đổi mật khẩu</v-chip
            >
          </div>
          <div class="member-homes">
            <div
              v-for="h in m.households"
              :key="h.household_id"
              class="member-home"
            >
              <v-icon :icon="mdiHomeOutline" size="17" /><span>{{
                directory.households.find((x) => x.id === h.household_id)?.name
              }}</span
              ><small>{{
                h.role === 'owner' ? 'Chủ hộ' : roles[h.role]
              }}</small>
            </div>
            <span v-if="!m.households.length" class="member-no-home"
              >Chưa gán vào hộ được quản lý</span
            >
          </div>
          <div class="member-actions">
            <v-btn
              v-if="m.can_manage"
              color="primary"
              variant="tonal"
              :prepend-icon="mdiAccountEditOutline"
              :disabled="busy"
              @click="manage(m, 'profile')"
              >Sửa hồ sơ</v-btn
            >
            <v-btn
              v-if="!m.deleted && m.id !== account.profile?.user.id"
              variant="text"
              class="member-assign"
              :prepend-icon="mdiHomePlusOutline"
              :disabled="busy || !canAssign(m)"
              @click="openAssignment(m)"
              >Gán hộ</v-btn
            >
            <span
              v-if="m.id === account.profile?.user.id"
              class="member-self-note"
              ><v-icon :icon="mdiAccountCheckOutline" size="18" /> Tài khoản
              đang sử dụng</span
            >
            <v-menu
              v-if="m.can_manage || m.can_change_state || (!m.deleted && directory.is_owner && m.role === 'member')"
              location="bottom end"
            >
              <template #activator="{ props: menuProps }"
                ><v-btn
                  v-bind="menuProps"
                  :icon="mdiDotsHorizontal"
                  variant="text"
                  class="member-more"
                  :disabled="busy"
                  :aria-label="'Thao tác khác với ' + m.name"
                  :title="'Thao tác khác với ' + m.name"
              /></template>
              <v-list
                class="member-action-menu"
                density="comfortable"
                min-width="270"
              >
                <v-list-item v-if="m.can_change_state" :prepend-icon="m.deleted ? mdiRestore : mdiDeleteOutline" :title="m.deleted ? 'Khôi phục tài khoản' : 'Xóa mềm tài khoản'" :subtitle="m.deleted ? 'Cho phép đăng nhập lại, giữ dữ liệu cũ' : 'Chặn đăng nhập, giữ dữ liệu để khôi phục'" :base-color="m.deleted ? 'primary' : 'error'" @click="stateTarget = m" />
                <v-list-item
                  v-if="m.can_manage"
                  :prepend-icon="mdiLockReset"
                  title="Đặt lại mật khẩu"
                  subtitle="Hủy phiên cũ, cấp mật khẩu tạm"
                  @click="manage(m, 'password')"
                />
                <v-list-item
                  v-if="!m.deleted && directory.is_owner && m.role === 'member'"
                  :prepend-icon="
                    m.account_admin ? mdiShieldOffOutline : mdiShieldAccount
                  "
                  :title="
                    m.account_admin ? 'Thu hồi quyền admin' : 'Cấp quyền admin'
                  "
                  :subtitle="
                    m.account_admin
                      ? 'Giữ quyền thành viên hiện tại'
                      : 'Quản lý tài khoản trong đại gia đình'
                  "
                  @click="update('/admins/' + m.id, !m.account_admin)"
                />
              </v-list>
            </v-menu>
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
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model.trim="draft.username"
                label="Tên đăng nhập"
                required
                minlength="3"
                maxlength="40"
                pattern="[a-zA-Z0-9][a-zA-Z0-9._-]{2,39}"
                autocomplete="off"
                hint="Không dấu, không cách; 3–40 ký tự."
                persistent-hint
              />
              <v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model.trim="draft.name"
                label="Họ tên"
                required
                maxlength="80"
                autocomplete="off"
              /><v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model.trim="draft.email"
                label="Email liên hệ (tùy chọn)"
                type="email"
                maxlength="255"
                autocomplete="off"
              />
              <v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model="draft.password"
                label="Mật khẩu ban đầu (12–72 ký tự)"
                type="password"
                required
                minlength="12"
                maxlength="72"
                autocomplete="new-password"
              /><v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model="draft.password_confirmation"
                label="Nhập lại mật khẩu ban đầu"
                type="password"
                required
                minlength="12"
                maxlength="72"
                autocomplete="new-password"
              />
              <v-select
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model="draft.family_role"
                label="Quyền trong đại gia đình"
                :items="permissions"
              /><v-select
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model="draft.household_id"
                label="Gán vào hộ"
                :items="choices"
              />
            </div>
            <details>
              <summary>Liên hệ &amp; thông tin thêm (tùy chọn)</summary>
              <ContactFields v-model="createContacts" :disabled="busy" />
            </details>
            <v-select
              variant="outlined"
              density="compact"
              hide-details="auto"
              v-if="typeof draft.household_id === 'number'"
              v-model="draft.household_role"
              label="Quyền trong hộ"
              :items="permissions"
            />
            <v-text-field
              variant="outlined"
              density="compact"
              hide-details="auto"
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
              variant="outlined"
              density="compact"
              hide-details="auto"
              v-model="assignment.household_id"
              label="Hộ đã cho phép thêm người"
              :items="available" /><v-select
              variant="outlined"
              density="compact"
              hide-details="auto"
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
.family-household-names { margin:12px 0; border:1px solid var(--line); border-radius:12px; padding:0 12px; }
.family-household-names summary { padding:12px 0; min-height:44px; color:var(--accent); cursor:pointer; font-size:14px; font-weight:600; }
.family-household-name { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 0; border-top:1px solid var(--line); }
.family-household-name strong { font-size:14px; min-width:0; overflow-wrap:anywhere; }
.family-household-name .v-btn { flex:none; }
#family-create-account :deep(.v-input *) {
  box-sizing: border-box;
}
#family-create-account {
  display: grid;
  gap: 16px;
}
#family-create-account details {
  display: grid;
  gap: 12px;
}
#family-create-account details summary {
  cursor: pointer;
}
.account-context {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px 16px;
  margin: 18px 0;
  font-size: 13px;
  color: rgba(var(--v-theme-on-surface), 0.68);
}
.account-context-role {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
  color: rgb(var(--v-theme-primary));
}
.member-card {
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: 18px;
  border: 1px solid rgba(var(--v-theme-on-surface), 0.11);
  border-radius: 8px;
  box-shadow: 0 2px 6px #00000004;
  transition:
    border-color 0.16s ease,
    box-shadow 0.16s ease;
}
.member-card:hover {
  border-color: rgba(var(--v-theme-primary), 0.35);
  box-shadow: 0 5px 18px #00000008;
}
.member-card-self {
  background: linear-gradient(
    135deg,
    rgba(var(--v-theme-primary), 0.065),
    transparent 75%
  );
}
.member-card-head {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 14px;
}
.member-avatar {
  flex-shrink: 0;
  font-size: 15px;
  font-weight: 700;
  border-radius: 14px !important;
}
.member-identity strong {
  display: block;
  font-size: 15px;
  line-height: 1.5;
}
.member-email {
  font-size: 12px;
  line-height: 1.6;
  color: rgba(var(--v-theme-on-surface), 0.62);
  overflow-wrap: anywhere;
}
.member-you {
  flex-shrink: 0;
  margin-left: auto;
  font-size: 11px;
  font-weight: 600;
  color: rgb(var(--v-theme-primary));
  background: rgba(var(--v-theme-primary), 0.09);
  padding: 3px 7px;
  border-radius: 4px;
}
.member-badges {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}
.member-badges :deep(.v-chip) {
  font-size: 11px;
  height: 25px;
  border-radius: 5px;
}
.member-homes {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-bottom: 16px;
}
.member-home {
  display: flex;
  align-items: center;
  gap: 7px;
  padding: 7px 9px;
  border-radius: 5px;
  background: rgba(var(--v-theme-on-surface), 0.035);
  color: rgba(var(--v-theme-on-surface), 0.8);
  font-size: 12px;
}
.member-home > span {
  min-width: 0;
  overflow-wrap: anywhere;
}
.member-home > small {
  margin-left: auto;
  flex-shrink: 0;
  font-size: 10px;
  color: rgba(var(--v-theme-on-surface), 0.58);
}
.member-no-home {
  color: rgba(var(--v-theme-on-surface), 0.52);
  font-size: 12px;
  padding: 7px 0;
}
.member-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: auto;
  padding-top: 12px;
  border-top: 1px solid rgba(var(--v-theme-on-surface), 0.07);
}
.member-actions :deep(.v-btn) {
  font-size: 12px;
  letter-spacing: 0;
  min-height: 44px;
  padding-inline: 10px;
  border-radius: 6px;
}
.member-actions :deep(.v-btn .v-btn__prepend) {
  margin-inline-end: 5px;
}
.member-actions :deep(.v-btn .v-icon) {
  font-size: 19px;
}
.member-actions .member-more {
  margin-left: auto;
  width: 44px;
  height: 44px;
  padding: 0;
  color: rgba(var(--v-theme-on-surface), 0.6);
}
.member-self-note {
  display: flex;
  align-items: center;
  gap: 7px;
  min-height: 44px;
  font-size: 12px;
  color: rgba(var(--v-theme-on-surface), 0.55);
}
:global(.member-action-menu) {
  border: 1px solid rgba(var(--v-theme-on-surface), 0.1);
  border-radius: 8px !important;
  padding: 6px !important;
  box-shadow: 0 10px 30px #0002 !important;
}
:global(.member-action-menu .v-list-item) {
  border-radius: 5px;
  min-height: 60px;
}
:global(.member-action-menu .v-list-item-title) {
  font-size: 13px;
  font-weight: 600;
}
:global(.member-action-menu .v-list-item-subtitle) {
  font-size: 11px;
  margin-top: 3px;
}
:global(.member-action-menu .v-list-item__prepend .v-icon) {
  font-size: 21px;
  opacity: 0.75;
}
@media (prefers-reduced-motion: reduce) {
  .member-card {
    transition: none;
  }
}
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
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 296px), 1fr));
  gap: 16px;
}
.family-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px 16px;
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
