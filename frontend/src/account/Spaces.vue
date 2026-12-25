<script setup lang="ts">
import { ref } from 'vue'
import {
  VDialog,
  VCard,
  VCardTitle,
  VCardText,
  VCardActions,
} from 'vuetify/components'
import {
  mdiAccountGroupOutline,
  mdiAccountRemoveOutline,
  mdiEmailPlusOutline,
  mdiChevronDown,
  mdiHomePlusOutline,
  mdiClose,
  mdiPlus,
  mdiPencilOutline,
} from '@mdi/js'
import FamilyAccounts from './FamilyAccounts.vue'
import RenameSpaceDialog from './RenameSpaceDialog.vue'
import { api, useAccount, scopes, roles } from './store'
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const account = useAccount()
const creating = ref(false)
const renaming = ref<{ name: string; path: string; title: string } | null>(null)
function renameActive() {
  const active = account.profile?.active
  if (!active || active.type === 'personal') return
  renaming.value = { name: active.name, path: account.path + '/name', title: active.type === 'household' ? 'Đổi tên hộ gia đình' : 'Đổi tên đại gia đình' }
}
function renamed() {
  renaming.value = null
  account.run(() => account.load(), 'Đã đổi tên không gian.')
}
const roleItems = [
  { title: 'Chỉ xem', value: 'viewer' },
  { title: 'Thành viên', value: 'member' },
]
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
    creating.value = false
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
async function change(path: string, next?: string) {
  if (
    !next &&
    !await ask('Gỡ', 'Bạn muốn gỡ thành viên hoặc thu hồi lời mời này?')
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
    <div v-if="account.profile.active.type !== 'personal' && (account.profile.active.role === 'owner' || account.profile.active.account_admin)" class="space-rename-bar">
      <strong>{{ account.profile.active.name }}</strong><v-btn :prepend-icon="mdiPencilOutline" color="primary" variant="tonal" :disabled="account.busy" @click="renameActive">Đổi tên</v-btn>
    </div>
    <RenameSpaceDialog v-if="renaming" :name="renaming.name" :path="renaming.path" :title="renaming.title" @close="renaming = null" @saved="renamed" />
    <FamilyAccounts
      v-if="account.profile.active.type === 'family_group'"
      :key="account.profile.active.id"
      :family="account.profile.active.id"
    />
    <section v-if="account.details" class="membership-panel">
      <details :open="account.profile.active.type !== 'family_group'">
        <summary class="membership-summary">
          <span class="panel-symbol"
            ><v-icon :icon="mdiAccountGroupOutline"
          /></span>
          <span
            ><strong>Quyền thành viên & mã mời</strong
            ><small
              >{{ account.details.members.length }} thành viên · Quản lý quyền
              trong không gian này</small
            ></span
          >
          <v-icon :icon="mdiChevronDown" class="summary-chevron" />
        </summary>
        <div class="membership-layout">
          <div class="membership-list">
            <h3>
              Thành viên <span>{{ account.details.members.length }}</span>
            </h3>
            <div
              v-for="m in account.details.members"
              :key="m.user_id"
              class="membership-row"
            >
              <span class="member-initial" aria-hidden="true">{{
                m.name.trim().charAt(0)
              }}</span>
              <div class="membership-name">
                <strong>{{ m.name }}</strong><small
                  v-if="m.user_id === account.profile.user.id"
                  >Bạn</small
                >
              </div>
              <template
                v-if="
                  account.profile.active.role === 'owner' && m.role !== 'owner'
                "
              >
                <v-select
                  :model-value="m.role"
                  :items="roleItems"
                  :aria-label="'Quyền của ' + m.name"
                  density="compact"
                  variant="outlined"
                  hide-details
                  :disabled="account.busy"
                  class="membership-role"
                  @update:model-value="change('/members/' + m.user_id, $event)"
                />
                <v-btn
                  :icon="mdiAccountRemoveOutline"
                  variant="text"
                  color="error"
                  size="small"
                  :aria-label="'Gỡ ' + m.name + ' khỏi không gian'"
                  :title="'Gỡ ' + m.name"
                  :disabled="account.busy"
                  @click="change('/members/' + m.user_id)"
                />
              </template>
              <span v-else class="membership-badge">{{
                m.role === 'owner'
                  ? account.profile.active.type === 'household'
                    ? 'Chủ hộ'
                    : 'Chủ đại gia đình'
                  : roles[m.role]
              }}</span>
            </div>
          </div>
          <aside
            v-if="account.profile.active.role === 'owner'"
            class="invitation-panel"
          >
            <h3>
              <v-icon :icon="mdiEmailPlusOutline" size="20" /> Mời người thân
            </h3>
            <p>
              Tạo mã để người thân tham gia đúng không gian và quyền bạn chọn.
            </p>
            <form class="invitation-form" @submit.prevent="invite">
              <v-text-field
                v-model.trim="email"
                type="email"
                required
                label="Email người nhận"
                variant="outlined"
                density="compact"
                hide-details="auto"
                :disabled="account.busy"
              />
              <div class="invitation-actions">
                <v-select
                  v-model="role"
                  label="Quyền truy cập"
                  :items="roleItems"
                  variant="outlined"
                  density="compact"
                  hide-details
                  :disabled="account.busy"
                />
                <v-btn
                  type="submit"
                  color="primary"
                  :prepend-icon="mdiPlus"
                  :loading="account.busy"
                  >Tạo mã mời</v-btn
                >
              </div>
            </form>
            <div v-if="account.code" class="invitation-code" role="status">
              <strong>Mã mời của bạn</strong><code>{{ account.code }}</code>
              <small
                >Chỉ hiện một lần, hiệu lực 48 giờ. Chia sẻ riêng với người
                nhận.</small
              >
            </div>
            <div
              v-if="account.details.invitations.length"
              class="pending-invitations"
            >
              <h4>Đang chờ tham gia</h4>
              <div
                v-for="i in account.details.invitations"
                :key="i.id"
                class="pending-invitation"
              >
                <div>
                  <strong>{{ i.email }}</strong><small>{{
                    roles[i.role]
                  }}</small>
                </div>
                <v-btn
                  variant="text"
                  color="error"
                  size="small"
                  :disabled="account.busy"
                  :aria-label="'Thu hồi lời mời ' + i.email"
                  @click="change('/invitations/' + i.id)"
                  >Thu hồi</v-btn
                >
              </div>
            </div>
          </aside>
        </div>
      </details>
    </section>
    <div class="space-tools-grid">
      <section class="new-space-card">
        <div class="space-tool-heading">
          <span class="panel-symbol"
            ><v-icon :icon="mdiHomePlusOutline"
          /></span>
          <h2>Tạo không gian mới</h2>
        </div>
        <p>
          Tạo hộ gia đình hoặc đại gia đình để cùng quản lý những việc chung.
        </p>
        <v-btn
          color="primary"
          variant="tonal"
          :prepend-icon="mdiPlus"
          :disabled="account.busy"
          @click="creating = true"
          >Tạo không gian</v-btn
        >
      </section>
      <slot />
    </div>
    <v-dialog
      v-model="creating"
      max-width="640"
      :persistent="account.busy"
      class="space-create-dialog"
    >
      <v-card>
        <v-card-title class="space-dialog-title"
          ><span>Tạo không gian mới</span
          ><v-btn
            :icon="mdiClose"
            variant="text"
            aria-label="Đóng"
            :disabled="account.busy"
            @click="creating = false"
        /></v-card-title>
        <form @submit.prevent="create">
          <v-card-text class="space-create-fields">
            <v-alert v-if="account.error" type="error" variant="tonal">{{
              account.error
            }}</v-alert>
            <v-select
              v-model="kind"
              label="Loại không gian"
              :items="[
                { title: scopes.household, value: 'household' },
                { title: scopes.family_group, value: 'family_group' },
              ]"
              variant="outlined"
              density="compact"
              hide-details="auto"
              :disabled="account.busy"
            />
            <v-text-field
              v-model.trim="name"
              label="Tên không gian"
              required
              maxlength="80"
              variant="outlined"
              density="compact"
              hide-details="auto"
              :disabled="account.busy"
            />
          </v-card-text>
          <v-card-actions
            ><v-spacer /><v-btn
              :disabled="account.busy"
              @click="creating = false"
              >Hủy</v-btn
            ><v-btn
              type="submit"
              color="primary"
              variant="flat"
              :prepend-icon="mdiPlus"
              :loading="account.busy"
              >Tạo không gian</v-btn
            ></v-card-actions
          >
        </form>
      </v-card>
    </v-dialog>
  </template>
</template>
<style scoped>
.space-rename-bar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 16px; margin-bottom:16px; background:var(--card); border:1px solid var(--line); border-radius:14px; }
.space-rename-bar strong { min-width:0; overflow-wrap:anywhere; }
.space-rename-bar .v-btn { flex:none; }
.membership-panel :deep(.v-input *),
.space-create-fields :deep(.v-input *) {
  box-sizing: border-box;
}
.membership-summary {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  list-style: none;
  line-height: 1.5;
}
.membership-summary::-webkit-details-marker {
  display: none;
}
.membership-summary strong {
  font-size: 1rem;
}
.membership-summary small,
.membership-name small,
.pending-invitation small {
  display: block;
  color: var(--muted);
  font-size: 0.78rem;
  margin-top: 3px;
}
.panel-symbol {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 8px;
  background: rgba(var(--v-theme-primary), 0.09);
  color: rgb(var(--v-theme-primary));
  flex-shrink: 0;
}
.summary-chevron {
  margin-left: auto;
  transition: transform 0.2s;
}
details[open] > summary .summary-chevron {
  transform: rotate(180deg);
}
.membership-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.5fr) minmax(300px, 1fr);
  gap: 28px;
  margin-top: 24px;
  align-items: start;
}
.membership-list h3,
.invitation-panel h3 {
  font-size: 0.95rem;
  margin-bottom: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.membership-list h3 span {
  font-size: 0.75rem;
  background: rgba(var(--v-theme-primary), 0.1);
  color: rgb(var(--v-theme-primary));
  padding: 2px 8px;
  border-radius: 5px;
}
.membership-row {
  display: grid;
  grid-template-columns: 32px minmax(0, 1fr) 152px 40px;
  align-items: center;
  gap: 10px;
  padding: 10px 0;
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}
.membership-row:last-child {
  border-bottom: 0;
}
.member-initial {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: rgba(var(--v-theme-primary), 0.08);
  color: rgb(var(--v-theme-primary));
  font-size: 0.8rem;
}
.membership-name {
  min-width: 0;
  font-size: 0.88rem;
  overflow-wrap: anywhere;
}
.membership-role {
  min-width: 0;
  font-size: 0.82rem;
}
.membership-role :deep(.v-field__input) {
  font-size: 0.82rem;
}
.membership-badge {
  grid-column: 3 / -1;
  justify-self: start;
  font-size: 0.78rem;
  padding: 6px 10px;
  border-radius: 6px;
  background: rgba(var(--v-theme-primary), 0.08);
  color: rgb(var(--v-theme-primary));
}
.invitation-panel {
  padding: 20px;
  border-radius: 8px;
  background: rgba(var(--v-theme-primary), 0.04);
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  min-width: 0;
}
.invitation-panel p,
.new-space-card p {
  color: var(--muted);
  font-size: 0.85rem;
  line-height: 1.65;
  margin: 0 0 20px;
}
.invitation-form {
  display: grid;
  gap: 16px;
}
.invitation-actions {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 12px;
}
.invitation-code {
  display: grid;
  gap: 8px;
  padding: 14px;
  margin-top: 18px;
  background: rgb(var(--v-theme-surface));
  border-radius: 6px;
  font-size: 0.8rem;
}
.invitation-code code {
  overflow-wrap: anywhere;
  user-select: all;
}
.pending-invitations {
  margin-top: 24px;
}
.pending-invitations h4 {
  font-size: 0.8rem;
  margin-bottom: 8px;
}
.pending-invitation {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 0;
}
.pending-invitation > div {
  flex: 1;
  min-width: 0;
  overflow-wrap: anywhere;
  font-size: 0.8rem;
}
.space-tools-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
  align-items: stretch;
}
.space-tools-grid > :deep(section) {
  margin: 0;
  min-width: 0;
}
.space-tool-heading {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}
.space-tool-heading h2 {
  margin: 0;
  font-size: 1rem;
}
.space-dialog-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 1.1rem;
}
.space-create-fields {
  display: grid;
  gap: 20px;
}
@media (max-width: 1050px) {
  .membership-layout {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 700px) {
  .space-tools-grid {
    grid-template-columns: 1fr;
  }
  .membership-summary small {
    font-size: 0.72rem;
  }
  .membership-row {
    grid-template-columns: 28px minmax(0, 1fr) 128px 36px;
    gap: 6px;
  }
  .member-initial {
    width: 28px;
    height: 28px;
  }
  .membership-name {
    font-size: 0.8rem;
  }
  .membership-role :deep(.v-field__input) {
    padding-inline: 8px;
    font-size: 0.76rem;
  }
  .invitation-panel {
    padding: 16px;
  }
  .invitation-actions {
    gap: 8px;
  }
}
@media (max-width: 370px) {
  .member-initial {
    display: none;
  }
  .membership-row {
    grid-template-columns: minmax(0, 1fr) 120px 36px;
  }
  .membership-badge {
    grid-column: 2 / -1;
  }
}
</style>
<style>
.space-create-dialog > .v-overlay__content {
  margin: 12px;
  max-width: calc(100% - 24px);
  max-height: calc(100% - 24px);
}
</style>
