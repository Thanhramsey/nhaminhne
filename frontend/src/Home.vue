<script setup lang="ts">
import { ref, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { VProgressLinear } from 'vuetify/components'
import PwaStatus from './reminders/PwaStatus.vue'
import { mdiHomeHeart } from '@mdi/js'
import { useHealth } from './health'
import { useAccount } from './account/store'
import AccountForm from './account/AccountForm.vue'
import CalendarShell from './calendar/CalendarShell.vue'
import { useMobileViewport } from './shared/useMobileViewport'
useMobileViewport()
const health = useHealth()
const account = useAccount()
const router = useRouter()
function rememberPushDestination(event: MessageEvent) {
  if (event.data?.type === 'OPEN_INBOX' && !account.profile) {
    router.replace({ path: '/', query: router.currentRoute.value.query, hash: '#screen=inbox' })
  }
}
navigator.serviceWorker?.addEventListener('message', rememberPushDestination)
onUnmounted(() => navigator.serviceWorker?.removeEventListener('message', rememberPushDestination))
async function start() {
  await health.check()
  if (health.unavailable) return
  await account.load()
}
const restoring = ref(true),
  restoreFailed = ref(false)
async function restoreSession() {
  restoring.value = true
  await account.run(start, '', true)
  restoreFailed.value = health.unavailable || !!account.error
  restoring.value = false
}
restoreSession()
</script>
<template>
  <v-app
    ><PwaStatus />
    <main
      :class="{
        compact: !account.profile || account.profile.user.must_change_password,
      }"
    >
      <header v-if="!account.profile" class="login-head">
        <div class="mark"><v-icon :icon="mdiHomeHeart" size="34" /></div>
        <div>
          <h1>Nhà Mình Nè!</h1>
          <p>Chuyện nhà mình, quản lý cùng nhau.</p>
        </div>
      </header>
      <v-alert
        v-if="account.error || account.notice"
        class="feedback mb-4"
        :type="account.error ? 'error' : 'success'"
        closable
        @click:close="account.error = account.notice = ''"
        >{{ account.error || account.notice }}</v-alert
      >

      <div v-if="restoring" role="status" class="py-6">
        <p>Đang khôi phục phiên đăng nhập…</p>
        <v-progress-linear indeterminate color="primary" class="mt-3" />
      </div>
      <div v-else-if="restoreFailed && !account.profile">
        <v-alert type="info"
          >Chưa kiểm tra được phiên đăng nhập. Hãy kiểm tra kết nối rồi thử
          lại.</v-alert
        >
        <v-btn color="primary" class="mt-3" @click="restoreSession"
          >Thử kết nối lại</v-btn
        >
      </div>
      <CalendarShell
        v-else-if="
          account.profile && !account.profile.user.must_change_password
        "
        :key="account.profile.user.id + account.path"
      />
      <template v-else>
        <v-alert v-if="account.profile?.user.must_change_password" type="info"
          >Tài khoản mới cần đổi mật khẩu ban đầu trước khi sử dụng.</v-alert
        >
        <AccountForm />
        <v-btn
          v-if="account.profile?.user.must_change_password"
          @click="account.run(() => account.logout())"
          >Đăng xuất</v-btn
        >
      </template>
      <v-btn
        v-if="!account.profile && !restoring && !restoreFailed"
        variant="text"
        @click="restoreSession"
        >{{ health.status }}</v-btn
      >
    </main></v-app
  >
</template>
