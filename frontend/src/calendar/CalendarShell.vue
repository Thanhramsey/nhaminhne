<script setup lang="ts">
import { VDialog, VProgressCircular } from 'vuetify/components'
import { useDisplay } from 'vuetify'
import HomeLayout from './HomeLayout.vue'
import { useShellHistory } from './shellHistory'
import CalendarFacts from './almanac/CalendarFacts.vue'
import { defineAsyncComponent, computed, ref, onUnmounted, watch } from 'vue'
import {
  mdiCalendarMultipleCheck,
  mdiCakeVariantOutline,
  mdiCandle,
  mdiHeartOutline,
  mdiWalletOutline,
  mdiHomeHeart,
  mdiMenu,
  mdiChevronDown,
  mdiCalendarCheckOutline,
  mdiCalendarSearch,
  mdiStarFourPointsOutline,
  mdiCalendarPlus,
  mdiSwapHorizontal,
  mdiChevronLeft,
  mdiChevronRight,
  mdiBellOutline,
  mdiAccountOutline,
  mdiAccountGroupOutline,
  mdiHomeOutline,
  mdiCheck,
  mdiCheckCircleOutline,
  mdiPencilOutline,
  mdiBabyFaceOutline,
  mdiCreditCardOutline,
  mdiPiggyBankOutline,
  mdiCalculatorVariantOutline,
  mdiNotebookOutline,
  mdiBagSuitcaseOutline,
  mdiSilverwareForkKnife,
  mdiMagnify,
  mdiTimerSand,
} from '@mdi/js'
import { useAccount, scopes, roles } from '../account/store'
import { useInbox } from '../reminders/inbox'
import { useChildNotices } from '../reminders/childNotices'
import NoticePanel from '../reminders/NoticePanel.vue'
import { useLunarReminder } from './lunarObservances'
import UserMenu from '../account/UserMenu.vue'
import HolidayEffects from './HolidayEffects.vue'
import ProfileForm from '../account/ProfileForm.vue'
import MiniCalendar from './MiniCalendar.vue'
const { mdAndUp } = useDisplay()
import Spaces from '../account/Spaces.vue'
import AccountForm from '../account/AccountForm.vue'
import {
  holiday,
  lunarLabel,
  max,
  min,
  monthDays,
  plus,
  today,
  viDate,
  weekday,
} from './dates'
import { useEvents, repeats, type Item } from './events'
import Editor from './Editor.vue'
const DayView = defineAsyncComponent(() => import('./almanac/DayView.vue'))
const MemoriesCard = defineAsyncComponent(() => import('../children/MemoriesCard.vue'))
import BirthdayCard from '../reminders/BirthdayCard.vue'
const HomeShortcuts = defineAsyncComponent(() => import('../shared/HomeShortcuts.vue'))
const memorySelection = ref<{ childId: number; date: string; title: string }>()
function openMemory(selection: { childId: number; date: string; title: string }) { go('children'); memorySelection.value = selection }
const WeatherCard = defineAsyncComponent(() => import('../weather/WeatherCard.vue'))
const ZodiacView = defineAsyncComponent(
  () => import('./almanac/ZodiacView.vue'),
)
import './almanac/almanac.css'
const views = { month: 'Lịch âm dương', day: 'Xem ngày', zodiac: 'Xem tử vi' }
const view = ref<keyof typeof views>('month')
import './calendar.css'
import './shell.css'
const collapsed = ref(localStorage.getItem('nhaminh.sidebar') === 'compact')
function toggleSidebar() {
  collapsed.value = !collapsed.value
  localStorage.setItem('nhaminh.sidebar', collapsed.value ? 'compact' : 'full')
}
const ActivitiesView = defineAsyncComponent(
  () => import('../activities/ActivitiesView.vue'),
)
const KitchenView = defineAsyncComponent(
  () => import('../kitchen/KitchenView.vue'),
)
const SideNavigation = defineAsyncComponent(
  () => import('./SideNavigation.vue'),
)
const DateConverter = defineAsyncComponent(() => import('./DateConverter.vue'))
const converterOpen = ref(false)
const UtilityHub = defineAsyncComponent(() => import('./UtilityHub.vue'))
const ReadinessView = defineAsyncComponent(
  () => import('../operations/ReadinessView.vue'),
)
const ChildrenView = defineAsyncComponent(
  () => import('../children/ChildrenView.vue'),
)
const InstallmentsView = defineAsyncComponent(
  () => import('../installments/InstallmentsView.vue'),
)
const DebtView = defineAsyncComponent(() => import('../debts/DebtView.vue'))
const SavingsView = defineAsyncComponent(
  () => import('../savings/SavingsView.vue'),
)
const CountdownView = defineAsyncComponent(
  () => import('../countdowns/CountdownView.vue'),
)
const TripView = defineAsyncComponent(() => import('../trips/TripView.vue'))
const ContactsView = defineAsyncComponent(
  () => import('../contacts/ContactsView.vue'),
)
const ItemsView = defineAsyncComponent(() => import('../items/ItemsView.vue'))
const FamilyPosts = defineAsyncComponent(() => import('../activities/FamilyPosts.vue'))
const ToolsView = defineAsyncComponent(() => import('../tools/ToolsView.vue'))
const DocumentView = defineAsyncComponent(() => import('../documents/DocumentView.vue'))
const Calculators = defineAsyncComponent(
  () => import('../tools/Calculators.vue'),
)
const BookView = defineAsyncComponent(() => import('../finance/BookView.vue'))
const titles: Record<string, string> = {
  posts: 'Góc chia sẻ',
  documents: 'Giấy tờ & hạn nhắc',
  inbox: 'Thông báo',
  kitchen: 'Căn bếp',
  contacts: 'Sổ tay gia đình',
  trips: 'Checklist chuyến đi',
  countdowns: 'Đếm ngược ngày',
  savings: 'Quỹ tiết kiệm',
  debts: 'Sổ nợ riêng',
  installments: 'Quản lý trả góp',
  children: 'Bé nhà mình',
  readiness: 'Kiểm tra ứng dụng',
  items: 'Đồ này cất đâu',
  registry: 'Sổ gia đình',
  calculator: 'Bộ tính toán',
  finance: 'Thu chi',
  activities: 'Lên kèo & chia tiền',
  home: 'Trang chủ',
  month: 'Lịch gia đình',
  tools: 'Tiện ích',
  account: 'Không gian & thành viên',
  profile: 'Hồ sơ cá nhân',
  password: 'Bảo mật tài khoản',
}
const quickActions = computed(() =>
  [
    {
      key: 'registry',
      title: active.value.type === 'family_group' ? 'Gia phả' : 'Sổ gia đình',
      icon: mdiHomeHeart,
      show: true,
    },
    {
      key: 'finance',
      title: 'Thu chi',
      icon: mdiWalletOutline,
      show: active.value.type !== 'family_group',
    },
    {
      key: 'installments',
      title: 'Trả góp',
      icon: mdiCreditCardOutline,
      show: active.value.type !== 'family_group',
    },
    {
      key: 'children',
      title: 'Bé nhà mình',
      icon: mdiBabyFaceOutline,
      show: true,
    },
    {
      key: 'savings',
      title: 'Tiết kiệm',
      icon: mdiPiggyBankOutline,
      show: active.value.type !== 'family_group',
    },
    {
      key: 'debts',
      title: 'Sổ nợ riêng',
      icon: mdiNotebookOutline,
      show: active.value.type === 'personal',
    },
    {
      key: 'activities',
      title: 'Lên kèo',
      icon: mdiCalendarMultipleCheck,
      show: active.value.type === 'family_group',
    },
    {
      key: 'kitchen',
      title: 'Căn bếp',
      icon: mdiSilverwareForkKnife,
      show: false,
    },
    {
      key: 'contacts',
      title: 'Sổ tay',
      icon: mdiNotebookOutline,
      show: active.value.type === 'household',
    },
    {
      key: 'trips',
      title: 'Chuyến đi',
      icon: mdiBagSuitcaseOutline,
      show: active.value.type === 'household',
    },
    {
      key: 'items',
      title: 'Tìm đồ',
      icon: mdiMagnify,
      show: active.value.type === 'household',
    },
    {
      key: 'countdowns',
      title: 'Đếm ngược',
      icon: mdiTimerSand,
      show: active.value.type === 'household',
    },
    { key: 'day', title: 'Xem ngày', icon: mdiCalendarSearch, show: true },
    {
      key: 'zodiac',
      title: 'Xem tử vi',
      icon: mdiStarFourPointsOutline,
      show: true,
    },
    {
      key: 'tools',
      title: 'Đổi âm dương',
      icon: mdiSwapHorizontal,
      show: true,
    },
    {
      key: 'calculator',
      title: 'Tính toán',
      icon: mdiCalculatorVariantOutline,
      show: true,
    },
  ].filter((action) => action.show),
)
function openQuick(key: string) {
  if (key === 'day' || key === 'zodiac' || key === 'tools') shortcut(key)
  else go(key)
}
function shortcut(key: string) {
  if (key === 'tools') {
    go('tools')
    return
  }
  selected.value = now.value
  lookupDate.value = now.value
  go('month')
  changeView(key === 'day' ? 'day' : 'zodiac')
}
function closeScope() {
  if (scopeMenu.value) scopeMenu.value.open = false
}

