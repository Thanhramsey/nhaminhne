<script setup lang="ts">
import DeviceSettings from './DeviceSettings.vue'
import { viDate } from '../calendar/dates'
import type { useInbox } from './inbox'
const props = defineProps<{ inbox: ReturnType<typeof useInbox> }>()
const { items, unread, error, page, last, busy, sync, read } = props.inbox
const emit = defineEmits<{ pick: [date: string] }>()
async function openNotice(item: (typeof items.value)[number]) {
  if (await read(item)) emit('pick', item.occurrence)
}
</script>
<template>
  <div class="panels notices">
    <section>
      <h2>
        Trong 30 ngày qua <span class="count">{{ unread }} chưa đọc</span>
      </h2>
      <p class="my-3">
        Lời nhắc của không gian đang chọn. Chuyển không gian để xem lịch khác.
      </p>
      <p v-if="busy" role="status">Đang cập nhật…</p>
      <p v-else-if="error" role="alert">
        Không thể tải thông báo. Hãy kiểm tra kết nối và quyền truy cập.
        <v-btn @click="sync()">Thử lại</v-btn>
      </p>
      <p v-else-if="!items.length">Bạn chưa có thông báo nào.</p>
      <template v-else>
        <article
          v-for="item in items"
          :key="item.id"
          :class="{ fresh: !item.read_at }"
        >
          <button @click="openNotice(item)">
            <strong>{{ item.title }}</strong><br />Ngày
            {{ viDate(item.occurrence) }} · Nhắc
            {{ viDate(item.due_on) }}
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
    <DeviceSettings />
  </div>
</template>
<style scoped>
.notices article {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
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
