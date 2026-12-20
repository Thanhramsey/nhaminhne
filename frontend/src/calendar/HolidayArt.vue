<script setup lang="ts">
import { getCurrentInstance } from 'vue'
defineProps<{ christmas: boolean }>()
// The small preview and the page illustration can share a document.
const prefix = 'fest-' + getCurrentInstance()!.uid + '-'
const paint = (id: string) => 'url(#' + prefix + id + ')'
const sprigs = [
  [151, 9, -6], [132, 16, 5], [113, 17, 12], [94, 15, 19],
  [75, 11, 17], [56, 6, 14], [36, 3, 8],
]
const flowers = [
  [12, 37, .5], [36, 24, .87], [55, 27, .58], [66, 10, .68], [81, 18, 1],
  [98, 8, .7], [117, 19, .76], [139, 28, .48], [126, 5, .45],
]
</script>
<template>
  <svg viewBox="0 0 320 96" preserveAspectRatio="xMidYMin meet" fill="none" aria-hidden="true">
    <defs>
      <radialGradient :id="prefix + 'ruby'" cx=".34" cy=".26" r=".76">
        <stop stop-color="#ffab84"/><stop offset=".37" stop-color="#ed4241"/><stop offset=".82" stop-color="#bb1635"/><stop offset="1" stop-color="#841735"/>
      </radialGradient>
      <radialGradient :id="prefix + 'gold'" cx=".33" cy=".22" r=".83">
        <stop stop-color="#fffad7"/><stop offset=".45" stop-color="#ffda76"/><stop offset="1" stop-color="#c67122"/>
      </radialGradient>
      <radialGradient :id="prefix + 'light'">
        <stop stop-color="#fffde1"/><stop offset=".18" stop-color="#ffe482"/><stop offset="1" stop-color="#ffab35" stop-opacity="0"/>
      </radialGradient>
      <radialGradient :id="prefix + 'silk'" r=".66">
        <stop stop-color="#ff9743"/><stop offset=".52" stop-color="#ed4529"/><stop offset="1" stop-color="#99142b"/>
      </radialGradient>
      <g :id="prefix + 'star'">
        <path d="M0-8Q1-1 6 0Q1 1 0 8Q-1 1-6 0Q-1-1 0-8" fill="#efa937"/>
        <circle r="2" fill="#fff2aa"/>
      </g>
      <g :id="prefix + 'sprig'" stroke-linecap="round">
        <path d="M0 0L-42 1" stroke="#28594c" stroke-width="2"/>
        <path v-for="j in 8" :key="j" :transform="'translate(' + (-4*j) + ',0)'"
          :d="'M1 0l-9 -' + (11-j) + 'M0 0l-10 ' + (13-j)"
          :stroke="j%2 ? '#176454' : '#339274'" stroke-width="2.8"/>
        <path d="M-4 0l-12 3m1-3-12 4m2-4-11 3" stroke="#94c494" stroke-width="1.6"/>
      </g>
      <g :id="prefix + 'blossom'">
        <path v-for="j in 5" :key="j" :transform="'rotate(' + (j*72) + ')'"
          d="M0 1C-10-5-5-15 0-11C5-15 10-5 0 1" fill="currentColor" stroke="#fff2cf" stroke-width=".55"/>
        <circle r="3.7" fill="#e97329"/>
        <circle v-for="j in 7" :key="j" :transform="'rotate(' + (j*360/7) + ')'" cy="-3.7" r="1" fill="#fff3a9"/>
      </g>
      <g :id="prefix + 'lantern'">
        <path d="M0 0V19M0 57V71" stroke="#bb641e" stroke-width="2"/>
        <path d="M0 67L-4 83H4Z" fill="#d93724"/>
        <path d="M-1 69L-2 82M1 69L2 82" stroke="#ffc155"/>
        <circle cy="65" r="3.5" :fill="paint('gold')"/>
        <rect x="-10" y="13" width="20" height="48" rx="3" :fill="paint('gold')"/>
        <rect x="-23" y="18" width="46" height="38" rx="17" :fill="paint('silk')"/>
        <path d="M-7 18C-20 26-20 48-7 56M7 18C20 26 20 48 7 56M-3 18C-9 26-9 48-3 56M3 18C9 26 9 48 3 56" stroke="#ffcd70" opacity=".65"/>
        <path d="M-10 18H10M-10 56H10" stroke="#9b1e23" stroke-width="2"/>
        <path d="M0 25L11 37L0 49L-11 37Z" fill="#ac1f2a" stroke="#ffd270"/>
        <use :href="'#' + prefix + 'blossom'" transform="translate(0 37) scale(.57)" color="#ffd569"/>
      </g>
    </defs>
    <g v-if="christmas">
      <g v-for="side in [0,1]" :key="side" :transform="side ? 'translate(320) scale(-1 1)' : ''">
        <path d="M3 1Q99 37 160 6" stroke="#234c43" stroke-width="6"/>
        <use v-for="([x,y,r], j) in sprigs" :key="j" :href="'#'+prefix+'sprig'"
          :transform="'translate('+x+' '+y+') rotate('+r+')'"/>
        <path d="M9 4Q82 43 157 13" stroke="#cc993e" stroke-width="1.3"/>
        <g v-for="([x,y], j) in [[28,13],[61,21],[97,24],[135,20]]" :key="j" class="glimmer" :style="{ animationDelay: -j*.71+'s' }">
          <circle :cx="x" :cy="y" r="13" :fill="paint('light')"/><circle :cx="x" :cy="y" r="2.6" fill="#fffce7"/>
        </g>
        <g v-for="x in [48,120]" :key="x" :transform="'translate('+x+' 12)'" :fill="paint('ruby')">
          <circle r="4.6"/><circle cx="6" cy="-5" r="4"/><circle cx="8" cy="3" r="4.4"/>
        </g>
      </g>
      <g v-for="([x,y,s], j) in [[56,13,.62],[111,19,.83],[160,11,1.06],[209,19,.83],[264,13,.62]]" :key="j"
        :transform="'translate('+x+' '+y+') scale('+s+')'">
        <g class="pendant" :style="{ animationDelay: -j*1.2+'s' }">
          <path d="M0 0V25" stroke="#cc9336" stroke-width="1.5"/>
          <rect x="-5" y="22" width="10" height="7" rx="1.6" :fill="paint('gold')"/>
          <circle cy="46" r="19" :fill="paint(j%2 ? 'gold' : 'ruby')"/>
          <path d="M-12 37Q-9 33-6 33" stroke="#fff" opacity=".7" stroke-linecap="round" stroke-width="3"/>
          <path v-for="k in 6" :key="k" d="M0 46V33M-3 37L0 40L3 37"
            :transform="'rotate('+k*60+' 0 46)'" :stroke="j%2 ? '#af6424' : '#ffe8a4'" stroke-width="1.35"/>
        </g>
      </g>
      <path d="M160 12Q134-9 131 4T160 15Q184 33 189 7T160 12" :fill="paint('ruby')"/>
      <circle cx="160" cy="12" r="6" :fill="paint('gold')"/>
    </g>
    <g v-else>
      <g v-for="side in [0,1]" :key="side" :transform="side ? 'translate(320) scale(-1 1)' : ''">
        <path d="M1 45L45 18L92 10L107-4M48 19L56 0M85 11L117 20L149 34M111 18L124 5L143 2" stroke="#824931" stroke-width="2.7" stroke-linejoin="round"/>
        <path d="M27 28Q9 25 9 19Q23 17 27 28M63 17Q70 30 79 28Q76 17 63 17M101 15Q111 29 104 33Z" fill="#659564"/>
        <g transform="translate(83 17) scale(.72)">
          <use :href="'#'+prefix+'lantern'" class="pendant" :style="{ animationDelay: side ? '-2s' : '0s' }"/>
        </g>
        <use v-for="([x,y,s], j) in flowers" :key="j" :href="'#'+prefix+'blossom'"
          :transform="'translate('+x+' '+y+') rotate('+j*27+') scale('+s+')'"
          :color="side ? (j%2 ? '#ffbb32' : '#ffda57') : (j%2 ? '#ef6683' : '#ff9ba7')"/>
      </g>
      <g transform="translate(160)"><use :href="'#'+prefix+'lantern'" class="pendant" style="animation-delay:-1s" /></g>
    </g>
    <use v-for="([x,y,s], i) in [[27,54,.75],[90,78,.5],[133,54,.67],[186,69,.7],[234,37,.6],[282,56,.9]]"
      :key="i" :href="'#'+prefix+'star'" :transform="'translate('+x+' '+y+') scale('+s+')'"
      class="glimmer" :style="{ animationDelay: -i*.65+'s' }"/>
  </svg>
</template>

<style scoped>
.pendant { transform-origin:0 0; animation:rock 3.8s ease-in-out infinite alternate; }
.glimmer { animation:glow 2.6s ease-in-out infinite alternate; }
@keyframes rock { from { transform:rotate(-4deg) } to { transform:rotate(4deg) } }
@keyframes glow { from { opacity:.38 } to { opacity:1 } }
@media (prefers-reduced-motion:reduce) { .pendant,.glimmer { animation:none; } }
</style>
