<script setup lang="ts">
import { computed } from 'vue'
import { viDate } from '../dates'
import { calendarContext } from './knowledge'
const props = defineProps<{ date: string }>()
defineEmits<{ pick: [date: string] }>()
const context = computed(() => calendarContext(props.date))
</script>
<template>
  <div v-if="context" class="calendar-facts">
    <div class="almanac-fact-grid">
      <article>
        <span aria-hidden="true">🌙</span>
        <h3>
          Tháng {{ context.month }}{{ context.isLeap ? ' nhuận' : '' }} âm lịch
        </h3>
        <p>
          Tháng này có {{ context.monthDays }} ngày. Ngày đang xem là ngày
          {{ context.date }}, còn {{ context.remaining }} ngày sau ngày này.
        </p>
        <small>{{ viDate(context.start) }} – {{ viDate(context.end) }}</small>
      </article>
      <article>
        <span aria-hidden="true">📖</span>
        <h3>Đọc lịch âm dương</h3>
        <p>
          Ngày âm được đánh số từ 1 đến 29 hoặc 30. Tháng nhuận lặp lại số
          tháng, nên khi đặt giỗ hoặc nhắc việc hằng năm cần chọn đúng tháng
          thường/nhuận.
        </p>
        <small>Mốc ngày theo Việt Nam · UTC+7</small>
      </article>
    </div>
    <h3>🎊 Ngày lễ trong 60 ngày tới</h3>
    <div v-if="context.upcoming.length" class="observance-list">
      <button
        v-for="h in context.upcoming"
        :key="h.date"
        @click="$emit('pick', h.date)"
      >
        <strong>{{ h.name }}</strong
        ><span
          >{{ viDate(h.date) }} ·
          {{
            h.after === 0 ? 'Đúng ngày đang xem' : 'Sau ' + h.after + ' ngày'
          }}</span
        >
      </button>
    </div>
    <p v-else>
      Không có ngày lễ trong danh mục hiện tại ở 60 ngày từ ngày đang xem{{
        date.slice(0, 4) === '2099'
          ? ' hoặc trước khi hết phạm vi năm 2099'
          : ''
      }}.
    </p>
    <small
      >Hiện tối đa 4 ngày từ danh mục lễ phổ biến, không phải lịch nghỉ bù chính
      thức.</small
    >
  </div>
</template>
