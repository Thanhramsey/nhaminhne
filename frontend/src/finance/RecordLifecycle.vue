<script setup lang="ts">
import { ref, watch } from 'vue'
import { VDialog } from 'vuetify/components'
import axios from 'axios'
import { api, useAccount } from '../account/store'
const props = defineProps<{
  root: string
  id: number
  version: number
  name: string
  closed: boolean
  disabled?: boolean
  inline?: boolean
  hideExport?: boolean
  stateColor?: string
}>()
const emit = defineEmits<{ refresh: [] }>()
const busy = ref(false),
  error = ref(''),
  open = ref(false),
  confirmation = ref(''),
  password = ref('')
const account = useAccount()
watch(open, (v) => {
  if (!v) {
    password.value = ''
    confirmation.value = ''
  }
})
async function run(work: () => Promise<void>) {
  if (busy.value || props.disabled) return
  busy.value = true
  error.value = ''
  try {
    await work()
  } catch (e) {
    const code = axios.isAxiosError(e) ? e.response?.status : 0
    if (code === 401 || code === 419) {
      account.$reset()
      return
    }
    error.value =
      code === 409
        ? 'Phiên đã cũ hoặc hồ sơ chưa đóng. Làm mới rồi thử lại.'
        : code === 422
          ? 'Kiểm tra tên và mật khẩu. Khoản nợ/trả góp cần ghi đủ trước khi đóng.'
          : 'Không xử lý được. Kiểm tra kết nối và quyền.'
  } finally {
    busy.value = false
  }
}
function exportFile() {
  run(async () => {
    const { data } = await api.get(props.root + '/' + props.id + '/export', {
      responseType: 'blob',
    })
    const url = URL.createObjectURL(data),
      a = document.createElement('a')
    a.href = url
    a.download =
      (props.root.startsWith('/debts')
        ? 'so-no'
        : props.root.startsWith('/installments')
          ? 'tra-gop'
          : 'quy') +
      '-' +
      props.id +
      '.json'
    a.click()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
  })
}
function toggle() {
  run(async () => {
    await api.put(props.root + '/' + props.id + '/state', {
      version: props.version,
      closed: !props.closed,
    })
    emit('refresh')
  })
}
function purge() {
  run(async () => {
    await api.delete(props.root + '/' + props.id + '/purge', {
      data: {
        version: props.version,
        confirmation: confirmation.value,
        password: password.value,
      },
    })
    open.value = false
    emit('refresh')
  })
}
</script>
<template>
  <div class="record-lifecycle" :class="{'record-lifecycle-inline':inline}">
    <p v-if="closed&&!inline">🔒 Hồ sơ đã đóng, giữ lịch sử để đối chiếu.</p>
    <div class="actions">
      <v-btn v-if="!hideExport" variant="text" :disabled="busy || disabled" @click="exportFile"
        >Xuất JSON</v-btn
      ><v-btn variant="text" :color="stateColor" :disabled="busy || disabled" @click="toggle">{{
        closed ? 'Mở lại hồ sơ' : 'Đóng hồ sơ'
      }}</v-btn
      ><v-btn
        v-if="closed"
        color="error"
        variant="text"
        :disabled="busy || disabled"
        @click="open = true"
        >Xóa toàn bộ lịch sử</v-btn
      >
    </div>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <v-dialog
      v-model="open"
      class="lifecycle-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Xác nhận xóa lịch sử"
      ><section>
        <h2>Xóa vĩnh viễn {{ name }}</h2>
        <p>
          Toàn bộ hồ sơ và lịch sử sẽ bị xóa, không có thùng rác. Nên xuất dữ
          liệu trước. Thao tác không chuyển tiền hoặc thay đổi ví.
        </p>
        <form @submit.prevent="purge">
          <v-text-field
            label="Nhập lại tên hồ sơ"
            v-model="confirmation"
            required
            maxlength="100"
          /><v-text-field
            label="Mật khẩu xác nhận xóa"
            v-model="password"
            type="password"
            autocomplete="current-password"
            required
            maxlength="255"
          /><v-alert v-if="error" type="error">{{ error }}</v-alert>
          <div class="actions">
            <v-btn type="submit" color="error" :disabled="busy"
              >Xóa vĩnh viễn lịch sử</v-btn
            ><v-btn :disabled="busy" @click="open = false">Hủy</v-btn>
          </div>
        </form>
      </section></v-dialog
    >
  </div>
</template>
<style>
.lifecycle-dialog.v-dialog > .v-overlay__content {
  width: min(800px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.lifecycle-dialog section {
  margin: 0;
  overflow: auto;
}
.record-lifecycle {
  margin-top: 16px;
}
</style>
<style scoped>
.record-lifecycle.record-lifecycle-inline { display:contents; }
.record-lifecycle.record-lifecycle-inline>.actions { display:contents; }
.record-lifecycle.record-lifecycle-inline>.v-alert { flex-basis:100%; }
</style>
