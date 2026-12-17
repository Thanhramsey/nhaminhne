<script setup lang="ts">
import { useDisplay } from "vuetify";
const { smAndDown } = useDisplay();
</script>
<template>
  <details class="utility-help" :open="!smAndDown">
    <summary>Thông tin &amp; hướng dẫn</summary>
    <div><slot /></div>
  </details>
</template>
<style scoped>
.utility-help {
  margin: 10px 0 0;
  border: 0;
  background: transparent;
}
.utility-help summary {
  display: none;
}
.utility-help :deep(p) {
  color: var(--muted);
}
@media (max-width: 959px) {
  .utility-help {
    margin-top: 6px;
    font-size: 12px;
  }
  .utility-help summary {
    display: list-item;
    min-height: 44px;
    line-height: 1.5;
    padding: 12px 0;
    color: var(--muted);
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
  }
  .utility-help :deep(p) {
    margin: 0 0 10px;
    line-height: 1.65;
    font-size: 12px;
  }
}
</style>
