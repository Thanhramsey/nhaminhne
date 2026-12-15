<script setup lang="ts">
import { ref, computed } from 'vue'
import { calculate } from './calculate'
import { money } from '../finance/ledger'
const mode = ref('saving'),
  principal = ref('10000000'),
  rate = ref('6'),
  months = ref('12'),
  people = ref('3')
const result = computed(() =>
  calculate(principal.value, rate.value, months.value, people.value),
)
</script>
<template>
  <section class="tools-form">
    <h2>🧮 Bộ tính toán</h2>
    <v-select
      v-model="mode"
      label="Phép tính"
      :items="[
        { title: 'Tiết kiệm', value: 'saving' },
        { title: 'Vay trả góp', value: 'loan' },
        { title: 'Chi phí chuyến đi', value: 'trip' },
      ]"
    />
    <v-text-field v-model="principal" label="Số tiền (₫)" inputmode="numeric" />
    <v-text-field
      v-if="mode !== 'trip'"
      v-model="rate"
      label="Lãi suất năm (%)"
      inputmode="decimal"
    />
    <v-text-field
      v-if="mode !== 'trip'"
      v-model="months"
      label="Số tháng"
      inputmode="numeric"
    />
    <v-text-field
      v-else
      v-model="people"
      label="Số người"
      inputmode="numeric"
    />
    <template v-if="result">
      <div v-if="mode === 'saving'">
        <p>
          Lãi đơn cuối kỳ <b>{{ money(result.simple) }}</b>
        </p>
        <p>
          Lãi nhập gốc hằng tháng <b>{{ money(result.compound) }}</b>
        </p>
      </div>
      <div v-if="mode === 'loan'">
        <h3>Gốc cố định, lãi trên dư nợ</h3>
        <p>
          Kỳ đầu {{ money(result.first) }}, kỳ cuối {{ money(result.last) }}
        </p>
        <p>Tổng lãi {{ money(result.interest) }}</p>
        <h3>Trả đều, dư nợ giảm dần</h3>
        <p>Mỗi tháng khoảng {{ money(result.payment) }}</p>
      </div>
      <div v-if="mode === 'trip' && result.split">
        <p>Mỗi người {{ money(result.split.base) }}.</p>
        <p>{{ result.split.extra }} người đầu thêm 1 đồng để đủ tổng.</p>
      </div>
    </template>
    <p v-else role="alert">
      Kiểm tra số tiền nguyên dương, lãi suất 0–30% và số tháng 1–600. Kết quả
      quá lớn sẽ không hiển thị.
    </p>
    <p class="note">
      Ước tính làm tròn đến đồng, kỳ tháng bằng nhau, lãi suất giữ cố định. Chưa
      tính thuế, phí hoặc trả trước. Không lưu thông tin nhập.
    </p>
  </section>
</template>
