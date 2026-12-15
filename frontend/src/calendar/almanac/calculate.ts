import {
  dayInfo,
  EARTHLY_BRANCHES,
  HEAVENLY_STEMS,
  type MonthBasis,
  type HourInfo,
} from 'vietnamese-lunar'
import { max, min, plus, viDate } from '../dates'

export function readDay(date: string, basis: MonthBasis) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || date < min || date > max) return null
  try {
    const {
      canChi,
      dayStar,
      hours,
      solarTerm,
      napAm,
      element,
      compatible,
      clash,
    } = dayInfo(viDate(date), {
      monthBasis: basis,
      starSystem: 'hiep-ky',
    })
    return {
      canChi,
      dayStar,
      hours,
      solarTerm,
      napAm,
      element,
      compatible,
      clash,
    }
  } catch {
    return null
  }
}
export function hourRange(hour: HourInfo) {
  const pad = (n: number) => String(n).padStart(2, '0')
  return pad(hour.start) + '–' + pad(hour.end) + 'h'
}
export function matches(
  start: string,
  basis: MonthBasis,
  weekend: boolean,
  from: number,
  until: number,
) {
  const choices: { date: string; hours: HourInfo[] }[] = []
  if (!readDay(start, basis) || from >= until) return choices
  for (let i = 0; i < 30; i++) {
    const date = plus(start, i)
    if (date > max) break
    if (weekend && ![0, 6].includes(new Date(date).getUTCDay())) continue
    const day = readDay(date, basis)
    if (day?.dayStar.category !== 'hoang-dao') continue
    const hours = day.hours.filter(
      (h) =>
        h.category === 'hoang-dao' &&
        h.start >= from &&
        h.end <= until &&
        h.end > h.start,
    )
    if (hours.length) choices.push({ date, hours })
  }
  return choices
}
export function yearInfo(year: number) {
  if (!Number.isInteger(year) || year < 1900 || year > 2099) return null
  const branch = (year - 4) % 12
  const canChi =
    HEAVENLY_STEMS[(year - 4) % 10] + ' ' + EARTHLY_BRANCHES[branch]
  return { branch, canChi }
}
