<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import BiggerPicture from '@twistedandy/bigger-picture'
import '@twistedandy/bigger-picture/css'
type Entry = { title: string; photos: { id: number; mime: string; url: string }[] }
const props = withDefaults(defineProps<{ r: Entry; galleryLabel?: string; mediaAlt?: string }>(), { galleryLabel: 'Nhật ký của bé', mediaAlt: 'Ảnh hoặc video nhật ký của bé' })
const isVideo = (mime: string) => mime.startsWith('video/')
let photoGallery: ReturnType<typeof BiggerPicture> | null = null
onMounted(() => { photoGallery = BiggerPicture({ dialog: true }) })
function openPhoto(entry: Entry, element: HTMLAnchorElement) {
  if (!photoGallery) return
  const anchors = Array.from(element.closest('.child-photo-grid')?.querySelectorAll<HTMLAnchorElement>('[data-child-media]') ?? [])
  const items = entry.photos.map((photo, index) => {
    const downloadUrl = photo.url + (photo.url.includes('?') ? '&' : '?') + 'download=1'
    const item: {
      link: string
      type: 'image' | 'video'
      width: number
      height: number
      element?: HTMLAnchorElement
      thumb?: HTMLImageElement
      download: string
      alt: string
    } = {
      link: photo.url,
      type: isVideo(photo.mime) ? 'video' : 'image',
      width: 1600,
      height: 1200,
      element: anchors[index],
      download: downloadUrl,
      alt: props.mediaAlt,
    }
    const image = anchors[index]?.querySelector('img')
    if (image) {
      item.thumb = image
      item.width = image.naturalWidth || item.width
      item.height = image.naturalHeight || item.height
    }
    return item
  })
  photoGallery.open({
    items,
    current: element,
    imageSize: 'fit',
    maxZoom: 4,
    thumbs: items.length > 1,
    download: true,
    labels: { close: 'Đóng', download: 'Tải xuống', prev: 'Trước', next: 'Tiếp', thumb: 'Mở tệp', gallery: props.galleryLabel },
  })
}
onUnmounted(() => photoGallery?.close())
</script>
<template>
  <div v-if="r.photos?.length" class="child-photo-grid">
    <a
      v-for="photo in r.photos"
      :key="photo.id"
      class="child-media-thumb"
      :data-child-media="photo.id"
      :href="photo.url"
      :aria-label="(isVideo(photo.mime) ? 'Xem video ' : 'Xem ảnh ') + r.title"
      @click.prevent="openPhoto(r, $event.currentTarget as HTMLAnchorElement)"
    >
      <video v-if="isVideo(photo.mime)" :src="photo.url" muted playsinline preload="none" />
      <img v-else :src="photo.url" :alt="r.title" loading="lazy" />
      <span v-if="isVideo(photo.mime)" class="child-video-play" aria-hidden="true">▶</span>
    </a>
  </div>
</template>
<style>
.child-photo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(130px, 100%), 1fr)); gap: 10px; margin: 14px 0; }
.child-photo-grid img { width: 100%; height: 150px; object-fit: cover; border-radius: 8px; display: block; }
.child-media-thumb { position: relative; display: block; min-width: 0; border-radius: 8px; overflow: hidden; background: #101c24; }
.child-media-thumb img, .child-media-thumb video { width: 100%; height: 150px; object-fit: cover; display: block; }
.child-media-thumb:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
.child-video-play { position: absolute; inset: 0; display: grid; place-items: center; color: #fff; font-size: 28px; text-shadow: 0 2px 8px #000; background: #0002; pointer-events: none; }
@media(max-width:959px) {
  .child-photo-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:5px; margin:10px 0 0; }
  .child-photo-grid:has(> :nth-child(5)) { grid-template-columns:repeat(3,minmax(0,1fr)); }
  .child-photo-grid .child-media-thumb { aspect-ratio:1; touch-action:manipulation; }
  .child-photo-grid .child-media-thumb :is(img,video) { height:100%; width:100%; }
  .child-photo-grid .child-media-thumb:first-child:is(:only-child,:nth-last-child(3)) { grid-column:1/-1; aspect-ratio:16/10; }
  .child-photo-grid .child-media-thumb:only-child img { object-fit:contain; background:var(--shade); }
  .child-photo-grid .child-media-thumb:first-child:nth-last-child(5) { grid-column:span 2; grid-row:span 2; }
}
</style>
