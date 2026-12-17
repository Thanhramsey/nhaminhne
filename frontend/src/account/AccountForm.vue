<script setup lang="ts">
import { ref } from 'vue'
import axios from 'axios'
import { mdiEye, mdiEyeOff } from '@mdi/js'
import { api, useAccount } from './store'
const props = defineProps<{ inviteOnly?: boolean }>()
const account = useAccount()
const username = ref(''),
  remember = ref(false),
  email = ref(''),
  password = ref(''),
  confirm = ref(''),
  token = ref(''),
  name = ref(''),
  invite = ref(!!props.inviteOnly),
  current = ref(''),
  showCurrent = ref(false),
  showPassword = ref(false),
  showConfirm = ref(false)
function toggleInvite() {
  invite.value = !invite.value
  password.value = confirm.value = current.value = token.value = ''
  showCurrent.value = showPassword.value = showConfirm.value = false
}
function submit() {
  const logged = !!account.profile
  account.run(
    async () => {
      await axios.get('/sanctum/csrf-cookie')
      const data = {
        username: username.value,
        email: account.profile?.user.email || email.value,
        password: password.value,
        password_confirmation: confirm.value,
        current_password: current.value,
        token: token.value,
        name: name.value,
      }
      if (invite.value)
        await api.post(
          '/invitations/accept',
          logged ? { token: data.token, email: data.email } : data,
        )
      else if (logged)
        await api.put('/me/password', {
          current_password: data.current_password,
          password: data.password,
          password_confirmation: data.password_confirmation,
        })
      else
        await api.post('/login', {
          username: data.username,
          password: data.password,
          remember: remember.value,
        })
      password.value =
        confirm.value =
        token.value =
        current.value =
        name.value =
          ''
      showCurrent.value = showPassword.value = showConfirm.value = false
      invite.value = !!props.inviteOnly
      await account.load()
    },
    invite.value
      ? 'Đã tham gia. Hãy chọn không gian mới.'
      : logged
        ? 'Đã đổi mật khẩu.'
        : '',
  )
}
</script>
<template>
  <section :class="{ 'invite-accept-card': props.inviteOnly }">
    <h2>
      {{
        invite
          ? 'Nhận lời mời'
          : account.profile
            ? 'Đổi mật khẩu'
            : 'Mừng bạn về nhà!'
      }}
    </h2>
    <p v-if="props.inviteOnly" class="invite-description">
      Đã có mã từ người thân? Nhập mã để tham gia không gian chung.
    </p>
    <form
      autocomplete="on"
      method="post"
      :class="{ 'invite-accept-form': props.inviteOnly && account.profile }"
      @submit.prevent="submit"
    >
      <v-text-field
        v-if="!account.profile && invite"
        v-model.trim="email"
        label="Email nhận lời mời"
        required
        type="email"
        autocomplete="email"
      />
      <v-text-field
        v-if="!account.profile"
        v-model.trim="username"
        name="username"
        label="Tên đăng nhập"
        required
        minlength="3"
        maxlength="40"
        pattern="[a-zA-Z0-9][a-zA-Z0-9._-]{2,39}"
        autocomplete="username"
        autocapitalize="none"
        :spellcheck="false"
        persistent-hint
      />
      <p
        v-if="
          props.inviteOnly && account.profile && !account.profile.user.email
        "
        class="invite-description"
      >
        Mã mời gắn với email người nhận. Hãy thêm email liên hệ vào hồ sơ trước
        khi nhận lời mời qua email.
      </p>
      <template v-if="invite">
        <v-text-field
          v-model.trim="token"
          required
          label="Mã mời"
          :density="props.inviteOnly ? 'compact' : 'default'"
          :variant="props.inviteOnly ? 'outlined' : 'filled'"
          hide-details="auto"
          autocomplete="off"
        />
        <v-text-field
          v-if="!account.profile"
          v-model.trim="name"
          required
          label="Tên hiển thị"
          maxlength="80"
        />
      </template>
      <v-text-field
        v-if="account.profile && !invite"
        v-model="current"
        required
        :type="showCurrent ? 'text' : 'password'"
        label="Mật khẩu hiện tại"
        autocomplete="current-password"
        ><template #append-inner>
          <v-btn
            icon
            size="small"
            variant="text"
            type="button"
            :aria-label="showCurrent ? 'Ẩn mật khẩu hiện tại' : 'Hiện mật khẩu hiện tại'"
            @click="showCurrent = !showCurrent"
            ><v-icon :icon="showCurrent ? mdiEyeOff : mdiEye" />
          </v-btn>
        </template></v-text-field
      >
      <template v-if="!account.profile || !invite">
        <v-text-field
          v-model="password"
          name="password"
          required
          :type="showPassword ? 'text' : 'password'"
          :label="
            invite || account.profile
              ? 'Mật khẩu mới (12–72 ký tự)'
              : 'Mật khẩu'
          "
          :autocomplete="
            invite || account.profile ? 'new-password' : 'current-password'
          "
          ><template #append-inner>
            <v-btn
              icon
              size="small"
              variant="text"
              type="button"
              :aria-label="showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
              @click="showPassword = !showPassword"
              ><v-icon :icon="showPassword ? mdiEyeOff : mdiEye" />
            </v-btn>
          </template></v-text-field
        >
        <v-text-field
          v-if="invite || account.profile"
          v-model="confirm"
          required
          :type="showConfirm ? 'text' : 'password'"
          label="Nhập lại mật khẩu mới"
          autocomplete="new-password"
          ><template #append-inner>
            <v-btn
              icon
              size="small"
              variant="text"
              type="button"
              :aria-label="
                showConfirm ? 'Ẩn mật khẩu xác nhận' : 'Hiện mật khẩu xác nhận'
              "
              @click="showConfirm = !showConfirm"
              ><v-icon :icon="showConfirm ? mdiEyeOff : mdiEye" />
            </v-btn>
          </template></v-text-field
        >
      </template>
      <div v-if="!account.profile && !invite" class="login-remember">
        <label>
          <input v-model="remember" type="checkbox" name="remember" />
          <span>Ghi nhớ đăng nhập trong 30 ngày</span>
        </label>
        <p>Lưu tài khoản và mật khẩu bằng trình quản lý mật khẩu trên thiết bị để tự điền lần sau.</p>
      </div>
      <v-btn
        :block="!props.inviteOnly"
        :rounded="props.inviteOnly ? undefined : 'xl'"
        color="primary"
        type="submit"
        :loading="account.busy"
        >{{
          invite ? 'Tham gia' : account.profile ? 'Lưu mật khẩu' : 'Đăng nhập'
        }}</v-btn
      >
      <v-btn
        block
        v-if="!account.profile"
        variant="text"
        class="mt-2"
        @click="toggleInvite"
        >{{ invite ? 'Quay lại' : 'Tôi có mã mời' }}</v-btn
      >
    </form>
  </section>
</template>

<style scoped>
.login-remember {
  margin: 0 0 18px;
}
.login-remember label {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 44px;
  cursor: pointer;
}
.login-remember input {
  width: 18px;
  height: 18px;
  accent-color: var(--accent);
}
.login-remember p {
  margin: 4px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}
.invite-accept-card :deep(.v-input *) {
  box-sizing: border-box;
}
.invite-accept-card h2 {
  font-size: 1rem;
  margin-bottom: 12px;
}
.invite-description {
  font-size: 0.85rem;
  line-height: 1.65;
  color: var(--muted);
  margin-bottom: 20px;
}
.invite-accept-form {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: start;
  gap: 12px;
}
@media (max-width: 370px) {
  .invite-accept-form {
    grid-template-columns: 1fr;
  }
}
</style>
