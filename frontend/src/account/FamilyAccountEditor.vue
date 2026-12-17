<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'
import {
  VDialog,
  VCard,
  VCardTitle,
  VCardText,
  VCardActions,
  VSpacer,
  VFileInput,
} from 'vuetify/components'
import axios from 'axios'
import DateField from '../calendar/DateField.vue'
import ContactFields from './ContactFields.vue'
import { contactDraft, type ContactDetails } from './contactFields'
import { today } from '../calendar/dates'
import { api } from './store'

export type ManagedMember = Partial<ContactDetails> & {
  id: number
  name: string
  username: string
  email: string | null
  birth_on?: string | null
  gender?: string | null
  nickname?: string | null
  avatar_url?: string | null
  revision?: string
  must_change_password?: boolean
}
const props = defineProps<{
  family: number
  member: ManagedMember
  mode: 'profile' | 'password'
}>()
const emit = defineEmits<{ close: []; saved: [] }>()
const contacts = ref(contactDraft(props.member))
const username = ref(props.member.username)
const name = ref(props.member.name),
  email = ref(props.member.email || ''),
  birth = ref(props.member.birth_on || '')
const gender = ref(props.member.gender || null),
  nickname = ref(props.member.nickname || '')
const knownBirth = ref(!!props.member.birth_on),
  avatar = ref<File | File[] | null>(null),
  clearAvatar = ref(false)
const current = ref(''),
  password = ref(''),
  confirmation = ref(''),
  confirmName = ref('')
const busy = ref(false),
  error = ref('')
