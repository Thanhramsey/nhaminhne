import type { Story } from './library'

// Stable negative ID ranges reserve 1,000 sections per work. Never reindex entries.
const entries:[string,string,string][] = [
  ['vu-trong-phung_so-do','Số đỏ','Vũ Trọng Phụng'],
  ['vu-trong-phung_giong-to','Giông tố','Vũ Trọng Phụng'],
  ['vu-trong-phung_vo-de','Vỡ đê','Vũ Trọng Phụng'],
  ['vu-trong-phung_dut-tinh','Dứt tình','Vũ Trọng Phụng'],
  ['vu-trong-phung_lam-di','Làm đĩ','Vũ Trọng Phụng'],
  ['vu-trong-phung_lay-nhau-vi-tinh','Lấy nhau vì tình','Vũ Trọng Phụng'],
  ['vu-trong-phung_trung-so-doc-dac','Trúng số độc đắc','Vũ Trọng Phụng'],
  ['vu-trong-phung_cam-bay-nguoi','Cạm bẫy người','Vũ Trọng Phụng'],
  ['vu-trong-phung_ky-nghe-lay-tay','Kỹ nghệ lấy Tây','Vũ Trọng Phụng'],
  ['vu-trong-phung_com-thay-com-co','Cơm thầy cơm cô','Vũ Trọng Phụng'],
  ['vu-trong-phung_luc-xi','Lục xì','Vũ Trọng Phụng'],
  ['nhat-linh_nang-thu','Nắng thu','Nhất Linh'],
  ['nhat-linh_doan-tuyet','Đoạn tuyệt','Nhất Linh'],
  ['nhat-linh_lanh-lung','Lạnh lùng','Nhất Linh'],
  ['nhat-linh_doi-ban','Đôi bạn','Nhất Linh'],
  ['nhat-linh_buom-trang','Bướm trắng','Nhất Linh'],
  ['nhat-linh_xom-cau-moi','Xóm cầu mới','Nhất Linh'],
  ['nhat-linh_giong-song-thanh-thuy','Giòng sông Thanh Thủy','Nhất Linh'],
  ['nhat-linh_toi-tam','Tối tăm','Nhất Linh'],
  ['nam-cao_song-mon','Sống mòn','Nam Cao'],
  ['nam-cao_truyen-nguoi-hang-xom','Truyện người hàng xóm','Nam Cao'],
]
export const openBooks:Story[] = entries.map(([slug,title,author],i)=>({
  title,author,genre:i>=7&&i<=10?'Phóng sự':'Tiểu thuyết',source:'khudocmo',slug,
  indexPage:-2000000-i*1000,pages:[-2000000-i*1000],
}))
export function openBookFor(id:number) {
  return openBooks.find(b=>id<=b.indexPage!&&id>b.indexPage!-1000)
}
export function openBookUrl(book:Story) {
  return 'https://khudocmo.github.io/'+book.slug+'/files/'+book.slug+'.txt'
}
const memory = new Map<string,string[][]>()
export async function openBookSections(book:Story,signal:AbortSignal) {
  if (!book.slug || !book.indexPage) throw Error('book')
  const saved=memory.get(book.slug)
  if(saved) return saved
  const response=await fetch('https://raw.githubusercontent.com/khudocmo/'+book.slug+'/main/files/'+book.slug+'.txt',
    {signal,credentials:'omit',referrerPolicy:'no-referrer'})
  if(!response.ok) throw Error('source')
  if(Number(response.headers.get('Content-Length'))>4000000) throw Error('size')
  const text=(await response.text()).replace(/\r/g,'').replace(/^\uFEFF/,'')
  if(text.length>2500000 || text.length<300 || /^\s*</.test(text)) throw Error('text')
  // Keep source chapter order. Wrapped print lines are rejoined within each paragraph.
  const parts=text.split(/(?=^(?:Chương|CHƯƠNG)\s+(?:\d+|[IVXLCDM]+)\s*(?:\n|[:.\-–]))/m)
    .map(s=>s.trim()).filter(Boolean)
    .flatMap(s=>{
      // Long undivided works use paragraph boundaries to keep rendering manageable.
      const paragraphs=s.split(/\n\s*\n/).map(p=>p.replace(/\n/g,' ').trim()).filter(Boolean)
      const sections:string[][]=[];let group:string[]=[],length=0
      for(const p of paragraphs) {
        if(length>18000) {sections.push(group);group=[];length=0}
        group.push(p);length+=p.length
      }
      if(group.length) sections.push(group)
      return sections
    })
  if(!parts.length || parts.length>999) throw Error('chapters')
  memory.set(book.slug,parts)
  while(memory.size>3) memory.delete(memory.keys().next().value!)
  return parts
}
