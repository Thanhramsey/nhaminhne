/** Decode locally with the browser before sending a complete lossless PNG. */
export async function paymentQrImage(file: File): Promise<File> {
  const url = URL.createObjectURL(file)
  const canvas = document.createElement('canvas')
  try {
    const image = new Image()
    image.src = url
    try { await image.decode() } catch { throw new Error('Điện thoại chưa đọc được ảnh này. Hãy chọn lại ảnh gốc hoặc ảnh chụp màn hình QR.') }
    const width = image.naturalWidth, height = image.naturalHeight
    if (Math.min(width, height) < 64 || Math.max(width, height) > 3072)
      throw new Error('Chọn ảnh QR có mỗi cạnh từ 64 đến 3072 px.')
    canvas.width = width
    canvas.height = height
    const context = canvas.getContext('2d')
    if (!context) throw new Error('Thiết bị chưa xử lý được ảnh. Hãy chọn lại ảnh QR.')
    context.fillStyle = '#ffffff'
    context.fillRect(0, 0, width, height)
    context.drawImage(image, 0, 0)
    const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/png'))
    if (!blob || blob.size > 5 * 1024 * 1024) throw new Error('Ảnh QR sau xử lý vượt 5 MB. Hãy chọn ảnh chỉ chứa mã QR hoặc chụp màn hình QR.')
    return new File([blob], 'qr-nhan-tien.png', { type: 'image/png' })
  } finally {
    URL.revokeObjectURL(url)
    canvas.width = canvas.height = 1
  }
}
