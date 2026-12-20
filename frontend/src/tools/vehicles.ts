import { today, viDate } from '../calendar/dates'
import type { RecordItem } from './config'

export function maintenanceStatus(row: RecordItem) {
  const { odo, next_km, maintenance } = row.details
  const parts: string[] = []
  if (maintenance) parts.push((String(maintenance) <= today() ? 'Đến hạn · ' : '') + viDate(String(maintenance)))
  if (Number(next_km) > 0) {
    const remaining = Number(next_km) - Number(odo)
    parts.push(odo == null || odo === '' ? 'Mốc ' + Number(next_km).toLocaleString('vi-VN') + ' km'
      : remaining <= 0 ? 'Đã đến mốc bảo dưỡng' : (remaining <= 500 ? 'Sắp đến mốc · ' : '') + 'Còn ' + remaining.toLocaleString('vi-VN') + ' km')
  }
  return parts.join(' · ')
}

export const vehicleTypes = [
  { title: 'Chưa phân loại', value: null },
  { title: 'Ô tô', value: 'car' },
  { title: 'Xe máy', value: 'motorcycle' },
  { title: 'Xe máy điện', value: 'electric_motorcycle' },
]
export function plateLabel(
  plate: string | null | undefined,
  type: string | null | undefined,
) {
  if (!plate) return 'Chưa có biển số'
  const pattern =
    type === 'car'
      ? /^(\d{2}[A-Z])(\d{4,5})$/
      : /^(\d{2}[A-Z][A-Z0-9])(\d{4,5})$/
  return plate.replace(pattern, '$1-$2')
}
export function vehicleIcon(type: string | null | undefined) {
  return type === 'electric_motorcycle'
    ? '⚡'
    : type === 'motorcycle'
      ? '🛵'
      : '🚗'
}
