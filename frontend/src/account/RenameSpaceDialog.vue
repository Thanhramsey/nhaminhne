<script setup lang="ts">
import { ref } from 'vue'
import { VDialog, VCard, VCardTitle, VCardText, VCardActions, VSpacer } from 'vuetify/components'
import { isAxiosError } from 'axios'
import { mdiClose, mdiCheck } from '@mdi/js'
import { api, useAccount } from './store'
const props = defineProps<{ name: string; path: string; title: string }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const account = useAccount()
const name = ref(props.name), busy = ref(false), error = ref('')
async function save() {
  if (busy.value || !name.value.trim()) return
  busy.value = true; error.value = ''
  try {
    await api.patch(props.path, { name: name.value.trim(), expected_name: props.name })
    emit('saved')
  } catch (e) {
    if (isAxiosError(e) && [401, 419].includes(e.response?.status ?? 0)) {
      await account.run(async () => { throw e })
      error.value = account.error
    } else error.value = isAxiosError(e) && e.response?.status === 409
      ? 'Tên đã thay đổi. Đóng cửa sổ và tải lại danh sách trước khi sửa.'
      : isAxiosError(e) && [403, 404].includes(e.response?.status ?? 0)
        ? 'Bạn không còn quyền đổi tên mục này. Hãy tải lại danh sách.'
        : 'Chưa đổi được tên. Kiểm tra kết nối và nhập tên từ 1–80 ký tự.'
  } finally { busy.value = false }
}
</script>
<template>
  <v-dialog :model-value="true" max-width="480" :persistent="busy" @update:model-value="value => { if (!value && !busy) emit('close') }">
    <v-card>
      <v-card-title class="rename-title"><span>{{ title }}</span><v-btn :icon="mdiClose" variant="text" aria-label="Đóng" :disabled="busy" @click="emit('close')" /></v-card-title>
      <form @submit.prevent="save">
        <v-card-text><v-text-field v-model="name" label="Tên mới" autofocus required maxlength="80" counter="80" density="compact" variant="outlined" :disabled="busy" /><v-alert v-if="error" type="error" variant="tonal" class="mt-3">{{ error }}</v-alert></v-card-text>
        <v-card-actions><v-spacer /><v-btn :disabled="busy" @click="emit('close')">Hủy</v-btn><v-btn type="submit" color="primary" variant="flat" :prepend-icon="mdiCheck" :loading="busy" :disabled="!name.trim() || name.trim() === props.name">Lưu tên</v-btn></v-card-actions>
      </form>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.rename-title { display:flex; align-items:center; justify-content:space-between; gap:8px; font-size:18px; white-space:normal; }
</style>
