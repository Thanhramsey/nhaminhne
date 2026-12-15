<script setup lang="ts">
import { computed, ref, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { viDate } from '../calendar/dates'
import type { RecordItem, Edge } from './config'
import { familyLayout } from './familyLayout'
const props = defineProps<{
  people: RecordItem[]
  edges: Edge[]
  selected?: number
}>()
defineEmits<{ pick: [id: number] }>()
const scale = ref(1),
  search = ref(''),
  canvas = ref<HTMLElement>(),
  viewport = ref<HTMLElement>(),
  paths = ref<string[]>([])
const names = (p: RecordItem) => p.account_profile?.name ?? p.name
const initials = (p: RecordItem) =>
  names(p)
    .replace(/\([^)]*\)/g, '')
    .trim()
    .split(/\s+/)
    .slice(-2)
    .map((s) => Array.from(s)[0])
    .join('')
    .toUpperCase()
const genderLabel: Record<string, string> = {
  male: 'Nam',
  female: 'Nữ',
  other: 'Khác',
  unspecified: 'Không tiết lộ',
}
const colors = [
  '#167c68',
  '#8b5eab',
  '#b27a24',
  '#397eaa',
  '#ac596b',
  '#677d36',
]
const groups = computed(() => familyLayout(props.people, props.edges))
const matched = (p: RecordItem) =>
  !!search.value.trim() &&
  (names(p) + ' ' + (p.account_profile?.nickname ?? '') + ' ' + p.name)
    .toLocaleLowerCase('vi')
    .includes(search.value.trim().toLocaleLowerCase('vi'))
const found = computed(() => props.people.filter(matched).length)
function measure() {
  if (!canvas.value) return
  const box = canvas.value.getBoundingClientRect(),
    lines: string[] = []
  for (const edge of groups.value.links) {
    const from = canvas.value
        .querySelector<HTMLElement>('[data-family-node="' + edge.from + '"]')
        ?.getBoundingClientRect(),
      to = canvas.value
        .querySelector<HTMLElement>('[data-family-node="' + edge.to + '"]')
        ?.getBoundingClientRect()
    if (!from || !to) continue
    const x1 = (from.left + from.width / 2 - box.left) / scale.value,
      y1 = (from.bottom - box.top) / scale.value,
      x2 = (to.left + to.width / 2 - box.left) / scale.value,
      y2 = (to.top - box.top) / scale.value,
      mid = y1 + (y2 - y1) / 2
    lines.push('M ' + x1 + ' ' + y1 + ' V ' + mid + ' H ' + x2 + ' V ' + y2)
  }
  paths.value = lines
}
function fit() {
  if (viewport.value && canvas.value)
    scale.value = Math.max(
      0.35,
      Math.min(1, (viewport.value.clientWidth - 32) / canvas.value.scrollWidth),
    )
}
let observer: ResizeObserver | undefined
onMounted(() => {
  observer = new ResizeObserver(measure)
  if (canvas.value) observer.observe(canvas.value)
  nextTick(measure)
})
onUnmounted(() => observer?.disconnect())
watch([() => props.people, () => props.edges, scale], () => nextTick(measure), {
  deep: true,
})
</script>
<template>
  <div class="family-tree-header">
    <div>
      <h3>Những nhánh nhà mình</h3>
      <p>
        {{ people.length }} người · {{ groups.rows.length }} thế hệ ·
        {{ edges.filter((e) => e.kind === 'spouse').length }} cặp đôi
      </p>
    </div>
    <div class="actions">
      <v-btn
        aria-label="Thu nhỏ cây"
        @click="scale = Math.max(0.35, scale - 0.1)"
        >−</v-btn
      ><v-btn @click="scale = 1">{{ Math.round(scale * 100) }}%</v-btn
      ><v-btn
        aria-label="Phóng to cây"
        @click="scale = Math.min(1.8, scale + 0.1)"
        >+</v-btn
      ><v-btn variant="tonal" @click="fit">Vừa khung</v-btn>
    </div>
  </div>
  <v-text-field
    v-model="search"
    label="Tìm người trong cây"
    clearable
    @click:clear="search = ''"
    hide-details
  />
  <p v-if="search" class="tree-search-result">
    {{ found }} người phù hợp · được viền vàng trong cây
  </p>
  <div
    ref="viewport"
    class="tree-scroll"
    tabindex="0"
    aria-label="Sơ đồ các thế hệ, cuộn để xem"
  >
    <div ref="canvas" class="family-canvas" :style="{ zoom: scale }">
      <svg class="family-lines" aria-hidden="true">
        <path v-for="(path, i) in paths" :key="i" :d="path" />
      </svg>
      <div v-for="row in groups.rows" :key="row.level" class="tree-level">
        <div class="generation-label">
          <span>{{ String(row.level + 1).padStart(2, '0') }}</span>
          <b>Thế hệ {{ row.level + 1 }}</b>
        </div>
        <div class="tree-people">
          <div
            v-for="group in row.groups"
            :key="group.id"
            :data-family-node="group.id"
            class="family-house-branch"
          >
            <button
              v-for="(p, index) in group.people"
              :key="p.id"
              :aria-pressed="selected === p.id"
              :class="{ 'person-match': matched(p) }"
              :style="{ '--person-tint': colors[p.id % colors.length] }"
              @click="$emit('pick', p.id)"
            >
              <span v-if="index > 0" class="couple-heart" aria-hidden="true"
                >♥</span
              >
              <span class="tree-avatar"
                ><img
                  v-if="p.account_profile?.avatar_url"
                  :src="p.account_profile.avatar_url"
                  alt=""
                /><span v-else>{{ initials(p) }}</span></span
              >
              <b>{{ names(p) }}</b><span
                v-if="p.account_profile?.nickname"
                class="person-nickname"
                >“{{ p.account_profile.nickname }}”</span
              >
              <small v-if="p.account_profile?.birth_on"
                >🎂 {{ viDate(p.account_profile.birth_on) }}</small
              ><small v-else-if="p.details.birth"
                >🎂 {{ viDate(String(p.details.birth)) }}</small
              >
              <small v-if="p.account_profile?.gender">{{
                genderLabel[p.account_profile.gender]
              }}</small>
              <span class="person-badge">{{
                p.account_profile ? 'Đã liên kết tài khoản' : 'Hồ sơ gia phả'
              }}</span>
              <small
                v-for="edge in edges.filter(
                  (e) => e.kind === 'parent' && e.to_person_id === p.id,
                )"
                :key="edge.id"
                >Con của
                {{
                  people.find((p) => p.id === edge.from_person_id)?.name
                }}</small
              >
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
  <p class="tree-footnote">
    Đường nối là quan hệ cha/mẹ → con · ♥ là cặp đôi. Ảnh và thông tin tài khoản
    chỉ hiện khi người đó cho phép chia sẻ trong đại gia đình này.
  </p>
