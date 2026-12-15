import { createWorker } from 'tesseract.js'
export async function readReceipt(
  file: File,
  progress: (status: string, percent: number) => void,
  signal: AbortSignal,
) {
  if (
    !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ||
    file.size > 10 * 1024 * 1024
  )
    throw Error('Chọn ảnh JPEG/PNG/WebP dưới 10 MB.')
  const bitmap = await createImageBitmap(file)
  if (signal.aborted) {
    bitmap.close()
    throw Error('Đã hủy')
  }
  try {
    if (bitmap.width * bitmap.height > 30000000)
      throw Error('Ảnh quá lớn. Chọn ảnh dưới 30 megapixel.')
    const scale = Math.min(1, 2400 / Math.max(bitmap.width, bitmap.height))
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(bitmap.width * scale)
    canvas.height = Math.round(bitmap.height * scale)
    const ctx = canvas.getContext('2d')!
    ctx.fillStyle = 'white'
    ctx.fillRect(0, 0, canvas.width, canvas.height)
    ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height)
    const worker = await createWorker(['vie', 'eng'], 1, {
      workerPath: '/ocr/worker.min.js',
      corePath: '/ocr',
      langPath: '/ocr',
      workerBlobURL: false,
      cacheMethod: 'none',
      gzip: true,
      logger: (m) => progress(m.status, Math.round(m.progress * 100)),
    })
    const cancel = () => {
      void worker.terminate()
    }
    if (signal.aborted) {
      await worker.terminate()
      throw Error('Đã hủy')
    }
    signal.addEventListener('abort', cancel, { once: true })
    try {
      const result = await worker.recognize(canvas)
      return result.data.text
    } finally {
      signal.removeEventListener('abort', cancel)
      await worker.terminate().catch(() => {})
    }
  } finally {
    bitmap.close()
  }
}
