// Vietnamese folk symbols, editorial notes v1. See docs/ALMANAC.md.
export const symbols = [
  [
    'Tý',
    'Chuột',
    'Hình ảnh chuột bên bồ lúa gợi liên tưởng đến mùa màng no đủ.',
  ],
  [
    'Sửu',
    'Trâu',
    'Con trâu đi cùng đường cày, gợi sự bền bỉ của người làm ruộng.',
  ],
  ['Dần', 'Hổ', 'Hổ gắn với rừng đêm và khoảng thời gian trước lúc bình minh.'],
  ['Mão', 'Mèo', 'Mèo gợi sự uyển chuyển và khả năng kiên nhẫn chờ đợi.'],
  [
    'Thìn',
    'Rồng',
    'Rồng trong truyền thuyết gắn với nước, mùa màng và quyền uy.',
  ],
  ['Tỵ', 'Rắn', 'Hình tượng rắn gợi sự tiếp nối giữa các thế hệ.'],
  [
    'Ngọ',
    'Ngựa',
    'Bước phi của ngựa gợi chuyển động của mặt trời trên bầu trời.',
  ],
  ['Mùi', 'Dê', 'Dê thường được liên tưởng với sự khiêm nhường.'],
  ['Thân', 'Khỉ', 'Khỉ gợi hình ảnh khéo léo, nhanh trí trong ứng xử.'],
  ['Dậu', 'Gà', 'Nhịp kiếm ăn từ sớm đến chiều của gà gợi đức tính chăm chỉ.'],
  ['Tuất', 'Chó', 'Hình ảnh chó canh cổng gắn với việc gìn giữ mái nhà.'],
  ['Hợi', 'Lợn', 'Trong dân gian, lợn là hình ảnh gợi cuộc sống sung túc.'],
] as const
// Availability defaults only. These are not auspiciousness rules.
export const purposes = [
  { name: 'Cưới hỏi', weekend: true, from: 7, until: 17 },
  { name: 'Khai trương', weekend: false, from: 7, until: 11 },
  { name: 'Xuất hành', weekend: false, from: 5, until: 11 },
  { name: 'Nhập trạch', weekend: false, from: 7, until: 15 },
  { name: 'Động thổ', weekend: false, from: 5, until: 9 },
]
export const topics = ['Công việc', 'Tài chính', 'Tình cảm', 'Đời sống']
