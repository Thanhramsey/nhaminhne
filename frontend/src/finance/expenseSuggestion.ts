import type { Category } from './ledger'

const normalize = (s: string) => s.toLowerCase().normalize('NFD')
  .replace(/[\u0300-\u036f]/g, '').replaceAll('đ', 'd').replace(/[^a-z0-9]+/g, ' ').trim()

// Prefer the most specific phrase, then the first available category in this book.
const rules = [
  ['xăng xe|nhiên liệu|đi lại|giao thông', 'đổ xăng|tiền xăng|đổ dầu xe|xăng|sạc xe'],
  ['đi lại|giao thông|di chuyển', 'taxi|xe ôm|grab|gửi xe|vé xe|phí cầu đường|phí gửi xe|xe buýt'],
  ['sửa chữa|xe cộ|đi lại', 'sửa xe|bảo dưỡng xe|thay nhớt|thay lốp|rửa xe'],
  ['học phí|giáo dục|học tập|con cái', 'học phí|tiền học|học thêm|học tiếng anh|sách giáo khoa|đồng phục học sinh'],
  ['ăn uống|ăn ngoài', 'ăn sáng|ăn trưa|ăn tối|ăn vặt|cà phê|cafe|coffee|trà sữa|bún bò|bánh mì|cơm trưa|cơm tấm|ăn phở|quán ăn|nhà hàng'],
  ['thực phẩm|đi chợ|ăn uống|sinh hoạt', 'đi chợ|mua rau|mua thịt|mua cá|mua gạo|thực phẩm|tiền chợ'],
  ['con cái|em bé|sinh hoạt', 'mua bỉm|mua tã|sữa cho bé|tiền sữa|đồ chơi'],
  ['điện nước|sinh hoạt', 'tiền điện|tiền nước|tiền điện nước|hóa đơn điện|hóa đơn nước|đóng điện|đóng nước'],
  ['internet|viễn thông|sinh hoạt', 'wifi|internet|tiền mạng|cước mạng|cước điện thoại|nạp điện thoại'],
  ['nhà ở|sinh hoạt', 'thuê nhà|tiền trọ|tiền nhà|phí chung cư'],
  ['sức khỏe|y tế', 'khám bệnh|khám răng|khám sức khỏe|bệnh viện|viện phí|mua thuốc|nhà thuốc|tiêm phòng|tiêm chủng'],
  ['mua sắm', 'siêu thị|shopee|lazada|quần áo|giày dép|mua sắm'],
  ['giải trí', 'xem phim|vé phim|netflix|karaoke|spotify'],
  ['du lịch', 'vé máy bay|khách sạn|homestay|du lịch'],
  ['hiếu hỉ|hiếu hỷ|quà tặng', 'đám cưới|mừng cưới|đám tang|phúng điếu'],
  ['quà tặng', 'quà sinh nhật|tặng quà|lì xì'],
  ['bảo hiểm', 'bảo hiểm|bhyt|bhxh'],
].map(([names, terms]) => ({ names: normalizeList(names), terms: normalizeList(terms) }))

function normalizeList(s: string) { return s.split('|').map(normalize) }

export function suggestExpense(note: string, categories: Category[]) {
  const text = ' ' + normalize(note) + ' '
  const available = new Map(categories.filter(c => c.kind === 'expense' && !c.deleted_at)
    .map(c => [normalize(c.name), c]))
  const matches = new Map<number, { item: Category; score: number }>()
  function match(phrase: string, item?: Category, bonus = 0) {
    if (!item || !phrase || !text.includes(' ' + phrase + ' ')) return
    const score = phrase.split(' ').length * 10 + bonus
    if (score > (matches.get(item.id)?.score ?? 0)) matches.set(item.id, { item, score })
  }
  for (const [name, item] of available) if (name.length >= 3) match(name, item, 1)
  for (const rule of rules) {
    const category = rule.names.map(name => available.get(name)).find(Boolean)
    for (const term of rule.terms) match(term, category)
  }
  const sorted = [...matches.values()].sort((a, b) => b.score - a.score)
  return sorted.length && sorted[0].score !== sorted[1]?.score ? sorted[0].item : undefined
}
