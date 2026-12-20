<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { VueDraggable } from 'vue-draggable-plus'
import { VDialog, VCard, VCheckbox } from 'vuetify/components'
import { mdiDrag, mdiChevronUp, mdiChevronDown, mdiTuneVariant } from '@mdi/js'
const props = defineProps<{ storageKey: string; desktop: boolean }>()
const labels = {
  brief: 'Bản tin buổi sáng', lunar: 'Nhắc mùng 1 và rằm', agenda: 'Cần nhớ và 30 ngày tới',
  birthdays: 'Sinh nhật', today: 'Lịch hôm nay', shortcuts: 'Truy cập nhanh',
  weather: 'Thời tiết', month: 'Lịch tháng âm dương', memories: 'Kỷ niệm',
}
type Block = keyof typeof labels
const defaults = Object.keys(labels) as Block[]
const side = new Set<Block>(['today','weather','shortcuts'])
const order = ref<Block[]>([])
const hidden = ref<Block[]>([])
const draft = ref<Block[]>([])
const disabled = ref<Block[]>([])
const editing = ref(false)
const temporary = ref(false)
const visible = computed(() => order.value.filter(key => !hidden.value.includes(key)))
const columns = computed(() => props.desktop
  ? [visible.value.filter(k => !side.has(k)),visible.value.filter(k => side.has(k))].filter(c => c.length)
  : [visible.value])
watch(() => props.storageKey, key => {
  editing.value = false
  temporary.value = false
  order.value = [...defaults]
  hidden.value = []
  try {
    const saved = JSON.parse(localStorage.getItem(key) || 'null')
    if (Array.isArray(saved?.order) && Array.isArray(saved.hidden)) {
      order.value = [...new Set<Block>([...saved.order.filter((k: Block) => defaults.includes(k)), ...defaults])]
      hidden.value = defaults.filter(k => saved.hidden.includes(k))
      if (hidden.value.length === defaults.length) hidden.value = []
    }
  } catch { temporary.value = true }
}, { immediate:true })
function configure() {
  draft.value = [...order.value]
  disabled.value = [...hidden.value]
  editing.value = true
}
function move(index:number, by:number) {
  const [item] = draft.value.splice(index,1)
  draft.value.splice(index + by,0,item)
}
function save() {
  order.value = draft.value
  hidden.value = disabled.value
  try {
    localStorage.setItem(props.storageKey, JSON.stringify({ order:order.value, hidden:hidden.value }))
    temporary.value = false
  } catch { temporary.value = true }
  editing.value = false
}
</script>
<template>
  <div class="layout-toolbar">
    <slot name="filter" />
    <v-btn size="small" variant="text" color="primary" :prepend-icon="mdiTuneVariant" @click="configure">Tùy chỉnh</v-btn>
  </div>
  <small v-if="temporary" role="status">Bố cục chỉ dùng trong lần mở này.</small>
  <div class="home-grid configured" :class="{ single: columns.length === 1 }">
    <div v-for="(column,i) in columns" :key="i" :class="desktop && side.has(column[0]) ? 'home-aside' : 'home-main'">
      <template v-for="key in column" :key="key"><slot :name="key" :weatherVisible="visible.includes('weather')" /></template>
    </div>
  </div>
  <v-dialog v-model="editing" attach=".v-application" max-width="490" aria-label="Tùy chỉnh trang chủ">
    <v-card class="layout-editor">
      <h2>Tùy chỉnh trang chủ</h2>
      <small>Kéo để sắp xếp, bỏ tích để ẩn. Máy tính giữ lịch hôm nay, thời tiết và lối tắt ở cột riêng.</small>
      <VueDraggable v-model="draft" handle=".handle" :animation="150" class="layout-list">
        <div v-for="(key,i) in draft" :key="key" class="layout-row">
          <span class="handle"><v-icon :icon="mdiDrag" /></span>
          <v-checkbox :model-value="!disabled.includes(key)" :label="labels[key]" density="compact" hide-details color="primary"
            @update:model-value="on => disabled = on ? disabled.filter(k => k !== key) : [...disabled,key]" />
          <v-btn icon variant="text" size="small" :disabled="!i" :aria-label="'Đưa lên ' + labels[key]" @click="move(i,-1)"><v-icon :icon="mdiChevronUp" /></v-btn>
          <v-btn icon variant="text" size="small" :disabled="i === draft.length-1" :aria-label="'Đưa xuống ' + labels[key]" @click="move(i,1)"><v-icon :icon="mdiChevronDown" /></v-btn>
        </div>
      </VueDraggable>
      <small v-if="disabled.length === defaults.length">Chọn ít nhất một mục.</small>
      <div class="layout-footer">
        <v-btn variant="text" @click="draft = [...defaults]; disabled = []">Mặc định</v-btn>
        <v-btn variant="text" @click="editing = false">Hủy</v-btn>
        <v-btn color="primary" :disabled="disabled.length === defaults.length" @click="save">Lưu</v-btn>
      </div>
    </v-card>
  </v-dialog>
</template>
<style scoped>
.layout-toolbar,.layout-footer { display:flex; gap:6px; align-items:center; justify-content:flex-end; flex-wrap:wrap; }
.layout-toolbar { margin-bottom:10px; }
.layout-toolbar :deep(.calendar-source-filter) { flex:1; min-width:150px; margin:0 auto 0 0; }
.layout-editor { padding:16px; display:flex; flex-direction:column; gap:10px; color:var(--ink); }
.layout-editor h2 { font-size:18px; }
.layout-list { overflow-y:auto; min-height:80px; }
.layout-row { display:grid; grid-template-columns:28px 1fr auto auto; align-items:center; border-bottom:1px solid var(--line); }
.layout-row :deep(.v-label) { font-size:14px; }
.handle { touch-action:none; cursor:grab; color:var(--muted); }
.single { grid-template-columns:minmax(0,1fr); }
.configured > div { display:flex; flex-direction:column; gap:16px; min-width:0; }
.home-grid.configured > div > :deep(*) { margin-block:0; order:0; }
@media(max-width:959px) { .configured > div { gap:12px; } }
</style>