const controller = new AbortController()
const genders = [
  { title: 'Chưa cung cấp', value: null },
  { title: 'Nam', value: 'male' },
  { title: 'Nữ', value: 'female' },
  { title: 'Khác', value: 'other' },
  { title: 'Không muốn cung cấp', value: 'unspecified' },
]
function clearSecrets() {
  current.value = password.value = confirmation.value = ''
}
onBeforeUnmount(() => {
  clearSecrets()
  avatar.value = null
  controller.abort()
})
function close() {
  if (!busy.value) {
    clearSecrets()
    emit('close')
  }
}
async function save() {
  if (busy.value) return
  error.value = ''
  if (props.mode === 'profile' && knownBirth.value && !birth.value) {
    error.value = 'Chọn ngày sinh hoặc bỏ chọn Có thông tin ngày sinh.'
    return
  }
  const file = Array.isArray(avatar.value) ? avatar.value[0] : avatar.value
  if (
    file &&
    (file.size > 2 * 1024 * 1024 ||
      !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))
  ) {
    error.value = 'Ảnh cần là JPEG, PNG hoặc WebP, tối đa 2 MB.'
    return
  }
  if (file && clearAvatar.value) {
    error.value = 'Chọn ảnh mới hoặc xóa ảnh, không chọn cả hai.'
    return
  }
  busy.value = true
  try {
    const url =
      '/family-administration/' + props.family + '/accounts/' + props.member.id
    if (props.mode === 'password') {
      await api.post(
        url + '/password',
        {
          revision: props.member.revision,
          current_password: current.value,
          password: password.value,
          password_confirmation: confirmation.value,
          confirm_name: confirmName.value,
        },
        { signal: controller.signal },
      )
    } else {
      const body = new FormData()
      body.append('name', name.value.trim())
      body.append('username', username.value.trim())
      body.append('email', email.value.trim())
      for (const [field, value] of Object.entries(contacts.value))
        body.append(field, value || '')
      body.append('birth_on', knownBirth.value ? birth.value : '')
      body.append('gender', gender.value || '')
      body.append('nickname', nickname.value.trim())
      body.append('revision', props.member.revision || '')
      body.append('current_password', current.value)
      body.append('clear_avatar', clearAvatar.value ? '1' : '0')
      if (file) body.append('avatar', file)
      await api.post(url + '/profile', body, { signal: controller.signal })
    }
    clearSecrets()
    avatar.value = null
    emit('saved')
  } catch (e) {
    if (axios.isCancel(e)) return
    const status = axios.isAxiosError(e) ? e.response?.status : 0
    error.value =
      status === 409
        ? 'Tài khoản đã thay đổi. Đóng hộp này, tải lại danh sách rồi sửa tiếp.'
        : status === 422
          ? 'Kiểm tra mật khẩu admin, tên đăng nhập/email chưa trùng, thông tin hồ sơ, tên xác nhận và mật khẩu mới (12–72 ký tự).'
          : status === 403 || status === 404
            ? 'Bạn không còn quyền quản lý tài khoản này. Hãy đóng hộp và tải lại.'
            : status === 401 || status === 419
              ? 'Phiên xác nhận đã hết hạn. Đóng hộp, tải lại trang và thử lại.'
              : status === 429
                ? 'Bạn thử quá nhiều lần. Hãy chờ một phút.'
                : 'Chưa xác nhận được kết quả. Tải lại danh sách trước khi thử tiếp.'
  } finally {
    busy.value = false
  }
}
</script>
<template>
  <v-dialog
    :model-value="true"
    max-width="960"
    scrollable
    :persistent="busy"
    content-class="family-account-dialog"
    @update:model-value="
      (value) => {
        if (!value) close()
      }
    "
  >
    <v-card
      ><v-card-title class="pa-5">{{
        mode === 'profile' ? 'Sửa tài khoản' : 'Đặt lại mật khẩu'
      }}</v-card-title>
      <v-card-text>
        <p class="mb-4">
          <strong>{{ member.name }}</strong> · {{ member.username }}
        </p>
        <v-alert v-if="error" type="error" class="mb-4">{{ error }}</v-alert>
        <form id="family-manage-account" @submit.prevent="save">
          <template v-if="mode === 'profile'">
            <div class="managed-grid">
              <v-text-field
                v-model.trim="username"
                label="Tên đăng nhập"
                required
                minlength="3"
                maxlength="40"
                pattern="[a-zA-Z0-9][a-zA-Z0-9._-]{2,39}"
                autocomplete="off"
                variant="outlined"
                density="compact"
                hide-details="auto"
              />
              <p class="text-body-2">
                Dùng tên đăng nhập để vào ứng dụng. Email có thể để trống, dành
                cho liên hệ; chưa gửi thông báo qua email.
              </p>
            </div>
            <div class="managed-grid">
              <v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model.trim="name"
                label="Họ tên"
                required
                maxlength="80"
              /><v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model.trim="email"
                label="Email liên hệ (tùy chọn)"
                type="email"
                maxlength="255"
              />
            </div>
            <div class="managed-grid">
              <v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model.trim="nickname"
                label="Biệt danh"
                maxlength="60"
              /><v-select
                v-model="gender"
                label="Giới tính"
                :items="genders"
                variant="outlined"
                density="compact"
                hide-details="auto"
              />
            </div>
            <label class="d-flex align-center ga-2 mb-3"
              ><input v-model="knownBirth" type="checkbox" /> Có thông tin ngày
              sinh</label
            >
            <DateField
              v-if="knownBirth"
              v-model="birth"
              label="Ngày sinh"
              earliest="1900-01-01"
              :latest="today()"
            />
            <div class="managed-avatar my-4">
              <img
                v-if="member.avatar_url"
                :src="member.avatar_url"
                alt="Avatar hiện tại"
              />
              <div>
                <v-file-input
                  variant="outlined"
                  density="compact"
                  hide-details="auto"
                  v-model="avatar"
                  label="Avatar mới"
                  accept="image/jpeg,image/png,image/webp"
                  show-size
                  clearable
                />
                <p class="text-body-2">
                  JPEG/PNG/WebP, tối đa 2 MB và 2048 × 2048 px. Để trống để giữ
                  ảnh hiện tại.
                </p>
                <label
                  v-if="member.avatar_url"
                  class="d-flex align-center ga-2 mt-2"
                  ><input v-model="clearAvatar" type="checkbox" /> Xóa avatar
                  hiện tại</label
                >
              </div>
            </div>
            <ContactFields v-model="contacts" :disabled="busy" />
            <v-alert type="info" variant="tonal" class="mb-4"
              >Đổi tên đăng nhập hoặc email sẽ đăng xuất các phiên cũ của người
              này. Lựa chọn chia sẻ hồ sơ do chính tài khoản quản lý; thao tác
              này không đổi quyền hộ/đại gia đình.</v-alert
            >
          </template>
          <template v-else>
            <v-alert type="warning" variant="tonal" class="mb-4"
              >Mật khẩu dùng chung cho tài khoản ở mọi không gian. Tất cả phiên
              đăng nhập cũ bị hủy; người nhận phải đổi mật khẩu tạm khi đăng
              nhập lại. Admin biết mật khẩu tạm cho đến khi người nhận thay đổi.
              Không tự gửi email.</v-alert
            >
            <v-text-field
              variant="outlined"
              density="compact"
              hide-details="auto"
              v-model="confirmName"
              label="Gõ lại đúng họ tên tài khoản cần reset"
              required
              maxlength="80"
              autocomplete="off"
            />
            <div class="managed-grid">
              <v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model="password"
                label="Mật khẩu tạm mới (12–72 ký tự)"
                type="password"
                autocomplete="new-password"
                required
                minlength="12"
                maxlength="72"
              /><v-text-field
                variant="outlined"
                density="compact"
                hide-details="auto"
                v-model="confirmation"
                label="Nhập lại mật khẩu tạm"
                type="password"
                autocomplete="new-password"
                required
                minlength="12"
                maxlength="72"
              />
            </div>
          </template>
          <v-text-field
            variant="outlined"
            density="compact"
            hide-details="auto"
            v-model="current"
            label="Mật khẩu hiện tại của bạn (admin)"
            type="password"
            autocomplete="current-password"
            required
            maxlength="255"
          />
        </form>
      </v-card-text>
      <v-card-actions class="pa-4"
        ><v-spacer /><v-btn :disabled="busy" @click="close">Hủy</v-btn
        ><v-btn
          :color="mode === 'password' ? 'warning' : 'primary'"
          variant="flat"
          type="submit"
          form="family-manage-account"
          :loading="busy"
          >{{
            mode === 'password' ? 'Đặt lại mật khẩu' : 'Lưu thông tin'
          }}</v-btn
        ></v-card-actions
      >
    </v-card>
  </v-dialog>
</template>
<style scoped>
#family-manage-account :deep(.v-input *) {
  box-sizing: border-box;
}
.managed-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 16px;
}
.managed-avatar {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-items: start;
  gap: 16px;
}
.managed-avatar img {
  width: 72px;
  height: 72px;
  object-fit: cover;
  border-radius: 8px;
}
@media (max-width: 600px) {
  .managed-grid,
  .managed-avatar {
    grid-template-columns: 1fr;
  }
}
</style>
