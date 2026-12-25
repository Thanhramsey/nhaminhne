<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { mdiClose } from '@mdi/js'
import ImageSourcePicker from '../shared/ImageSourcePicker.vue'
import { receiptImage } from '../finance/receiptImage'
import { isTransactionVideo, stageTransactionVideo, type PendingMedia } from '../finance/transactionVideo'
export type PostFile = { id:number; mime:string; url:string }
const props = defineProps<{ root:string; existing:PostFile[]; partBytes:number; disabled:boolean }>()
const emit = defineEmits<{ ready:[value:boolean]; count:[value:number] }>()
const pending = ref<PendingMedia[]>([]), removed = ref<number[]>([]), error = ref(''), preparing = ref(false), uploading = ref(false), progress = ref(0)
const retained = computed(()=>props.existing.filter(m=>!removed.value.includes(m.id)))
let controller:AbortController|undefined, alive=true
function changed() { emit('count', retained.value.length+pending.value.length) }
async function add(files:File[]) {
  if (props.disabled || preparing.value) return
  preparing.value=true; emit('ready', false); error.value=''
  try {
    for (const file of files) {
      if (retained.value.length+pending.value.length>=6) throw new Error('Mỗi bài tối đa 6 ảnh/video.')
      const video=isTransactionVideo(file)
      if (video && (!file.size || file.size>100*1024*1024)) throw new Error('Video tối đa 100 MB/tệp.')
      const value=video?file:await receiptImage(file)
      if (!alive) return
      pending.value.push({file:value,url:URL.createObjectURL(value),uploadId:crypto.randomUUID(),offset:0}); changed()
    }
  } catch(e) { if(alive) error.value=e instanceof Error?e.message:'Không đọc được tệp.' }
  finally { preparing.value=false; emit('ready',true) }
}
function remove(index:number) { URL.revokeObjectURL(pending.value[index].url);pending.value.splice(index,1);changed() }
async function prepare() {
  if(preparing.value) throw new Error('Đợi chuẩn bị ảnh xong rồi lưu nhé.')
  const videos=pending.value.filter(m=>isTransactionVideo(m.file)), total=videos.reduce((sum,m)=>sum+m.file.size,0)
  controller=new AbortController();uploading.value=!!videos.length;error.value=''
  try {
    for (const item of videos) await stageTransactionVideo(item,props.root,props.partBytes,controller.signal,()=>{
      progress.value=Math.round(videos.reduce((sum,m)=>sum+m.offset,0)*100/total)
    })
    if (!alive) throw new Error('Đã đóng biểu mẫu.')
    const form=new FormData()
    for (const item of pending.value.filter(m=>!isTransactionVideo(m.file))) form.append('photos[]',item.file)
    videos.forEach((item,index)=>{ form.append(`video_uploads[${index}][id]`,item.uploadId);form.append(`video_uploads[${index}][total]`,String(item.file.size)) })
    removed.value.forEach(id=>form.append('remove_media_ids[]',String(id)))
    return form
  } finally { uploading.value=false }
}
defineExpose({prepare})
onBeforeUnmount(()=>{alive=false;controller?.abort();pending.value.forEach(m=>URL.revokeObjectURL(m.url))})
</script>
<template>
  <div class="post-media-editor">
    <div class="post-media-caption"><strong>Ảnh / video</strong><small>{{ retained.length+pending.length }}/6 · Video tối đa 100 MB</small></div>
    <ImageSourcePicker media :disabled="disabled||preparing||retained.length+pending.length>=6" @files="add" />
    <small v-if="preparing" role="status">Đang chuẩn bị ảnh…</small>
    <div v-if="uploading" role="status"><v-progress-linear :model-value="progress" color="primary" /><small>Đang tải video · {{ progress }}%</small><v-btn variant="text" size="small" @click="controller?.abort()">Dừng tải</v-btn></div>
    <div class="post-media-previews">
      <div v-for="item in retained" :key="item.id"><video v-if="item.mime.startsWith('video/')" :src="item.url" controls playsinline preload="metadata" /><img v-else :src="item.url" alt="Ảnh đã đính kèm" /><v-btn :icon="mdiClose" size="small" color="error" variant="tonal" :disabled="disabled" aria-label="Gỡ tệp" @click="removed.push(item.id);changed()" /></div>
      <div v-for="(item,index) in pending" :key="item.url"><video v-if="isTransactionVideo(item.file)" :src="item.url" controls playsinline preload="metadata" /><img v-else :src="item.url" alt="Ảnh chờ đăng" /><v-btn :icon="mdiClose" size="small" color="error" variant="tonal" :disabled="disabled||preparing" aria-label="Bỏ tệp chờ đăng" @click="remove(index)" /></div>
    </div>
    <v-alert v-if="error" type="warning" density="compact">{{ error }}</v-alert>
  </div>
</template>
<style scoped>
.post-media-editor{display:grid;gap:10px;min-width:0}.post-media-caption{display:flex;gap:8px;align-items:center;justify-content:space-between;flex-wrap:wrap}.post-media-caption small{font-size:11px;color:var(--muted)}.post-media-previews{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:8px}.post-media-previews>div{position:relative;min-width:0}.post-media-previews :is(img,video){width:100%;height:110px;object-fit:cover;border-radius:9px;background:var(--shade)}.post-media-previews .v-btn{position:absolute;right:3px;top:3px}
</style>
