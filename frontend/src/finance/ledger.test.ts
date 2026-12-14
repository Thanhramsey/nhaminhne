import { it, expect } from 'vitest'
import { money, net } from './ledger'
it('giữ đúng từng đồng khi tổng vượt giới hạn Number', () => {
  const amount = net({
    income: '99999999999900000',
    expense: '99999999999900001',
  })
  expect(amount).toBe(-1n)
  expect(money(amount)).toBe('-1 ₫')
  expect(money('99999999999900001')).toBe('99.999.999.999.900.001 ₫')
})
