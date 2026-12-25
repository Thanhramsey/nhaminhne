<script setup lang="ts">
import { ref } from 'vue'
import { VExpandTransition } from 'vuetify/components'
import { mdiChevronDown } from '@mdi/js'
withDefaults(defineProps<{ title: string; icon: string; count?: number; meta?: string; lazy?: boolean }>(), { lazy: true })
const expanded = ref(false)
const id = 'home-block-' + crypto.randomUUID()
</script>
<template>
  <section class="home-block" :class="{ expanded }">
    <button class="home-block-toggle" type="button" :aria-expanded="expanded" :aria-controls="id" @click="expanded = !expanded">
      <v-icon :icon="icon" size="21" class="home-block-icon" />
      <span class="home-block-heading"><strong>{{ title }}</strong><small v-if="meta">{{ meta }}</small></span>
      <span v-if="count !== undefined" class="home-block-count">{{ count }}</span>
      <v-icon :icon="mdiChevronDown" size="20" class="home-block-chevron" />
    </button>
    <v-expand-transition><div v-show="expanded" :id="id" class="home-block-body"><slot v-if="!lazy || expanded" /></div></v-expand-transition>
  </section>
</template>
<style scoped>
.home-block { padding:0 !important; min-width:0; overflow:hidden; background:var(--card); border:1px solid var(--line); border-radius:14px; }
.home-block-toggle { width:100%; display:flex; align-items:center; gap:10px; padding:15px 16px; min-height:58px; text-align:left; color:var(--ink); background:transparent; }
.home-block-icon { color:var(--accent); flex-shrink:0; }
.home-block-heading { display:grid; gap:3px; flex:1; min-width:0; }.home-block-heading strong { font-size:15px; }.home-block-heading small { font-size:11px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.home-block-count { min-width:28px; height:28px; display:grid; place-items:center; padding:0 6px; border-radius:9px; background:var(--soft); color:var(--accent); font-weight:700; font-size:12px; }
.home-block-chevron { transition:transform 180ms ease; color:var(--muted); }.expanded .home-block-chevron { transform:rotate(180deg); }
.home-block-body { padding:0 16px 14px; min-width:0; font-size:13px; }.home-block-body :deep(> section),.home-block-body :deep(> .weather-card) { margin:0; padding:0; border:0; border-radius:0; box-shadow:none; }
@media(prefers-reduced-motion:reduce) { .home-block-chevron { transition:none; } }
</style>
