<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import CompactAction from '../shared/CompactAction.vue'
import { mdiCheck, mdiMagnify, mdiPlus, mdiStar, mdiStarOutline, mdiMinus, mdiChevronLeft, mdiChevronRight, mdiDrag } from '@mdi/js'
import { VueDraggable } from 'vue-draggable-plus'
import { useAccount } from '../account/store'
import DailyTools from '../daily/DailyTools.vue'
import FineLookup from '../daily/FineLookup.vue'
import { utilityCatalog, type Scope, type DailyKey, type Tool } from './utilityCatalog'

const props = defineProps<{ scope: Scope }>()
const emit = defineEmits<{ navigate: [key: string]; convert: []; listen: [] }>()
const account = useAccount()
const StoryReader = defineAsyncComponent(() => import('../reader/StoryReader.vue'))
const reading = ref(false)
const LifeTips = defineAsyncComponent(() => import('../daily/LifeTips.vue'))
const tipsOpen = ref(false)
const current = ref<{ key: DailyKey; title: string }>()
const query = ref('')
const editing = ref(false)
const pins = ref<string[]>([])
const temporary = ref(false)
const storageKey = computed(() => account.profile && 'nhaminh.favorites.' + account.profile.user.id)
watch(storageKey, key => {
  pins.value = []
  temporary.value = false
  try {
    const saved = key && JSON.parse(localStorage.getItem(key) ?? '[]')
    if (Array.isArray(saved)) pins.value = [...new Set(saved.filter(k => typeof k === 'string'))]
  } catch { temporary.value = true }
}, { immediate: true })

watch([storageKey, () => props.scope], () => {
  reading.value = false
  tipsOpen.value = false
  editing.value = false
  query.value = ''
  current.value = undefined
})

function pinId(tool: Tool) {
  return tool.key === 'registry' && props.scope === 'family_group' ? 'family-tree' : tool.key
}

function toggleEditing() {
  editing.value = !editing.value
  if (!editing.value) query.value = ''
}

function toggle(tool: Tool) {
  const id = pinId(tool)
  pins.value = pins.value.includes(id) ? pins.value.filter(k => k !== id) : [...pins.value, id]
  persist()
}
function persist() {
  try {
    if (storageKey.value) localStorage.setItem(storageKey.value, JSON.stringify(pins.value))
  } catch { temporary.value = true }
}

function open(tool: Tool, showFine: () => void) {
  if (editing.value) return toggle(tool)
  const { key, title } = tool
  switch (key) {
    case 'reader': reading.value = true; return
    case 'tips': tipsOpen.value = true; return
    case 'listen': return emit('listen')
    case 'fine': return showFine()
    case 'convert': return emit('convert')
    case 'fuel': case 'gold': case 'coffee': case 'outage': case 'rain': case 'football': case 'rates': case 'inspection': case 'meals':
      current.value = { key, title }
      return
    default: emit('navigate', key)
  }
}

const normalize = (s: string) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replaceAll('đ', 'd')
const catalog = computed(() => utilityCatalog(props.scope))
const visible = computed(() => catalog.value.flatMap(g => g.items))
const favorites = computed({
  get: () => pins.value.flatMap(id => visible.value.filter(t => pinId(t) === id)),
  set(next: Tool[]) {
    // Keep favorites outside this space in their original slots.
    const before = new Set(visible.value.map(pinId).filter(id => pins.value.includes(id)))
    const ids = next.map(pinId)
    if (before.size !== ids.length || new Set(ids).size !== ids.length || ids.some(id => !before.has(id))) return
    let i = 0
    pins.value = pins.value.map(id => before.has(id) ? ids[i++] : id)
    persist()
  },
})
function move(index: number, step: number) {
  const next = [...favorites.value]
  next.splice(index + step, 0, ...next.splice(index, 1))
  favorites.value = next
}
const groups = computed(() => {
  const words = normalize(query.value.trim()).split(/\s+/)
  if (words[0]) {
    const items = catalog.value.flatMap(group => group.items.filter(tool => {
      const text = normalize([group.title, tool.title, tool.keywords].join(' '))
      return words.every(word => text.includes(word))
    }))
    return items.length ? [{ title: 'Kết quả tìm kiếm', items }] : []
  }
  if (editing.value || !favorites.value.length) return catalog.value
  return [{ title: 'Yêu thích', items: favorites.value }, ...catalog.value]
})
</script>

