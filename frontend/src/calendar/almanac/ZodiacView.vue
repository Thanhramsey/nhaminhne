<script setup lang="ts">
import { computed, ref } from 'vue'
import { lunar, today, viDate } from '../dates'
import { yearInfo } from './calculate'
import { symbols } from './culture'
import { annualSource } from './annualSources'
import {
  yearDetails,
  cycleYears,
  relations,
  compareBranch,
} from './knowledge'
import { elementReading, monthsOfYear } from './yearReading'
const emit = defineEmits<{ pick: [date: string] }>()
const animals = [
  '🐭',
  '🐃',
  '🐅',
  '🐈',
  '🐉',
  '🐍',
  '🐎',
  '🐐',
  '🐒',
  '🐓',
  '🐕',
  '🐖',
]
const current = lunar(today()).year
const mode = ref<'animal' | 'year'>('animal'),
  choice = ref((current - 4) % 12)
const birth = ref<number | string>(''),
  target = ref<number | string>(current)
const origin = computed(() => yearDetails(Number(birth.value)))
const viewing = computed(() => yearDetails(Number(target.value)))
const branch = computed(() =>
  mode.value === 'animal' ? choice.value : origin.value?.branch,
)
const animal = computed(() =>
  branch.value === undefined ? null : symbols[branch.value],
)
const annual = computed(() => annualSource(Number(target.value), branch.value))
const grouping = computed(() =>
  branch.value === undefined ? null : relations(branch.value),
)
const years = computed(() =>
  branch.value === undefined
    ? []
    : cycleYears(branch.value, Number(target.value)),
)
const relation = computed(() =>
  branch.value === undefined || !viewing.value
    ? null
    : compareBranch(branch.value, viewing.value.branch),
)
const months = computed(() => branch.value === undefined || !viewing.value
  ? [] : monthsOfYear(Number(target.value), branch.value))
