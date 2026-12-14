import { it, expect } from 'vitest'
import { calculate } from './calculate'
it('kiểm tra tiết kiệm, vay không lãi, dư nợ và phần dư chuyến đi', () => {
  expect(calculate('10000000', '6', '12', '3')?.simple).toBe(600000)
  expect(calculate('12000000', '0', '12', '3')?.payment).toBe(1000000)
  expect(calculate('12000000', '12', '12', '3')?.first).toBe(1120000)
  expect(calculate('101', '0', '1', '3')?.split).toEqual({ base: 33, extra: 2 })
  expect(calculate('0', '6', '12', '3')).toBeNull()
  expect(calculate('10', '6', '0', '3')).toBeNull()
})
