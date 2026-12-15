import { it, expect } from 'vitest'
import { parseReceipt, unitPrice, comparison } from './receipt'
it('đọc dòng có đơn vị, đổi kg, bỏ tổng và giữ dòng chưa rõ để duyệt', () => {
  const rows = parseReceipt(
    'HOA DON\nTrung ga 2 qua 30.000\nThit heo 0,5 kg 65.000\nRau cai 15000\nTONG 110.000\nSDT 0901234567',
  )
  expect(rows).toHaveLength(3)
  expect(rows[0]).toMatchObject({
    quantity: 2,
    unit: 'quả',
    total: '30000',
    uncertain: false,
  })
  expect(rows[1]).toMatchObject({ quantity: 500, unit: 'g', total: '65000' })
  expect(rows[2].uncertain).toBe(true)
})
it('so sánh theo cùng đơn vị bằng số nguyên', () => {
  expect(unitPrice('30000', 500, 'g')).toBe(6000n)
  expect(
    comparison(
      { total: '40000', quantity: 2 },
      { total: '30000', quantity: 2 },
    ),
  ).toEqual({ direction: 'Tăng', percent: 33.33 })
  expect(
    comparison(
      { total: '30000', quantity: 500 },
      { total: '60000', quantity: 1000 },
    ).direction,
  ).toBe('Bằng giá')
})