const account = useAccount()
const active = computed(() => account.profile!.active)
const familyCalendarKey = `nhaminh.calendar.family.${account.profile!.user.id}.${active.value.type}.${active.value.id}`
const includeFamily = ref(active.value.type === 'household')
try { if (localStorage.getItem(familyCalendarKey) === 'household') includeFamily.value = false } catch { /* Use the default combined view. */ }
watch(includeFamily, value => { try { localStorage.setItem(familyCalendarKey, value ? 'combined' : 'household') } catch { /* Keep the preference for this visit. */ } })
const lunarReminder = useLunarReminder(account.profile!.user.id)
const label = computed(
  () => scopes[active.value.type] + ' · ' + active.value.name,
)
const scopeIcons = {
  personal: mdiAccountOutline,
  household: mdiHomeOutline,
  family_group: mdiAccountGroupOutline,
}
const spaceGroups = computed(() =>
  (Object.keys(scopes) as (keyof typeof scopes)[])
    .map((type) => ({
      type,
      title: scopes[type],
      spaces: account.profile!.spaces.filter((s) => s.type === type),
    }))
    .filter((g) => g.spaces.length),
)
const writable = computed(() => active.value.role !== 'viewer')
const now = ref(today()),
  selected = ref(now.value),
  tab = ref('home')
