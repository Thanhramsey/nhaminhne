<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { VBtn, VIcon, VDialog, VCard, VCheckbox, VTextField } from 'vuetify/components'
import { mdiArrowUp, mdiArrowDown, mdiTuneVariant } from '@mdi/js'
type Action = { key: string; title: string; icon: string }
const props = defineProps<{ options: Action[]; preferenceKey: string }>()
const emit = defineEmits<{ open: [key: string] }>()
const keys = ref<string[]>([])
const draft = ref<string[]>([])
const editing = ref(false)
const query = ref('')
const normalize = (value: string) => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replaceAll('đ', 'd')
const matching = computed(() => props.options.filter(option => normalize(option.title).includes(normalize(query.value.trim()))))
const storageError = ref(false)
const visible = computed(() => keys.value.map((key) => props.options.find((a) => a.key === key)).filter((a): a is Action => !!a))
const minimum = computed(() => Math.min(4, props.options.length))
const maximum = computed(() => Math.min(8, props.options.length))
const currentPreferenceKey = computed(() => props.preferenceKey + '.v2')
watch(() => [props.preferenceKey, props.options.map((a) => a.key).join(',')], () => {
  editing.value = false
  storageError.value = false
  const allowed = props.options.map((a) => a.key)
  if (!allowed.length) { keys.value = []; return }
  let selected: unknown
  let legacy = false
  try {
    const current = localStorage.getItem(currentPreferenceKey.value)
    const stored = current ?? localStorage.getItem(props.preferenceKey)
    legacy = current === null && stored !== null
    selected = JSON.parse(stored ?? 'null')
  } catch { storageError.value = true }
  const restored = Array.isArray(selected) ? [...new Set(selected.filter((key): key is string => typeof key === 'string' && allowed.includes(key)))].slice(0, maximum.value) : []
  keys.value = restored.length >= minimum.value ? restored : allowed.slice(0, maximum.value)
  if (legacy && Array.isArray(selected) && selected.length === 6 && restored.length >= minimum.value) {
    keys.value = [...restored, ...allowed.filter(key => !restored.includes(key))].slice(0, maximum.value)
  }
  if (legacy && !storageError.value) {
    try { localStorage.setItem(currentPreferenceKey.value, JSON.stringify(keys.value)) } catch { storageError.value = true }
  }
}, { immediate: true })
function configure() { draft.value = [...keys.value]; query.value = ''; storageError.value = false; editing.value = true }
function toggle(key: string, checked: boolean | null) {
  if (checked && !draft.value.includes(key) && draft.value.length < maximum.value) draft.value.push(key)
  else if (!checked) draft.value = draft.value.filter((k) => k !== key)
}
function move(index: number, offset: number) {
  const next = index + offset
  if (next < 0 || next >= draft.value.length) return
  const copy = [...draft.value]; [copy[index], copy[next]] = [copy[next], copy[index]]; draft.value = copy
}
function save() {
  if (draft.value.length < minimum.value || draft.value.length > maximum.value) return
  keys.value = [...draft.value]
  try { localStorage.setItem(currentPreferenceKey.value, JSON.stringify(keys.value)); editing.value = false }
  catch { storageError.value = true; editing.value = false }
}
</script>

