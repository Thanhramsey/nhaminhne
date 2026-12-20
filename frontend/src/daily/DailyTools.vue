<script setup lang="ts">
import { defineAsyncComponent } from 'vue'
import { VDialog, VCard } from 'vuetify/components'
import { mdiClose } from '@mdi/js'
import type { DailyKey } from '../calendar/utilityCatalog'
const FootballBoard = defineAsyncComponent(() => import('./FootballBoard.vue'))
const DepositRates = defineAsyncComponent(() => import('./DepositRates.vue'))
const VehicleInspection = defineAsyncComponent(() => import('./VehicleInspection.vue'))
const MarketBoard = defineAsyncComponent(() => import('./MarketBoard.vue'))
const MealIdeas = defineAsyncComponent(() => import('./MealIdeas.vue'))
const OutageSchedule = defineAsyncComponent(() => import('./OutageSchedule.vue'))
const WeatherCard = defineAsyncComponent(() => import('../weather/WeatherCard.vue'))
const current = defineModel<{ key: DailyKey; title: string }>()
defineProps<{ fixtures?: boolean }>()
</script>
<template>
    <v-dialog :model-value="!!current" attach=".v-application" :max-width="current?.key === 'inspection' ? 960 : current?.key === 'rates' ? 760 : 600" :aria-label="current?.title" @update:model-value="current = undefined">
      <v-card v-if="current" class="daily-dialog">
        <header><h2>{{ current.title }}</h2><v-btn variant="text" icon aria-label="Đóng" @click="current = undefined"><v-icon :icon="mdiClose" /></v-btn></header>
        <div class="daily-body">
          <MarketBoard v-if="current.key === 'gold' || current.key === 'fuel' || current.key === 'coffee'" :key="current.key" :product="current.key" />
          <MealIdeas v-else-if="current.key === 'meals'" />
          <WeatherCard v-else-if="current.key === 'rain'" />
          <OutageSchedule v-else-if="current.key === 'outage'" />
          <FootballBoard v-else-if="current.key === 'football'" :fixtures="fixtures" />
          <DepositRates v-else-if="current.key === 'rates'" />
          <VehicleInspection v-else-if="current.key === 'inspection'" />
        </div>
      </v-card>
    </v-dialog>
</template>
<style scoped>
.daily-dialog header { display: flex; justify-content: space-between; align-items: center; padding: 6px 8px 6px 18px; border-bottom: 1px solid var(--line); }
header h2 { font-size: 18px; margin: 0; }
.daily-body { padding: 18px; overflow-y: auto; overscroll-behavior: contain; }
.daily-body :deep(.weather-card) { padding: 0; border: none; margin: 0; }
@media(max-width:599px){ .daily-body { padding: 13px; }}
</style>
