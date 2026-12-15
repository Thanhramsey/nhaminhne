import { it, expect } from 'vitest'
import {
  yearDetails,
  relations,
  compareBranch,
  cycleYears,
  calendarContext,
  termNotes,
} from './knowledge'
import { napAm } from './napAm'
import { SOLAR_TERMS } from 'vietnamese-lunar'

it('nạp âm theo Can Chi, không suy từ riêng con giáp', () => {
  expect(Object.keys(napAm)).toHaveLength(60)
  expect(yearDetails(1984)).toMatchObject({
    canChi: 'Giáp Tý',
    napAm: 'Hải Trung Kim',
  })
  expect(yearDetails(2026)).toMatchObject({
    canChi: 'Bính Ngọ',
    napAm: 'Thiên Hà Thủy',
  })
  expect(yearDetails(1996)?.napAm).toBe('Giản Hạ Thủy')
  for (let y = 1900; y <= 2039; y++) {
    expect(yearDetails(y)?.napAm).toBeTruthy()
    expect(yearDetails(y)).toEqual(yearDetails(y + 60))
  }
  expect(yearDetails(2100)).toBeNull()
  expect(yearDetails(2026.5)).toBeNull()
})
it('nhóm tam hợp/lục hợp/lục xung đầy đủ, đối xứng và không chấm điểm', () => {
  expect(relations(0)).toEqual({
    trio: ['Tý', 'Thìn', 'Thân'],
    pair: 'Sửu',
    opposite: 'Ngọ',
  })
  expect(compareBranch(0, 6)).toBe('Lục xung')
  expect(compareBranch(0, 1)).toBe('Lục hợp')
  expect(compareBranch(0, 4)).toBe('Cùng nhóm tam hợp')
  expect(compareBranch(0, 0)).toBe('Cùng địa chi')
  expect(compareBranch(0, 2)).toBe('Không thuộc các nhóm trên')
  for (let a = 0; a < 12; a++)
    for (let b = 0; b < 12; b++)
      expect(compareBranch(a, b)).toBe(compareBranch(b, a))
  expect(relations(-1)).toBeNull()
  expect(compareBranch(0, 12)).toBeNull()
  expect(cycleYears(0, 2026)).toEqual([2032, 2044, 2056, 2068, 2080])
  expect(cycleYears(0, 2099)).toEqual([])
})
it('tháng nhuận đủ/thiếu, giáp Tết, ngày sai và cận dữ liệu', () => {
  const l = calendarContext('2025-07-25')!
  expect(l).toMatchObject({
    date: 1,
    month: 6,
    isLeap: true,
    monthDays: 29,
    remaining: 28,
    start: '2025-07-25',
    end: '2025-08-22',
  })
  expect(calendarContext('2026-02-16')?.upcoming[1]).toMatchObject({
    date: '2026-02-17',
    name: 'Tết Nguyên đán',
    after: 1,
  })
  expect(calendarContext('2025-02-29')).toBeNull()
  expect(calendarContext('1999-12-31')).toBeNull()
  expect(
    calendarContext('2099-12-31')!.upcoming.every(
      (h) => h.date <= '2099-12-31',
    ),
  ).toBe(true)
  expect(Object.keys(termNotes)).toHaveLength(24)
  for (const term of SOLAR_TERMS) expect(termNotes[term]).toBeTruthy()
})
