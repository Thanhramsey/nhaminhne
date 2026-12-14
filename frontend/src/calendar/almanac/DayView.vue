<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { MonthBasis } from 'vietnamese-lunar'
import { api, useAccount } from '../../account/store'
import { min, max, lunarLabel, viDate, weekday, today } from '../dates'
import { readDay, hourRange, matches } from './calculate'
import { purposes } from './culture'
const date = defineModel<string>('date', { required: true })
const emit = defineEmits<{ pick: [date: string] }>()
const account = useAccount()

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
const times = Array.from({ length: 12 }, (_, i) => 2 * i + 1)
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
  <div class="panels almanac">
    <section class="editor">
      <div class="toolbar">
        <h2>Xem ngày</h2>
        <v-btn variant="tonal" @click="choose(today())">Hôm nay</v-btn>
      </div>
      <label
        >Ngày cần xem<input
          v-model="date"
          type="date"
          :min="min"
          :max="max"
          required
      /></label>
      <template v-if="info">
        <div class="reading">
          <p>{{ weekday(date) }} · {{ viDate(date) }}</p>
          <h2>{{ lunarLabel(date) }} âm lịch</h2>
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
      <p v-else role="alert">Chọn ngày hợp lệ từ năm 2000 đến 2099.</p>
    </section>
    <section class="editor">
      <h2>Tìm ngày theo mục đích</h2>
      <p class="note">
        Mỗi mục đích gợi ý một khung giờ tiện sắp xếp. Bạn có thể đổi bộ lọc.
        Chưa có dữ liệu luận riêng cho từng việc.
      </p>
      <label
        >Mục đích<select v-model="purpose">
          <option v-for="(p, i) in purposes" :key="p.name" :value="i">
            {{ p.name }}
          </option>
        </select></label
      >
      <div class="time-filter">
        <label
          >Từ giờ<select v-model="filter.from">
            <option v-for="n in times.slice(0, -1)" :key="n" :value="n">
              {{ n }}h
            </option>
          </select></label
        >
        <label
          >Đến giờ<select v-model="filter.until">
            <option v-for="n in times.slice(1)" :key="n" :value="n">
              {{ n }}h
            </option>
          </select></label
        >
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
      <h3>Phương pháp</h3>
      <label
        >Tính ngày theo<select v-model="basis">
          <option value="solar-term">Tháng tiết khí</option>
          <option value="lunar-month">Tháng âm lịch</option>
        </select></label
      >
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
      </details>
    </section>
  </div>
</template>
