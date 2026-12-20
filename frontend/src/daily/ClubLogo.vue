<script setup lang="ts">
import { ref } from 'vue'
import { mdiShieldOutline } from '@mdi/js'

defineProps<{ src: string | null }>()
const failed = ref<string>()
</script>

<template>
  <span class="crest" aria-hidden="true">
    <img v-if="src && src !== failed" :key="src" :src="src" alt="" width="24" height="24"
      referrerpolicy="no-referrer" loading="lazy" decoding="async" @error="failed = src ?? undefined" />
    <v-icon v-else :icon="mdiShieldOutline" size="20" />
  </span>
</template>

<style scoped>
.crest { display: inline-grid; place-items: center; width: 26px; height: 26px; flex: none; color: var(--muted); }
img { object-fit: contain; border-radius: 4px; }
.v-theme--night .crest img { padding: 2px; background: white; }
</style>
