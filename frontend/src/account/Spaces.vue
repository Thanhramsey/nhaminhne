<script setup lang="ts">
import { ref } from 'vue'
import { api, useAccount, scopes, roles } from './store'
const account = useAccount()
const name = ref(''),
  kind = ref('household'),
  email = ref(''),
  role = ref('viewer')
function create() {
  account.run(async () => {
    const { data } = await api.post('/spaces/' + kind.value, {
      name: name.value,
    })
    name.value = ''
    await account.select(kind.value, data.id)
  }, 'Đã tạo không gian mới.')
}
function invite() {
  account.run(async () => {
    const { data } = await api.post(account.path + '/invitations', {
      email: email.value,
      role: role.value,
    })
    account.code = data.token
    email.value = ''
    await account.load()
  })
}
function change(path: string, next?: string) {
  if (
    !next &&
    !window.confirm('Bạn muốn gỡ thành viên hoặc thu hồi lời mời này?')
  )
    return
  account.run(async () => {
    if (next) await api.patch(account.path + path, { role: next })
    else await api.delete(account.path + path)
    await account.load()
  }, 'Đã cập nhật.')
}
</script>
<template>
  <template v-if="account.profile">
    <section class="welcome">
      <p>{{ scopes[account.profile.active.type] }}</p>
      <h2>{{ account.profile.active.name }}</h2>
      <p>
        {{
          account.profile.active.type === 'personal'
            ? 'Chỉ bạn có thể xem không gian này.'
            : roles[account.profile.active.role]
        }}
      </p>
      <div class="choices">
        <v-btn
          v-for="s in account.profile.spaces"
          :key="s.type + s.id"
          :disabled="account.busy"
          rounded="xl"
          :variant="
            account.path === '/spaces/' + s.type + '/' + s.id
              ? 'flat'
              : 'outlined'
          "
          @click="account.run(() => account.select(s.type, s.id))"
          >{{ scopes[s.type] }} · {{ s.name }}</v-btn
        >
      </div>
    </section>
    <section v-if="account.details">
      <h2>Thành viên</h2>
      <div v-for="m in account.details.members" :key="m.user_id" class="row">
        <strong>{{ m.name }}</strong>
        <template
          v-if="account.profile.active.role === 'owner' && m.role !== 'owner'"
        >
          <v-btn
            variant="tonal"
            @click="
              change(
                '/members/' + m.user_id,
                m.role === 'viewer' ? 'member' : 'viewer',
              )
            "
            >{{
              m.role === 'viewer'
                ? 'Chỉ xem → Thành viên'
                : 'Thành viên → Chỉ xem'
            }}</v-btn
          >
          <v-btn
            variant="text"
            color="error"
            @click="change('/members/' + m.user_id)"
            >Gỡ</v-btn
          > </template
        ><span v-else>{{ roles[m.role] }}</span>
      </div>
      <template v-if="account.profile.active.role === 'owner'">
        <h2 class="mt-6">Mời người thân</h2>
        <form @submit.prevent="invite">
          <v-text-field
            v-model.trim="email"
            type="email"
            required
            label="Email người nhận"
          />
          <v-select
            v-model="role"
            label="Quyền truy cập"
            :items="[
              { title: 'Chỉ xem', value: 'viewer' },
              { title: 'Thành viên', value: 'member' },
            ]"
          />
          <v-btn type="submit" color="primary">Tạo mã mời</v-btn>
        </form>
        <p v-if="account.code" class="mt-4">
          Mã chỉ hiện một lần, có hiệu lực 48 giờ. Chia sẻ riêng với người
          nhận.<br /><code>{{ account.code }}</code>
        </p>
        <div v-for="i in account.details.invitations" :key="i.id" class="row">
          {{ i.email }} · {{ roles[i.role]
          }}<v-btn variant="text" @click="change('/invitations/' + i.id)"
            >Thu hồi</v-btn
          >
        </div>
      </template>
    </section>
    <section>
      <details>
        <summary>Tạo không gian mới</summary>
        <form class="mt-4" @submit.prevent="create">
          <v-select
            v-model="kind"
            label="Loại không gian"
            :items="[
              { title: scopes.household, value: 'household' },
              { title: scopes.family_group, value: 'family_group' },
            ]"
          />
          <v-text-field
            v-model.trim="name"
            label="Tên không gian"
            required
            maxlength="80"
          />
          <v-btn type="submit" color="primary">Tạo không gian</v-btn>
        </form>
      </details>
    </section>
  </template>
</template>
