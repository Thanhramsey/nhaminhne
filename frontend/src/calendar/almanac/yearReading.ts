import { EARTHLY_BRANCHES, HEAVENLY_STEMS } from 'vietnamese-lunar'
import { lunar, max, plus, solar } from '../dates'
import { compareBranch } from './knowledge'

// Ordered by the generating cycle. Each element controls the one two places ahead.
const elements = ['Mộc', 'Hỏa', 'Thổ', 'Kim', 'Thủy']
export function elementReading(birth: string, target: string) {
  const a = elements.findIndex(e => birth.endsWith(e))
  const b = elements.findIndex(e => target.endsWith(e))
  if (a < 0 || b < 0) return ''
  const left = elements[a], right = elements[b]
  return [
    `Hai nạp âm cùng hành ${left}.`,
    `${left} sinh ${right}. Hành năm sinh nuôi dưỡng hành năm xem trong vòng tương sinh.`,
    `${left} khắc ${right}. Hành năm sinh chế ngự hành năm xem trong vòng tương khắc.`,
    `${right} khắc ${left}. Hành năm xem chế ngự hành năm sinh trong vòng tương khắc.`,
    `${right} sinh ${left}. Hành năm xem nuôi dưỡng hành năm sinh trong vòng tương sinh.`,
  ][(b - a + 5) % 5]
}

export function monthsOfYear(year: number, branch: number) {
  if (year < 2000 || year > 2099) return []
  const rows = []
  let date = solar(1, 1, year, false)
  while (date && date <= max && rows.length < 13) {
    const month = lunar(date)
    if (month.year !== year || month.date !== 1) break
    const chi = (month.month + 1) % 12
    const stem = (2 * (year - 4) + month.month + 1) % 10
    const end = plus(date, month.monthDays - 1)
    rows.push({
      start: date, end: end > max ? max : end, number: month.month, leap: month.isLeap,
      name: HEAVENLY_STEMS[stem] + ' ' + EARTHLY_BRANCHES[chi],
      relation: compareBranch(branch, chi),
    })
    date = plus(end, 1)
  }
  return rows
}
