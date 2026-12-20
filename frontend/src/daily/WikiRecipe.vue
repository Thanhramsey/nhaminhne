<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'
import { recipeText } from './tipSources'
const props = defineProps<{ page:number; url:string }>()
const result = ref<Awaited<ReturnType<typeof recipeText>>>()
const failed = ref(false)
const request = new AbortController()
const timeout = window.setTimeout(() => request.abort(),12000)
recipeText(props.page,request.signal).then(data => { result.value = data })
  .catch(() => { failed.value = true }).finally(() => clearTimeout(timeout))
onBeforeUnmount(() => { clearTimeout(timeout); request.abort() })
</script>
<template>
  <div class="wiki-recipe">
    <template v-if="result">
      <div v-for="(line,i) in result.lines" :key="i">
        <strong v-if="line.label">{{ line.text }}</strong>
        <span v-else>{{ line.text }}</span>
      </div>
      <small>Định dạng lại từ nội dung của cộng tác viên Wikibooks · <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.vi" target="_blank" rel="noopener noreferrer">CC BY-SA 4.0</a></small>
    </template>
    <p v-else role="status">{{ failed ? 'Chưa đọc được công thức. Bạn có thể mở bản gốc.' : 'Đang tải công thức…' }}</p>
    <a :href="result?.url ?? url" target="_blank" rel="noopener noreferrer">Bản gốc trên Wikibooks ↗</a>
  </div>
</template>
<style scoped>
.wiki-recipe { overflow-wrap:anywhere; white-space:pre-line; }
.wiki-recipe > div { margin-bottom:6px; }
.wiki-recipe strong,.wiki-recipe small { display:block; margin-top:12px; }
.wiki-recipe a { color:var(--accent); text-decoration:underline; }
</style>
