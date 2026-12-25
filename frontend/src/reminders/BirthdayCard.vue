<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import { mdiCakeVariantOutline, mdiChevronDown, mdiSoccer } from '@mdi/js'
import { usePersonalAlerts } from './personalAlerts'
import { viDate } from '../calendar/dates'
const DailyTools = defineAsyncComponent(() => import('../daily/DailyTools.vue'))
const football = ref<{ key: 'football'; title: string }>()
const props = defineProps<{ day?: string; embedded?: boolean }>()
const emit = defineEmits<{ count: [value: number] }>()
const { settings, error, busy, load, save } = usePersonalAlerts(true)
const list = computed(() => settings.value?.birthdays ?? [])
watch(() => list.value.length, count => emit('count', count), { immediate: true })
const expanded = ref(false)
const limit = ref(5)
const suggestion = computed(() => {
  const next = list.value[0]
  if (!next) return ''
  if (!next.days) return 'Hôm nay nhớ gọi điện chúc mừng nhé!'
  if (next.age < 6) return 'Gợi ý quà · Sách tranh hoặc một buổi đi chơi cùng bé.'
  if (next.age < 18) return 'Gợi ý quà · Một cuốn sách hoặc dụng cụ cho sở thích của bạn nhỏ.'
  return 'Gợi ý quà · Một tấm thiệp viết tay kèm ảnh kỷ niệm của cả nhà.'
})
const options = [
  { title: 'Tắt nhắc', value: -1 }, { title: 'Đúng ngày', value: 0 },
  ...[1, 3, 7].map(d => ({ title: 'Trước ' + d + ' ngày và đúng ngày', value: d })),
]
watch(() => props.day, () => { void load() })
</script>
<template>
  <section v-if="!day && settings?.clubs.length" class="birthday-card">
    <button type="button" class="birthday-heading" @click="football = { key: 'football', title: 'Bóng đá' }">
      <v-icon :icon="mdiSoccer" color="primary" />
      <strong>Đội yêu thích · {{ settings.clubs.length }}</strong>
      <span>Xem lịch</span>
    </button>
    <small>{{ settings.football_minutes ? 'Nhắc trước ' + settings.football_minutes + ' phút' : 'Đã tắt nhắc trước trận' }}</small>
    <DailyTools v-if="football" v-model="football" fixtures />
  </section>
  <section v-if="!day || list.length" class="birthday-card">
    <h3 v-if="embedded" class="birthday-heading"><v-icon :icon="mdiCakeVariantOutline" color="primary" size="20" /><strong>Sinh nhật sắp tới</strong><span>{{ list.length }}</span></h3>
    <button v-else type="button" class="birthday-heading" :aria-expanded="expanded" @click="expanded = !expanded">
      <v-icon :icon="mdiCakeVariantOutline" color="primary" />
      <strong>Sinh nhật sắp tới</strong>
      <span>{{ list.length }}</span>
      <v-icon :icon="mdiChevronDown" :class="{ up: expanded }" />
    </button>
    <div v-if="error" role="alert">{{ error }} <v-btn variant="text" @click="load">Thử lại</v-btn></div>
    <div v-for="(b, i) in list.slice(0, expanded ? limit : 2)" :key="i" class="birthday-row">
      <b>{{ viDate(b.date).slice(0, 5) }}</b>
      <div>{{ b.name }} · {{ b.age }} tuổi
        <small>{{ b.family }}{{ b.adjusted ? ' · Sinh 29/02' : '' }}</small>
      </div>
      <strong>{{ b.days === 0 ? 'Hôm nay' : b.days === 1 ? 'Ngày mai' : 'Còn ' + b.days + ' ngày' }}</strong>
    </div>
    <p v-if="!list.length && !busy && !error">Chưa có sinh nhật trong 30 ngày tới từ gia phả bạn được xem.</p>
    <v-btn v-if="!expanded" variant="text" color="primary" size="small" @click="expanded = true">
      {{ list.length > 2 ? 'Xem tất cả và đặt nhắc' : 'Đặt nhắc sinh nhật' }}
    </v-btn>
    <template v-else-if="settings">
      <v-btn v-if="list.length > limit" variant="text" @click="limit += 5">Xem thêm</v-btn>
      <p v-if="suggestion">{{ suggestion }}</p>
      <v-select label="Nhắc sinh nhật lúc 8 giờ sáng" class="mt-4" density="compact"
        :model-value="settings.birthday_days ?? -1" :items="options" :disabled="busy || !settings.ready"
        @update:model-value="save({ birthday_days: $event < 0 ? null : $event })" />
      <small v-if="!settings.ready">Máy chủ chưa cập nhật bảng tùy chọn nhắc.</small>
      <small v-else-if="settings.birthday_days !== null && !settings.pushReady">Push chưa sẵn sàng. Kiểm tra mục Thông báo trên thiết bị.</small>
      <small v-else>Áp dụng cho các gia phả bạn được xem. Tên và ngày có thể hiện trên màn hình khóa.</small>
    </template>
  </section>
</template>
<style scoped>
.birthday-card { padding: 12px 16px; font-size: 14px; }
.home-main .birthday-card { margin-top: 16px; }
@media (max-width: 959px) { .home-main .birthday-card { margin-top: 0; } }
.birthday-heading, .birthday-row { display: flex; align-items: center; gap: 10px; }
.birthday-heading { width: 100%; min-height: 44px; font-size: 16px; }
.birthday-heading span { margin-left: auto; color: var(--accent); }
.up { transform: rotate(180deg); }
.birthday-row { border-top: 1px solid var(--line); padding: 10px 0; overflow-wrap: anywhere; }
.birthday-row b, .birthday-row strong { color: var(--accent); white-space: nowrap; font-size: 12px; }
.birthday-row strong { margin-left: auto; }
small, p { display: block; color: var(--muted); margin-top: 5px; font-size: 12px; }
</style>
