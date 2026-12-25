<script setup lang="ts">
withDefaults(defineProps<{ size?: number; decorative?: boolean }>(), { size: 40, decorative: false })
</script>
<template>
  <span class="brand-mark" :style="{ width: size + 'px', height: size + 'px' }"><img src="/brand-v2.svg" :alt="decorative ? '' : 'Nhà Mình Nè!'" :width="size" :height="size" decoding="async" /></span>
</template>
<style scoped>
.brand-mark { display:inline-flex; flex:0 0 auto; align-items:center; justify-content:center; vertical-align:middle; line-height:0; border-radius:23%; }
.brand-mark img { display:block; width:100%; height:100%; object-fit:contain; }
</style>
