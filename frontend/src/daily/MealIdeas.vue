<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { mdiArrowLeft, mdiMagnify, mdiRefresh, mdiChevronRight } from '@mdi/js'
import { today, viDate } from '../calendar/dates'
import { mealRecipes } from './mealRecipes'
import { recipes, type Article } from './tipSources'
import type { Tip } from './tips'
import WikiRecipe from './WikiRecipe.vue'

const remote = ref<Article[]>([]), loading = ref(true), failed = ref(false)
const query = ref(''), page = ref(1), group = ref('all')
const selected = ref<Tip|Article>()
const labels = { main:'Món chính', soup:'Canh & súp', vegetable:'Rau & món phụ', other:'Món khác' }
type Kind = keyof typeof labels
const normal = (s:string) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d')
function kind(t:Tip|Article):Kind {
  if ('meal' in t) return t.meal as Kind
  const n = normal(t.title)
  return /^(canh|sup)/.test(n)?'soup':/^(rau|cai |dau |nam )/.test(n)?'vegetable':
    /^(thit|ca |ga |bo |suon|tom|muc|trung)/.test(n)?'main':'other'
}
const all = computed(() => [...mealRecipes,...remote.value])
const changes = ref({main:0,soup:0,vegetable:0})
const seed = Number(today().replaceAll('-',''))
const menu = computed(() => (['main','soup','vegetable'] as const).map((key,i) => {
  const choices = all.value.filter(t=>kind(t)===key)
  return {key,dish:choices[(seed*7+i*13+changes.value[key])%choices.length]}
}))
const matches = computed(() => {
  const words = normal(query.value ?? '').trim().split(/\s+/)
  return all.value.filter(t=>(group.value==='all'||group.value===kind(t)) && words.every(w=>normal(t.title).includes(w)))
})
const pages = computed(() => Math.max(1,Math.ceil(matches.value.length/12)))
const visible = computed(() => matches.value.slice((page.value-1)*12,page.value*12))
let request:AbortController|undefined
async function load(force=false) {
  request?.abort()
  const current = request = new AbortController()
  const timeout = setTimeout(()=>current.abort(),15000)
  loading.value = true; failed.value = false
  try {
    const items=await recipes(current.signal,force,items=>{if(!current.signal.aborted)remote.value=items})
    if(request===current) remote.value=items
  }
  catch {if(request===current) failed.value = true}
  finally {clearTimeout(timeout);if(request===current) loading.value = false}
}
void load()
onBeforeUnmount(()=>request?.abort())
</script>
<template>
  <div class="meals">
    <template v-if="selected">
      <v-btn variant="text" color="primary" :prepend-icon="mdiArrowLeft" @click="selected=undefined">Thực đơn & công thức</v-btn>
      <h3>{{ selected.title }}</h3>
      <WikiRecipe v-if="'wiki' in selected && selected.wiki" :key="selected.wiki" :page="selected.wiki" :url="selected.url" />
      <template v-else>
        <small>{{ 'foodApi' in selected ? 'Công thức từ Ẩm thực Việt · Khẩu phần theo nguồn' : 'Công thức Nhà Mình Nè · Khoảng 2 người' }}</small>
        <strong>Nguyên liệu</strong><p>{{ selected.ingredients }}</p>
        <strong>Cách nấu</strong>
        <ol><li v-for="(step,i) in selected.steps" :key="i">{{ step }}</li></ol>
        <small v-if="'foodApi' in selected">Nguồn <a :href="selected.url" target="_blank" rel="noopener noreferrer">{{ selected.source }}</a> · MIT · © 2026 dangduycuong</small>
      </template>
    </template>
    <template v-else>
      <div class="menu-heading"><span><strong>Gợi ý hôm nay</strong><small>{{ viDate(today()) }} · Bữa cơm gia đình</small></span>
        <v-btn icon variant="tonal" color="primary" aria-label="Đổi cả thực đơn" @click="changes.main++;changes.soup++;changes.vegetable++"><v-icon :icon="mdiRefresh" /></v-btn>
      </div>
      <div class="menu-today">
        <div v-for="item in menu" :key="item.key" class="menu-item">
          <button @click="selected=item.dish"><small>{{ labels[item.key] }}</small><strong>{{ item.dish.title }}</strong><span>Xem cách nấu <v-icon :icon="mdiChevronRight" size="16" /></span></button>
          <v-btn icon size="small" variant="text" color="primary" :aria-label="'Đổi '+labels[item.key]" @click="changes[item.key]++"><v-icon :icon="mdiRefresh" size="18" /></v-btn>
        </div>
      </div>
      <div class="menu-search">
        <v-text-field v-model="query" label="Tìm món ăn" density="compact" hide-details :prepend-inner-icon="mdiMagnify" @update:model-value="page=1" />
        <v-select v-model="group" :items="[{title:'Tất cả món',value:'all'},...Object.entries(labels).map(([value,title])=>({title,value}))]" label="Nhóm món" density="compact" hide-details @update:model-value="page=1" />
      </div>
      <small v-if="loading" role="status">Đang bổ sung công thức trực tuyến…</small>
      <small v-else-if="failed">Chưa tải được nguồn trực tuyến. Các món có sẵn vẫn dùng được. <button @click="load(true)">Thử lại</button></small>
      <div class="menu-heading"><small>{{ matches.length }} công thức · Trang {{ page }}/{{ pages }}</small>
        <v-btn size="small" variant="text" :disabled="loading" :prepend-icon="mdiRefresh" @click="load(true)">Làm mới nguồn</v-btn>
      </div>
      <div class="recipe-list">
        <button v-for="t in visible" :key="t.id" @click="selected=t">
          <span>{{ t.title }}<small>{{ 'wiki' in t?'Wikibooks · Tiếng Việt':'foodApi' in t?'Ẩm thực Việt · Tiếng Việt':'Nhà Mình Nè · '+('minutes' in t?t.minutes+' phút':'Có sẵn') }}</small></span>
          <v-icon :icon="mdiChevronRight" size="18" />
        </button>
      </div>
      <p v-if="!visible.length">Chưa có món phù hợp.</p>
      <div class="menu-pages">
        <v-btn variant="text" :disabled="page===1" @click="page--">Trước</v-btn>
        <span>{{ page }}/{{ pages }}</span>
        <v-btn variant="text" :disabled="page===pages" @click="page++">Sau</v-btn>
      </div>
    </template>
  </div>
</template>
<style scoped>
.meals { display:grid; gap:12px; font-size:14px; min-width:0 }
.meals small { display:block; font-size:12px; color:var(--muted) }
.menu-heading,.menu-pages { display:flex; justify-content:space-between; align-items:center; gap:8px }
.menu-today { display:grid; gap:8px }
.menu-item { display:flex; align-items:center; border-radius:12px; background:var(--soft); padding:8px 6px 8px 12px; gap:6px }
.menu-item>button:first-child { flex:1; text-align:left; display:grid; gap:4px; padding:4px 0; min-width:0 }
.menu-item span { color:var(--accent); font-size:12px }
.menu-search { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(0,1fr); gap:10px; margin-top:6px }
.recipe-list>button { width:100%; display:flex; justify-content:space-between; text-align:left; padding:12px 0; gap:10px; border-bottom:1px solid var(--line) }
.recipe-list small { margin-top:4px }
.meals ol { padding-left:22px; display:grid; gap:10px }
.meals p { margin:0; line-height:1.7 }
@media(max-width:370px){.menu-search{grid-template-columns:minmax(0,1fr)}}
</style>
