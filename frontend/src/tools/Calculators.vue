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
  <div class="calculator-module">
    <div class="calculator-intro">
      <span aria-hidden="true">🧮</span>
      <div>
        <h2>Tính nhanh chuyện nhà mình</h2>
        <p>
          Điền giả định bên trái, xem kết quả ngay bên cạnh. Thông tin nhập
          không được lưu.
        </p>
      </div>
    </div>
    <div class="calculator-grid">
      <section class="calculator-inputs">
        <h2>Thông tin tính toán</h2>
        <v-select
          v-model="mode"
          label="Phép tính"
          :items="[
            { title: 'Tiết kiệm', value: 'saving' },
            { title: 'Vay trả góp', value: 'loan' },
            { title: 'Chi phí chuyến đi', value: 'trip' },
          ]"
        />
        <v-text-field
          v-model="principal"
          label="Số tiền (₫)"
          inputmode="numeric"
        />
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
        <p class="calculator-hint">
          🔒 Tính trực tiếp trên thiết bị, không gửi dữ liệu nhập lên máy chủ.
        </p>
      </section>
      <section class="calculator-results" aria-label="Kết quả tính toán">
        <h2>Kết quả ước tính</h2>
        <template v-if="result && (mode !== 'trip' || result.split)">
          <div class="calculator-metrics" v-if="mode === 'saving'">
            <article>
              <span>🌱 Lãi đơn cuối kỳ</span
              ><strong>{{ money(result.simple) }}</strong>
              <p>Lãi tính trên số tiền gốc ban đầu.</p>
            </article>
            <article>
              <span>🌿 Lãi nhập gốc hằng tháng</span
              ><strong>{{ money(result.compound) }}</strong>
              <p>Giả định lãi được nhập gốc mỗi tháng.</p>
            </article>
          </div>
          <div v-else-if="mode === 'loan'" class="calculator-metrics">
            <article>
              <h3>Gốc cố định, lãi trên dư nợ</h3>
              <span>Kỳ đầu</span><strong>{{ money(result.first) }}</strong>
              <p>Kỳ cuối {{ money(result.last) }}</p>
              <p>Tổng lãi {{ money(result.interest) }}</p>
            </article>
            <article>
              <h3>Trả đều, dư nợ giảm dần</h3>
              <span>Mỗi tháng khoảng</span
              ><strong>{{ money(result.payment) }}</strong>
              <p>Giả định số tiền trả đều qua các kỳ.</p>
            </article>
          </div>
          <div
            v-else-if="mode === 'trip' && result.split"
            class="calculator-metrics"
          >
            <article>
              <span>🧳 Mỗi người</span
              ><strong>{{ money(result.split.base) }}</strong>
              <p>{{ result.split.extra }} người đầu thêm 1 đồng để đủ tổng.</p>
            </article>
          </div>
        </template>
        <v-alert v-else type="warning" variant="tonal" role="alert"
          >Kiểm tra số tiền nguyên dương, lãi suất 0–30%, số tháng 1–600 và số
          người 1–100. Kết quả quá lớn sẽ không hiển thị.</v-alert
        >
        <p class="calculator-note">
          Ước tính làm tròn đến đồng, kỳ tháng bằng nhau, lãi suất giữ cố định.
          Chưa tính thuế, phí hoặc trả trước. Không lưu thông tin nhập.
        </p>
      </section>
    </div>
  </div>
</template>
<style>
.calculator-module {
  width: 100%;
  min-width: 0;
}
.calculator-intro {
  display: flex;
  align-items: center;
  gap: 20px;
  margin-bottom: 24px;
}
.calculator-intro > span {
  font-size: 44px;
}
.calculator-intro h2 {
  margin-bottom: 8px;
}
.calculator-intro p {
  color: var(--muted);
}
.calculator-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 20px;
}
.calculator-grid > section {
  min-width: 0;
  margin: 0;
  max-width: none;
}
.calculator-metrics {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
  gap: 16px;
}
.calculator-metrics article {
  padding: 24px;
  background: var(--soft);
  border: 1px solid var(--line);
  border-radius: 8px;
}
.calculator-metrics strong {
  display: block;
  font-size: clamp(22px, 2.4vw, 32px);
  color: var(--accent);
  margin: 16px 0;
  overflow-wrap: anywhere;
}
.calculator-metrics h3 {
  margin-bottom: 16px;
}
.calculator-metrics p {
  margin-top: 12px;
}
.calculator-note,
.calculator-hint {
  margin-top: 20px;
  color: var(--muted);
}
@media (min-width: 960px) {
  .calculator-grid {
    grid-template-columns: minmax(280px, 0.8fr) minmax(0, 1.5fr);
    align-items: start;
  }
}
</style>
