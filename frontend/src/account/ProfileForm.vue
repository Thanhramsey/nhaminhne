<script setup lang="ts">
import { ref, computed } from 'vue'
import { isAxiosError } from 'axios'
import { useAccount, api } from './store'
const account = useAccount()
const user = computed(() => account.profile!.user)
const name = ref(user.value.name),
  email = ref(user.value.email),
  password = ref(''),
  error = ref(''),
  saved = ref(false)
const changed = computed(
  () => email.value.toLowerCase() !== user.value.email.toLowerCase(),
)
function save() {
  error.value = ''
  saved.value = false
  account.run(async () => {
    try {
      const data = {
        name: name.value,
        email: email.value,
        ...(changed.value ? { current_password: password.value } : {}),
      }
      const result = await api.put('/me/profile', data)
      password.value = ''
      account.profile = result.data
      saved.value = true
    } catch (e) {
      if (!isAxiosError(e) || e.response?.status !== 422) throw e
      const fields = e.response.data.errors
      error.value = fields?.current_password
        ? 'Mật khẩu hiện tại chưa đúng.'
        : fields?.email
          ? 'Email không hợp lệ hoặc đã được sử dụng.'
          : 'Kiểm tra lại tên hiển thị.'
    }
  })
}
</script>
<template>
  <section>
    <h2>Thông tin tài khoản</h2>
    <form @submit.prevent="save" @input="saved = false">
      <p v-if="saved" class="mb-4" role="status">
        Đã cập nhật thông tin tài khoản.
      </p>
      <v-text-field
        v-model.trim="name"
        label="Tên hiển thị"
        required
        maxlength="80"
        autocomplete="name"
      />
      <v-text-field
        v-model.trim="email"
        label="Email đăng nhập"
        type="email"
        required
        maxlength="255"
        autocomplete="email"
      />
      <template v-if="changed">
        <p class="mb-4">
          Sau khi lưu, hãy dùng email mới để đăng nhập. Các phiên trên thiết bị
          khác sẽ kết thúc.
        </p>
        <v-text-field
          v-model="password"
          label="Mật khẩu hiện tại"
          type="password"
          autocomplete="current-password"
          required
        />
      </template>
      <p v-if="error" role="alert" class="mb-3 text-error">{{ error }}</p>
      <v-btn type="submit" color="primary" :loading="account.busy"
        >Lưu thay đổi</v-btn
      >
    </form>
  </section>
</template>