const birthYears = computed(() => {
  const last = current - ((current - 4 - choice.value) % 12)
  return Array.from({ length: 9 }, (_, i) => last - 12 * i).filter(y => y >= 1900)
})
function chooseBirth(year: number) {
  birth.value = year
  mode.value = 'year'
}
const nominalAge = computed(() =>
  mode.value === 'year' &&
  origin.value &&
  viewing.value &&
  Number(target.value) >= Number(birth.value)
    ? Number(target.value) - Number(birth.value) + 1
    : null,
)
</script>
<template>
  <div class="almanac zodiac-layout">
    <section class="editor zodiac-controls">
      <h2>🔮 Xem tử vi</h2>
      <p class="note">
        Tra cứu Can Chi, nạp âm và các quy ước con giáp. Nội dung văn hóa tham
        khảo, không phải dự đoán vận hạn.
      </p>
      <div class="zodiac-inputs">
        <v-select
          v-model="mode"
          label="Tra cứu theo"
          @update:model-value="birth = ''"
          :items="[
            { title: 'Con giáp', value: 'animal' },
            { title: 'Năm sinh âm lịch', value: 'year' },
          ]"
        />
        <div v-if="mode === 'animal'" class="animal-grid">
          <button
            v-for="([name, pet], index) in symbols"
            :key="name"
            :aria-pressed="choice === index"
            @click="choice = index"
          >
            <span class="animal-symbol" aria-hidden="true">{{
              animals[index]
            }}</span><strong>{{ name }}</strong
            ><small>{{ pet }}</small>
          </button>
        </div>
        <template v-else
          ><v-text-field
            class="birth-year-field"
            label="Năm sinh âm lịch"
            v-model="birth"
            inputmode="numeric"
            autocomplete="off"
            placeholder="1900–2099"
            maxlength="4"
          />
          <p class="note">
            Sinh trước Tết thuộc năm âm trước đó. Năm nhập chỉ trong bộ nhớ, xóa
            khi rời tab.
          </p></template
        >
        <v-text-field
          class="target-year-field"
          label="Năm muốn xem"
          v-model="target"
          inputmode="numeric"
          autocomplete="off"
          maxlength="4"
        />
      </div>
      <details>
        <summary>📖 Cách đọc kết quả</summary>
        <p>
          Con giáp mô tả địa chi; Can Chi kết hợp thiên can và địa chi. Nạp âm
          là tên phân loại của một cặp Can Chi, khác cung mệnh và không xác định
          tính cách của bạn.
        </p>
        <p>
          Nhóm hợp/xung bên dưới là quy ước biểu tượng. Không dùng chúng để đánh
          giá quan hệ, kết hôn hay chọn đối tác.
        </p>
      </details>
    </section>
    <section aria-live="polite" class="zodiac-result">
      <template v-if="animal && viewing && grouping">
        <div class="reading zodiac-reading">
          <span class="zodiac-seal" aria-hidden="true">{{
            animals[branch!]
          }}</span>
          <div>
            <p>Năm {{ target }} · {{ viewing.canChi }}</p>
            <h2>
              Tuổi {{ mode === 'year' ? origin?.canChi : animal[0] }} ·
              {{ animal[1] }}
            </h2>
            <p>{{ animal[2] }}</p>
          </div>
        </div>
        <article v-if="annual" class="annual-summary">
          <small>Góc đọc vui · Tuổi {{ animal[0] }} năm {{ target }}</small>
          <h3>{{ annual.reading[0] }}</h3>
          <div class="annual-topics">
            <div v-for="(label, i) in ['💼 Công việc', '🪙 Tài lộc', '💛 Tình cảm']" :key="label">
              <strong>{{ label }}</strong>
              <p>{{ annual.reading[i + 1] }}</p>
            </div>
          </div>
          <small>Diễn giải ngắn theo <a :href="annual.url" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">{{ annual.publisher }} ↗</a>.
            Chỉ để giải trí, không dùng để quyết định chuyện tiền bạc hay gia đình.</small>
        </article>
        <p v-else class="note">Chưa có bài theo tuổi cho năm {{ target }}.
          <v-btn variant="text" color="primary" @click="target = 2026">Đọc bài năm 2026</v-btn>
        </p>
        <div class="almanac-fact-grid">
          <article v-if="mode === 'year' && origin" class="birth-profile">
            <h3>🪷 Năm sinh {{ birth }}</h3>
            <dl>
              <div>
                <dt>Can Chi</dt>
                <dd>{{ origin.canChi }}</dd>
              </div>
              <div>
                <dt>Thiên can</dt>
                <dd>{{ origin.stem }}</dd>
              </div>
              <div>
                <dt>Nạp âm năm sinh</dt>
                <dd>{{ origin.napAm }}</dd>
              </div>
              <div v-if="nominalAge !== null">
                <dt>Tuổi mụ năm {{ target }}</dt>
                <dd>{{ nominalAge }}</dd>
              </div>
            </dl>
            <small
              >Tuổi mụ = năm xem − năm sinh âm + 1, không phải tuổi đủ theo sinh
              nhật.</small
            >
            <p v-if="nominalAge === null">
              Năm đang xem trước năm sinh, không tính tuổi.
            </p>
          </article>
          <article v-else>
            <h3>🐾 Con giáp {{ animal[0] }}</h3>
            <p>Chọn năm sinh âm lịch để xem nạp âm và tuổi mụ.</p>
            <div class="birth-options">
              <v-btn v-for="y in birthYears" :key="y" color="primary" variant="tonal" @click="chooseBirth(y)">{{ y }}</v-btn>
            </div>
          </article>
          <article class="target-profile">
            <h3>🧧 Năm đang xem {{ target }}</h3>
            <dl>
              <div>
                <dt>Can Chi</dt>
                <dd>{{ viewing.canChi }}</dd>
              </div>
              <div>
                <dt>Nạp âm năm</dt>
                <dd>{{ viewing.napAm }}</dd>
              </div>
              <div>
                <dt>Đối chiếu địa chi</dt>
                <dd>{{ relation }}</dd>
              </div>
            </dl>
            <p v-if="origin">{{ elementReading(origin.napAm, viewing.napAm) }}</p>
            <small>Quan hệ giữa các ký hiệu trong lịch không quyết định vận may của bạn.</small>
          </article>
        </div>
        <details v-if="months.length" class="zodiac-months">
          <summary>📆 {{ months.length }} tháng âm lịch năm {{ target }} · Tuổi {{ animal[0] }}</summary>
          <p>Chọn tháng để mở ngày mùng 1 trên lịch. Các nhãn chỉ đối chiếu địa chi tháng với tuổi {{ animal[0] }}.</p>
          <p v-if="Number(target) === 2099">Chỉ hiển thị đến 31/12/2099.</p>
          <div class="month-links">
            <button v-for="m in months" :key="m.start" type="button" @click="emit('pick', m.start)">
              <strong>Tháng {{ m.number }}{{ m.leap ? ' nhuận' : '' }} · {{ m.name }}</strong>
              <small>{{ viDate(m.start) }} – {{ viDate(m.end) }}</small>
              <span>{{ m.relation === 'Không thuộc các nhóm trên' ? 'Xem lịch →' : m.relation }}</span>
            </button>
          </div>
        </details>
        <h3>🧩 Các nhóm con giáp theo quy ước</h3>
        <div class="zodiac-relations">
          <article>
            <h4>Tam hợp</h4>
            <strong>{{ grouping.trio.join(' · ') }}</strong>
            <p>Ba chi cách nhau 4 vị trí trong vòng 12 chi.</p>
          </article>
          <article>
            <h4>Lục hợp</h4>
            <strong>{{ animal[0] }} · {{ grouping.pair }}</strong>
            <p>Một cặp trong sáu cặp địa chi truyền thống.</p>
          </article>
          <article>
            <h4>Lục xung</h4>
            <strong>{{ animal[0] }} · {{ grouping.opposite }}</strong>
            <p>
              Hai chi ở vị trí đối diện. Đây là tên quan hệ biểu tượng, không dự
              báo xung đột.
            </p>
          </article>
        </div>
        <h3>🌀 Những lần trở lại của tuổi {{ animal[0] }}</h3>
        <p>
          Tính từ năm {{ target }}; cùng con giáp lặp sau 12 năm, cùng Can Chi
          và nạp âm lặp sau 60 năm.
        </p>
        <ol class="zodiac-cycle">
          <li v-for="y in years" :key="y">
            <strong>{{ y }} · {{ yearInfo(y)?.canChi }}</strong
            ><span>{{ yearDetails(y)?.napAm }}</span
            ><small v-if="y === Number(target)"
              >Cùng chi với năm đang xem</small
            >
          </li>
        </ol>
        <p v-if="!years.length">Lần kế tiếp nằm ngoài phạm vi năm 2099.</p>
        <details>
          <summary>Nguồn và giới hạn</summary>
          <p>
            Can Chi, nạp âm và quan hệ địa chi theo vietnamese-lunar 2.3.0
            (MIT). Biểu tượng con giáp tóm lược theo Báo Tin tức (2015). Năm âm
            đổi vào Tết; không đổi năm vào Lập Xuân trong mục này. Bản nội dung
            2.1.
          </p>
          <p>
            <a
              href="https://www.hko.gov.hk/en/gts/time/stemsandbranches.htm"
              target="_blank"
              rel="noopener noreferrer"
              >Chu kỳ Can Chi · HKO</a
            >
            · <a href="https://se.ueh.edu.vn/wp-content/uploads/STBI-2017-03-02-Thuyet-ngu-hanh-nhu-cau.pdf#page=6" target="_blank" rel="noopener noreferrer">Vòng sinh khắc · UEH</a>
            ·
            <a
              href="https://www.npmjs.com/package/vietnamese-lunar/v/2.3.0"
              target="_blank"
              rel="noopener noreferrer"
              >Thư viện và giấy phép</a
            >
            ·
            <a
              href="https://baotintuc.vn/quan-niem-12-con-giap-trong-dan-gian-post501009.html"
              target="_blank"
              rel="noopener noreferrer"
              >Biểu tượng con giáp · Báo Tin tức</a
            >
          </p>
        </details>
      </template>
      <p v-else role="alert">Nhập năm âm lịch là số nguyên từ 1900 đến 2099.</p>
    </section>
  </div>
</template>
<style scoped>
.annual-summary, .zodiac-months { margin: 16px 0; padding: 16px; border: 1px solid var(--line); border-radius: 12px; background: var(--card); }
.annual-summary h3 { margin: 5px 0 14px; font-size: 20px; }
.annual-summary small, .month-links small { color: var(--muted); }
.annual-summary a, .month-links span { color: var(--accent); font-weight: 600; }
.annual-topics, .month-links { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,220px),1fr)); gap: 10px; }
.annual-topics { margin-bottom: 12px; }
.annual-topics div, .month-links button { padding: 14px; background: var(--soft); border-radius: 9px; }
.annual-topics p { margin: 6px 0 0; font-size: 14px; }
.birth-options { display: flex; flex-wrap: wrap; gap: 6px; }
.birth-options .v-btn { min-height: 44px; }
.month-links button { display: grid; gap: 6px; text-align: left; font-size: 14px; }
.month-links button:hover { outline: 1px solid var(--accent); }
.zodiac-months summary { cursor: pointer; font-weight: 600; }
</style>
