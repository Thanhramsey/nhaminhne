// Original short topic summaries, indexed by the same branch as the linked articles.
// Verified 2026-12-16. No birth information is appended to these URLs.
const articles = [
  'tu-vi-tuoi-ty-nam-binh-ngo-2026-co-khoan-thu-bat-ngo-2481032',
  'tu-vi-tuoi-suu-nam-binh-ngo-2026-tai-loc-bien-dong-manh-co-quy-nhan-nang-do-2483260',
  'tu-vi-tuoi-dan-nam-binh-ngo-2026-su-nghiep-thang-hoa-tai-loc-khoi-sac-2483383',
  'tu-vi-tuoi-mao-2026-tinh-yeu-no-ro-de-tien-toi-hon-nhan-2485162',
  'tu-vi-tuoi-thin-nam-2026-su-nghiep-de-thang-tien-tinh-cam-on-dinh-2488864',
  'tu-vi-tuoi-ty-nam-2026-su-nghiep-khoi-sac-suc-khoe-can-duoc-luu-tam-2489018',
  'tu-vi-tuoi-ngo-nam-2026-nam-tuoi-nhieu-bien-dong-co-quy-nhan-nam-nang-do-2489830',
  'tu-vi-tuoi-mui-nam-2026-van-may-khoi-sac-tai-loc-den-bat-ngo-2490806',
  'tu-vi-tuoi-than-nam-2026-cong-viec-bien-dong-tai-loc-co-diem-sang-2491124',
  'tu-vi-tuoi-dau-nam-2026-co-cat-tinh-ho-tro-gian-kho-de-vuot-qua-2491323',
  'tu-vi-tuoi-tuat-nam-2026-thanh-cong-va-may-man-tren-moi-phuong-dien-2491433',
  'tu-vi-tuoi-hoi-nam-2026-chi-tiet-ve-su-nghiep-tai-loc-2491680',
]
const readings = [
  ['Thích ứng khi kế hoạch đổi hướng', 'Công việc dễ đổi nhịp. Bài viết nhấn mạnh khả năng tự xoay xở khi sự hỗ trợ đến chậm.', 'Nguồn thu phụ là điểm sáng giữa lúc dòng tiền chính có thể thất thường.', 'Những bất đồng nhỏ trong sinh hoạt là điều các cặp đôi dễ bỏ qua.'],
  ['Có người cùng tháo gỡ', 'Sự giúp đỡ của người có kinh nghiệm được nhắc đến khi việc phối hợp gặp trở ngại.', 'Dù lương đều, nhiều khoản nhỏ ngoài dự tính có thể cộng thành một khoản đáng kể.', 'Áp lực công việc dễ lấn vào thời gian dành cho người thân.'],
  ['Được ghi nhận khi cùng làm', 'Năm tam hợp được bài viết gắn với cơ hội thể hiện năng lực và gặp người dẫn dắt.', 'Triển vọng tăng thu đi cùng sự tiến bộ trong công việc.', 'Sự đồng lòng của các cặp đôi là điểm nổi bật. Duyên mới được mô tả là đến từ từ.'],
  ['Chuyện tình cảm có bước tiến', 'Hiểu nhầm giữa đồng nghiệp là thử thách đáng chú ý, nhất là khi đôi bên đều vội.', 'Bài viết lưu ý những lúc khoản phải chi tăng nhanh hơn nguồn thu.', 'Giữa nhiều thay đổi, chuyện tình cảm lại được nhìn nhận tích cực, kể cả khả năng tính chuyện lâu dài.'],
  ['Xây uy tín từ những việc làm đều', 'Thành quả tích lũy từ trước có dịp được cấp trên chú ý và mở ra vai trò mới.', 'Thu nhập được ví với mùa thu hoạch sau một thời gian kiên trì.', 'Chuyện nhà khá êm đềm theo bài viết, nhưng vẫn cần sự quan tâm đều đặn từ hai phía.'],
  ['Mở thêm hướng hợp tác', 'Tháng 4 và 5 âm lịch được bài viết nhắc riêng về cơ hội làm việc chung.', 'Cả nghề chính lẫn việc làm thêm đều được nhắc đến, cùng lưu ý về ranh giới tiền bạc khi hợp tác.', 'Lịch làm việc bận rộn dễ khiến hai người ít trò chuyện. Nửa cuối năm âm lịch có thêm cơ hội làm quen.'],
  ['Năm tuổi và những người đồng hành', 'Khối lượng việc có thể tăng. Hình ảnh người bạn cùng nghề xuất hiện như một chỗ dựa khi cần chia việc.', 'Điểm cần lưu ý trong bài là áp lực xoay xở các khoản chi vào cuối năm.', 'Một cuộc gặp có thể để lại ấn tượng nhưng đôi bên dễ lỡ nhịp nếu ít chia sẻ.'],
  ['Ý tưởng riêng gặp đúng cộng sự', 'Bài viết liên hệ cặp Ngọ – Mùi với sự phối hợp thuận lợi, nhất là khi bắt đầu dự án mới.', 'Nguồn thu từ công việc chính được xem là điểm tựa của năm.', 'Có thêm dịp gặp gỡ. Với các cặp đôi, câu chuyện chính là lắng nghe nhau trước ý kiến bên ngoài.'],
  ['Đổi môi trường, học điều mới', 'Những chuyến đi vì công việc và cơ hội thử một lĩnh vực lạ là hai nét đáng chú ý.', 'Quà tặng và những dịp được mời mọc đi cùng câu chuyện chi tiêu cho giao lưu.', 'Hoạt động chung và những cuộc vui được xem là dịp mở rộng vòng quen biết.'],
  ['Gỡ hiểu lầm từ sớm', 'Bài viết lưu ý tin đồn nơi làm việc đầu năm và cách phản ứng khi nghe thông tin trái chiều.', 'Khả năng cải thiện thu nhập và thu xếp các khoản còn nợ là điểm sáng.', 'Bài viết nhắc đến cơ hội gặp gỡ người cùng ý định xây dựng gia đình.'],
  ['Bước sang một vai trò mới', 'Thay đổi môi trường và được tin tưởng giao thêm trách nhiệm là chủ đề chính.', 'Phần thưởng gắn với kết quả công việc và dự án được nhắc nhiều hơn vận may bất ngờ.', 'Tình cảm thiên về ổn định. Người quen có thể là cầu nối cho một cuộc gặp mới.'],
  ['Giữ khoảng riêng giữa nhiều việc', 'Bài viết chú ý đến áp lực khi thương lượng và làm việc với nhiều bên vào cuối năm.', 'Điểm nhấn nằm ở phần tiền giữ lại sau các nghĩa vụ, dù nguồn thu có tăng.', 'Sự nâng đỡ của gia đình đi cùng nhu cầu được nghỉ ngơi và chia sẻ trách nhiệm.'],
] as const

export function annualSource(year: number, branch: number | undefined) {
  if (
    year !== 2026 ||
    branch === undefined ||
    !Number.isInteger(branch) ||
    branch < 0 ||
    branch > 11
  )
    return null
  return {
    url: 'https://vietnamnet.vn/' + articles[branch] + '.html',
    reading: readings[branch],
    publisher: 'VietNamNet',
    checked: '19/12/2026',
  }
}
