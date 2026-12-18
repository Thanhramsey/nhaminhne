<script setup lang="ts">
import DateField from '../DateField.vue'
import CalendarFacts from './CalendarFacts.vue'
import { termNotes } from './knowledge'
import { computed, ref, watch } from 'vue'
import type { MonthBasis } from 'vietnamese-lunar'
import { api, useAccount } from '../../account/store'
import { lunar, lunarLabel, viDate, weekday, today } from '../dates'
import { readDay, hourRange, matches } from './calculate'
import { purposes } from './culture'
import { nextLunarObservance, useLunarReminder } from '../lunarObservances'
import { useVietnamToday } from '../useVietnamToday'
const date = defineModel<string>('date', { required: true })
const emit = defineEmits<{ pick: [date: string] }>()
const account = useAccount()
const sheetMode = ref(true)
const reminder = useLunarReminder(account.profile!.user.id)
const vietnamToday = useVietnamToday()
const nextObservance = computed(() => nextLunarObservance(vietnamToday.value))
const reminderDue = computed(() => reminder.due(vietnamToday.value))
const reminderDays = Array.from({ length: 31 }, (_, value) => ({
  value,
  title: value === 0 ? 'Đúng ngày' : `Trước ${value} ngày`,
}))
const reminderHours = Array.from({ length: 96 }, (_, i) => {
  const value = `${String(Math.floor(i / 4)).padStart(2, '0')}:${String(i % 4 * 15).padStart(2, '0')}`
  return { value, title: value }
})
function setReminderEnabled(value: unknown) {
  if (typeof value === 'boolean') reminder.update({ enabled: value })
}
function setReminderDays(value: unknown) {
  const daysBefore = Number(value)
  if (Number.isInteger(daysBefore)) reminder.update({ daysBefore })
}

