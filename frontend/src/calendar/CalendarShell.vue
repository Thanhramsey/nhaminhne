<script setup lang="ts">
import { computed, ref, onUnmounted, watch, nextTick } from 'vue'
import {
  mdiHomeOutline,
  mdiCalendarMonthOutline,
  mdiPlusCircle,
  mdiSwapHorizontal,
  mdiAccountOutline,
  mdiChevronLeft,
  mdiChevronRight,
  mdiBellOutline,
} from '@mdi/js'
import { useAccount, scopes, roles } from '../account/store'
import Spaces from '../account/Spaces.vue'
import AccountForm from '../account/AccountForm.vue'
import {
  holiday,
  lunar,
  lunarLabel,
  max,
  min,
  monthDays,
  plus,
  solar,
  today,
  viDate,
  weekday,
} from './dates'
import { useEvents, repeats, type Item } from './events'
import Editor from './Editor.vue'
import DayView from './almanac/DayView.vue'
import ZodiacView from './almanac/ZodiacView.vue'
import './almanac/almanac.css'
const views = { month: 'Lịch âm dương', day: 'Xem ngày', zodiac: 'Xem tử vi' }
const view = ref<keyof typeof views>('month')
import './calendar.css'
const account = useAccount()
const active = computed(() => account.profile!.active)
const label = computed(
  () => scopes[active.value.type] + ' · ' + active.value.name,
)
const writable = computed(() => active.value.role !== 'viewer')
const now = ref(today()),
  selected = ref(now.value),
  tab = ref('home')
const lookupDate = ref(selected.value)
watch(selected, (day) => (lookupDate.value = day))
const timer = setInterval(() => {
  now.value = today()
}, 60000)
onUnmounted(() => clearInterval(timer))
const nav = [
  ['home', 'Trang chủ', mdiHomeOutline],
  ['month', 'Lịch', mdiCalendarMonthOutline],
  ['add', 'Thêm nhanh', mdiPlusCircle],
  ['tools', 'Tiện ích', mdiSwapHorizontal],
  ['account', 'Cá nhân', mdiAccountOutline],
]
const month = computed(() => monthDays(selected.value))
const viewing = computed(() => tab.value === 'month')
const { rows, loading, error, load, path, mark } = useEvents(
  () => (viewing.value ? month.value[0].day : plus(now.value, -7)),
  () => (viewing.value ? month.value.at(-1)!.day : plus(now.value, 30)),
)
const upcoming = computed(() =>
  rows.value.filter(
    (o) => o.date >= now.value && o.date <= plus(now.value, 30),
  ),
)
const reminders = computed(() =>
  rows.value.filter(
    (o) =>
      o.remind &&
      o.remind <= now.value &&
      !o.done &&
      (o.date >= plus(now.value, -7) || o.remind === now.value),
  ),
)
const showDay = ref(false)
const editing = ref<Item>(),
  editor = ref(false),
  dialog = ref<HTMLDialogElement>()
