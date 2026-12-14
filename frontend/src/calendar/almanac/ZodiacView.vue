<script setup lang="ts">
import { computed, ref } from 'vue'
import { lunar, today } from '../dates'
import { yearInfo } from './calculate'
import { symbols, topics } from './culture'
const animals=['🐭','🐃','🐅','🐈','🐉','🐍','🐎','🐐','🐒','🐓','🐕','🐖']
const current = lunar(today()).year
const mode = ref<'animal' | 'year'>('animal')
const choice = ref((current - 4) % 12)
const birth = ref<number | string>('')
const target = ref<number | string>(current)
const origin = computed(() => yearInfo(Number(birth.value)))
const viewing = computed(() => yearInfo(Number(target.value)))
const branch = computed(() =>
  mode.value === 'animal' ? choice.value : origin.value?.branch,
)
const animal = computed(() =>
  branch.value === undefined ? null : symbols[branch.value],
)
const next = computed(() =>
  viewing.value && branch.value !== undefined
    ? Number(target.value) + ((branch.value - viewing.value.branch + 12) % 12)
    : null,
)
</script>
<template>
  <div class="panels almanac">
    <section class="editor">
      <h2>Xem tử vi</h2>
      <p class="note">
        Tham khảo văn hóa dân gian. Không dùng để quyết định việc quan trọng.
      </p>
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
          <span class="animal-symbol" aria-hidden="true">{{animals[index]}}</span><strong>{{ name }}</strong><small>{{ pet }}</small>
        </button>
      </div>
      <template v-else>
        <label
          >Năm sinh âm lịch<input
            v-model.number="birth"
            autocomplete="off"
            type="number"
            placeholder="1900–2099"
            min="1900"
            max="2099"
        /></label>
        <p class="note">
          Nếu sinh trước Tết, nhập năm âm lịch trước đó. Năm sinh chỉ dùng trên
          thiết bị và được xóa khi rời tab.
        </p>
      </template>
      <label
        >Năm muốn xem<input
          v-model.number="target"
          type="number"
          min="1900"
          max="2099"
          autocomplete="off"
      /></label>
    </section>
    <section aria-live="polite">
      <template v-if="animal && viewing && next">
        <div class="reading">
          <p>Năm {{ target }} · {{ viewing.canChi }}</p>
          <h2>
            Tuổi {{ mode === 'year' ? origin?.canChi : animal[0] }} ·
            {{ animal[1] }}
          </h2>
          <span class="zodiac-seal" aria-hidden="true">{{animals[branch!]}}</span><p>{{ animal[2] }}</p>
        </div>
        <p v-if="next === Number(target)">
          Năm bạn chọn cũng là năm {{ animal[0] }}.
        </p>
        <p v-else-if="next <= 2099">
          Từ năm {{ target }}, năm {{ animal[0] }} kế tiếp là
          {{ yearInfo(next)?.canChi }} ({{ next }}).
        </p>
        <p v-if="viewing.branch !== branch" class="mt-2">
          <strong>Biểu tượng năm {{ target }}</strong> ·
          {{ symbols[viewing.branch][2] }}
        </p>
        <div class="culture-cards">
<article><h3>🌿 Chu kỳ con giáp</h3><p>Mỗi con giáp trở lại sau 12 năm. Can Chi kết hợp 10 thiên can và 12 địa chi, trở lại cùng tên sau 60 năm.</p></article>
<article><h3>🧧 Năm âm lịch</h3><p>Năm âm bắt đầu từ Tết, không phải ngày 1 tháng 1 dương lịch. Khi tra theo năm sinh, hãy đối chiếu ngày Tết của năm đó.</p></article>
<article><h3>📖 Đọc biểu tượng</h3><p>Hình tượng {{animal[1].toLowerCase()}} ở trên là một nét văn hóa. Bạn có thể dùng làm chủ đề tìm hiểu truyền thống cùng gia đình.</p></article>
</div>
        <h3>Luận giải năm {{ target }}</h3>
        <p>
          Chưa có dữ liệu có nguồn phù hợp cho
          {{ topics.join(', ').toLowerCase() }}.
        </p>
        <details>
          <summary>Nguồn và giới hạn</summary>
          <p>
            Biểu tượng dân gian theo Báo Tin tức, “Quan niệm 12 con giáp trong
            dân gian” (2015). Bản tóm lược 1.0. Can Chi lặp theo chu kỳ 60 năm.
            Không lập lá số hoặc dự đoán vận hạn.
          </p>
        </details>
      </template>
      <p v-else>Nhập năm âm lịch là số nguyên từ 1900 đến 2099.</p>
    </section>
  </div>
</template>
