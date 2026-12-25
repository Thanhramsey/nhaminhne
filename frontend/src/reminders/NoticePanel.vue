<script setup lang="ts">
import BirthdayCard from './BirthdayCard.vue'
import ChildNoticeList from './ChildNoticeList.vue'
import type { useChildNotices } from './childNotices'
import { mdiBellOutline, mdiCogOutline } from '@mdi/js'
import { viDate } from '../calendar/dates'
import type { useInbox } from './inbox'
const props = defineProps<{ inbox: ReturnType<typeof useInbox>; childNotices: ReturnType<typeof useChildNotices> }>()
const { items, unread, error, page, last, busy, sync, read } = props.inbox
const emit = defineEmits<{ pick: [date: string]; child: [id: number]; settings: [] }>()
async function openNotice(item: (typeof items.value)[number]) {
  if (await read(item)) emit('pick', item.occurrence)
}
</script>
<template>
  <div class="panels notices">
    <section class="inbox-section">
      <div class="inbox-heading">
        <h2>Thông báo</h2><span class="count">{{ unread + childNotices.unread.value }} chưa đọc</span>
        <v-btn :icon="mdiCogOutline" variant="text" aria-label="Cài đặt thông báo trên thiết bị" title="Cài đặt thông báo" @click="emit('settings')" />
      </div>
      <p class="inbox-caption">30 ngày qua</p>
      <ChildNoticeList :feed="childNotices" @open="emit('child', $event)" />
      <h3 class="text-subtitle-1 mb-2">Lời nhắc lịch</h3>
      <p v-if="busy" role="status">Đang cập nhật…</p>
      <p v-else-if="error" role="alert">
        Không thể tải thông báo. Hãy kiểm tra kết nối và quyền truy cập.
        <v-btn @click="sync()">Thử lại</v-btn>
      </p>
      <div v-else-if="!items.length" class="inbox-empty"><v-icon :icon="mdiBellOutline" /><p>Chưa có lời nhắc lịch</p></div>
      <template v-else>
        <article
          v-for="item in items"
          :key="item.id"
          :class="{ fresh: !item.read_at }"
        >
          <button @click="openNotice(item)">
            <strong>{{ item.title }}</strong><br />Ngày
            {{ viDate(item.occurrence) }} · Nhắc
            {{ viDate(item.due_on) }} · {{ item.reminder_time ?? '08:00' }}
            <span v-if="item.personal_lunar"> · Nhắc mùng 1/rằm cá nhân</span>
            <span v-if="item.source_name"> · {{ item.source_name }}</span>
          </button>
          <v-btn
            v-if="!item.read_at"
            variant="text"
            color="primary"
            @click="read(item)"
            >Đánh dấu đã đọc</v-btn
          >
        </article>
      </template>
      <div v-if="last > 1" class="actions">
        <v-btn :disabled="page <= 1 || busy" @click="sync(page - 1)"
          >Trước</v-btn
        >{{ page }} / {{ last
        }}<v-btn :disabled="page >= last || busy" @click="sync(page + 1)"
          >Sau</v-btn
        >
      </div>
    </section>
    <BirthdayCard />
  </div>
</template>
<style scoped>
.notices article {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.inbox-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.inbox-heading h2 { margin: 0; }
.inbox-heading .count { font-size: 12px; white-space: nowrap; }
.inbox-caption { font-size: 13px; color: var(--muted); margin: 6px 0 14px; }
.inbox-empty { display: grid; justify-items: center; gap: 8px; padding: 24px 8px; color: var(--muted); }
.inbox-empty .v-icon { font-size: 30px; opacity: .55; }
.inbox-empty p { margin: 0; font-size: 14px; }
@media (max-width: 959px) {
  .notices { gap: 12px; }
  .inbox-section { padding: 16px; min-width: 0; font-size: 14px; }
  .inbox-heading h2 { font-size: 17px; }
  article strong { font-size: 14px; }
  article button:first-child { font-size: 12px; line-height: 1.6; }
  .notices article { padding-block: 10px; }
}
article button:first-child {
  flex: 1 1 220px;
  text-align: left;
  font-size: 13px;
  color: var(--muted);
  line-height: 1.8;
  overflow-wrap: anywhere;
}
article strong {
  font-size: 16px;
}
.fresh strong {
  color: var(--accent);
}
.fresh strong:before {
  content: '● ';
  font-size: 12px;
}
@media (min-width: 960px) {
  .notices {
    grid-template-columns: minmax(0, 1fr) minmax(300px, 34%);
  }
}
</style>
