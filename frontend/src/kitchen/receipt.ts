export type ReceiptRow = {
  selected: boolean
  name: string
  quantity: number
  unit: string
  total: string
  add_to_pantry: boolean
  expires_on: string | null
  location: string
  uncertain: boolean
}
export const draftRow = (): ReceiptRow => ({
  selected: true,
  name: '',
  quantity: 1,
  unit: 'phần',
  total: '',
  add_to_pantry: true,
  expires_on: null,
  location: 'fridge',
  uncertain: true,
})
export const normalized = (s: string) =>
  s
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd')
    .trim()
export function parseReceipt(text: string): ReceiptRow[] {
  const result: ReceiptRow[] = []
  for (const raw of text.split(/\r?\n/)) {
    const line = raw.trim().replace(/\s+/g, ' ')
    const plain = normalized(line)
    if (
      !line ||
      /^(tong|thanh tien|thanh toan|tien mat|tien thua|vat|thue|giam gia|chiet khau|dia chi|sdt|dt|tel|ma so|khach hang|cam on|hoa don|receipt|total|cash|change|subtotal|tax|discount)\b/.test(
        plain,
      )
    )
      continue
    const money = /(\d{1,3}(?:[.,]\d{3})+|\d{3,12})(?:\s*(?:đ|vnd|d))?$/i.exec(
      line,
    )
    if (!money) continue
    const total = money[1].replace(/[.,]/g, '')
    if (BigInt(total) < 1n || BigInt(total) > 999999999999n) continue
    let prefix = line.slice(0, money.index).trim()
    // An extra price before the final line total can be the unit price.
    prefix = prefix.replace(/\s+(?:\d{1,3}(?:[.,]\d{3})+|\d{4,12})$/, '')
    const match =
      /^(.*?)\s+(\d+(?:[.,]\d{1,3})?)\s*(kg|g|ml|l|lit|lít|quả|qua|củ|cu|bó|bo|phần|phan|miếng|mieng|thìa|thia)?$/i.exec(
        prefix,
      )
    const row = draftRow()
    row.total = total
    row.name = (match?.[1] ?? prefix)
      .replace(/^\d+[.)]\s*/, '')
      .trim()
      .slice(0, 80)
    if (!/[\p{L}]/u.test(row.name)) continue
    if (match) {
      const n = Number(match[2].replace(',', '.')),
        unit = normalized(match[3] ?? '')
      const map: Record<string, string> = {
        kg: 'g',
        g: 'g',
        ml: 'ml',
        l: 'ml',
        lit: 'ml',
        qua: 'quả',
        cu: 'củ',
        bo: 'bó',
        phan: 'phần',
        mieng: 'miếng',
        thia: 'thìa',
      }
      const q = n * (unit === 'kg' || unit === 'l' || unit === 'lit' ? 1000 : 1)
      if (Number.isInteger(q) && q > 0 && q <= 1000000) {
        row.quantity = q
        row.unit = map[unit] ?? 'phần'
        row.uncertain = !map[unit]
      }
    }
    result.push(row)
    if (result.length === 60) break
  }
  return result
}
export function unitPrice(
  total: string | number,
  quantity: number,
  unit: string,
): bigint {
  const scale = unit === 'g' || unit === 'ml' ? 100n : 1n
  return (BigInt(total) * scale + BigInt(quantity) / 2n) / BigInt(quantity)
}
export function comparison(
  current: { total: string | number; quantity: number },
  previous: { total: string | number; quantity: number },
) {
  const diff =
    BigInt(current.total) * BigInt(previous.quantity) -
    BigInt(previous.total) * BigInt(current.quantity)
  const basis = BigInt(previous.total) * BigInt(current.quantity)
  return {
    direction: diff > 0n ? 'Tăng' : diff < 0n ? 'Giảm' : 'Bằng giá',
    percent: basis
      ? Number(((diff < 0n ? -diff : diff) * 10000n) / basis) / 100
      : 0,
  }
}
