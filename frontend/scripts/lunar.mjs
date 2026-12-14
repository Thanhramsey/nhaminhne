import { getSolarDate, getLunarMonthDays } from 'vietnamese-lunar'
import { writeFileSync } from 'node:fs'
const months = []
let next
for (let y = 1998; y <= 2101; y++) {
  for (let m = 1; m <= 12; m++)
    for (const leap of [false, true]) {
      const days = getLunarMonthDays(m, y, leap)
      if (!days) continue
      const first = getSolarDate(1, m, y, leap)
      if (next && first.jd !== next) throw Error('Discontinuity ' + y + '-' + m)
      next = first.jd + days
      months.push([
        Date.UTC(first.year, first.month - 1, first.day) / 86400000,
        m,
        leap,
        days,
      ])
    }
}
writeFileSync(
  new URL('../../backend/resources/lunar-months.json', import.meta.url),
  JSON.stringify(months) + '\n',
)