<template>
  <section class="shortcuts favorite-shortcuts">
    <header><h2>Truy cập nhanh</h2><button class="shortcut-settings" aria-label="Tùy chỉnh lối tắt" title="Tùy chỉnh lối tắt" @click="configure"><v-icon :icon="mdiTuneVariant" size="20" /></button></header>
    <div class="shortcut-grid">
      <button v-for="action in visible" :key="action.key" :aria-label="action.title" @click="emit('open', action.key)"><span class="shortcut-symbol"><v-icon :icon="action.icon" /></span><span class="shortcut-label">{{ action.title }}</span></button>
    </div>
    <p v-if="storageError" class="shortcut-storage-message" role="status">Không thể đọc hoặc lưu lựa chọn trên thiết bị này.</p>
    <v-dialog v-model="editing" max-width="640" attach=".v-application" scrollable aria-label="Tùy chỉnh lối tắt Trang chủ">
      <v-card class="pa-4 shortcut-customizer">
        <h2>Lối tắt của bạn</h2><p>Chọn {{ minimum }}–{{ maximum }} mục. Dùng mũi tên để sắp xếp.</p>
        <v-text-field :model-value="query" @update:model-value="query = $event ?? ''" label="Tìm tiện ích để ghim" density="compact" variant="outlined" hide-details clearable maxlength="100" />
        <p>{{ draft.length }}/{{ maximum }} đã chọn · {{ matching.length }} mục phù hợp</p>
        <div class="shortcut-option-grid"><v-checkbox v-for="action in matching" :key="action.key" :model-value="draft.includes(action.key)" :disabled="draft.length >= maximum && !draft.includes(action.key)" :label="action.title" density="compact" hide-details @update:model-value="toggle(action.key, $event)" /></div>
        <h3>Thứ tự hiển thị · {{ draft.length }}/{{ maximum }}</h3>
        <div v-for="(key, index) in draft" :key="key" class="shortcut-order-row"><span>{{ index + 1 }}. {{ options.find((a) => a.key === key)?.title }}</span><v-btn icon variant="text" :disabled="index === 0" :aria-label="'Đưa ' + options.find((a) => a.key === key)?.title + ' lên'" @click="move(index, -1)"><v-icon :icon="mdiArrowUp" size="20" /></v-btn><v-btn icon variant="text" :disabled="index === draft.length - 1" :aria-label="'Đưa ' + options.find((a) => a.key === key)?.title + ' xuống'" @click="move(index, 1)"><v-icon :icon="mdiArrowDown" size="20" /></v-btn></div>
        <div class="shortcut-customizer-footer"><v-btn variant="text" @click="draft = options.slice(0, maximum).map((a) => a.key)">Mặc định</v-btn><v-btn variant="text" @click="editing = false">Hủy</v-btn><v-btn color="primary" :disabled="draft.length < minimum || draft.length > maximum" @click="save">Lưu lối tắt</v-btn></div>
      </v-card>
    </v-dialog>
  </section>
</template>

<style>
.favorite-shortcuts > header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.favorite-shortcuts > header h2 { margin: 0; border: 0; }
.favorite-shortcuts .shortcut-settings { display: grid; place-items: center; min-width: 44px; min-height: 44px; width: auto; padding: 0; border: 0; color: var(--accent); }
.favorite-shortcuts .shortcut-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px 8px; }
.favorite-shortcuts .shortcut-grid > button { display: flex; flex-direction: column; align-items: center; justify-content: flex-start; gap: 7px; border: 0; padding: 8px 4px; text-align: center; min-height: 84px; font-size: 12px; }
.favorite-shortcuts .shortcut-symbol { width: 42px; height: 42px; border-radius: 12px; background: var(--soft); }
.favorite-shortcuts .shortcut-symbol .v-icon { margin: 0; font-size: 24px; }
.home-grid .favorite-shortcuts .shortcut-grid > button:nth-child(n + 5) { display: flex; }
.home-grid .favorite-shortcuts { display: block; }
.shortcut-customizer { max-height: calc(100dvh - 48px); overflow-y: auto; }
.shortcut-customizer h2 { font-size: 19px; }
.shortcut-customizer h3 { margin-block: 14px 8px; font-size: 14px; }
.shortcut-customizer p, .shortcut-storage-message { font-size: 12px; color: var(--muted); }
.shortcut-option-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
.shortcut-order-row { display: flex; align-items: center; gap: 4px; border-bottom: 1px solid var(--line); }
.shortcut-order-row > span { flex: 1; font-size: 13px; }
.shortcut-order-row .v-btn { width: 44px; height: 44px; }
.shortcut-customizer-footer { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; padding-top: 16px; position: sticky; bottom: -16px; background: var(--card); }
@media (max-width: 359px) { .favorite-shortcuts .shortcut-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } .shortcut-option-grid { grid-template-columns: 1fr; } }
</style>