</template>
<style scoped>
.family-tree-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin: 16px 0;
}
.family-tree-header h3 {
  margin: 0;
}
.family-tree-header p,
.tree-footnote,
.tree-search-result {
  font-size: 14px;
  color: var(--muted);
  line-height: 1.7;
  margin: 10px 0;
}
.tree-scroll {
  overflow: auto;
  max-height: 760px;
  margin: 16px 0;
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 20px;
  background: radial-gradient(var(--line) 1px, transparent 1px);
  background-size: 20px 20px;
}
.family-canvas {
  position: relative;
  min-width: 100%;
  width: max-content;
  padding: 12px;
}
.family-lines {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
  overflow: visible;
}
.family-lines path {
  stroke: var(--accent);
  stroke-width: 2;
  fill: none;
  opacity: 0.5;
}
.tree-level {
  position: relative;
  padding: 8px 0 52px;
}
.generation-label {
  display: flex;
  gap: 10px;
  align-items: center;
  font-size: 13px;
  font-weight: 600;
  color: var(--muted);
  margin-bottom: 20px;
}
.generation-label > span {
  background: var(--card);
  border: 1px solid var(--line);
  padding: 6px 10px;
  border-radius: 6px;
}
.tree-people {
  display: flex;
  justify-content: center;
  gap: 40px;
  padding: 0 16px;
  min-width: max-content;
}
.family-house-branch {
  display: flex;
  gap: 12px;
  align-items: stretch;
  position: relative;
}
.family-house-branch button {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 8px;
  min-width: 174px;
  width: 190px;
  max-width: 230px;
  background: var(--card);
  border: 1px solid var(--line);
  border-top: 4px solid var(--person-tint);
  border-radius: 8px;
  padding: 16px 12px;
  box-shadow: 0 4px 12px #00000008;
}
.family-house-branch button:hover {
  border-color: var(--person-tint);
}
button[aria-pressed='true'] {
  outline: 3px solid var(--accent);
  outline-offset: 2px;
  background: var(--soft);
}
button.person-match {
  outline: 3px solid #e5b65b;
  outline-offset: 2px;
}
.tree-avatar {
  display: grid;
  place-items: center;
  width: 64px;
  height: 64px;
  flex-shrink: 0;
  border-radius: 50%;
  background: var(--person-tint);
  color: #fff;
  font-size: 22px;
  font-weight: 700;
  overflow: hidden;
}
.tree-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.person-nickname {
  font-size: 14px;
  color: var(--accent);
}
.person-badge {
  font-size: 11px;
  background: var(--soft);
  padding: 5px 8px;
  border-radius: 5px;
  color: var(--muted);
}
.couple-heart {
  position: absolute;
  left: -22px;
  top: 42px;
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 50%;
  width: 28px;
  height: 28px;
  display: grid;
  place-items: center;
  color: #bd596d;
  z-index: 1;
}
.family-house-branch small {
  white-space: normal;
  max-width: 170px;
  line-height: 1.5;
  font-size: 12px;
  color: var(--muted);
}
.tree-footnote {
  margin-bottom: 0;
}
@media (max-width: 599px) {
  .tree-scroll {
    padding: 12px;
    max-height: 620px;
  }
  .family-tree-header .actions {
    gap: 6px;
  }
  .tree-people {
    gap: 28px;
  }
}
</style>
