import { onScopeDispose, ref } from 'vue'
import axios from 'axios'
import { api } from '../account/store'

export type Upload = {
  id: string
  file: File
  preview: string
  status: 'waiting' | 'preparing' | 'sending' | 'processing' | 'done' | 'paused' | 'failed'
  progress: number
  offset: number
  message: string
  optimized?: Blob
}
type Photo = { id: number; mime: string; url: string }
type Result = { version: number; photo: Photo } | { offset: number }
type Limits = { image_bytes: number; video_bytes: number; part_bytes: number }
const formats = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm', 'video/quicktime']
const video = (file: File) => file.type.startsWith('video/')

// Resize before transfer when requested. Laravel still validates and strips image metadata.
async function optimize(item: Upload) {
  const img = new Image()
  img.src = item.preview
  await img.decode()
  const ratio = Math.min(1, 1600 / Math.max(img.naturalHeight, img.naturalWidth))
  const canvas = document.createElement('canvas')
  canvas.width = Math.max(1, Math.round(img.naturalWidth * ratio))
  canvas.height = Math.max(1, Math.round(img.naturalHeight * ratio))
  const ctx = canvas.getContext('2d')
  if (!ctx) return item.file
  ctx.fillStyle = '#fff'
  ctx.fillRect(0, 0, canvas.width, canvas.height)
  ctx.drawImage(img, 0, 0, canvas.width, canvas.height)
  const output = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/jpeg', .9))
  canvas.width = canvas.height = 0
  return output && output.size < item.file.size ? output : item.file
}

export function useJournalUploads() {
  const queue = ref<Upload[]>([])
  const compress = ref(false)
  const limits = ref<Limits>({ image_bytes: 20 * 1024 ** 2, video_bytes: 100 * 1024 ** 2, part_bytes: 0 })
  let active: AbortController | undefined

  function add(files: File | File[] | null) {
    for (const file of !files ? [] : Array.isArray(files) ? files : [files]) {
      if (queue.value.some(t => t.file.name === file.name && t.file.size === file.size &&
        t.file.lastModified === file.lastModified)) continue
      queue.value.push({
        file, id: crypto.randomUUID(), preview: URL.createObjectURL(file),
        status: 'waiting', progress: 0, offset: 0, message: '',
      })
    }
  }
  function invalid(item: Upload) {
    if (!formats.includes(item.file.type) || !item.file.size) return 'Tệp trống hoặc sai định dạng.'
    const isVideo = video(item.file)
    if (item.file.size > (isVideo ? limits.value.video_bytes : limits.value.image_bytes) &&
      (isVideo || !compress.value)) return 'Tệp quá lớn.'
    return ''
  }
  function remove(item: Upload) {
    URL.revokeObjectURL(item.preview)
    queue.value = queue.value.filter(t => t.id !== item.id)
  }
  function pause(item: Upload) {
    if (item.status === 'sending' || item.status === 'preparing') active?.abort()
    item.status = 'paused'
  }
  function reset() {
    active?.abort()
    for (const item of queue.value) URL.revokeObjectURL(item.preview)
    queue.value = []
  }
  onScopeDispose(reset)

  async function transfer(item: Upload, url: string, params: object, version: number) {
    const controller = new AbortController()
    const { signal } = controller
    active = controller
    item.message = ''
    try {
      item.status = 'preparing'
      if (!video(item.file) && compress.value && !item.optimized)
        item.optimized = await optimize(item).catch(() => item.file)
      if (signal.aborted) return
      const file = item.optimized ?? item.file
      if (!video(item.file) && file.size > limits.value.image_bytes) {
        item.status = 'failed'
        item.message = 'Ảnh vẫn vượt giới hạn. Chọn ảnh nhỏ hơn.'
        return
      }
      const part = video(item.file) ? limits.value.part_bytes : 0
      const split = part > 0 && file.size > part
      while (!signal.aborted) {
        const start = item.offset
        const end = split ? Math.min(start + part, file.size) : file.size
        const body = new FormData()
        body.append('request_id', item.id)
        body.append('version', String(version))
        if (split) {
          body.append('total', String(file.size))
          body.append('offset', String(start))
        }
        body.append('media', split ? file.slice(start, end) : file, video(item.file) ? 'video' : 'image.jpg')
        item.status = 'sending'
        const { data } = await api.post<Result>(url, body, {
          params, signal, timeout: 300000,
          onUploadProgress: ({ loaded, total }) => {
            if (!total || signal.aborted || item.status !== 'sending' || item.offset !== start) return
            item.progress = Math.min(99, Math.floor(100 * (start + (end - start) * loaded / total) / file.size))
            if (loaded >= total && end === file.size) item.status = 'processing'
          },
        })
        if ('photo' in data) {
          item.status = 'done'
          item.progress = 100
          item.optimized = undefined
          return data
        }
        if (!split || !Number.isInteger(data.offset) || data.offset < 0 || data.offset >= file.size || data.offset === start)
          throw new Error('Invalid upload offset')
        item.offset = data.offset
      }
    } catch (e) {
      if (signal.aborted) return
      item.status = 'failed'
      const code = axios.isAxiosError(e) ? e.response?.status : undefined
      item.message = code === 413 ? 'Tệp vượt giới hạn máy chủ.'
        : code === 422 ? 'Định dạng, kích thước hoặc nội dung tệp không hợp lệ.'
        : code === 429 ? 'Máy chủ giới hạn lượt tải. Thử lại sau.'
        : code === 409 ? 'Phiên bản hồ sơ đã thay đổi.'
        : code ? 'Không hoàn tất được tệp.' : 'Kết nối gián đoạn.'
      if (!code || [401, 403, 404, 409, 419, 429].includes(code) || code >= 500) throw e
    } finally {
      active = undefined
    }
  }
  return { queue, limits, compress, add, invalid, remove, pause, reset, transfer }
}