const basis = ref<MonthBasis>(account.profile!.user.calendar_basis)
const info = computed(() => readDay(date.value, basis.value))
const groups = [
  ['hoang-dao', 'Giờ hoàng đạo'],
  ['hac-dao', 'Giờ hắc đạo'],
] as const
const purpose = ref(0)
const filter = ref({ ...purposes[0] })
watch(purpose, (i) => (filter.value = { ...purposes[i] }))
const choices = computed(() =>
  matches(
    date.value,
    basis.value,
    filter.value.weekend,
    filter.value.from,
    filter.value.until,
  ),
)
const times = Array.from({ length: 12 }, (_, i) => 2 * i + 1).map((value) => ({
  value,
  title: value + 'h',
}))
async function save() {
  const value = basis.value
  await account.run(async () => {
    await api.put('/me/calendar-basis', { calendar_basis: value })
    if (account.profile) account.profile.user.calendar_basis = value
  }, 'Đã lưu cách tính ngày cho tài khoản của bạn.')
}
function choose(d: string) {
  date.value = d
  window.scrollTo(0, 0)
}
</script>
<template>
  <div class="almanac-view almanac">
    <div class="toolbar almanac-view-toolbar">
      <h2>☀️ Xem ngày</h2>
      <div class="actions">
        <v-btn variant="tonal" @click="choose(today())">Hôm nay</v-btn>
        <v-btn variant="text" @click="sheetMode = !sheetMode">
          {{ sheetMode ? 'Xem giao diện cũ' : 'Xem tờ lịch' }}
        </v-btn>
      </div>
    </div>
    <DateField v-model="date" label="Ngày cần xem" />
    <template v-if="info && sheetMode">
      <article class="calendar-sheet" aria-label="Tờ lịch âm dương">
        <header class="calendar-sheet-header">
          THÁNG {{ Number(date.slice(5, 7)) }} NĂM {{ date.slice(0, 4) }}
        </header>
        <div class="calendar-sheet-main">
          <strong class="calendar-sheet-solar-day">{{ Number(date.slice(8)) }}</strong>
          <h3>{{ weekday(date) }}</h3>
          <p class="calendar-sheet-solar-date">{{ viDate(date) }}</p>
        </div>
        <div class="calendar-sheet-lunar">
          <div class="calendar-sheet-lunar-day">
            <small>NGÀY ÂM LỊCH</small>
            <strong>{{ lunar(date).date }}</strong>
            <span>Tháng {{ lunar(date).month }}{{ lunar(date).isLeap ? ' nhuận' : '' }}</span>
          </div>
          <div class="calendar-sheet-lunar-facts">
            <p>Ngày {{ info.canChi.day.text }}</p>
            <p>Tháng {{ info.canChi.month.text }}</p>
            <p>Năm {{ info.canChi.year.text }}</p>
            <p>Tiết {{ info.solarTerm.current.name }}</p>
          </div>
        </div>
        <div class="calendar-sheet-star">
          <strong>
            {{ info.dayStar.category === 'hoang-dao' ? 'NGÀY HOÀNG ĐẠO' : info.dayStar.category === 'hac-dao' ? 'NGÀY HẮC ĐẠO' : 'TRA CỨU NGÀY' }}
          </strong>
          <span>{{ info.dayStar.star }} · {{ info.canChi.day.text }}</span>
        </div>
        <section class="calendar-sheet-hours">
          <h4>GIỜ HOÀNG ĐẠO</h4>
          <div>
            <span v-for="hour in info.hours.filter((item) => item.category === 'hoang-dao')" :key="hour.chi">
              <strong>{{ hour.chi }}</strong> {{ hourRange(hour) }}
            </span>
          </div>
        </section>
        <footer>
          Thông tin lịch theo vietnamese-lunar · UTC+7. Quan niệm ngày giờ mang tính tham khảo, không dự báo kết quả.
        </footer>
      </article>
      <div class="actions">
        <v-btn variant="tonal" @click="emit('pick', date)">Mở trong lịch</v-btn>
      </div>
    </template>
    <p v-else-if="!info" role="alert">Chọn ngày hợp lệ từ năm 2000 đến 2099.</p>
    <div v-else class="panels almanac legacy-day-view">
      <section class="editor">
        <template v-if="info">
        <div class="reading">
          <p>{{ weekday(date) }} · {{ viDate(date) }}</p>
          <h2>🌙 {{ lunarLabel(date) }} âm lịch</h2>
          <p>
            Ngày {{ info.canChi.day.text }} · Tháng
            {{ info.canChi.month.text }} · Năm {{ info.canChi.year.text }}
          </p>
        </div>
        <p>
          <strong>Tiết {{ info.solarTerm.current.name }}</strong> ·
          {{ info.solarTerm.next.name }} từ khoảng
          {{ info.solarTerm.next.startLocal.day }}/{{
            info.solarTerm.next.startLocal.month
          }}
        </p>
        <p class="note">
          🧭 Tiết khí theo chuyển động Mặt Trời. Tháng âm lịch theo chu kỳ Mặt
          Trăng. Hai cách chia tháng có thể cho cách gọi ngày khác nhau, hãy xem
          phương pháp bên dưới.
        </p>
        <div class="term-explainer">
          <h3>☀️ {{ info.solarTerm.current.name }}</h3>
          <p>{{ termNotes[info.solarTerm.current.name] }}</p>
          <p>
            Khoảng {{ info.solarTerm.next.daysUntil }} ngày nữa tới tiết
            {{ info.solarTerm.next.name }}. Tên tiết phản ánh cách gọi mùa
            truyền thống, không dự báo thời tiết tại nơi bạn sống.
          </p>
        </div>
        <h3>
          {{
            info.dayStar.category === 'hoang-dao'
              ? 'Ngày hoàng đạo'
              : info.dayStar.category === 'hac-dao'
                ? 'Ngày hắc đạo'
                : 'Chưa có dữ liệu'
          }}
          · {{ info.dayStar.star }}
        </h3>
        <div
          v-for="[category, name] in groups"
          :key="category"
          class="hour-set"
        >
          <strong>{{ name }}</strong>
          <div class="hour-grid">
            <span
              v-for="h in info.hours.filter((h) => h.category === category)"
              :key="h.chi"
              >{{ h.chi }} <small>{{ hourRange(h) }}</small></span
            >
          </div>
        </div>
        <v-btn variant="tonal" class="mt-4" @click="emit('pick', date)"
          >Mở trong lịch</v-btn
        >
      </template>
      </section>
      <section class="editor">
      <h2>Tìm ngày theo mục đích</h2>
      <p class="note">
        Mỗi mục đích gợi ý một khung giờ tiện sắp xếp. Bạn có thể đổi bộ lọc.
        Chưa có dữ liệu luận riêng cho từng việc.
      </p>
      <v-select
        v-model="purpose"
        label="Mục đích"
        :items="purposes.map((p, value) => ({ value, title: p.name }))"
      />
      <div class="time-filter">
        <v-select
          label="Từ giờ"
          v-model="filter.from"
          :items="times.slice(0, -1)"
        />
        <v-select
          label="Đến giờ"
          v-model="filter.until"
          :items="times.slice(1)"
        />
      </div>
      <label
        ><input v-model="filter.weekend" type="checkbox" /> Chỉ thứ Bảy và Chủ
        nhật</label
      >
      <p class="note">
        Lọc tối đa 30 ngày từ ngày đã chọn. Chỉ hiện ngày hoàng đạo có giờ hoàng
        đạo nằm trọn trong khoảng trên. Đây là quan niệm dân gian, không bảo đảm
        may mắn.
      </p>
      <p v-if="filter.from >= filter.until">
        Giờ kết thúc phải sau giờ bắt đầu.
      </p>
      <template v-else-if="info">
        <div class="results">
          <button v-for="r in choices" :key="r.date" @click="choose(r.date)">
            <strong>{{ weekday(r.date) }} · {{ viDate(r.date) }}</strong
            ><small>{{ r.hours.map(hourRange).join(' · ') }}</small>
          </button>
        </div>
        <p v-if="!choices.length">
          Không có ngày phù hợp. Hãy thử khung giờ khác.
        </p>
      </template>
      <div v-if="info" class="day-cultural-data">
        <h3>📜 Quy ước dân gian của ngày</h3>
        <div class="almanac-fact-grid">
          <article>
            <h4>Nạp âm ngày</h4>
            <strong>{{ info.napAm }}</strong>
            <p>
              Hành {{ info.element }}. Đây là tên phân loại Can Chi của ngày,
              không phải mệnh năm sinh hay Nhật chủ.
            </p>
          </article>
          <article>
            <h4>Các nhóm địa chi</h4>
            <p>
              Tam hợp:
              {{
                [
                  info.canChi.day.text.split(' ')[1],
                  ...info.compatible.tamHop,
                ].join(' · ')
              }}
            </p>
            <p>
              Lục hợp: {{ info.compatible.lucHop }} · Lục xung:
              {{ info.clash.chi.join(' · ') }}
            </p>
            <small
              >Quy ước tra cứu của thư viện, không kết luận hợp/kỵ giữa con
              người.</small
            >
          </article>
        </div>
      </div>
      <h3>Phương pháp</h3>
      <v-select
        v-model="basis"
        label="Tính ngày theo"
        :items="[
          { title: 'Tháng tiết khí', value: 'solar-term' },
          { title: 'Tháng âm lịch', value: 'lunar-month' },
        ]"
      />
      <v-btn
        v-if="basis !== account.profile?.user.calendar_basis"
        variant="tonal"
        :disabled="account.busy"
        @click="save"
        >Lưu cách tính</v-btn
      >
      <details>
        <summary>Nguồn và giới hạn</summary>
        <p>
          vietnamese-lunar 2.3.0 · UTC+7. Tiết khí ước tính theo ngày chuyển
          tiết. Can Chi tháng theo lịch âm. Hệ Hiệp Kỷ dùng 12 thần, cách xác
          định đầu tháng có thể làm thay đổi phân loại ngày. Giờ theo chi ngày,
          Tý từ 23h đến 1h qua nửa đêm.
        </p>
        <p>
          <a
            href="https://www.hko.gov.hk/en/gts/time/24solarterms.htm"
            target="_blank"
            rel="noopener noreferrer"
            >Giải thích tiết khí · HKO</a
          >
          ·
          <a
            href="https://www.npmjs.com/package/vietnamese-lunar/v/2.3.0"
            target="_blank"
            rel="noopener noreferrer"
            >Nguồn quy ước và giấy phép MIT</a
          >
        </p>
      </details>
      </section>
    </div>
    <section class="lunar-reminder-settings">
      <div class="lunar-reminder-copy">
        <h3>Nhắc mua đồ thắp hương</h3>
        <p v-if="nextObservance">
          Kỳ gần nhất: {{ nextObservance.label }} · {{ viDate(nextObservance.date) }}.
          <span v-if="reminderDue">Đang trong thời gian nhắc.</span>
        </p>
        <p class="note">Nhắc trong app và Push khi đóng PWA, theo giờ Việt Nam. Thiết lập đồng bộ theo tài khoản; thiết bị cần bật thông báo ở mục Thông báo → Trên thiết bị này.</p>
        <p class="note">Đổi ngày/giờ nhắc sẽ đặt lại các lời nhắc mùng 1/rằm tự động của bạn.</p>
        <v-alert v-if="reminder.config.value.enabled && reminder.status.pushReady === false" type="warning" variant="tonal" class="my-3">Push nền chưa được kích hoạt đầy đủ trên máy chủ hoặc lịch chạy đang gián đoạn. Lời nhắc trong app vẫn hoạt động.</v-alert>
        <v-alert v-if="reminder.status.error" type="warning" variant="tonal" class="my-3">{{ reminder.status.error }} <v-btn variant="text" :disabled="reminder.status.loading || reminder.status.saving" @click="reminder.load()">Tải lại thiết lập</v-btn></v-alert>
      </div>
      <v-switch
        :model-value="reminder.config.value.enabled"
        label="Bật nhắc rằm và mùng 1"
        color="primary"
        hide-details
        :disabled="reminder.status.loading || reminder.status.saving"
        :loading="reminder.status.loading || reminder.status.saving"
        @update:model-value="setReminderEnabled"
      />
      <v-select
        :model-value="reminder.config.value.daysBefore"
        label="Nhắc trước"
        :items="reminderDays"
        :disabled="!reminder.config.value.enabled || reminder.status.loading || reminder.status.saving"
        hide-details
        @update:model-value="setReminderDays"
      />
      <v-select :model-value="reminder.config.value.reminderTime" label="Giờ nhắc (Việt Nam)" :items="reminderHours" :disabled="!reminder.config.value.enabled || reminder.status.loading || reminder.status.saving" hide-details @update:model-value="value => { if (typeof value === 'string') reminder.update({ reminderTime: value }) }" />
    </section>
    <CalendarFacts v-if="info" :date="date" @pick="choose" />
  </div>
</template>
