<script setup lang="ts">
import { ref } from 'vue'
import axios from 'axios'
import { api, useAccount } from './store'
const props = defineProps<{ inviteOnly?: boolean }>()
const account = useAccount()
const email = ref(''),
  password = ref(''),
  confirm = ref(''),
  token = ref(''),
  name = ref(''),
  invite = ref(!!props.inviteOnly),
  current = ref('')
function toggleInvite() {
  invite.value = !invite.value
  password.value = confirm.value = current.value = token.value = ''
}
function submit() {
  const logged = !!account.profile
  account.run(
    async () => {
      await axios.get('/sanctum/csrf-cookie')
      const data = {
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
        await api.post('/login', { email: data.email, password: data.password })
      password.value =
        confirm.value =
        token.value =
        current.value =
        name.value =
          ''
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
  <section>
    <h2>
      {{
        invite
          ? 'Nhận lời mời'
          : account.profile
            ? 'Đổi mật khẩu'
            : 'Mừng bạn về nhà!'
      }}
    </h2>
    <form @submit.prevent="submit">
      <v-text-field
        v-if="!account.profile"
        v-model.trim="email"
        label="Email"
        required
        type="email"
        autocomplete="username"
      />
      <template v-if="invite">
        <v-text-field
          v-model.trim="token"
          required
          label="Mã mời"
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
        type="password"
        label="Mật khẩu hiện tại"
        autocomplete="current-password"
      />
      <template v-if="!account.profile || !invite">
        <v-text-field
          v-model="password"
          required
          type="password"
          :label="
            invite || account.profile
              ? 'Mật khẩu mới (12–72 ký tự)'
              : 'Mật khẩu'
          "
          :autocomplete="
            invite || account.profile ? 'new-password' : 'current-password'
          "
        />
        <v-text-field
          v-if="invite || account.profile"
          v-model="confirm"
          required
          type="password"
          label="Nhập lại mật khẩu mới"
          autocomplete="new-password"
        />
      </template>
      <v-btn
        block
        rounded="xl"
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
