import type { RecordItem, Edge } from './config'
export function familyLayout(people: RecordItem[], edges: Edge[]) {
  const parent = new Map(people.map((p) => [p.id, p.id]))
  function find(id: number): number {
    const root = parent.get(id) ?? id
    if (root !== id) {
      const result = find(root)
      parent.set(id, result)
      return result
    }
    return id
  }
  for (const e of edges.filter((e) => e.kind === 'spouse'))
    if (parent.has(e.from_person_id) && parent.has(e.to_person_id))
      parent.set(find(e.to_person_id), find(e.from_person_id))
  const result = new Map<number, RecordItem[]>()
  for (const p of people) {
    const root = find(p.id)
    result.set(root, [...(result.get(root) ?? []), p])
  }
  const links: { from: number; to: number }[] = []
  for (const e of edges.filter((e) => e.kind === 'parent'))
    if (parent.has(e.from_person_id) && parent.has(e.to_person_id)) {
      const from = find(e.from_person_id),
        to = find(e.to_person_id)
      if (from !== to && !links.some((l) => l.from === from && l.to === to))
        links.push({ from, to })
    }
  const depth = new Map([...result.keys()].map((id) => [id, 0]))
  for (let i = 0; i < result.size; i++) {
    let changed = false
    for (const l of links) {
      const value = Math.min(result.size, (depth.get(l.from) ?? 0) + 1)
      if (value > (depth.get(l.to) ?? 0)) {
        depth.set(l.to, value)
        changed = true
      }
    }
    if (!changed) break
  }
  return {
    rows: [...new Set(depth.values())]
      .sort((a, b) => a - b)
      .map((level) => ({
        level,
        groups: [...result]
          .filter(([id]) => depth.get(id) === level)
          .map(([id, people]) => ({ id, people })),
      })),
    links,
  }
}
