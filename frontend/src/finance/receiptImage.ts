/** Local normalization before upload; server re-encodes again before private storage. */
export async function receiptImage(file: File): Promise<File> {
  if (!file.type.startsWith('image/') || !file.size || file.size > 20 * 1024 ** 2) throw new Error('Chọn ảnh tối đa 20 MB; ảnh sẽ được thu gọn trước khi gửi.')
  const url = URL.createObjectURL(file)
  try {
    const image = new Image()
    image.src = url
    await image.decode()
    const ratio = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight))
    const canvas = document.createElement('canvas')
    canvas.width = Math.max(1, Math.round(image.naturalWidth * ratio)); canvas.height = Math.max(1, Math.round(image.naturalHeight * ratio))
    const context = canvas.getContext('2d')
    if (!context) throw new Error('Thiết bị chưa xử lý được ảnh này.')
    context.fillStyle = '#ffffff'; context.fillRect(0, 0, canvas.width, canvas.height); context.drawImage(image, 0, 0, canvas.width, canvas.height)
    const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/jpeg', .82))
    canvas.width = canvas.height = 1
    if (!blob || blob.size > 1024 ** 2) throw new Error('Ảnh còn quá lớn. Chọn ảnh nhỏ hơn hoặc chụp lại phần cần lưu.')
    return new File([blob], 'anh-giao-dich.jpg', { type: 'image/jpeg', lastModified: file.lastModified })
  } finally { URL.revokeObjectURL(url) }
}