<template>
  <div class="utility-hub">
    <div class="hub-toolbar">
      <v-text-field :model-value="query" clearable hide-details density="compact" variant="outlined"
        rounded="xl" bg-color="surface" :prepend-inner-icon="mdiMagnify" aria-label="Tìm tiện ích"
        placeholder="Tìm tiện ích" @update:model-value="query = $event ?? ''" />
      <CompactAction color="primary" :variant="editing ? 'flat' : 'tonal'" rounded="xl"
        :icon="editing ? mdiCheck : mdiStarOutline" :aria-pressed="editing"
        :label="editing ? 'Xong' : favorites.length ? 'Sửa yêu thích' : 'Thêm yêu thích'" @click="toggleEditing" />
    </div>
    <p v-if="editing" class="pin-guide">Chạm để ghim hoặc bỏ ghim. Kéo biểu tượng để đổi vị trí.</p>
    <section v-if="editing && favorites.length" class="hub-section pinned sort-panel">
      <h2><v-icon :icon="mdiStar" size="20" color="#e59d16" />Yêu thích · {{ favorites.length }}</h2>
      <VueDraggable v-model="favorites" class="hub-grid" handle=".grip" ghost-class="sort-ghost"
        :animation="160" :force-fallback="true" :fallback-tolerance="4" :fallback-on-body="false">
        <div v-for="(tool, i) in favorites" :key="pinId(tool)" class="sort-tile">
          <div class="grip">
            <span class="hub-icon" :class="tool.tone"><v-icon :icon="tool.icon" size="24" />
              <v-icon class="grip-mark" :icon="mdiDrag" size="16" /></span>
            {{ tool.title }}
          </div>
          <div v-if="favorites.length > 1" class="move-buttons">
            <button type="button" :aria-label="'Đưa ' + tool.title + ' lên trước'" :disabled="!i" @click="move(i, -1)">
              <v-icon :icon="mdiChevronLeft" />
            </button>
            <button type="button" :aria-label="'Đưa ' + tool.title + ' ra sau'" :disabled="i === favorites.length - 1" @click="move(i, 1)">
              <v-icon :icon="mdiChevronRight" />
            </button>
          </div>
        </div>
      </VueDraggable>
    </section>
    <p v-if="temporary" class="pin-guide" role="status">Thiết bị chưa cho phép lưu yêu thích lâu dài.</p>

    <FineLookup v-slot="{ show }">
      <div class="hub-groups">
        <section v-for="group in groups" :key="group.title" class="hub-section"
          :class="{ compact: scope !== 'personal' && (group.title === 'Tài chính' || group.title === 'Kế hoạch & sự kiện'),
            system: group.title === 'Hệ thống', pinned: group.title === 'Yêu thích' }">
          <h2 v-if="group.title !== 'Hệ thống'">
            <v-icon v-if="group.title === 'Yêu thích'" :icon="mdiStar" size="20" color="#e59d16" />
            {{ group.title }}
          </h2>
          <div class="hub-grid">
            <button v-for="tool in group.items" :key="tool.key" type="button"
              :aria-pressed="editing ? pins.includes(pinId(tool)) : undefined"
              :aria-label="editing ? (pins.includes(pinId(tool)) ? 'Bỏ ghim ' : 'Ghim ') + tool.title : tool.title"
              @click="open(tool, show)">
              <span class="hub-icon" :class="tool.tone">
                <v-icon :icon="tool.icon" size="25" />
                <span v-if="editing" class="pin-mark">
                  <v-icon :icon="pins.includes(pinId(tool)) ? mdiMinus : mdiPlus" size="15" />
                </span>
              </span>
              {{ tool.title }}
            </button>
          </div>
        </section>
      </div>
    </FineLookup>
    <div v-if="!groups.length" class="hub-empty" role="status">
      Không tìm thấy tiện ích phù hợp.
      <v-btn color="primary" variant="text" @click="query = ''">Xóa tìm kiếm</v-btn>
    </div>
    <DailyTools v-model="current" />
    <StoryReader v-if="reading && account.profile" :user-id="account.profile.user.id" @close="reading = false" />
    <LifeTips v-if="tipsOpen && account.profile" :user-id="account.profile.user.id" @close="tipsOpen = false" />
  </div>
</template>

