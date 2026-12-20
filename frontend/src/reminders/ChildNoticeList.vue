<script setup lang="ts">
import { viDate } from '../calendar/dates'
import type { useChildNotices } from './childNotices'
defineProps<{ feed: ReturnType<typeof useChildNotices> }>()
const emit = defineEmits<{ open: [id: number] }>()
</script>
<template>
  <div v-if="feed.items.value.length || feed.error.value" class="child-notice-list">
    <div class="child-notice-heading"><h3>Nhật ký mới của bé</h3><small>{{ feed.unread.value }} chưa đọc</small></div>
    <p class="child-notice-caption">Hồ sơ được chia sẻ với bạn trong đại gia đình.</p>
    <v-alert v-if="feed.error.value" type="warning" variant="tonal">Chưa tải được nhật ký hoặc quyền xem đã thay đổi. <v-btn variant="text" @click="feed.sync()">Tải lại</v-btn></v-alert>
    <article v-for="item in feed.items.value" :key="item.id" :class="{ fresh: !item.read_at }">
      <div><strong>{{ item.child_name }} · {{ item.title }}</strong><small>{{ item.family_name }} · Nhật ký ngày {{ viDate(item.recorded_on) }}</small></div>
      <div class="child-notice-actions"><v-btn color="primary" variant="tonal" @click="emit('open', item.id)">Xem nhật ký</v-btn><v-btn v-if="!item.read_at" variant="text" :disabled="feed.busy.value" @click="feed.read(item)">Đã đọc</v-btn></div>
    </article>
    <div v-if="feed.last.value > 1" class="child-notice-pages"><v-btn :disabled="feed.busy.value || feed.page.value <= 1" variant="text" @click="feed.sync(feed.page.value - 1)">Trước</v-btn><small>{{ feed.page.value }} / {{ feed.last.value }}</small><v-btn :disabled="feed.busy.value || feed.page.value >= feed.last.value" variant="text" @click="feed.sync(feed.page.value + 1)">Sau</v-btn></div>
  </div>
</template>
<style scoped>
.child-notice-list { border-bottom: 1px solid var(--line); padding-bottom: 16px; margin-bottom: 20px; }
.child-notice-heading { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.child-notice-heading h3 { margin: 0; font-size: 16px; }
.child-notice-caption, small { font-size: 12px; color: var(--muted); }
article { padding: 12px 0; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; border-bottom: 1px solid var(--line); }
article > div:first-child { flex: 1 1 200px; min-width: 0; }
article strong { display: block; font-size: 14px; overflow-wrap: anywhere; }
article small { display: block; margin-top: 5px; }
.fresh strong { color: var(--accent); }
.child-notice-actions, .child-notice-pages { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.child-notice-actions .v-btn { font-size: 12px; min-height: 44px; }
.child-notice-pages { justify-content: flex-end; margin-top: 8px; }
</style>
