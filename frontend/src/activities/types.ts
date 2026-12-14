export type Person = {
  id: number
  name: string
  household_id: number | null
  household: string | null
}
export type Summary = { id: number; title: string }
export type Index = {
  people: Person[]
  groups: (Summary & { plan_id: number | null })[]
  plans: Summary[]
}
export type Plan = {
  plan: Summary & { chosen_option_id: number | null; created_by: number }
  options: {
    id: number
    day: string
    hour: string
    place: string
    votes: number
  }[]
  vote: number | null
  participants: { user_id: number; status: 'yes' | 'maybe' | 'no' }[]
  tasks: (Summary & { done: number })[]
}
export type Member = {
  user_id: number
  label: string
  household_id: number | null
  active: boolean
  balance: number
}
export const methods = {
  equal: 'Chia đều',
  percent: 'Tỷ lệ (%)',
  fixed: 'Số tiền (₫)',
  weight: 'Trọng số',
}
export type Method = keyof typeof methods
export type Pair = { sender_id: number; recipient_id: number; amount: number }
export type Payment = Pair & {
  id: number
  status: 'pending' | 'received' | 'rejected' | 'cancelled'
  created_at: string
  updated_at: string
}
export type Expense = Summary & {
  payer_id: number
  created_by: number
  method: Method
  amount: number
  created_at: string
  voided_at: string | null
  shares: { user_id: number; units: number; amount: number }[]
}
export type Group = {
  creator: number
  members: Member[]
  expenses: Expense[]
  settlements: Payment[]
  suggestions: Pair[]
  total: number
}
export type Send = (
  method: 'put' | 'post' | 'delete',
  path: string,
  body: object,
) => Promise<boolean>
export function units(method: Method, text: string) {
  if (method === 'equal') return 1
  if (method === 'percent') {
    const match = /^(\d{1,3})(?:[.,](\d{1,2}))?$/.exec(text)
    return match
      ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0'))
      : 0
  }
  return /^\d{1,12}$/.test(text) ? Number(text) : 0
}
export const stamp = (value: string) =>
  new Intl.DateTimeFormat('vi-VN', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'Asia/Ho_Chi_Minh',
  }).format(new Date(value.replace(' ', 'T') + 'Z'))
