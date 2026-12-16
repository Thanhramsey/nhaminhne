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
