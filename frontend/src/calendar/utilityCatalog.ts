import {
  mdiHeadphones, mdiCarInfo, mdiBankOutline, mdiLightbulbOnOutline,
  mdiBabyFaceOutline, mdiBagSuitcaseOutline, mdiCalculatorVariantOutline, mdiCalendarMonthOutline,
  mdiCarOutline, mdiCoffeeOutline, mdiCreditCardOutline, mdiFileClockOutline, mdiGasStationOutline,
  mdiGold, mdiHomeOutline, mdiMagnify, mdiNotebookOutline, mdiPiggyBankOutline, mdiSilverwareForkKnife,
  mdiShieldCheckOutline, mdiSoccer, mdiTimerSand, mdiTransmissionTower, mdiWalletOutline,
  mdiWeatherPouring, mdiFamilyTree, mdiAccountGroupOutline, mdiBookOpenPageVariantOutline,
} from '@mdi/js'

export const dailyKeys = ['fuel', 'gold', 'coffee', 'outage', 'football', 'rain', 'rates', 'inspection', 'meals'] as const
export type DailyKey = typeof dailyKeys[number]
export type Scope = 'personal' | 'household' | 'family_group'
export type Tool = {
  key: string
  title: string
  icon: string
  keywords: string
  tone: 'mint' | 'blue' | 'orange' | 'rose' | 'purple' | 'gold'
}

export function utilityCatalog(scope: Scope) {
  const household = scope === 'household'
  const family = scope === 'family_group'
  function tool(key: string, title: string, icon: string, tone: Tool['tone'], keywords = '', visible = true) {
    return { key, title, icon, tone, keywords, visible }
  }
  return [
    { title: 'Tra cứu & đời sống', items: [
      tool('listen', 'Nghe & thư giãn', mdiHeadphones, 'purple', 'radio podcast âm thanh tiếng mưa nhạc'),
      tool('reader', 'Đọc truyện', mdiBookOpenPageVariantOutline, 'mint', 'sách văn học tiểu thuyết cổ tích tự cuộn truyện tranh manga doraemon'),
      tool('tips', 'Mẹo vặt', mdiLightbulbOnOutline, 'gold', 'cuộc sống nhà cửa văn phòng văn phong thể thao công thức nấu ăn công nghệ du lịch học tập'),
      tool('meals', 'Hôm nay ăn gì?', mdiSilverwareForkKnife, 'orange', 'gợi ý thực đơn món ăn công thức cách nấu'),
      tool('fuel', 'Xăng dầu', mdiGasStationOutline, 'mint', 'giá nhiên liệu'),
      tool('outage', 'Lịch cúp điện', mdiTransmissionTower, 'orange', 'mất điện ngừng cung cấp'),
      tool('gold', 'Giá vàng', mdiGold, 'gold'),
      tool('coffee', 'Giá cà phê', mdiCoffeeOutline, 'orange', 'coffee'),
      tool('rain', 'Cảnh báo mưa', mdiWeatherPouring, 'blue', 'dự báo thời tiết'),
      tool('convert', 'Đổi ngày âm dương', mdiCalendarMonthOutline, 'purple', 'chuyển lịch âm lịch dương'),
      tool('football', 'Bóng đá', mdiSoccer, 'mint', 'lịch thi đấu kết quả bảng xếp hạng ngoại hạng anh NHA C1 V.League vleague'),
      tool('fine', 'Phạt nguội', mdiCarOutline, 'blue', 'xe cộ biển số vi phạm giao thông'),
      tool('inspection', 'Đăng kiểm', mdiCarInfo, 'mint', 'xe cộ biển số số khung giấy chứng nhận kiểm định'),
      tool('rates', 'Lãi suất ngân hàng', mdiBankOutline, 'gold', 'tiết kiệm tiền gửi kỳ hạn BIDV OCB'),
    ] },
    { title: 'Gia đình & nhà cửa', items: [
      tool('posts', 'Góc chia sẻ', mdiAccountGroupOutline, 'mint', 'bài đăng cá nhân người thân phản hồi đại gia đình'),
      tool('children', 'Bé nhà mình', mdiBabyFaceOutline, 'rose', 'nhật ký tiêm chủng trẻ em'),
      tool('documents', family ? 'Giấy tờ được chia sẻ' : 'Giấy tờ & hạn nhắc', mdiFileClockOutline, 'blue', 'bảo hiểm đăng kiểm hộ chiếu giấy khai sinh', true),
      tool('items', 'Đồ này cất đâu', mdiMagnify, 'purple', 'tìm đồ cho mượn', household),
      family ? tool('registry', 'Gia phả', mdiFamilyTree, 'mint', 'cây gia đình ngày giỗ')
        : tool('registry', 'Sổ gia đình', mdiHomeOutline, 'mint', 'xe cộ bảo hành đồ đạc khoản định kỳ'),
      tool('contacts', 'Sổ tay gia đình', mdiNotebookOutline, 'gold', 'liên hệ danh bạ', household),
    ] },
    { title: 'Tài chính', items: [
      tool('finance', 'Sổ thu chi', mdiWalletOutline, 'mint', 'ví ngân sách giao dịch', !family),
      tool('installments', 'Trả góp', mdiCreditCardOutline, 'blue', 'quản lý trả góp kỳ đóng', !family),
      tool('savings', 'Quỹ tiết kiệm', mdiPiggyBankOutline, 'rose', 'góp rút', !family),
      tool('debts', 'Sổ nợ riêng', mdiBookOpenPageVariantOutline, 'purple', 'cho vay đi vay', scope === 'personal'),
      tool('calculator', 'Bộ tính toán', mdiCalculatorVariantOutline, 'orange', 'máy tính'),
    ] },
    { title: 'Kế hoạch & sự kiện', items: [
      tool('activities', 'Lên kèo & chia tiền', mdiAccountGroupOutline, 'rose', 'bình chọn gặp mặt', family),
      tool('countdowns', 'Đếm ngược ngày', mdiTimerSand, 'purple', 'cột mốc', household),
      tool('trips', 'Chuyến đi', mdiBagSuitcaseOutline, 'blue', 'checklist du lịch', household),
    ] },
    { title: 'Hệ thống', items: [
      tool('readiness', 'Kiểm tra ứng dụng', mdiShieldCheckOutline, 'mint', 'kết nối cài đặt PWA bộ nhớ đệm'),
    ] },
  ].map(group => ({ ...group, items: group.items.filter(item => item.visible) }))
    .filter(group => group.items.length)
}
