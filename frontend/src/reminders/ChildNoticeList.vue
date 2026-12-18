<script setup lang="ts">
import { ref } from 'vue'
import { useAccount } from '../account/store'
import { viDate } from '../calendar/dates'
import type { useChildNotices, ChildNotice } from './childNotices'
const props = defineProps<{ feed: ReturnType<typeof useChildNotices> }>()
const emit = defineEmits<{ open: [selection: { childId: number; date: string; title: string }] }>()
const account = useAccount(), switching = ref(false), switchError = ref(false)
function current(item: ChildNotice) { return account.profile?.active.type === 'family_group' && account.profile.active.id === item.family_group_id }
async function open(item: ChildNotice) {
  if (switching.value) return
  if (!current(item)) {
    switching.value = true; switchError.value = false
    try { await account.select('family_group', item.family_group_id) } catch { switchError.value = true } finally { switching.value = false }
    return
  }
  if (await props.feed.read(item)) emit('open', { childId: item.child_id, date: item.recorded_on, title: item.title })
}
</script>
<template>
  <div v-if="feed.items.value.length || feed.error.value" class="child-notice-list">
    <div class="child-notice-heading"><h3>Nhật ký mới của bé</h3><small>{{ feed.unread.value }} chưa đọc</small></div>
    <p class="child-notice-caption">Hồ sơ được chia sẻ với bạn trong đại gia đình.</p>
    <v-alert v-if="feed.error.value || switchError" type="warning" variant="tonal">Chưa tải được nhật ký hoặc quyền xem đã thay đổi. <v-btn variant="text" @click="feed.sync()">Tải lại</v-btn></v-alert>
    <article v-for="item in feed.items.value" :key="item.id" :class="{ fresh: !item.read_at }">
      <div><strong>{{ item.child_name }} · {{ item.title }}</strong><small>{{ item.family_name }} · Nhật ký ngày {{ viDate(item.recorded_on) }}</small></div>
      <div class="child-notice-actions"><v-btn color="primary" variant="tonal" :disabled="feed.busy.value || switching" @click="open(item)">{{ current(item) ? 'Xem nhật ký' : 'Mở đại gia đình' }}</v-btn><v-btn v-if="!item.read_at" variant="text" :disabled="feed.busy.value || switching" @click="feed.read(item)">Đã đọc</v-btn></div>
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
