import type { Content, TDocumentDefinitions } from 'pdfmake/interfaces'
import { viDate } from '../calendar/dates'

export type ExportEntry = { id: number; kind: string; status: string; title: string; recorded_on: string; note: string | null; height_cm: string | null; weight_kg: string | null; videos: number; photos: { id: number; url: string }[] }
export type ExportData = { name: string; version: number; items: ExportEntry[] }
const labels: Record<string, string> = { milestone: 'Cột mốc', growth: 'Số đo', school: 'Lịch học', vaccine: 'Lịch tiêm tự nhập', memory: 'Kỷ niệm', outing: 'Đi chơi / du lịch', birthday: 'Sinh nhật', daily: 'Sinh hoạt hằng ngày', other: 'Khác' }

async function imageData(path: string, signal: AbortSignal): Promise<string> {
  const url = new URL(path, location.origin)
  if (url.origin !== location.origin || !/^\/api\/v1\/children\/\d+\/records\/\d+\/photos\/\d+$/.test(url.pathname)) throw new Error('Đường dẫn ảnh không hợp lệ.')
  const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', signal, referrerPolicy: 'same-origin' })
  if (!response.ok) throw new Error('Chưa tải đủ ảnh hoặc quyền xem đã thay đổi. Tệp PDF chưa được tạo.')
  const blob = await response.blob()
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(blob.type)) throw new Error('Định dạng ảnh không được hỗ trợ.')
  const source = URL.createObjectURL(blob)
  try {
    const image = new Image()
    image.src = source
    await image.decode()
    signal.throwIfAborted()
    const scale = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight))
    const canvas = document.createElement('canvas')
    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale)); canvas.height = Math.max(1, Math.round(image.naturalHeight * scale))
    const ctx = canvas.getContext('2d')
    if (!ctx) throw new Error('Thiết bị chưa hỗ trợ xử lý ảnh PDF.')
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height)
    ctx.drawImage(image, 0, 0, canvas.width, canvas.height)
    const data = canvas.toDataURL('image/jpeg', 0.82)
    canvas.width = canvas.height = 0
    return data
  } finally { URL.revokeObjectURL(source) }
}

export async function createJournalPdf(data: ExportData, from: string, to: string, signal: AbortSignal, progress: (text: string) => void): Promise<Blob> {
  const { default: pdfMake } = await import('pdfmake/build/pdfmake')
  const regular = new URL('/fonts/pdf/BeVietnamPro-Regular.ttf', location.origin).href
  const bold = new URL('/fonts/pdf/BeVietnamPro-Bold.ttf', location.origin).href
  pdfMake.addFonts({ BeVietnamPro: { normal: regular, bold, italics: regular, bolditalics: bold } })
  pdfMake.setUrlAccessPolicy(url => [regular, bold].includes(url))
  const content: Content[] = [
    { text: 'NHÀ MÌNH NÈ!', color: '#167c68', fontSize: 12, bold: true, margin: [0, 0, 0, 22] },
    { text: 'Nhật ký lớn khôn', fontSize: 30, bold: true, color: '#183648', margin: [0, 0, 0, 12] },
    { text: data.name, fontSize: 21, color: '#167c68', margin: [0, 0, 0, 12] },
    { text: `${viDate(from)} - ${viDate(to)} · ${data.items.length} nhật ký`, color: '#597482', margin: [0, 0, 0, 28] },
    { text: 'Những dòng ghi chép và hình ảnh của gia đình, được xếp theo thời gian.', fontSize: 12, margin: [0, 0, 0, 20] },
  ]
  let month = '', index = 0
  const total = data.items.reduce((sum, row) => sum + row.photos.length, 0)
  for (const row of data.items) {
    signal.throwIfAborted()
    const period = row.recorded_on.slice(0, 7)
    if (month !== period) {
      content.push({ text: `Tháng ${Number(period.slice(5))} · ${period.slice(0, 4)}`, fontSize: 17, color: '#167c68', bold: true, pageBreak: 'before', margin: [0, 0, 0, 18] })
      month = period
    }
    content.push({ stack: [
      { text: `${viDate(row.recorded_on)} · ${labels[row.kind] || 'Nhật ký'}${row.status === 'planned' ? ' · Dự kiến' : ''}`, fontSize: 9, color: '#597482', margin: [0, 8, 0, 5] },
      { text: row.title, bold: true, fontSize: 14, margin: [0, 0, 0, 8] },
    ], unbreakable: true })
    if (row.note) content.push({ text: row.note, margin: [0, 0, 0, 10] })
    if (row.height_cm || row.weight_kg) content.push({ text: [row.height_cm ? `Chiều cao: ${row.height_cm} cm` : '', row.weight_kg ? `Cân nặng: ${row.weight_kg} kg` : ''].filter(Boolean).join(' · '), margin: [0, 0, 0, 10] })
    for (let i = 0; i < row.photos.length; i += 2) {
      const columns: Content[] = []
      for (const photo of row.photos.slice(i, i + 2)) {
        progress(`Đang tải ảnh ${++index}/${total}…`)
        columns.push({ image: await imageData(photo.url, signal), fit: [240, 240], width: 240 })
      }
      content.push({ columns, columnGap: 12, margin: [0, 0, 0, 10], unbreakable: true })
    }
    if (row.videos) content.push({ text: `${row.videos} video trong nhật ký gốc (không đính kèm trong PDF).`, fontSize: 9, color: '#597482', margin: [0, 0, 0, 10] })
    content.push({ canvas: [{ type: 'line', x1: 0, y1: 0, x2: 499, y2: 0, lineWidth: 0.5, lineColor: '#dbe5e9' }], margin: [0, 8, 0, 10] })
  }
  progress('Đang dàn trang PDF…')
  const definition: TDocumentDefinitions = {
    pageSize: 'A4', pageMargins: [48, 44, 48, 48], content,
    defaultStyle: { font: 'BeVietnamPro', fontSize: 10, lineHeight: 1.35, color: '#183648' },
    info: { title: 'Nhật ký lớn khôn', author: 'Nhà Mình Nè!' },
    footer: (page, pages) => ({ text: `Bản sao riêng tư · Nhà Mình Nè!                     ${page} / ${pages}`, fontSize: 8, color: '#597482', alignment: 'center', margin: [0, 14, 0, 0] }),
  }
  const blob = await pdfMake.createPdf(definition).getBlob()
  signal.throwIfAborted()
  return blob
}