<style scoped>
.utility-hub { width: 100%; min-width: 0; container-type: inline-size; }
.hub-toolbar { display: flex; gap: 12px; align-items: center; margin-bottom: 16px; }
.hub-toolbar .v-text-field { min-width: 0; }
.hub-toolbar .v-btn { min-height: 44px; }
.pin-guide { margin: 0 0 14px; color: var(--muted); font-size: 14px; }
.hub-groups { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 16px; }
.hub-section { grid-column: 1/-1; min-width: 0; border-radius: 18px; padding: 18px; margin: 0; }
.hub-section.compact { grid-column: span 1; }
.hub-section.pinned { background: linear-gradient(115deg,var(--soft),var(--card) 75%); }
.sort-panel { margin-bottom: 14px; }
.sort-tile { display: flex; flex-direction: column; background: var(--card); border: 1px solid var(--line); border-radius: 14px; }
.grip { flex: 1; display: grid; justify-items: center; align-content: start; gap: 6px; padding: 9px 2px 4px;
  font-size: 12px; text-align: center; font-weight: 600; cursor: grab; touch-action: none; user-select: none; -webkit-touch-callout: none; }
.grip-mark { position: absolute; right: -7px; top: -4px; background: var(--card); border-radius: 50%; }
.sort-ghost { opacity: .35; }
.move-buttons { display: flex; justify-content: center; }
.move-buttons button { padding: 0; justify-content: center; width: 44px; max-width: 50%; height: 44px; color: var(--accent); }
.move-buttons button:disabled { opacity: .25; }
.hub-section h2 { display: flex; align-items: center; gap: 7px; font-size: 16px; margin: 0 0 10px 6px; }
.hub-grid { display: grid; grid-template-columns: repeat(8,minmax(0,1fr)); gap: 6px; }
.compact .hub-grid { grid-template-columns: repeat(4,minmax(0,1fr)); }
.hub-grid button { display: flex; flex-direction: column; align-items: center; gap: 9px; padding: 9px 3px;
  font-size: 13px; line-height: 1.4; font-weight: 600; border-radius: 14px; color: var(--ink);
  transition: background .16s ease, transform .16s ease; }
.hub-icon { position: relative; display: grid; place-items: center; width: 48px; height: 48px;
  border-radius: 16px; background: var(--tint); color: var(--symbol); }
.mint { --tint: var(--soft); --symbol: var(--accent); }
.orange { --tint: #ffebde; --symbol: #b54817; }
.rose { --tint: #ffe5ef; --symbol: #c8326e; }
.blue { --tint: #e2efff; --symbol: #275fb8; }
.purple { --tint: #eee7ff; --symbol: #7344bc; }
.gold { --tint: #fff1cb; --symbol: #a36a04; }
.pin-mark { position: absolute; top: -5px; right: -6px; display: grid; place-items: center;
  border: 2px solid var(--card); border-radius: 50%; width: 22px; height: 22px; background: var(--brand-solid, #167c68); color: white; }
[aria-pressed=true] .pin-mark { background: #bd3c4c; }
.hub-grid button[aria-pressed=true] { background: var(--soft); }
.hub-section.system { padding: 0; background: transparent; border: none; box-shadow: none; }
.system .hub-grid { display: flex; }
.system button { flex-direction: row; color: var(--muted); min-height: 44px; padding: 6px 10px; }
.system .hub-icon { width: 34px; height: 34px; border-radius: 11px; }
.hub-empty { text-align: center; padding: 24px 4px; }
@media (hover:hover) {
  .hub-grid button:hover { background: var(--shade); transform: translateY(-2px); }
}
.hub-grid button:active { transform: scale(.96); }
@media (prefers-reduced-motion: reduce) {
  .hub-grid button { transition: none; transform: none !important; }
}
@container (max-width: 920px) {
  .hub-grid { grid-template-columns: repeat(6,minmax(0,1fr)); }
  .hub-section.compact { grid-column: 1/-1; }
  .compact .hub-grid { grid-template-columns: repeat(6,minmax(0,1fr)); }
}
@container (max-width: 660px) {
  .hub-groups { gap: 12px; }
  .hub-section { padding: 14px 6px 8px; border-radius: 15px; }
  .hub-section h2 { font-size: 15px; margin: 0 0 6px 8px; }
  .hub-grid, .compact .hub-grid { grid-template-columns: repeat(4,minmax(0,1fr)); gap: 4px; }
  .hub-grid button { padding: 7px 1px; gap: 6px; font-size: 12px; }
  .hub-icon { width: 42px; height: 42px; border-radius: 14px; }
  .hub-toolbar { gap: 6px; margin-bottom: 12px; }
  .hub-toolbar .v-btn { font-size: 12px; padding-inline: 11px; }
}
@container (max-width: 355px) {
  .hub-toolbar { flex-wrap: wrap; }
  .hub-toolbar .v-text-field { flex-basis: 100%; }
  .hub-grid button { font-size: 11px; }
}
</style>
