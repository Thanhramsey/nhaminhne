<script setup lang="ts">
import { useDisplay } from 'vuetify'
import { VBtn, VIcon } from 'vuetify/components'
defineProps<{ label: string; icon: string }>()
const { mdAndUp } = useDisplay()
</script>
<template>
  <v-btn class="compact-action" :icon="!mdAndUp"
    :aria-label="label" :title="label"><v-icon :icon="icon" size="20" /><span v-if="mdAndUp" class="compact-action-label">{{ label }}</span></v-btn>
</template>
<style scoped>
.compact-action-label { margin-inline-start:8px; }
@media(max-width:959px) { .v-btn.compact-action { width:44px !important; min-width:44px !important; height:44px; padding:0 !important; flex:0 0 44px !important; } }
</style>
