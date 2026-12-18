<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'
import axios from 'axios'
import { VDialog, VCard, VCardTitle, VCardText, VCardActions, VSpacer } from 'vuetify/components'
import { api } from './store'
const props = defineProps<{ family: number; member: { id: number; name: string; username: string; revision?: string; deleted?: boolean } }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const name = ref(''), password = ref(''), error = ref(''), busy = ref(false)
const controller = new AbortController()
onBeforeUnmount(() => { password.value = ''; controller.abort() })
async function save() {
  if (busy.value) return
  error.value = ''
  busy.value = true
  try {
    await api.post(`/family-administration/${props.family}/accounts/${props.member.id}/state`, {
      revision: props.member.revision, current_password: password.value,
      confirm_name: name.value, deleted: !props.member.deleted,
    }, { signal: controller.signal })
    password.value = ''
    emit('saved')
  } catch (e) {
    if (axios.isCancel(e)) return
    const response = axios.isAxiosError(e) ? e.response : null
    error.value = response?.status === 409 ? 'Tài khoản đã thay đổi. Đóng hộp và tải lại danh sách.'
      : response?.status === 422 ? (Object.values(response.data.errors || {}).flat().join(' ') || response.data.message || 'Kiểm tra tên xác nhận và mật khẩu admin.')
      : response?.status === 403 || response?.status === 404 ? 'Bạn không có quyền thực hiện tại đại gia đình này. Hãy tải lại.'
      : response?.status === 429 ? 'Thao tác quá nhanh. Hãy chờ một phút.'
      : 'Chưa xác nhận được kết quả. Tải lại danh sách trước khi thử tiếp.'
  } finally { busy.value = false }
}
</script>
<template>
  <v-dialog :model-value="true" max-width="600" scrollable :persistent="busy" @update:model-value="v => { if (!v && !busy) emit('close') }">
    <v-card>
      <v-card-title class="pa-5">{{ member.deleted ? 'Khôi phục tài khoản' : 'Xóa mềm tài khoản' }}</v-card-title>
      <v-card-text>
        <p class="mb-4"><strong>{{ member.name }}</strong> · @{{ member.username }}</p>
        <v-alert type="warning" variant="tonal" class="mb-5">
          {{ member.deleted ? 'Tài khoản đăng nhập lại được sau khi khôi phục, với mật khẩu và quyền cũ. Thiết bị cần bật lại thông báo.' : 'Tài khoản sẽ bị chặn đăng nhập ở mọi không gian và hủy các phiên đang dùng. Dữ liệu, quyền thành viên và liên kết hồ sơ bé được giữ để khôi phục; không chuyển quyền sở hữu hay xóa lịch sử.' }}
        </v-alert>
        <form id="account-state" @submit.prevent="save" class="d-flex flex-column ga-5">
          <v-text-field v-model="name" label="Gõ lại đúng họ tên tài khoản" required maxlength="80" autocomplete="off" variant="outlined" density="compact" hide-details="auto" :disabled="busy" />
          <v-text-field v-model="password" label="Mật khẩu hiện tại của bạn (admin)" type="password" autocomplete="current-password" required maxlength="255" variant="outlined" density="compact" hide-details="auto" :disabled="busy" />
          <v-alert v-if="error" type="error">{{ error }}</v-alert>
        </form>
      </v-card-text>
      <v-card-actions class="pa-5"><v-spacer /><v-btn :disabled="busy" @click="emit('close')">Hủy</v-btn><v-btn type="submit" form="account-state" :color="member.deleted ? 'primary' : 'error'" variant="flat" :loading="busy">{{ member.deleted ? 'Khôi phục' : 'Xác nhận xóa mềm' }}</v-btn></v-card-actions>
    </v-card>
  </v-dialog>
</template>
