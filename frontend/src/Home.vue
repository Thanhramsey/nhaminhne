<script setup lang="ts">
import { mdiHomeHeart } from '@mdi/js'
import { useHealth } from './health'
import { useAccount } from './account/store'
import AccountForm from './account/AccountForm.vue'
import CalendarShell from './calendar/CalendarShell.vue'
const health = useHealth()
const account = useAccount()
async function start() {
  await health.check()
  await account.load()
}
account.run(start, '', true)
</script>
<template>
  <v-app
    ><main :class="{ compact: !account.profile }">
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

      <CalendarShell
        v-if="account.profile"
        :key="account.profile.user.id + account.path"
      />
      <AccountForm v-else />
      <v-btn
        v-if="!account.profile"
        variant="text"
        @click="account.run(start, '', true)"
        >{{ health.status }}</v-btn
      >
    </main></v-app
  >
</template>
