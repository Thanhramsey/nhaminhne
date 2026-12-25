import { api } from '../account/store'
import axios from 'axios'

export const isTransactionVideo = (file: File) => file.type.startsWith('video/') || /\.(mp4|webm|mov)$/i.test(file.name)
export type PendingMedia = { file: File; url: string; uploadId: string; offset: number }

export async function stageTransactionVideo(item: PendingMedia, base: string, partBytes: number, signal: AbortSignal, progress: (offset: number) => void) {
  if (partBytes < 1) throw new Error('Máy chủ chưa cung cấp cấu hình tải video. Hãy đóng và mở lại form.')
  while (item.offset < item.file.size) {
    if (signal.aborted) throw new Error('Đã dừng tải video.')
    const offset = item.offset
    const body = new FormData()
    body.append('offset', String(offset)); body.append('total', String(item.file.size))
    body.append('media', item.file.slice(offset, Math.min(offset + partBytes, item.file.size)), 'video.part')
    let data: { offset: number; complete: boolean }
    try {
      ;({ data } = await api.post<{ offset: number; complete: boolean }>(base + '/media-uploads/' + item.uploadId, body, { signal, timeout: 120000 }))
    } catch (error) {
      if (signal.aborted) throw new Error('Đã dừng tải video.')
      if (axios.isAxiosError(error)) {
        const status = error.response?.status
        throw new Error(status === 413 ? 'Máy chủ từ chối kích thước đoạn video.' : status === 422 ? 'Video không hợp lệ; hãy chọn MP4, WebM hoặc MOV dưới 100 MB.' : status === 429 ? 'Đã đạt giới hạn tải tạm thời. Hãy thử lại sau.' : status === 401 || status === 419 ? 'Phiên đăng nhập cần được khôi phục trước khi tải tiếp.' : status === 403 || status === 404 ? 'Bạn không còn quyền ghi vào sổ này.' : 'Chưa tải được video. Kiểm tra kết nối và thử lại.')
      }
      throw error
    }
    if (!Number.isSafeInteger(data.offset) || data.offset < 0 || data.offset > item.file.size || data.offset === offset) throw new Error('Máy chủ chưa nhận thêm dữ liệu. Giữ form và thử lại.')
    item.offset = data.offset
    progress(item.offset)
  }
}
