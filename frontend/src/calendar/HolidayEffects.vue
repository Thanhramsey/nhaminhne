<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { VCard, VDialog, VSwitch } from 'vuetify/components'
import { mdiCalendarMonthOutline, mdiCheckCircle, mdiClose, mdiFlower, mdiSnowflake } from '@mdi/js'
import HolidayArt from './HolidayArt.vue'
import { lunar, min, max } from './dates'

const props = defineProps<{ date: string; userId: number }>()
const open = defineModel<boolean>({ required: true })
const choices = [
  { key: 'auto', icon: mdiCalendarMonthOutline, name: 'Tự động theo mùa', description: 'Noel từ 1–25/12. Tết từ 23 tháng Chạp đến hết mùng 10 tháng Giêng.' },
  { key: 'noel', icon: mdiSnowflake, name: 'Noel', description: 'Cành thông, quả châu và tuyết rơi.' },
  { key: 'tet', icon: mdiFlower, name: 'Tết Nguyên đán', description: 'Hoa mai, hoa đào và đèn lồng đỏ.' },
] as const
type Mode = typeof choices[number]['key']
const storageKey = 'nhaminh.holiday.v1.' + props.userId
const enabled = ref(true)
const mode = ref<Mode>('auto')
const temporary = ref(false)
try {
  const saved = JSON.parse(localStorage.getItem(storageKey) || '{}')
  enabled.value = saved?.enabled !== false
  mode.value = choices.find(item => item.key === saved?.mode)?.key ?? 'auto'
} catch { temporary.value = true }
watch([enabled, mode], () => {
  try {
    localStorage.setItem(storageKey, JSON.stringify({ enabled: enabled.value, mode: mode.value }))
    temporary.value = false
  } catch { temporary.value = true }
}, { flush: 'sync' })

const season = computed(() => {
  if (!enabled.value) return
  if (mode.value !== 'auto') return mode.value
  const md = props.date.slice(5)
  if (md >= '12-01' && md <= '12-25') return 'noel'
  if (props.date < min || props.date > max) return
  const d = lunar(props.date)
  if (!d.isLeap && ((d.month === 12 && d.date >= 23) || (d.month === 1 && d.date <= 10))) return 'tet'
})
const christmas = computed(() => season.value === 'noel')
// Stable positions and staggered starts avoid a burst when entering a space.
const flakes = Array.from({ length: 28 }, (_, i) => ({
  left: (i * 37 + 3) % 100 + '%',
  '--size': 4 + (i * 5) % 8 + 'px',
  '--sway': (i % 2 ? -1 : 1) * (14 + i % 5 * 6) + 'px',
  '--fall': 12 + (i * 7) % 11 + 's',
  '--offset': -(i * 4.73 % 17) + 's',
}))
</script>

<template>
  <div v-if="season" class="holiday-crown" aria-hidden="true">
    <HolidayArt :christmas="christmas" />
  </div>
  <div v-if="season" :key="season" class="festive" :class="season" aria-hidden="true">
    <span v-for="(style, i) in flakes" :key="i" class="fall" :style="style">
      <svg v-if="christmas && i % 5 === 1" viewBox="-10 -10 20 20" fill="none" stroke="#7ab6d3" stroke-width="1.4" stroke-linecap="round">
        <path v-for="j in 6" :key="j" :transform="'rotate('+j*60+')'" d="M0 0V-9M-2.5 -6L0 -4L2.5 -6" />
      </svg>
      <i v-else />
    </span>
  </div>
  <v-dialog v-model="open" attach=".v-application" max-width="440" aria-label="Hiệu ứng lễ hội">
    <v-card class="holiday-card">
      <div class="holiday-head">
        <h2>Hiệu ứng lễ hội</h2>
        <v-btn icon variant="text" aria-label="Đóng" @click="open = false"><v-icon :icon="mdiClose" /></v-btn>
      </div>
      <v-switch v-model="enabled" label="Bật hiệu ứng" hide-details inset color="primary" />
      <div v-if="season" class="holiday-preview" :class="season" aria-hidden="true">
        <HolidayArt :christmas="christmas" />
      </div>
      <div v-if="enabled" class="options" role="group" aria-label="Chế độ hiệu ứng">
        <button v-for="choice in choices" :key="choice.key" type="button" :class="choice.key"
          :aria-pressed="mode === choice.key" @click="mode = choice.key">
          <v-icon :icon="choice.icon" size="26" />
          <span><strong>{{ choice.name }}</strong><small>{{ choice.description }}</small></span>
          <v-icon v-if="choice.key === mode" :icon="mdiCheckCircle" size="20" color="primary" />
        </button>
      </div>
      <small role="status">{{ temporary ? 'Chưa lưu được trên thiết bị này.' : 'Tự lưu theo tài khoản trên thiết bị này.' }}</small>
      <v-btn color="primary" block @click="open = false">Xong</v-btn>
    </v-card>
  </v-dialog>
