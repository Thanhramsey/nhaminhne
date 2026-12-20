import { plus, today } from '../calendar/dates'

const digits: Record<string, number> = {
  không: 0, một: 1, mốt: 1, hai: 2, ba: 3, bốn: 4, tư: 4, năm: 5, lăm: 5,
  sáu: 6, bảy: 7, tám: 8, chín: 9,
}
const scales: Record<string, number> = { tỷ: 1e9, tỉ: 1e9, triệu: 1e6, nghìn: 1000, ngàn: 1000, k: 1000 }
function group(words: string[]) {
  if (words.length === 1 && /^\d+$/.test(words[0])) return Number(words[0])
  const digit = (w: string) => /^\d$/.test(w) ? Number(w) : digits[w] ?? NaN
  let n = 0
  if (words[1] === 'trăm') {
    n = digit(words.shift()!) * 100
    words.shift()
    if (['linh','lẻ'].includes(words[0])) words.shift()
  }
  if (words[0] === 'mười') { n += 10; words.shift() }
  else if (words[1] === 'mươi') { n += digit(words.shift()!) * 10; words.shift() }
  if (words.length > 1) return NaN
  return n + (words.length ? digit(words[0]) : 0)
}

export function spokenEntry(text: string) {
  const line = text.normalize('NFC').trim().toLowerCase().replace(/[.!?]+$/, '')
    .replace(/[\u00a0\u202f]/g,' ').replace(/(\d)(?=triệu|ngàn|nghìn|đồng)/g,'$1 ')
    .replace(/(\d) (?=\d{3}(?: |$|₫|đ))/g,'$1')
    .replace(/(\d+)[.,](\d{1,2})\s*(triệu|nghìn|ngàn|k)(?!\p{L})/gu,
      (_, whole, fraction, unit) => String(Number(whole + fraction.padEnd(2,'0')) * (scales[unit] / 100)))
    .replace(/(\d)([.,])(?=\d{3}(?:\D|$))/g, '$1')
    .replace(/(\d)(k|đ|₫|vnd)/g, '$1 $2').replace(/\s+/g,' ')
  if (/\d[.,:/-]\d|-\d|hôm kia|ngày mai|chuyển (tiền|ví)|\d+\s*(usd|đô|euro)|[$€]/.test(line)) return
  const tokens = line.replace(/[,!:]/g,' ').trim().split(/\s+/)
  const isNumber = (w: string) => /^\d+$/.test(w) || Object.hasOwn(digits,w)
    || Object.hasOwn(scales,w) || ['trăm','mười','mươi','lẻ','linh','rưỡi'].includes(w)
  const start = tokens.findIndex(isNumber)
  if (start < 0) return
  let end = start
  while (end < tokens.length && isNumber(tokens[end])) end++
  if (tokens.slice(end).some(isNumber)) return
  let total = 0, last = Infinity
  let part: string[] = []
  for (const w of tokens.slice(start,end)) {
    if (w === 'rưỡi') {
      if (part.length || !Number.isFinite(last)) return
      total += last / 2
      last = 0
    } else if (scales[w]) {
      if (!part.length || scales[w] >= last) return
      last = scales[w]
      const value = group(part)
      if (value >= 1000) return
      total += value * last
      part = []
    } else part.push(w)
  }
  const rest = group(part)
  if (part.length && last !== Infinity && (rest >= last || rest < 100)) return
  total += rest
  if (!Number.isSafeInteger(total) || total <= 0 || total >= 1e12) return
  if (['đ','đồng','vnd','₫'].includes(tokens[end])) end++
  const note = [...tokens.slice(0,start), ...tokens.slice(end)].join(' ')
    .replace(/hôm (nay|qua)/g,'').replace(/\s+/g,' ').trim()
  const income = /^(thu|nhận|lương|được trả|tiền lương|được thưởng)( |$)/.test(note)
  return { amount: String(total), kind: income ? 'income' as const : 'expense' as const,
    day: line.includes('hôm qua') ? plus(today(),-1) : today(), note: note.replace(/^(chi|thu) /,'') }
}
