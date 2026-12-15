import { it, expect } from 'vitest'
import { familyLayout } from './familyLayout'
import type { RecordItem, Edge } from './config'
const people = (count: number): RecordItem[] =>
  Array.from({ length: count }, (_, i) => ({
    id: i + 1,
    name: 'Person ' + (i + 1),
    version: 1,
    created_by: 1,
    event_id: null,
    details: {},
  }))
const edge = (
  id: number,
  from: number,
  to: number,
  kind: 'parent' | 'spouse' = 'parent',
): Edge => ({ id, from_person_id: from, to_person_id: to, kind })
it('xếp cặp đôi cùng thế hệ dù chỉ một người có cha mẹ trong cây, gộp đường cha/mẹ cùng con', () => {
  const layout = familyLayout(people(4), [
    edge(1, 2, 3, 'spouse'),
    edge(2, 1, 3),
    edge(3, 2, 4),
    edge(4, 3, 4),
  ])
  expect(
    layout.rows.map((r) => r.groups.map((g) => g.people.map((p) => p.id))),
  ).toEqual([[[1]], [[2, 3]], [[4]]])
  expect(layout.links).toHaveLength(2)
})
it('bỏ đầu nối ngoài dữ liệu, giữ nhánh chưa nối và không lặp vô hạn với dữ liệu vòng bất thường', () => {
  const layout = familyLayout(people(3), [edge(1, 1, 2), edge(2, 999, 3)])
  expect(
    layout.rows[0].groups.flatMap((g) => g.people.map((p) => p.id)),
  ).toEqual([1, 3])
  const cycle = familyLayout(people(2), [edge(1, 1, 2), edge(2, 2, 1)])
  expect(
    cycle.rows.every((r) => Number.isFinite(r.level) && r.level <= 2),
  ).toBe(true)
})
