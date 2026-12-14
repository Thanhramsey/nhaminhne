import { getLunarDate, getSolarDate } from 'vietnamese-lunar'
export const min = '2000-01-01',
  max = '2099-12-31'
export const iso = (date: Date) => date.toISOString().slice(0, 10)
export const today = (date = new Date()) =>
  iso(new Date(date.getTime() + 7 * 3600000))
export const plus = (date: string, n: number) =>
  iso(new Date(Date.parse(date) + n * 86400000))
export const viDate = (date: string) => date.split('-').reverse().join('/')
export const weekday = (date: string) =>
  new Intl.DateTimeFormat('vi-VN', { weekday: 'long', timeZone: 'UTC' }).format(
    new Date(date),
  )
export function lunar(date: string) {
  const [year, month, day] = date.split('-').map(Number)
  return getLunarDate(day, month, year)
}
export function solar(d: number, m: number, y: number, leap: boolean) {
  if (
    ![d, m, y].every(Number.isInteger) ||
    m < 1 ||
    m > 12 ||
    d < 1 ||
    d > 30 ||
    y < 1999 ||
    y > 2099
  )
    return null
  const result = getSolarDate(d, m, y, leap)
  if (!result) return null
  const date = iso(
    new Date(Date.UTC(result.year, result.month - 1, result.day)),
  )
  return date >= min && date <= max ? date : null
}
export function lunarLabel(date: string) {
  const l = lunar(date)
  return (
    l.date + ' tháng ' + l.month + (l.isLeap ? ' nhuận' : '') + ' năm ' + l.year
  )
}
const fixed: Record<string, string> = {
  '01-01': 'Tết Dương lịch',
  '04-30': 'Ngày Thống nhất',
  '05-01': 'Quốc tế Lao động',
  '09-02': 'Quốc khánh',
}
const traditional: Record<string, string> = {
  '1/1': 'Tết Nguyên đán',
  '2/1': 'Mùng 2 Tết',
  '3/1': 'Mùng 3 Tết',
  '15/1': 'Rằm tháng Giêng',
  '10/3': 'Giỗ Tổ Hùng Vương',
  '5/5': 'Tết Đoan Ngọ',
  '15/7': 'Vu Lan',
  '15/8': 'Tết Trung thu',
  '23/12': 'Ông Công Ông Táo',
}
export function holiday(date: string) {
  const l = lunar(date)
  return [
    fixed[date.slice(5)],
    !l.isLeap && traditional[l.date + '/' + l.month],
    l.month === 12 && l.date === l.monthDays && 'Giao thừa',
  ]
    .filter(Boolean)
    .join(' · ')
}
export function monthDays(date: string) {
  const first = date.slice(0, 7) + '-01'
  const offset = (new Date(first).getUTCDay() + 6) % 7
  const [year, month] = first.split('-').map(Number)
  const length = new Date(Date.UTC(year, month, 0)).getUTCDate()
  return Array.from({ length }, (_, i) => {
    const day = plus(first, i),
      l = lunar(day)
    return {
      day,
      number: i + 1,
      offset: i ? undefined : offset + 1,
      small:
        l.date +
        (l.date === 1 || !i ? '/' + l.month : '') +
        (l.isLeap ? 'N' : ''),
      holiday: holiday(day),
    }
  })
}