const lunarReminderDue = computed(() => lunarReminder.due(now.value))
const lookupDate = ref(selected.value)
watch(selected, (day) => (lookupDate.value = day))
const reminderClock = ref(new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Ho_Chi_Minh', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date()))
function refreshReminderClock() {
  now.value = today()
  reminderClock.value = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Ho_Chi_Minh', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date())
}
const timer = setInterval(refreshReminderClock, 60000)
const refreshOnVisible = () => { if (!document.hidden) refreshReminderClock() }
window.addEventListener('focus', refreshReminderClock)
document.addEventListener('visibilitychange', refreshOnVisible)
onUnmounted(() => {
  clearInterval(timer)
  window.removeEventListener('focus', refreshReminderClock)
  document.removeEventListener('visibilitychange', refreshOnVisible)
})
const showDay = ref(false)
const holidaySettings = ref(false)
const registryModule = ref<import('../tools/config').Module>()
const registryVisit = ref(0)
useShellHistory(
  { tab, view, selected, showDay, registryModule },
  active.value.type,
  Object.keys(titles),
  () => {
    registryVisit.value++
  },
)
const activeNavigation = computed(() =>
  tab.value === 'registry'
    ? 'registry:' +
      (registryModule.value ??
        (active.value.type === 'personal'
          ? 'bills'
          : active.value.type === 'family_group'
            ? 'people'
            : 'assets'))
    : ['profile', 'password'].includes(tab.value)
      ? 'account'
      : tab.value,
)
const month = computed(() => monthDays(selected.value))

const viewing = computed(() => tab.value === 'month')
const { rows, loading, error, load, path, mark } = useEvents(
  () => (viewing.value ? month.value[0].day : plus(now.value, -7)),
  () => (viewing.value ? month.value.at(-1)!.day : plus(now.value, 30)),
  () => includeFamily.value,
)
const eventsByDate = computed(() => {
  const grouped = new Map<string, typeof rows.value>()
  for (const row of rows.value) {
    const day = grouped.get(row.date) ?? []
    day.push(row)
    grouped.set(row.date, day)
  }
  return grouped
})
function dayEvents(date: string) {
  return eventsByDate.value.get(date) ?? []
}
function eventKind(title: string) {
  const normalized = title
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
  if (/\b(sinh nhat|birthday)\b/.test(normalized)) return 'birthday'
  if (/\b(gio|tuong niem|memorial)\b/.test(normalized)) return 'memorial'
  if (/\b(ky niem|cuoi|anniversary|wedding)\b/.test(normalized))
    return 'anniversary'
  return 'event'
}
function eventIcon(title: string) {
  const kind = eventKind(title)
  if (kind === 'birthday') return mdiCakeVariantOutline
  if (kind === 'memorial') return mdiCandle
  if (kind === 'anniversary') return mdiHeartOutline
  return mdiCalendarCheckOutline
}
function dayLabel(date: string, holidayName: string) {
  const events = dayEvents(date)
  return [
    viDate(date),
    holidayName,
    events.length
      ? `${events.length} sự kiện: ${events.map((row) => row.event.title + (row.event.aggregated ? ' · ' + row.event.source_name : '')).join(', ')}`
      : '',
  ]
    .filter(Boolean)
    .join('. ')
}
const inbox = useInbox(path.value.replace('/events', '/notifications'))
const childNotices = useChildNotices()
const emitListen = defineEmits<{ listen: [] }>()
const childNoticeId = defineModel<number>('childNoticeId')
const ChildNoticeDialog = defineAsyncComponent(() => import('../reminders/ChildNoticeDialog.vue'))
onUnmounted(() => { childNoticeId.value = undefined })
const refreshLunarCalendar = () => load()
window.addEventListener('nhaminh:lunar-updated', refreshLunarCalendar)
onUnmounted(() => window.removeEventListener('nhaminh:lunar-updated', refreshLunarCalendar))
watch([loading, now], () => {
  if (!loading.value) inbox.sync()
})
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
      (o.remind !== now.value || reminderClock.value >= (o.event.reminder_time ?? '08:00')) &&
      (o.date >= plus(now.value, -7) || o.remind === now.value),
  ),
)
const weatherSummary = ref('')
watch(tab, () => { weatherSummary.value = '' })
const briefItems = computed(() => {
  const items = new Map<string, (typeof rows.value)[number]>()
  for (const item of [...dayEvents(now.value), ...reminders.value]) {
    if (!item.done) items.set(item.event.id + ':' + item.date, item)
  }
  return [...items.values()]
})
const showAllBrief = ref(false)
watch(now, () => { showAllBrief.value = false })
const editing = ref<Item>(),
  editor = ref(false)
