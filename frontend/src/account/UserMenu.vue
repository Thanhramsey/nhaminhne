<script setup lang="ts">
import { computed, ref } from 'vue'
import { useTheme } from 'vuetify'
import {
  mdiAccountEditOutline,
  mdiChevronDown,
  mdiWeatherNight,
  mdiCreation,
  mdiWhiteBalanceSunny,
  mdiLockOutline,
  mdiLogout,
} from '@mdi/js'
import { useAccount } from './store'
const emit = defineEmits<{ navigate: [key: string]; holidays: [] }>()
const account = useAccount()
const user = computed(() => account.profile!.user)
const initials = computed(() =>
  user.value.name
    .trim()
    .split(/\s+/)
    .slice(-2)
    .map((s) => Array.from(s)[0])
    .join('')
    .toUpperCase(),
)
const theme = useTheme()
const dark = computed(() => theme.current.value.dark)
const expanded = ref(false)
const trigger = ref<HTMLButtonElement>()
function close() {
  expanded.value = false
}
function escape() {
  close()
  trigger.value?.focus()
}
function navigate(key: string) {
  close()
  emit('navigate', key)
}
function toggle() {
  const next = dark.value ? 'home' : 'night'
  theme.change(next)
  localStorage.setItem('nhaminh.theme', next)
}
</script>
<template>
  <div
    class="user-control"
    v-click-outside="close"
    @keydown.esc="escape"
    @focusout="
      !($event.currentTarget as HTMLElement).contains(
        $event.relatedTarget as Node | null,
      ) && close()
    "
  >
    <button
      class="user-button"
      ref="trigger"
      aria-label="Menu tài khoản"
      :aria-expanded="expanded"
      aria-controls="user-dropdown"
      @click="expanded = !expanded"
    >
      <span class="avatar"
        ><img
          v-if="user.avatar_url"
          :src="user.avatar_url"
          alt="Ảnh đại diện của bạn"
          class="account-avatar-image"
        /><template v-else>{{ initials }}</template></span
      ><strong>{{ user.name }}</strong
      ><v-icon :icon="mdiChevronDown" size="18" />
    </button>
    <div id="user-dropdown" v-if="expanded" class="popup user-dropdown">
      <div class="identity">
        <span class="avatar"
          ><img
            v-if="user.avatar_url"
            :src="user.avatar_url"
            alt=""
            class="account-avatar-image"
          /><template v-else>{{ initials }}</template></span
        >
        <div>
          <strong>{{ user.name }}</strong><small>{{ user.username }}</small>
        </div>
      </div>
      <button @click="navigate('profile')">
        <v-icon :icon="mdiAccountEditOutline" />Thông tin tài khoản
      </button>
      <button @click="toggle" role="switch" :aria-checked="dark">
        <v-icon :icon="dark ? mdiWhiteBalanceSunny : mdiWeatherNight" />Giao
        diện tối<span class="theme-track"></span>
      </button>
      <button aria-haspopup="dialog" @click="escape(); emit('holidays')">
        <v-icon :icon="mdiCreation" />Hiệu ứng lễ hội
      </button>
      <button @click="navigate('password')">
        <v-icon :icon="mdiLockOutline" />Đổi mật khẩu
      </button>
      <button
        class="sign-out"
        :disabled="account.busy"
        @click="account.run(() => account.logout())"
      >
        <v-icon :icon="mdiLogout" />Đăng xuất
      </button>
    </div>
  </div>
</template>
