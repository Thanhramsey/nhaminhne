<script setup lang="ts">
import { computed, ref } from 'vue'
import { lunar, today } from '../dates'
import { yearInfo } from './calculate'
import { symbols, topics } from './culture'
import { annualSource } from './annualSources'
import {
  yearDetails,
  cycleYears,
  relations,
  compareBranch,
  reflections,
} from './knowledge'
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
const annualReading = computed(() => {
  if (!animal.value || !viewing.value || !relation.value) return ''
  const targetBranch = symbols[viewing.value.branch][0]
  if (relation.value === 'Cùng địa chi')
    return `Tuổi ${animal.value[0]} và năm ${target} cùng chi ${targetBranch}. Cùng địa chi trở lại sau 12 năm; cùng đủ Can Chi trở lại sau 60 năm. Đây là mô tả chu kỳ lịch, không dự báo năm tốt hay xấu.`
  if (relation.value === 'Lục hợp')
    return `Theo bảng quan hệ địa chi, ${animal.value[0]} và ${targetBranch} thuộc cặp lục hợp. Đây là tên một quy ước dân gian giữa hai chi, không khẳng định điều gì sẽ xảy ra trong năm.`
  if (relation.value === 'Lục xung')
    return `Theo bảng quan hệ địa chi, ${animal.value[0]} và ${targetBranch} ở vị trí lục xung. Đây là tên gọi biểu tượng giữa hai chi, không dự báo xung đột hay kết quả cá nhân.`
  if (relation.value === 'Cùng nhóm tam hợp')
    return `${animal.value[0]} và ${targetBranch} nằm trong cùng nhóm tam hợp theo bảng địa chi. Đây là cách nhóm trong quy ước dân gian, không phải dự báo may rủi.`
  return `Bảng tra cứu không xếp ${animal.value[0]} và ${targetBranch} vào các nhóm cùng chi, lục hợp, lục xung hoặc tam hợp đã chọn. Điều này không đánh giá con người hay kết quả của năm.`
})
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
            <p>
              Một con giáp có 5 thiên can khác nhau trong chu kỳ 60 năm. Chọn
              Năm sinh âm lịch để tra nạp âm cụ thể; chỉ chọn con giáp chưa đủ
              xác định nạp âm.
            </p>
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
            <small
              >Đối chiếu theo chi {{ animal[0] }} và
              {{ symbols[viewing.branch][0] }} của năm xem; không phải kết luận
              năm tốt/xấu.</small
            >
          </article>
        </div>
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
        <h3>Thông tin năm {{ target }} theo dữ liệu tra cứu</h3>
        <article class="annual-reading-panel">
          <h4>Đối chiếu tuổi {{ animal[0] }} với năm {{ target }}</h4>
          <div class="annual-reading-facts">
            <div>
              <small>Can Chi năm</small>
              <strong>{{ viewing.canChi }}</strong>
            </div>
            <div>
              <small>Nạp âm của năm</small>
              <strong>{{ viewing.napAm }}</strong>
            </div>
            <div>
              <small>Quan hệ địa chi</small>
              <strong>{{ relation }}</strong>
            </div>
          </div>
          <p>{{ annualReading }}</p>
          <small
            >Nạp âm ở đây là của năm xem, không suy ra mệnh cá nhân chỉ từ con
            giáp. Nội dung này mô tả lịch và quy ước dân gian, không phải dự
            đoán.</small
          >
        </article>
        <h3>Luận giải từ nguồn bên ngoài</h3>
        <article v-if="annual" class="annual-source-card">
          <span class="annual-source-icon" aria-hidden="true">📖</span>
          <div>
            <h4>Đọc luận giải tuổi {{ animal[0] }} · {{ target }}</h4>
            <p>
              Bài tham khảo tại {{ annual.publisher }} về công việc, tài lộc,
              tình cảm và sinh hoạt. Mở trang nguồn để đọc đầy đủ.
            </p>
            <a
              :href="annual.url"
              target="_blank"
              rel="noopener noreferrer"
              referrerpolicy="no-referrer"
              >Mở bài tuổi {{ animal[0] }} năm {{ target }} ↗</a
            >
            <small
              >Nguồn ngoài · cần có mạng · kiểm tra {{ annual.checked }}</small
            >
          </div>
        </article>
        <p class="note">
          Chưa có bộ luận giải dự báo theo {{ topics.join(', ').toLowerCase() }}
          có nguồn và quyền sử dụng để phát hành trong ứng dụng. Chưa cung cấp
          dự báo ngày/tháng/năm, sao hạn hoặc lá số Tử Vi Đẩu Số.
        </p>
        <p v-if="annual" class="note">
          Bài nguồn là quan niệm giải trí, không phải kết quả được xác thực cho
          riêng bạn. Ứng dụng chỉ dẫn liên kết, không sao chép nội dung; năm
          sinh không được gửi sang trang nguồn.
        </p>
        <h3>💡 Gợi ý tự nhìn lại năm</h3>
        <p class="note">
          Câu hỏi biên soạn cho mọi người, không phải luận giải cá nhân theo
          tuổi.
        </p>
        <div class="almanac-fact-grid reflection-grid">
          <article v-for="r in reflections" :key="r.title">
            <h4>{{ r.icon }} {{ r.title }}</h4>
            <p>{{ r.text }}</p>
          </article>
        </div>
        <details>
          <summary>Nguồn và giới hạn</summary>
          <p>
            Can Chi, nạp âm và quan hệ địa chi theo vietnamese-lunar 2.3.0
            (MIT). Biểu tượng con giáp tóm lược theo Báo Tin tức (2015). Năm âm
            đổi vào Tết; không đổi năm vào Lập Xuân trong mục này. Bản nội dung
            2.0.
          </p>
          <p>
            <a
              href="https://www.hko.gov.hk/en/gts/time/stemsandbranches.htm"
              target="_blank"
              rel="noopener noreferrer"
              >Chu kỳ Can Chi · HKO</a
            >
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
<style>
.annual-reading-panel {
  padding: 18px;
  margin: 16px 0;
  background: var(--soft);
  border: 1px solid var(--line);
  border-radius: 8px;
}
.annual-reading-panel h4 {
  margin: 0 0 12px;
}
.annual-reading-facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 10px;
}
.annual-reading-facts > div {
  display: grid;
  gap: 4px;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 7px;
  background: var(--card);
}
.annual-reading-facts small,
.annual-reading-panel > small {
  color: var(--muted);
}
.annual-reading-panel > p {
  margin: 14px 0 8px;
}
.annual-source-card {
  display: flex;
  gap: 16px;
  padding: 20px;
  margin: 16px 0;
  background: var(--soft);
  border: 1px solid var(--line);
  border-radius: 8px;
}
.annual-source-icon {
  font-size: 32px;
}
.annual-source-card p {
  margin: 10px 0;
}
.annual-source-card a {
  display: inline-block;
  padding: 10px 0;
  font-weight: 600;
  color: var(--accent);
}
.annual-source-card small {
  display: block;
  color: var(--muted);
}
@media (max-width: 599px) {
  .annual-source-card {
    padding: 16px;
    gap: 10px;
  }
  .annual-source-icon {
    font-size: 24px;
  }
}
</style>
