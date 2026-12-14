import { it, expect } from 'vitest'
import { today, lunar, solar, monthDays, holiday, plus } from './dates'
it('UTC+7 và giao thừa', () => {
  expect(today(new Date('2026-02-16T16:59Z'))).toBe('2026-02-16')
  expect(today(new Date('2026-02-16T17:00Z'))).toBe('2026-02-17')
  expect(holiday('2026-02-16')).toBe('Giao thừa')
  expect(holiday('2026-02-17')).toBe('Tết Nguyên đán')
  expect(holiday('2007-02-17')).toBe('Tết Nguyên đán')
  expect(monthDays('2024-02-10')).toHaveLength(29)
  expect(monthDays('2025-01-31')).toHaveLength(31)
})
it('tháng sáu nhuận năm Ất Tỵ', () => {
  expect(solar(1, 6, 2025, false)).toBe('2025-06-25')
  expect(solar(1, 6, 2025, true)).toBe('2025-07-25')
  expect(solar(30, 6, 2025, true)).toBeNull()
  expect(solar(1, 6, 2026, true)).toBeNull()
})
it('đổi hai chiều mọi ngày trong khoảng hỗ trợ', () => {
  for (let date = '2000-01-01'; date <= '2099-12-31'; date = plus(date, 1)) {
    const l = lunar(date)
    if (solar(l.date, l.month, l.year, l.isLeap) !== date) throw Error(date)
  }
})
