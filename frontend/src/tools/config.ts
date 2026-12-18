export const modules = {
  people: 'Gia phả',
  assets: 'Đồ đạc & bảo hành',
  vehicles: 'Xe cộ',
  bills: 'Khoản định kỳ',
}
export type Module = keyof typeof modules
export const fields: Record<Module, Record<string, string>> = {
  people: {
    birth: 'Ngày sinh',
    death: 'Ngày mất',
    anniversary: 'Ngày giỗ dương lịch đối chiếu',
  },
  assets: {
    purchased: 'Ngày mua',
    warranty: 'Hết bảo hành',
    maintenance: 'Ngày bảo dưỡng',
    shop: 'Cửa hàng',
    serial: 'Số serial',
  },
  vehicles: {
    next_km: 'Bảo dưỡng khi đến số km',
    odo: 'Số km hiện tại',
    insurance: 'Hạn bảo hiểm',
    inspection: 'Hạn đăng kiểm',
    maintenance: 'Ngày bảo dưỡng',
  },
  bills: {
    due: 'Ngày đến hạn',
    amount: 'Số tiền dự kiến (₫)',
    period: 'Chu kỳ (tháng)',
  },
}
export const dates = [
  'birth',
  'death',
  'anniversary',
  'purchased',
  'warranty',
  'maintenance',
  'insurance',
  'inspection',
  'due',
]
export type RecordItem = {
  id: number
  name: string
  details: Record<string, string | number>
  version: number
  created_by: number
  linked_user_id?: number | null
  account_profile?: {
    user_id: number
    name: string
    birth_on: string | null
    gender: string | null
    nickname: string | null
    avatar_url: string | null
  } | null
  vehicle_type?: 'car' | 'motorcycle' | 'electric_motorcycle' | null
  license_plate?: string | null
  event_id: number | null
}
export type Edge = {
  id: number
  from_person_id: number
  to_person_id: number
  kind: 'parent' | 'spouse'
}
export type Log = {
  version: number
  cycle_due?: string
  next_due?: string
  id: number
  day: string
  kind: string
  amount: number
  odo: number
  millilitres: number
  full: boolean
  note: string
  finance_linked?: boolean
}
export type Detail = {
  reminders: { label: string; date: string; recurrence: string }[]
  record: RecordItem
  logs: Log[]
  logs_page: number
  logs_last_page: number
  logs_count: number
  service_total: string
  consumption: number | null
  attachments: { id: number; mime: string; size: number }[]
  reminder: { starts_on: string; recurrence: string } | null
}
export const logKinds = {
  fuel: 'Đổ xăng',
  repair: 'Sửa chữa',
  maintenance: 'Bảo dưỡng',
  payment: 'Đã thanh toán',
}
