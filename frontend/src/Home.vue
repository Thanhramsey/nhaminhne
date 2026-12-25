<script setup lang="ts">
import { ref, onUnmounted, defineAsyncComponent, watch } from 'vue'
import { useRouter } from 'vue-router'
import SessionSplash from './shared/SessionSplash.vue'
import PwaStatus from './reminders/PwaStatus.vue'
import ConfirmationDialog from './shared/ConfirmationDialog.vue'
import BrandMark from './shared/BrandMark.vue'
import { useHealth } from './health'
import { useAccount } from './account/store'
import AccountForm from './account/AccountForm.vue'
import CalendarShell from './calendar/CalendarShell.vue'
import { useMobileViewport } from './shared/useMobileViewport'
import { useAppearance } from './account/appearance'
const appearanceStyle = useAppearance()
useMobileViewport()
const health = useHealth()
const account = useAccount()
const ListenPlayer = defineAsyncComponent(() => import('./listen/ListenPlayer.vue'))
const listening = ref(false)
const playerOpen = ref(false)
watch(() => account.profile?.user.id, () => { listening.value = playerOpen.value = false })
const router = useRouter()
const childNoticeId = ref<number>()
function rememberPushDestination(event: MessageEvent) {
  if (event.data?.type === 'OPEN_CHILD_NOTICE') {
    const id = event.data.id
    if (!Number.isSafeInteger(id) || id <= 0) return
    childNoticeId.value = id
    event.ports[0]?.postMessage('received')
    return
  }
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
  <v-app :style="appearanceStyle">
    <ConfirmationDialog />
    <PwaStatus />
    <main
      :class="{
        compact: restoring || !account.profile || account.profile.user.must_change_password,
        'session-restoring': restoring,
      }"
    >
      <header v-if="!restoring && !account.profile" class="login-head">
        <BrandMark :size="64" decorative />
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

      <SessionSplash v-if="restoring" />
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
        @listen="listening = playerOpen = true"
        v-model:child-notice-id="childNoticeId"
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
      <ListenPlayer v-if="listening && account.profile && !account.profile.user.must_change_password"
        v-model="playerOpen" :user-id="account.profile.user.id" />
    </main></v-app
  >
</template>
<style scoped>
main.compact.session-restoring {
  width:100%;
  max-width:none;
  margin:0;
  padding:env(safe-area-inset-top,0px) env(safe-area-inset-right,0px) env(safe-area-inset-bottom,0px) env(safe-area-inset-left,0px);
  min-height:var(--app-visible-height,100dvh);
  display:grid;
  place-items:center;
  align-content:center;
}
</style>
