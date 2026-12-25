<script setup lang="ts">
import { VCard, VDialog } from 'vuetify/components'
import { mdiClose } from '@mdi/js'

const open = defineModel<boolean>({ default: false })
</script>

<template>
  <slot :show="() => open = true">
    <v-btn class="my-2" variant="tonal" color="primary" @click="open = true">Tra cứu phạt nguội</v-btn>
  </slot>
  <v-dialog v-model="open" attach=".v-application" max-width="560" aria-label="Tra cứu qua ThiThuLaiXe.vn">
    <v-card class="fine-dialog">
      <header>
        <strong>Tra cứu phạt nguội</strong>
        <v-btn icon variant="text" aria-label="Đóng" @click="open = false"><v-icon :icon="mdiClose" /></v-btn>
      </header>
      <p>Khi bấm tra cứu, bạn sẽ rời ứng dụng để xem kết quả trên ThiThuLaiXe.vn.</p>
      <iframe v-if="open" title="Tra cứu biển số trên ThiThuLaiXe.vn"
        src="https://thithulaixe.vn/widget?embed=1&amp;mode=fine"
        referrerpolicy="no-referrer"
        sandbox="allow-forms allow-scripts allow-top-navigation-by-user-activation" />
      <a href="https://thithulaixe.vn/phat-nguoi" target="_blank" rel="noopener noreferrer">
        Mở trực tiếp trên ThiThuLaiXe.vn ↗
      </a>
    </v-card>
  </v-dialog>
</template>

<style scoped>
.fine-dialog { padding: 10px 16px; overflow-y: auto; }
.fine-dialog header { display: flex; align-items: center; justify-content: space-between; }
.fine-dialog p, .fine-dialog a { font-size: 13px; margin: 8px 0; }
.fine-dialog iframe { width: 100%; min-height: 290px; border: 1px solid var(--line); border-radius: 12px; }
</style>
