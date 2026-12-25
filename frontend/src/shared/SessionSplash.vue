<script setup lang="ts">
import BrandMark from './BrandMark.vue'
</script>

<template>
  <div class="session-splash" role="status" aria-live="polite" aria-label="Đang mở Nhà Mình Nè">
    <div class="splash-mark" aria-hidden="true"><BrandMark :size="76" decorative /></div>
    <h1>Nhà Mình Nè!</h1>
    <p>Đang mở nhà mình…</p>
    <div class="splash-dots" aria-hidden="true"><i /><i /><i /></div>
  </div>
</template>

<style scoped>
.session-splash { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; text-align:center; padding:32px 20px; color:var(--ink); }
.splash-mark { position:relative; padding:16px; margin-bottom:4px; isolation:isolate; animation:home-breathe 2.4s ease-in-out infinite; }
.splash-mark::before { content:''; position:absolute; inset:0; border-radius:32px; background:var(--soft); transform:rotate(-8deg); z-index:-1; }
.splash-mark :deep(.brand-mark) { box-shadow:0 10px 26px color-mix(in srgb,var(--accent) 18%,transparent); }
.session-splash h1 { font-size:24px; font-weight:700; line-height:1.4; letter-spacing:-.6px; margin:0; }
.session-splash p { font-size:13px; color:var(--muted); margin:0; }
.splash-dots { display:flex; align-items:center; gap:7px; height:24px; margin-top:4px; }
.splash-dots i { width:6px; height:6px; border-radius:50%; background:var(--accent); animation:home-dot 1.4s ease-in-out infinite; opacity:.35; }
.splash-dots i:nth-child(2) { animation-delay:.16s; }
.splash-dots i:nth-child(3) { animation-delay:.32s; }
@keyframes home-breathe { 0%,100% { transform:translateY(0); } 50% { transform:translateY(-4px); } }
@keyframes home-dot { 0%,65%,100% { opacity:.3; transform:translateY(0); } 30% { opacity:1; transform:translateY(-4px); } }
@media(prefers-reduced-motion:reduce) { .splash-mark,.splash-dots i { animation:none; } .splash-dots i { opacity:.6; } }
</style>
