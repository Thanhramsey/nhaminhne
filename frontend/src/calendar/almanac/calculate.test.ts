import { it, expect } from 'vitest'
import { readDay, yearInfo, matches, hourRange } from './calculate'
import { symbols, purposes } from './culture'
it('Tết Bính Ngọ, hệ Hiệp Kỷ và giờ Tý qua đêm', () => {
  const d = readDay('2026-02-17', 'solar-term')!
  expect([d.canChi.day.text, d.canChi.month.text, d.canChi.year.text]).toEqual([
    'Nhâm Tuất',
    'Canh Dần',
    'Bính Ngọ',
  ])
  expect(d.dayStar).toMatchObject({ star: 'Tư Mệnh', category: 'hoang-dao' })
  expect(
    d.hours.filter((h) => h.category === 'hoang-dao').map((h) => h.chi),
  ).toEqual(['Dần', 'Thìn', 'Tỵ', 'Thân', 'Dậu', 'Hợi'])
  expect(d.hours.filter((h) => h.category === 'hac-dao')).toHaveLength(6)
  expect(hourRange(d.hours[0])).toBe('23–01h')
  expect(readDay('2026-02-18', 'solar-term')!.dayStar.category).toBe('hac-dao')
})
it('đổi tiết theo ngày Việt Nam và khác biệt giữa hai cách tính tháng', () => {
  expect(readDay('2026-02-03', 'solar-term')!.solarTerm.current.name).toBe(
    'Đại Hàn',
  )
  expect(readDay('2026-02-04', 'solar-term')!.solarTerm.current.name).toBe(
    'Lập Xuân',
  )
  expect(readDay('2026-02-18', 'solar-term')!.solarTerm.current.name).toBe(
    'Vũ Thủy',
  )
  expect(readDay('2026-02-04', 'solar-term')!.dayStar.star).toBe('Huyền Vũ')
  expect(readDay('2026-02-04', 'lunar-month')!.dayStar.star).toBe('Câu Trận')
  expect(readDay('2025-07-25', 'lunar-month')!.canChi.month.text).toBe(
    'Quý Mùi (nhuận)',
  )
  expect(readDay('2025-02-29', 'solar-term')).toBeNull()
})
it('đủ 12 con giáp, chu kỳ 60 và năm thiếu', () => {
  expect(yearInfo(1984)?.canChi).toBe('Giáp Tý')
  expect(yearInfo(2044)).toEqual(yearInfo(1984))
  expect(yearInfo(2026)?.canChi).toBe('Bính Ngọ')
  expect(yearInfo(0)).toBeNull()
  expect(yearInfo(2026.5)).toBeNull()
  expect(symbols).toHaveLength(12)
  symbols.forEach(([name], i) =>
    expect(yearInfo(1984 + i)?.canChi.endsWith(name)).toBe(true),
  )
})
it('lọc 5 mục đích trong 30 ngày, không vượt mốc dữ liệu', () => {
  for (const p of purposes) {
    const rows = matches('2026-02-01', 'solar-term', p.weekend, p.from, p.until)
    expect(rows.length).toBeGreaterThan(0)
    for (const r of rows) {
      expect(r.date < '2026-03-03').toBe(true)
      if (p.weekend) expect([0, 6]).toContain(new Date(r.date).getUTCDay())
      expect(
        r.hours.every(
          (h) =>
            h.start >= p.from && h.end <= p.until && h.category === 'hoang-dao',
        ),
      ).toBe(true)
    }
  }
  expect(
    matches('2099-12-31', 'solar-term', false, 1, 23).length,
  ).toBeLessThanOrEqual(1)
  expect(matches('2026-02-17', 'solar-term', false, 11, 5)).toEqual([])
})
