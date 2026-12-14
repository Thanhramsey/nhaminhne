import { it, expect } from 'vitest'
import { units } from './types'
it('đổi phần trăm sang phần vạn theo từng chữ số', () => {
  expect(units('percent', '33,33') + units('percent', '66.67')).toBe(10000)
  expect(units('percent', '0,01')).toBe(1)
  expect(units('percent', '1.555')).toBe(0)
  expect(units('fixed', '1.25')).toBe(0)
  expect(units('weight', '2')).toBe(2)
})
