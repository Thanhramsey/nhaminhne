import { EARTHLY_BRANCHES, HEAVENLY_STEMS } from 'vietnamese-lunar'
import { holiday, lunar, max, min, plus } from '../dates'
import { yearInfo } from './calculate'
import { napAm } from './napAm'

// Rules reproduced from vietnamese-lunar 2.3.0 compat.js (MIT; license in napAm.ts).
export function relations(branch: number) {
  if (!Number.isInteger(branch) || branch < 0 || branch > 11) return null
  return {
    trio: [branch, (branch + 4) % 12, (branch + 8) % 12].map(
      (i) => EARTHLY_BRANCHES[i],
    ),
    pair: EARTHLY_BRANCHES[(13 - branch) % 12],
    opposite: EARTHLY_BRANCHES[(branch + 6) % 12],
  }
}
export function yearDetails(year: number) {
  const info = yearInfo(year)
  if (!info) return null
  return {
    ...info,
    stem: HEAVENLY_STEMS[(year - 4) % 10],
    napAm: napAm[info.canChi],
    relations: relations(info.branch)!,
  }
}
export function compareBranch(branch: number, target: number) {
  if (!relations(branch) || !relations(target)) return null
  if (branch === target) return 'Cùng địa chi'
  if ((branch + 6) % 12 === target) return 'Lục xung'
  if ((13 - branch) % 12 === target) return 'Lục hợp'
  if ((branch + 4) % 12 === target || (branch + 8) % 12 === target)
    return 'Cùng nhóm tam hợp'
  return 'Không thuộc các nhóm trên'
}
export function cycleYears(branch: number, target: number) {
  if (!relations(branch) || !yearInfo(target)) return []
  const first = target + ((branch - yearInfo(target)!.branch + 12) % 12)
  return Array.from({ length: 5 }, (_, i) => first + 12 * i).filter(
    (y) => y <= 2099,
  )
}
export function calendarContext(date: string) {
  if (
    !/^\d{4}-\d{2}-\d{2}$/.test(date) ||
    date < min ||
    date > max ||
    Number.isNaN(Date.parse(date)) ||
    new Date(date).toISOString().slice(0, 10) !== date
  )
    return null
  const l = lunar(date)
  const upcoming: { date: string; name: string; after: number }[] = []
  for (let i = 0; i < 60 && upcoming.length < 4; i++) {
    const d = plus(date, i)
    if (d > max) break
    const name = holiday(d)
    if (name) upcoming.push({ date: d, name, after: i })
  }
  return {
    ...l,
    remaining: l.monthDays - l.date,
    start: plus(date, 1 - l.date),
    end: plus(date, l.monthDays - l.date),
    upcoming,
  }
}

// Short editorial glosses of term names; HKO 24 Solar Terms. Not weather forecasts.
export const termNotes: Record<string, string> = {
  'Xuân Phân': 'Ngày đêm gần bằng nhau.',
  'Thanh Minh': 'Tên gợi trời trong sáng.',
  'Cốc Vũ': 'Mưa cho mùa gieo hạt.',
  'Lập Hạ': 'Mốc bắt đầu mùa hạ.',
  'Tiểu Mãn': 'Hạt bắt đầu đầy.',
  'Mang Chủng': 'Mốc gieo trồng ngũ cốc.',
  'Hạ Chí': 'Ngày dài ở Bắc bán cầu.',
  'Tiểu Thử': 'Nóng nhẹ.',
  'Đại Thử': 'Nóng lớn.',
  'Lập Thu': 'Mốc bắt đầu mùa thu.',
  'Xử Thử': 'Tên gợi nóng lui dần.',
  'Bạch Lộ': 'Sương trắng.',
  'Thu Phân': 'Ngày đêm gần bằng nhau.',
  'Hàn Lộ': 'Sương lạnh.',
  'Sương Giáng': 'Tên gợi sương giá.',
  'Lập Đông': 'Mốc bắt đầu mùa đông.',
  'Tiểu Tuyết': 'Tuyết nhẹ.',
  'Đại Tuyết': 'Tuyết lớn.',
  'Đông Chí': 'Đêm dài ở Bắc bán cầu.',
  'Tiểu Hàn': 'Rét nhẹ.',
  'Đại Hàn': 'Rét lớn.',
  'Lập Xuân': 'Mốc bắt đầu mùa xuân.',
  'Vũ Thủy': 'Mưa xuân.',
  'Kinh Trập': 'Tên gợi côn trùng thức giấc.',
}
export const reflections = [
  {
    icon: '🧭',
    title: 'Công việc',
    text: 'Việc nào bạn muốn hoàn thành trong năm? Chọn một bước nhỏ có thể làm tuần này.',
  },
  {
    icon: '🪙',
    title: 'Tài chính',
    text: 'Khoản định kỳ nào sắp đến hạn? Kiểm tra sổ thu chi và lịch trả góp trước khi lên kế hoạch.',
  },
  {
    icon: '💛',
    title: 'Tình cảm',
    text: 'Bạn muốn dành thêm thời gian cho ai? Có thể cùng thống nhất một buổi gặp hoặc gọi hỏi thăm.',
  },
  {
    icon: '🌿',
    title: 'Đời sống',
    text: 'Thói quen nào giúp nếp nhà dễ chịu hơn? Thử chọn một việc cả nhà cùng duy trì.',
  },
]