const scopeMenu = ref<HTMLDetailsElement>()
function switchSpace(type: string, id: number) {
  if (scopeMenu.value) scopeMenu.value.open = false
  account.run(() => account.select(type, id))
}
function pick(day: string) {
  selected.value = day
  view.value = 'month'
  tab.value = 'month'
  showDay.value = true
  if (window.innerWidth < 960) window.scrollTo(0, 0)
}
function move(delta: number) {
  const date = new Date(selected.value)
  date.setUTCDate(1)
  date.setUTCMonth(date.getUTCMonth() + delta)
  selected.value = date.toISOString().slice(0, 10)
}
function open(item?: Item) {
  editing.value = item
  editor.value = true
  nextTick(() => dialog.value?.showModal())
}
function close() {
  dialog.value?.close()
  editor.value = false
}
function saved(date: string) {
  const sameMonth =
    viewing.value && selected.value.slice(0, 7) === date.slice(0, 7)
  close()
  pick(date)
  if (sameMonth) load()
}
const convert = ref(lunar(selected.value))
watch(selected, (d) => (convert.value = lunar(d)))
const result = computed(() =>
  solar(
    convert.value.date,
    convert.value.month,
    convert.value.year,
    convert.value.isLeap,
  ),
)
function changeView(key: keyof typeof views) {
  view.value = key
  showDay.value = false
}
function go(key: string) {
  if (key === 'add') {
    if (!viewing.value || view.value === 'zodiac') selected.value = now.value
    open()
    return
  }
  showDay.value = false
  view.value = 'month'
  tab.value = key
  if (key === 'home' && !loading.value) load()
  window.scrollTo(0, 0)
}
</script>
<template>
  <div class="calendar-shell">
    <nav aria-label="Điều hướng chính">
      <button
        v-for="[key, name, icon] in nav"
        :key="key"
        :aria-current="key === tab ? 'page' : undefined"
        :disabled="
          key === 'add' &&
          (!writable ||
            (view === 'day' && (lookupDate < min || lookupDate > max)))
        "
        @click="go(key)"
      >
        <v-icon :icon="icon" :size="key === 'add' ? 32 : 24" />{{ name }}
      </button>
    </nav>
    <div class="workspace">
      <details ref="scopeMenu" class="switcher">
        <summary>
          <strong>{{ label }}</strong> ·
          {{ active.type === 'personal' ? 'Riêng tư' : roles[active.role] }}
          <span>Đổi ▾</span>
        </summary>
        <div class="actions">
          <v-btn
            v-for="s in account.profile!.spaces"
            :key="s.type + s.id"
            :disabled="account.busy"
            variant="tonal"
            @click="switchSpace(s.type, s.id)"
            >{{ scopes[s.type] }} · {{ s.name }}</v-btn
          >
        </div>
      </details>
      <div
        v-if="viewing"
        class="calendar-tabs"
        role="group"
        aria-label="Phân hệ lịch"
      >
        <button
          v-for="(name, key) in views"
          :key="key"
          :aria-pressed="key === view"
          @click="changeView(key)"
        >
          {{ name }}
        </button>
      </div>
      <p v-if="loading && view === 'month'" role="status">Đang tải lịch…</p>
      <v-alert v-if="error && view === 'month'" type="error"
        >{{ error }} <v-btn @click="load">Thử lại</v-btn></v-alert
      >
      <template v-if="tab === 'home'">
        <section class="sunrise">
          <p>HÔM NAY · {{ weekday(now) }}</p>
          <h2>
            {{ Number(now.slice(8)) }} tháng {{ Number(now.slice(5, 7)) }},
            {{ now.slice(0, 4) }}
          </h2>
          <p>Âm lịch · {{ lunarLabel(now) }}</p>
          <strong v-if="holiday(now)">{{ holiday(now) }}</strong>
          <div class="actions">
            <v-btn rounded="xl" @click="go('month')">Xem lịch tháng</v-btn
            ><v-btn
              v-if="writable"
              rounded="xl"
              variant="outlined"
              @click="go('add')"
              >+ Thêm việc</v-btn
            >
          </div>
        </section>
        <div class="panels">
          <section>
            <h2><v-icon :icon="mdiBellOutline" /> Cần nhớ</h2>
            <p v-if="!loading && !error && !reminders.length">
              Chưa có lời nhắc đến hạn.
            </p>
            <article v-for="o in reminders" :key="o.event.id + o.date">
              <strong>{{ o.event.title }}</strong>
              <p>{{ viDate(o.date) }}</p>
              <div class="actions">
                <v-btn
                  size="small"
                  color="primary"
                  @click="mark(o.event.id, o.date, 'done')"
                  >Hoàn thành</v-btn
                >
                <v-btn
                  v-if="plus(o.date, 30) > now"
                  size="small"
                  variant="tonal"
                  @click="mark(o.event.id, o.date, 'snooze')"
                  >Để mai</v-btn
                >
              </div>
            </article>
          </section>
          <section>
            <h2>30 ngày tới</h2>
            <p v-if="!loading && !error && !upcoming.length">
              Lịch đang trống. Thêm một ngày đáng nhớ nhé!
            </p>
            <button
              v-for="o in upcoming"
              :key="o.event.id + o.date"
              class="agenda"
              @click="pick(o.date)"
            >
              <b>{{ viDate(o.date).slice(0, 5) }}</b>{{ o.event.title }}
            </button>
          </section>
        </div>
      </template>
      <DayView
        v-else-if="viewing && view === 'day'"
        v-model:date="lookupDate"
        @pick="pick"
      />
      <ZodiacView v-else-if="viewing && view === 'zodiac'" />
      <div
        v-else-if="viewing"
        class="panels calendar-grid"
        :class="{ focused: showDay }"
      >
        <section class="month">
          <div class="toolbar">
            <button
              aria-label="Tháng trước"
              :disabled="selected.slice(0, 7) === '2000-01'"
              @click="move(-1)"
            >
              <v-icon :icon="mdiChevronLeft" />
            </button>
            <h2>
              Tháng {{ Number(selected.slice(5, 7)) }} ·
              {{ selected.slice(0, 4) }}
            </h2>
            <button
              aria-label="Tháng sau"
              :disabled="selected.slice(0, 7) === '2099-12'"
              @click="move(1)"
            >
              <v-icon :icon="mdiChevronRight" />
            </button>
          </div>
          <div class="days">
            <span
              v-for="w in ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN']"
              :key="w"
              >{{ w }}</span
            >
            <button
              v-for="d in month"
              :key="d.day"
              :style="{ gridColumnStart: d.offset }"
              :aria-label="viDate(d.day) + ' ' + d.holiday"
              :aria-pressed="selected === d.day"
              :class="{
                today: d.day === now,
                festival: d.holiday,
                hasEvent: rows.some((o) => o.date === d.day),
              }"
              @click="pick(d.day)"
            >
              <b>{{ d.number }}</b><small>{{ d.small }}</small>
            </button>
          </div>
          <p class="legend">
            Số nhỏ là ngày âm · N là tháng nhuận<br />◆ Ngày lễ &nbsp; ● Có sự
            kiện
          </p>
          <div class="actions">
            <v-btn variant="tonal" @click="pick(now)">Hôm nay</v-btn
            ><v-btn variant="text" @click="go('tools')"
              >Đổi ngày âm dương</v-btn
            >
          </div>
        </section>
        <section class="detail">
          <v-btn
            class="back-month mb-3"
            variant="tonal"
            @click="showDay = false"
            >‹ Lịch tháng</v-btn
          >
          <p>{{ weekday(selected) }}</p>
          <h2>{{ viDate(selected) }}</h2>
          <p>Âm lịch · {{ lunarLabel(selected) }}</p>
          <strong class="festival-label">{{ holiday(selected) }}</strong>
          <v-btn
            v-if="writable"
            block
            color="primary"
            rounded="xl"
            class="my-4"
            @click="open()"
            >+ Thêm sự kiện</v-btn
          >
          <p
            v-if="!loading && !error && !rows.some((o) => o.date === selected)"
          >
            Chưa có sự kiện.
          </p>
          <article
            v-for="o in rows.filter((o) => o.date === selected)"
            :key="o.event.id"
          >
            <strong>{{ o.event.title }}</strong>
            <p>{{ repeats[o.event.recurrence] }}</p>
            <p v-if="o.remind">
              {{ o.done ? 'Đã hoàn thành' : 'Nhắc ngày ' + viDate(o.remind) }}
            </p>
            <div class="actions">
              <v-btn
                v-if="o.remind"
                size="small"
                variant="tonal"
                @click="mark(o.event.id, o.date, o.done ? 'reset' : 'done')"
                >{{ o.done ? 'Mở lại' : 'Hoàn thành' }}</v-btn
              >
              <v-btn v-if="o.event.editable" size="small" @click="open(o.event)"
                >Sửa</v-btn
              >
            </div>
          </article>
        </section>
      </div>
      <section v-else-if="tab === 'tools'" class="editor">
        <h2>Đổi ngày âm dương</h2>
        <label
          >Ngày dương lịch<input
            type="date"
            :value="selected"
            :min="min"
            :max="max"
            @change="
              ($event.target as HTMLInputElement).validity.valid &&
              (selected = ($event.target as HTMLInputElement).value || selected)
            "
        /></label>
        <p>Âm lịch · {{ lunarLabel(selected) }}</p>
        <v-btn class="my-3" variant="tonal" @click="pick(selected)"
          >Mở ngày dương</v-btn
        >
        <div class="trio">
          <label
            >Ngày âm<input
              v-model.number="convert.date"
              type="number"
              min="1"
              max="30"
          /></label>
          <label
            >Tháng<input
              v-model.number="convert.month"
              type="number"
              min="1"
              max="12"
          /></label>
          <label
            >Năm<input
              v-model.number="convert.year"
              type="number"
              min="1999"
              max="2099"
          /></label>
        </div>
        <label
          ><input v-model="convert.isLeap" type="checkbox" /> Tháng nhuận</label
        >
        <p>
          {{
            result
              ? 'Dương lịch · ' + viDate(result)
              : 'Ngày không tồn tại hoặc ngoài khoảng 2000–2099.'
          }}
        </p>
        <v-btn v-if="result" class="mt-3" color="primary" @click="pick(result)"
          >Mở ngày âm</v-btn
        >
      </section>
      <template v-else><Spaces /><AccountForm /></template>
      <dialog ref="dialog" aria-label="Sự kiện" @cancel.prevent="close">
        <Editor
          v-if="editor"
          :day="view === 'day' ? lookupDate : selected"
          :event="editing"
          :path="path"
          :space="label"
          @close="close"
          @saved="saved"
        />
      </dialog>
    </div>
  </div>
</template>
