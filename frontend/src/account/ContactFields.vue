<script setup lang="ts">
import { VTextarea } from 'vuetify/components'
import { contactGroups, type ContactDetails } from './contactFields'
const model = defineModel<ContactDetails>({ required: true })
defineProps<{ disabled?: boolean }>()
</script>
<template>
  <div class="contact-fields">
    <div
      v-for="group in contactGroups"
      :key="group.title"
      class="contact-group"
    >
      <h3>{{ group.title }} <small>Tùy chọn</small></h3>
      <p v-if="group.title === 'Mạng xã hội'">
        Nhập tên tài khoản, số Zalo hoặc liên kết. Không nhập mật khẩu.
      </p>
      <div class="contact-grid">
        <v-text-field
          v-for="field in group.fields"
          :key="field.key"
          v-model.trim="model[field.key]"
          :label="field.label"
          :type="field.type"
          :maxlength="field.max"
          variant="outlined"
          density="compact"
          hide-details="auto"
          :disabled="disabled"
          autocomplete="off"
        />
      </div>
    </div>
    <v-textarea
      v-model.trim="model.bio"
      label="Giới thiệu ngắn (tùy chọn)"
      maxlength="500"
      rows="2"
      auto-grow
      variant="outlined"
      density="compact"
      hide-details="auto"
      :disabled="disabled"
    />
    <p class="contact-privacy">
      Thông tin liên hệ không tự chia sẻ lên gia phả; chỉ bạn và admin có quyền
      quản lý tài khoản xem/sửa tại hồ sơ. Chưa gửi email hay đồng bộ mạng xã
      hội.
    </p>
  </div>
</template>
<style scoped>
.contact-fields {
  display: grid;
  gap: 20px;
  min-width: 0;
  margin-block: 16px;
}
.contact-fields :deep(.v-input *) {
  box-sizing: border-box;
}
.contact-group h3 {
  font-size: 0.95rem;
  margin-bottom: 14px;
}
.contact-group h3 small {
  font-size: 0.72rem;
  font-weight: 400;
  margin-left: 6px;
  color: var(--muted, rgba(var(--v-theme-on-surface), 0.7));
}
.contact-group p,
.contact-privacy {
  font-size: 0.8rem;
  color: var(--muted, rgba(var(--v-theme-on-surface), 0.7));
  line-height: 1.6;
  margin-bottom: 14px;
}
.contact-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}
@media (max-width: 600px) {
  .contact-grid {
    grid-template-columns: 1fr;
  }
}
</style>