const scopeMenu = ref<HTMLDetailsElement>()
const switchingSpace = ref(false)
const switchingSpaceName = ref('')
async function switchSpace(type: string, id: number) {
  if (scopeMenu.value) scopeMenu.value.open = false
  if (
    account.busy ||
    (active.value.type === type && active.value.id === id)
  )
    return
  switchingSpaceName.value =
    account.profile!.spaces.find((space) => space.type === type && space.id === id)
      ?.name ?? scopes[type as keyof typeof scopes]
  switchingSpace.value = true
  try {
    await account.run(() => account.select(type, id))
  } finally {
    switchingSpace.value = false
    switchingSpaceName.value = ''
  }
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
  if (item?.aggregated) return
  editing.value = item
  editor.value = true
}
function close() {
  editor.value = false
}
function saved(date: string) {
  const sameMonth =
    viewing.value && selected.value.slice(0, 7) === date.slice(0, 7)
  close()
  pick(date)
  if (sameMonth) load()
}
function changeView(key: keyof typeof views) {
  view.value = key
  showDay.value = false
}
function go(key: string) {
  converterOpen.value = false
  memorySelection.value = undefined
  account.notice = account.error = ''
  if (key === 'add') {
    if (!viewing.value || view.value === 'zodiac') selected.value = now.value
    open()
    return
  }
  showDay.value = false
  view.value = 'month'
  if (key.startsWith('registry:')) {
    registryVisit.value++
    registryModule.value = key.split(':')[1] as import('../tools/config').Module
    tab.value = 'registry'
  } else {
    if (key === 'registry') {
      registryModule.value = undefined
      registryVisit.value++
    }
    tab.value = key
  }
  if (key === 'inbox' && !inbox.busy.value) { inbox.sync(); childNotices.sync() }
  if (key === 'home' && !loading.value) load()
  window.scrollTo(0, 0)
}
function openPushInbox(event: MessageEvent) {
  if (event.data?.type === 'OPEN_INBOX') go('inbox')
}
navigator.serviceWorker?.addEventListener('message', openPushInbox)
onUnmounted(() => navigator.serviceWorker?.removeEventListener('message', openPushInbox))
</script>
<template>
  <div class="calendar-shell" :class="{ collapsed }">
    <DateConverter v-if="converterOpen" :initial="selected" @close="converterOpen = false" @pick="converterOpen = false; pick($event)" />
    <ChildNoticeDialog v-if="childNoticeId" :key="childNoticeId" :id="childNoticeId"
      @close="childNoticeId = undefined" @read="childNotices.refreshAfterRead()" />
    <div
      v-if="switchingSpace"
      class="space-loading-overlay"
      role="status"
      aria-live="polite"
      aria-busy="true"
    >
      <div class="space-loading-card">
        <VProgressCircular indeterminate color="primary" :size="42" :width="4" />
        <strong>Đang chuyển không gian</strong>
        <span>{{ switchingSpaceName }}</span>
      </div>
    </div>
    <SideNavigation
      :space="active"
      :active-navigation="activeNavigation"
      :current-tab="tab"
      :collapsed="collapsed"
      :can-add="
        writable && !(view === 'day' && (lookupDate < min || lookupDate > max))
      "
      @navigate="go"
      @toggle="toggleSidebar"
    />
    <header class="topbar">
      <button
        class="menu-toggle"
        aria-controls="side-navigation"
        :aria-label="collapsed ? 'Mở rộng menu' : 'Thu gọn menu'"
        :aria-expanded="!collapsed"
        @click="toggleSidebar"
      >
        <v-icon :icon="mdiMenu" />
      </button>
      <v-icon class="mobile-logo" :icon="mdiHomeHeart" size="29" />
      <details
        ref="scopeMenu"
        class="switcher"
        v-click-outside="closeScope"
        @keydown.esc="closeScope"
      >
        <summary>
          <div>
            <strong>{{ label }}</strong><small>{{
              active.type === 'personal' ? 'Riêng tư' : roles[active.role]
            }}</small>
          </div>
          <v-icon :icon="mdiChevronDown" size="18" />
        </summary>

        <div class="popup scope-options">
          <div class="scope-popup-heading">
            <strong>Chọn không gian</strong>
            <p>Chuyện riêng, chuyện nhà, chuyện cả họ.</p>
          </div>
          <div
            v-for="group in spaceGroups"
            :key="group.type"
            class="scope-group"
            role="group"
            :aria-label="group.title"
          >
            <p class="scope-group-label">{{ group.title }}</p>
            <button
              v-for="s in group.spaces"
              :key="s.type + s.id"
              type="button"
              class="scope-option"
              :class="s.type"
              :aria-label="scopes[s.type] + ' · ' + s.name"
              :aria-pressed="active.type === s.type && active.id === s.id"
              :disabled="account.busy"
              @click="switchSpace(s.type, s.id)"
            >
              <span class="scope-option-icon" aria-hidden="true"
                ><v-icon :icon="scopeIcons[s.type]" size="21"
              /></span>
              <span class="scope-option-copy"
                ><strong>{{ s.name }}</strong
                ><small>{{
                  s.type === 'personal'
                    ? 'Chỉ mình bạn'
                    : s.role === 'owner'
                      ? s.type === 'household'
                        ? 'Quản lý hộ'
                        : 'Quản lý nhóm'
                      : roles[s.role]
                }}</small></span
              >
              <span
                class="scope-selected"
                v-if="active.type === s.type && active.id === s.id"
                aria-hidden="true"
                ><v-icon :icon="mdiCheck" size="14"
              /></span>
            </button>
          </div>
          <p class="scope-popup-footnote">
            Mỗi không gian có dữ liệu và quyền riêng.
          </p>
        </div>
      </details>
      <button
        class="notice-bell"
        aria-label="Thông báo"
        title="Thông báo"
        @click="go('inbox')"
      >
        <v-icon :icon="mdiBellOutline" /><span v-if="inbox.unread.value + childNotices.unread.value">{{
          Math.min(99, inbox.unread.value + childNotices.unread.value)
        }}</span>
      </button>
      <UserMenu @navigate="go" @holidays="holidaySettings = true" />
    </header>
    <div class="workspace">
      <div class="page-heading">
        <div>
          <h1>
            {{
              tab === 'account' && active.type === 'family_group'
                ? 'Thành viên & tài khoản'
                : titles[tab]
            }}
          </h1>
          <p v-if="tab === 'home'">
            Xin chào, <strong>{{ account.profile!.user.name }}</strong>!
          </p>
        </div>
        <HolidayEffects v-model="holidaySettings" :date="now" :user-id="account.profile!.user.id" />
        <v-btn
          v-if="writable && tab === 'home'"
          color="primary"
          :prepend-icon="mdiCalendarPlus"
          @click="go('add')"
          >Thêm sự kiện</v-btn
        >
      </div>
      <div v-if="active.type === 'household' && viewing && view === 'month'" class="calendar-source-filter">
        <v-select v-model="includeFamily" label="Lịch hiển thị" :items="[{ title: 'Hộ + đại gia đình', value: true }, { title: 'Chỉ hộ gia đình', value: false }]" density="compact" hide-details="auto" />
      </div>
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
      <p
        v-if="loading && (tab === 'home' || (viewing && view === 'month'))"
        role="status"
      >
        Đang tải lịch…
      </p>
      <v-alert
        v-if="error && (tab === 'home' || (viewing && view === 'month'))"
        type="error"
        >{{ error }} <v-btn @click="load">Thử lại</v-btn></v-alert
      >
      <template v-if="tab === 'home'">
        <HomeLayout :desktop="mdAndUp" :storage-key="`nhaminh.layout.${account.profile!.user.id}.${active.type}.${active.id}`">
          <template #filter>
            <div v-if="active.type === 'household'" class="calendar-source-filter">
              <v-select v-model="includeFamily" label="Lịch hiển thị" :items="[{ title: 'Hộ + đại gia đình', value: true }, { title: 'Chỉ hộ gia đình', value: false }]" density="compact" hide-details="auto" />
            </div>
          </template>
          <template #brief="{ weatherVisible }">
            <details class="morning-brief" :key="now" :open="reminderClock < '12:00'">
              <summary>
                <span>☀️ {{ reminderClock < '12:00' ? 'Bản tin buổi sáng' : 'Tóm tắt hôm nay' }} · {{ viDate(now).slice(0,5) }}</span>
                <v-icon :icon="mdiChevronDown" size="20" />
              </summary>
              <p v-if="weatherVisible && weatherSummary">{{ weatherSummary }}</p>
              <p v-if="loading">Đang cập nhật lịch…</p>
              <p v-else-if="error">Chưa tải được lịch.</p>
              <template v-else>
                <p>{{ dayEvents(now).filter(o => !o.done).length }} sự kiện còn lại hôm nay · {{ reminders.length }} lời nhắc đến hạn</p>
                <button v-for="item in briefItems.slice(0,showAllBrief ? undefined : 3)" :key="item.event.id + ':' + item.date" type="button" @click="pick(item.date)">
                  <b>{{ viDate(item.date).slice(0,5) }}</b>
                  <span>{{ item.event.title }}<small v-if="item.event.aggregated"> · {{ item.event.source_name }}</small></span>
                </button>
                <button v-if="briefItems.length > 3" type="button" @click="showAllBrief = !showAllBrief">{{ showAllBrief ? 'Thu gọn' : 'Xem thêm ' + (briefItems.length - 3) + ' mục' }}</button>
              </template>
            </details>
          </template>
          <template #today>
            <MiniCalendar v-if="mdAndUp" :now="now" @pick="pick" />
            <section v-else class="sunrise">
              <p>HÔM NAY · {{ weekday(now) }}</p>
              <h2>
                {{ Number(now.slice(8)) }} tháng {{ Number(now.slice(5, 7)) }},
                {{ now.slice(0, 4) }}
              </h2>
              <p>Âm lịch · {{ lunarLabel(now) }}</p>
              <strong v-if="holiday(now)">{{ holiday(now) }}</strong>
              <div class="actions">
                <v-btn rounded="xl" @click="go('month')">Xem lịch tháng</v-btn>
              </div>
            </section>
          </template>
          <template #lunar>
            <v-alert
              v-if="lunarReminderDue"
              class="lunar-reminder-alert"
              type="info"
              variant="tonal"
              :icon="mdiCandle"
            >
              <strong>Chuẩn bị {{ lunarReminderDue.label.toLowerCase() }}</strong>
              <div>
                Đến ngày {{ viDate(lunarReminderDue.date) }}. Nhắc mua đồ thắp hương.
              </div>
              <v-btn class="mt-2" size="small" variant="text" @click="shortcut('day')">
                Xem tờ lịch
              </v-btn>
            </v-alert>
          </template>
          <template #agenda>
            <div class="panels agenda-panels">
              <section>
                <h2>
                  <v-icon :icon="mdiBellOutline" /> Cần nhớ
                  <span class="count">{{ reminders.length }}</span>
                </h2>
                <p v-if="!loading && !error && !reminders.length">
                  Chưa có lời nhắc đến hạn.
                </p>
                <article v-for="o in reminders" :key="o.event.id + o.date">
                  <strong>{{ o.event.title }}</strong>
                  <small v-if="o.event.aggregated" class="calendar-source-tag">{{ o.event.source_name }}</small>
                  <p>{{ viDate(o.date) }}</p>
                  <div class="actions">
                    <v-btn
                      size="small"
                      color="primary"
                      :prepend-icon="mdiCheckCircleOutline"
                      class="event-action-complete"
                      @click="mark(o.event.id, o.date, 'done', o.event)"
                      >Hoàn thành</v-btn
                    >
                    <v-btn
                      v-if="plus(o.date, 30) > now"
                      size="small"
                      variant="tonal"
                      @click="mark(o.event.id, o.date, 'snooze', o.event)"
                      >Để mai</v-btn
                    >
                  </div>
                </article>
              </section>
              <section>
                <h2>
                  <v-icon :icon="mdiCalendarCheckOutline" /> 30 ngày tới
                  <span class="count">{{ upcoming.length }}</span>
                </h2>
                <p v-if="!loading && !error && !upcoming.length">
                  Lịch đang trống. Thêm một ngày đáng nhớ nhé!
                </p>
                <button
                  v-for="o in upcoming"
                  :key="o.event.id + o.date"
                  class="agenda"
                  @click="pick(o.date)"
                >
                  <b>{{ viDate(o.date).slice(0, 5) }}</b><span>{{ o.event.title }}<small v-if="o.event.aggregated" class="calendar-source-tag">{{ o.event.source_name }}</small></span>
                </button>
              </section>
            </div>
          </template>
          <template #birthdays><BirthdayCard :day="now" /></template>
          <template #month>
            <details class="home-month-panel" :open="mdAndUp">
              <summary>Lịch tháng âm dương <v-icon :icon="mdiChevronDown" size="18" /></summary>
              <MiniCalendar class="home-month-calendar" :now="now" month-view @pick="pick" />
            </details>
          </template>
          <template #memories><MemoriesCard :day="now" @open="openMemory" /></template>
          <template #weather><WeatherCard @summary="weatherSummary = $event" /></template>
          <template #shortcuts>
            <HomeShortcuts :options="quickActions" :preference-key="`nhaminh.home.shortcuts.${account.profile!.user.id}.${active.type}`" @open="openQuick" />
          </template>
        </HomeLayout>
      </template>
      <ActivitiesView
        v-else-if="tab === 'activities' && active.type === 'family_group'"
      />
      <KitchenView
        v-else-if="tab === 'kitchen' && active.type === 'household'"
      />
      <ReadinessView v-else-if="tab === 'readiness'" />
      <FamilyPosts v-else-if="tab === 'posts'" />
      <DocumentView v-else-if="tab === 'documents' && active.type !== 'family_group'" />
      <ChildrenView
        v-else-if="tab === 'children'"
        :initial-selection="memorySelection"
      />
      <InstallmentsView
        v-else-if="tab === 'installments' && active.type !== 'family_group'"
        @finance="go('finance')"
      />
      <DebtView
        v-else-if="tab === 'debts' && active.type === 'personal'"
        @finance="go('finance')"
      />
      <SavingsView
        v-else-if="tab === 'savings' && active.type !== 'family_group'"
        @finance="go('finance')"
      />
      <CountdownView
        v-else-if="tab === 'countdowns' && active.type === 'household'"
      />
      <TripView v-else-if="tab === 'trips' && active.type === 'household'" />
      <ContactsView
        v-else-if="tab === 'contacts' && active.type === 'household'"
      />
      <ItemsView v-else-if="tab === 'items' && active.type === 'household'" />
      <ToolsView
        v-else-if="tab === 'registry'"
        :key="registryVisit"
        :initial-module="registryModule"
        @module-change="registryModule = $event"
      />
      <Calculators v-else-if="tab === 'calculator'" />
      <BookView
        v-else-if="tab === 'finance' && active.type !== 'family_group'"
        :space="label"
      />
      <NoticePanel v-else-if="tab === 'inbox'" :inbox="inbox" :child-notices="childNotices" @pick="pick" @child="childNoticeId = $event" />
      <DayView
        v-else-if="viewing && view === 'day'"
        v-model:date="lookupDate"
        @pick="pick"
      />
      <ZodiacView v-else-if="viewing && view === 'zodiac'" @pick="pick" />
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
              :aria-label="dayLabel(d.day, d.holiday)"
              :aria-pressed="selected === d.day"
              :class="{
                today: d.day === now,
                festival: d.holiday,
              }"
              @click="pick(d.day)"
            >
              <b>{{ d.number }}</b><small>{{ d.small }}</small>
              <span
                v-if="dayEvents(d.day).length"
                class="calendar-event-icons"
                aria-hidden="true"
              >
                <span
                  v-for="event in dayEvents(d.day).slice(0, 2)"
                  :key="event.event.id"
                  class="calendar-event-icon"
                  :class="'calendar-event-icon--' + eventKind(event.event.title)"
                >
                  <v-icon :icon="eventIcon(event.event.title)" size="12" />
                </span>
                <span v-if="dayEvents(d.day).length > 2" class="event-count">
                  +{{ dayEvents(d.day).length - 2 }}
                </span>
              </span>
            </button>
          </div>
          <p class="legend">Số nhỏ là ngày âm · N là tháng nhuận</p>
          <div class="calendar-legend" aria-label="Chú giải lịch">
            <span><i class="holiday-marker">◆</i> Ngày lễ</span>
            <span
              ><v-icon :icon="mdiCakeVariantOutline" size="14" /> Sinh nhật</span
            ><span
              ><v-icon :icon="mdiCalendarCheckOutline" size="14" /> Sự kiện</span
            >
          </div>
          <div class="actions">
            <v-btn variant="tonal" @click="pick(now)">Hôm nay</v-btn
            ><v-btn variant="text" @click="converterOpen = true"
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
          <details class="calendar-knowledge">
            <summary>🌙 Tháng âm và ngày lễ sắp tới</summary>
            <CalendarFacts :date="selected" @pick="pick" />
          </details>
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
            <small v-if="o.event.aggregated" class="calendar-source-tag">{{ o.event.source_name }}</small>
            <p>{{ repeats[o.event.recurrence] }}</p>
            <p v-if="o.remind">
              {{ o.done ? 'Đã hoàn thành' : 'Nhắc ngày ' + viDate(o.remind) + ' · ' + (o.event.reminder_time ?? '08:00') }}
              <span v-if="!o.done && o.event.reminder_repeat_days"> · Nhắc lại mỗi {{ o.event.reminder_repeat_days }} ngày</span>
            </p>
            <div class="actions">
              <v-btn
                v-if="o.remind"
                size="small"
                variant="tonal"
                :color="o.done ? 'secondary' : 'success'"
                :prepend-icon="mdiCheckCircleOutline"
                class="event-action-complete"
                @click="mark(o.event.id, o.date, o.done ? 'reset' : 'done', o.event)"
                >{{ o.done ? 'Mở lại' : 'Hoàn thành' }}</v-btn
              >
              <v-btn v-if="o.event.editable" size="small" variant="tonal" color="primary" :prepend-icon="mdiPencilOutline" class="event-action-edit" @click="open(o.event)"
                >Sửa</v-btn
              >
              <v-btn v-if="o.event.aggregated && o.event.source_space_id" size="small" variant="tonal" color="primary" :disabled="switchingSpace || account.busy" @click="switchSpace('family_group', o.event.source_space_id)">Mở lịch gốc</v-btn>
            </div>
          </article>
        </section>
      </div>
      <UtilityHub
        v-else-if="tab === 'tools'"
        @listen="emitListen('listen')"
        @convert="converterOpen = true"
        :scope="active.type"
        @navigate="go"
      />
      <div v-else-if="tab === 'profile'" class="settings"><ProfileForm /></div>
      <div v-else-if="tab === 'password'" class="settings"><AccountForm /></div>
      <div v-else class="account-management">
        <Spaces><AccountForm invite-only /></Spaces>
      </div>
      <v-dialog
        v-model="editor"
        class="event-dialog"
        attach=".v-application"
        aria-label="Sự kiện"
      >
        <Editor
          v-if="editor"
          :day="view === 'day' ? lookupDate : selected"
          :event="editing"
          :path="path"
          :space="label"
          @close="close"
          @saved="saved"
        />
      </v-dialog>
    </div>
  </div>
</template>
