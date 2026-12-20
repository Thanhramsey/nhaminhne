<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import { mdiCubeOutline, mdiFullscreen, mdiFullscreenExit } from '@mdi/js'
const Canvas = defineAsyncComponent(()=>import('./RelaxSceneCanvas.vue'))
const props=defineProps<{userId:number}>()
const enabled = ref(true), expanded = ref(false)
const theme = ref<'sunset'|'rain'|'forest'>('sunset')
const preferenceKey='nhaminh.relax.scene.'+props.userId
try {
  const saved=JSON.parse(localStorage.getItem(preferenceKey)||'{}')
  if(typeof saved.enabled==='boolean') enabled.value=saved.enabled
  if(['sunset','rain','forest'].includes(saved.theme)) theme.value=saved.theme
} catch { /* Device preferences are optional. */ }
watch([enabled,theme],()=>{
  try {localStorage.setItem(preferenceKey,JSON.stringify({enabled:enabled.value,theme:theme.value}))} catch { /* Keep the current session usable. */ }
})
const label = computed(()=>({sunset:'Chiều bên hồ',rain:'Đêm mưa ấm',forest:'Sớm trong rừng'})[theme.value])
</script>
<template>
  <section class="relax-scene" :class="{expanded}">
    <header>
      <span><v-icon :icon="mdiCubeOutline" size="18" /> Không gian thư giãn</span>
      <v-btn size="small" variant="text" :aria-pressed="enabled" @click="enabled=!enabled;expanded=false">{{ enabled?'Tắt cảnh':'Bật cảnh 3D' }}</v-btn>
    </header>
    <template v-if="enabled">
      <div class="scene-controls">
        <v-select v-model="theme" :items="[{title:'Chiều bên hồ',value:'sunset'},{title:'Đêm mưa ấm',value:'rain'},{title:'Sớm trong rừng',value:'forest'}]" label="Khung cảnh" density="compact" hide-details />
        <v-btn icon variant="text" :aria-label="expanded?'Thu nhỏ cảnh':'Mở rộng cảnh'" @click="expanded=!expanded"><v-icon :icon="expanded?mdiFullscreenExit:mdiFullscreen" /></v-btn>
      </div>
      <Canvas :key="theme" :theme="theme" :label="label" />
      <small>Vuốt ngang để ngắm cảnh · Âm thanh chỉnh riêng bên dưới</small>
    </template>
  </section>
</template>
<style scoped>
.relax-scene { border:1px solid var(--line); border-radius:16px; padding:10px; margin-bottom:14px; background:var(--card) }
header { display:flex; justify-content:space-between; align-items:center; gap:6px }
header>span { display:flex; gap:6px; align-items:center; font-weight:600; font-size:14px }
.scene-controls { display:flex; align-items:center; gap:4px; margin:6px 0 10px }
.scene-controls>.v-select { flex:1; min-width:0 }
small { display:block; font-size:11px; color:var(--muted); margin-top:7px }
.expanded :deep(.scene-canvas) { height:min(55dvh,480px) }
</style>
