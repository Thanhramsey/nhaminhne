// Directory of external references only. Article text/images are not republished.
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
    publisher: 'VietNamNet',
    checked: '16/12/2026',
  }
}