</template>

<style scoped>
.holiday-card { padding:16px 20px 20px; color:var(--ink); overflow:auto; }
.holiday-head { display:flex; align-items:center; justify-content:space-between; }
.holiday-head h2 { font-size:19px; }
.options { display:grid; gap:10px; }
.options button { display:grid; grid-template-columns:30px 1fr 20px; gap:10px; align-items:center; text-align:left; padding:12px; border:1px solid var(--line); border-radius:14px; font-size:14px; }
.options button[aria-pressed=true] { border-color:var(--accent); background:var(--soft); }
.options .auto > :first-child { color:var(--accent); }
.options .noel > :first-child { color:#349bcd; }
.options .tet > :first-child { color:#ec6052; }
.holiday-card small { display:block; margin-top:3px; color:var(--muted); font-size:12px; line-height:1.55; }
.holiday-card > small { margin:14px 0; }
.holiday-preview { flex:none; margin:0 0 12px; border-radius:14px; background:linear-gradient(150deg,#103541,#236456); }
.holiday-preview.tet { background:linear-gradient(150deg,#fff4d5,#ffe2d8); }
.holiday-preview svg { display:block; width:100%; height:88px; }
.holiday-crown { flex:1 1 0; min-width:0; align-self:stretch; position:relative; margin:-24px 0 -10px; overflow:hidden; pointer-events:none; }
.holiday-crown svg { position:absolute; left:50%; transform:translateX(-50%); width:clamp(148px,100%,320px); height:100%; }
.festive { position:fixed; inset:var(--bar) 0 0 var(--rail); overflow:hidden; pointer-events:none; user-select:none; z-index:6; contain:strict; }
.fall { position:absolute; top:-24px; width:var(--size); animation:fall var(--fall) linear var(--offset) infinite; }
.fall > * { display:block; width:100%; aspect-ratio:1; animation:drift 4s ease-in-out var(--offset) infinite alternate; }
.noel .fall svg { width:15px; }
.noel .fall i { border-radius:50%; background:radial-gradient(circle at 35% 30%,white 20%,#acd7ed 85%); box-shadow:0 0 5px #84bfde80; }
.noel .fall:nth-child(3n) i { filter:blur(1.5px); }
.tet .fall i { border-radius:85% 20% 80% 35%; background:linear-gradient(40deg,#ec5574,#ffb0ba 70%,#ffe3db); }
.tet .fall:nth-child(3n) i { background:linear-gradient(40deg,#ed8812,#ffd245 62%,#fff0ac); }
@keyframes fall {
  0%,100% { opacity:0 }
  9%,80% { opacity:.55 }
  100% { transform:translateY(105vh); transform:translateY(105dvh) }
}
@keyframes drift {
  from { transform:translateX(0) rotate(-35deg) }
  55% { transform:translateX(var(--sway)) rotate(55deg) rotateY(65deg) }
  to { transform:translateX(0) rotate(145deg) }
}
@media(max-width:959px) {
  .holiday-crown { margin:-18px -6px -6px; }
  .festive { top:calc(var(--bar) + env(safe-area-inset-top,0px)); bottom:calc(66px + env(safe-area-inset-bottom,0px)); }
  .fall:nth-child(n+13) { display:none; }
}
@media(prefers-reduced-motion:reduce) { .festive { display:none; } }
@media print { .festive,.holiday-crown { display:none; } }
</style>
