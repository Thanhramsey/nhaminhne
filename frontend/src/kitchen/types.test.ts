import { it, expect } from 'vitest'
import { matching, type Recipe } from './types'
it('lọc tên không dấu và nguyên liệu trong thời gian đã chọn', () => {
  const r = {
    id: 1,
    name: 'Đậu phụ sốt nấm',
    minutes: 25,
    ingredients: [{ name: 'Nấm', quantity: 150, unit: 'g' }],
  } as Recipe
  expect(matching([r], 'dau', 'nam', 30)).toHaveLength(1)
  expect(matching([r], 'dau', 'nam', 20)).toHaveLength(0)
  expect(matching([r], '', 'trứng', 30)).toHaveLength(0)
})
