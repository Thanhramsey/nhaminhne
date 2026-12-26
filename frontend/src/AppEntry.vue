<script setup lang="ts">
import { computed, defineAsyncComponent } from 'vue'
import { useRoute } from 'vue-router'
import Home from './Home.vue'

const route = useRoute()
const shared = computed(() => new URLSearchParams(route.hash.slice(1)).has('document_share'))
const SharedDocument = defineAsyncComponent(() => import('./documents/SharedDocument.vue'))
</script>

<template>
  <SharedDocument v-if="shared" :key="route.hash" />
  <Home v-else />
</template>
