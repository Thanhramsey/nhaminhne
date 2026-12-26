import { africanStories } from './africanStories'
import { retellings } from './retellings'
import { indexedBooks } from './indexedBooks'
import { openBooks, openBookFor, openBookSections } from './openBooks'
import { api } from '../account/store'

export type StoryPage = number | string
export type Story = { title: string; author: string; genre: string; pages: StoryPage[]; foreign?:boolean; edition?:string; indexPage?:number; source?:'khudocmo'|'epub'; slug?:string; format?:'epub'|'pdf' }
export const storyId = (book:Story): StoryPage => book.slug ? 'epub-book:'+book.slug : book.indexPage ?? book.pages[0]
function collection(author: string, genre: string, items: [number,string][]): Story[] {
  return items.map(([id,title]) => ({ title, author, genre, pages:[id] }))
}

// Stable page IDs on Vietnamese Wikisource. Each entry of the novel is a chapter, in print order.
export const books: Story[] = [
  ...indexedBooks,
  ...retellings.map(({title,author,genre,id}) => ({title,author,genre,pages:[id],foreign:true,edition:'Kể lại rút gọn'})),
  ...collection('Jacob và Wilhelm Grimm','Kỳ ảo',[[56506,'Rapunzel'],[51839,'Cô bé Lọ Lem'],[2453,'Nàng Bạch Tuyết và bảy chú lùn'],[54382,'Con gái của Đức Trinh Nữ Maria']]).map(b => ({...b,foreign:true})),
  {title:'Món quà Giáng sinh',author:'O. Henry',genre:'Truyện ngắn',foreign:true,pages:[21322]},
  {title:'Ba ẩn sĩ',author:'Lev Tolstoy',genre:'Truyện ngắn',foreign:true,pages:[21399]},
  {title:'Tam quốc diễn nghĩa', author:'La Quán Trung',genre:'Lịch sử',foreign:true,edition:'Phan Kế Bính dịch, Bùi Kỷ hiệu đính',
    pages:[3981,4049,4053,4054,4114,4115,4116,4117,4118,4119,4120,4121,4122,4123,4193,4194,4195,4196,4197,4198,4201,4202,4203,4204,4205,4206,4207,4208,4209,4210,4216,4217,4218,4219,4220,4221,4222,4223,4224,4225,4226,4227,4228,4229,4230,4231,4232,4233,4234,4240,4241,4242,4243,4244,4245,4246,4247,4248,4249,4250,4251,4252,4253,4254,4255,4256,4257,4258,4259,4260,4268,4269,4270,4271,4272,4273,4274,4275,4276,4277,4278,4279,4280,4281,4282,4283,4284,4285,4286,4287,4559,4560,4561,4562,4563,4564,4565,4566,4567,4568,4569,4570,4571,4572,4573,4574,4575,4576,4577,4578,4579,4580,4581,4582,4583,4584,4585,4586,4587,4588]},
  ...collection('Thạch Lam','Truyện ngắn', [
    [7700,'Gió lạnh đầu mùa'], [7702,'Hai đứa trẻ'], [7772,'Dưới bóng hoàng lan'],
    [7760,'Cô hàng xén'], [7823,'Nhà mẹ Lê'],
    [7797,'Tối ba mươi'], [7801,'Sợi tóc'], [7819,'Tiếng chim kêu'], [7829,'Nắng trong vườn'],
    [7833,'Một đời người'], [7835,'Một cơn giận'], [7852,'Hai lần chết'],
  ]),
  ...collection('Phạm Duy Tốn','Truyện ngắn', [[7817,'Sống chết mặc bay']]),
  { title:'Nửa chừng xuân', author:'Khái Hưng', genre:'Tiểu thuyết',
    pages:[8140,8192,8326,8427,13255,13256,13257,13258,13259,13268,13269,13270,13271,13272,13273,13274,13275] },
  { title:'Hưng Đạo vương', author:'Lê Văn Phúc và Phan Kế Bính', genre:'Lịch sử',
    pages:[25520,25529,25541,25605,25624,25647,25884,25892,25948,26011,26029,26058,26084,26192,26211,26263,26278,26289] },
  { title:'Tắt đèn', author:'Ngô Tất Tố', genre:'Tiểu thuyết',
    pages:[3966,3967,3968,4875,4876,4900,4922,4923,4924,4938,4939,4940,4941,4998,5046,5084,5085,5155,5156,5226,5279,5280,5320,5321,5400,5401,5402] },
  ...collection('Dân gian Việt Nam','Cổ tích & truyền thuyết', [
    [72563,'Thạch Sanh'], [5003,'Ăn khế trả vàng'], [2742,'Tấm Cám'], [71834,'Sự tích cây vú sữa'],
    [2737,'Sự tích bánh chưng bánh giầy'], [2746,'Sự tích trầu cau'], [2732,'Hòn vọng phu'],
    [2728,'Quan Âm Thị Kính'], [2731,'Núi Bà Đen'], [2733,'Phù Đổng Thiên Vương'],
    [2734,'Chuột và mèo'], [2735,'Sự tích con dã tràng'], [2738,'Sự tích ống nhổ'],
    [2739,'Con công và con quạ'], [2740,'Sự tích Táo quân'], [2741,'Con voi và người quản tượng già'],
    [2743,'Công chúa thủy cung'], [2744,'Sự tích trái dưa hấu'], [2745,'Gái ngoan dạy chồng'],
    [2748,'Trọng Thủy Mỵ Châu'], [2749,'Hoa thủy tiên'], [2750,'Trương Chi Mỵ Nương'],
    [2751,'Hồ Ba Bể'], [2752,'Nguồn gốc sinh tử'], [2753,'Liễu Hạnh Công Chúa'],
    [2754,'Một người nghèo lạ'], [14121,'Sự tích sông Công núi Cốc'], [16228,'Sự tích chiếc áo chàm xẻ tà'],
  ]),
  ...collection('Nam Cao','Truyện ngắn', [
    [5419,'Lão Hạc'], [5415,'Chí Phèo'], [7298,'Đời thừa'], [5542,'Một bữa no'],
    [7304,'Con mèo'], [7306,'Tư cách mõ'], [7302,'Trẻ con không được ăn thịt chó'],
    [7293,'Trăng sáng'], [7296,'Đôi mắt'], [7308,'Từ ngày mẹ chết'], [7310,'Một đám cưới'],
    [7314,'Mua nhà'], [7318,'Cái chết của con Mực'], [7320,'Bài học quét nhà'], [7322,'Nghèo'],
  ]),
  // Negative IDs separate Global ASP bookmarks from existing Wikisource page IDs.
  ...africanStories.map(([id,title,author]) => ({ title, author, genre:'Thiếu nhi', pages:[-id],foreign:true })),
]

type EpubCatalogBook = { slug:string; title:string; author:string; chapter_count:number; format?:'epub'|'pdf' }
type BookBlock = { type:'text'; text:string } | { type:'image'; image:string }

export function bookImageUrl(slug:string, image:string):string {
  return api.getUri({ url:`/reader/books/${slug}/images/${image}` })
}

export async function loadEpubBooks(signal:AbortSignal):Promise<Story[]> {
  const {data} = await api.get<{books:EpubCatalogBook[]}>('/reader/books',{signal})
  if (!Array.isArray(data.books)) throw new Error('catalog')
  return data.books.map(entry => {
    if (typeof entry.slug!=='string' || !/^[a-z0-9-]{1,80}$/.test(entry.slug) ||
      typeof entry.title!=='string' || typeof entry.author!=='string' ||
      !Number.isInteger(entry.chapter_count) || entry.chapter_count<1 || entry.chapter_count>999)
      throw new Error('catalog')
    return {
      title:entry.title,
      author:entry.author,
      genre:entry.format === 'pdf' ? 'Sách PDF' : 'Sách EPUB',
      source:'epub',
      slug:entry.slug,
      format:entry.format === 'pdf' ? 'pdf' : 'epub',
      pages:Array.from({length:entry.chapter_count},(_,index)=>`epub:${entry.slug}:${index}`),
    }
  })
}

const source = 'https://vi.wikisource.org/'
const normalizeTitle = (title:string)=>title.toLocaleLowerCase('vi').normalize('NFC')
const knownTitles = new Set(books.map(b=>normalizeTitle(b.title)+'|'+b.author))
books.push(...openBooks.filter(b=>!knownTitles.has(normalizeTitle(b.title)+'|'+b.author)))
export async function resolveStory(book:Story,signal:AbortSignal):Promise<Story> {
  if(book.source==='khudocmo') {
    const parts=await openBookSections(book,signal)
    book.pages=parts.map((_,i)=>book.indexPage!-i)
    return book
  }
  if (!book.indexPage || book.pages[0]!==book.indexPage) return book
  const response = await fetch(source+'w/api.php?action=parse&prop=text&formatversion=2&format=json&origin=*&pageid='+book.indexPage,
    {signal,credentials:'omit',referrerPolicy:'no-referrer'})
  if (!response.ok) throw new Error(response.status===429?'rate-limit':'source')
  const {parse} = await response.json()
  if (parse?.pageid!==book.indexPage || typeof parse.text!=='string' || typeof parse.title!=='string') throw new Error('page')
  const template = document.createElement('template')
  template.innerHTML = parse.text
  const titles = [...new Set(Array.from(template.content.querySelectorAll('a[title]'))
    .filter(a=>!a.classList.contains('new'))
    .map(a=>a.getAttribute('title')!)
    .filter(title=>title.startsWith(parse.title+'/')))]
  if (titles.length>500) throw new Error('chapters')
  if (!titles.length) return book
  const ids = new Map<string,number>()
  for (let i=0;i<titles.length;i+=50) {
    const params = new URLSearchParams({action:'query',format:'json',formatversion:'2',origin:'*',titles:titles.slice(i,i+50).join('|')})
    const response = await fetch(source+'w/api.php?'+params,{signal,credentials:'omit',referrerPolicy:'no-referrer'})
    if (!response.ok) throw new Error(response.status===429?'rate-limit':'source')
    const {query} = await response.json()
    for (const page of query?.pages ?? []) if (page.ns===0 && Number.isSafeInteger(page.pageid) && page.pageid>0) ids.set(page.title,page.pageid)
  }
  const pages = titles.map(t=>ids.get(t))
  if (pages.some(p=>!p)) throw new Error('chapters')
  book.pages = pages as number[]
  return book
}
const version = '37aa41c3bf929b09adaebbefb763d8c6770ff2bf'
const images = '0df409752c86adc92685816e19e6085c4e4496f1'
const code = (id:number) => String(-id).padStart(4,'0')
export function original(id:number) {
  const open = openBookFor(id)
  if(open) return 'https://khudocmo.github.io/tac-pham/'+open.slug+'/'
  return id < 0 ? 'https://github.com/global-asp/global-asp/blob/' + version + '/vi/' +
    encodeURIComponent(africanStories.find(([n]) => n === -id)![3]) : source+'?curid='+id
}

async function readAfrican(id:number, signal:AbortSignal) {
  const url = original(id)
  const response = await fetch(url.replace('github.com/global-asp/global-asp/blob/', 'raw.githubusercontent.com/global-asp/global-asp/'),
    { signal, credentials:'omit', referrerPolicy:'no-referrer' })
  if (!response.ok) throw new Error('source')
  const blocks = (await response.text()).split(/^##[ \t]*\r?$/m)
  const credits = blocks.pop() ?? ''
  const lines = blocks.slice(1).map(s => s.trim()).filter(Boolean)
  const translator = credits.match(/^\* Translation: (.+)$/m)?.[1]
  const artist = credits.match(/^\* Illustration: (.+)$/m)?.[1]
  if (!lines.length || !translator || !credits.includes('* License: [CC-BY]')) throw new Error('page')
  // Only the sets explicitly listed as BY in the pinned GSN Imagebank.
  const illustrated = artist && ![90,127,253,331].includes(-id)
  return { lines, url, translator, artist: illustrated ? artist : undefined,
    imageBase: illustrated ? 'https://raw.githubusercontent.com/global-asp/gsn-imagebank/'+images+'/'+code(id)+'/' : '',
    credits:'https://github.com/global-asp/gsn-imagebank/tree/'+images+'/'+code(id) }
}

export async function readPage(id: StoryPage, signal: AbortSignal, book?: Story, sectionIndex = 0) {
  if (book?.source==='epub' && book.slug) {
    const {data} = await api.get<{title:string; lines:string[]; blocks?:BookBlock[]}>(`/reader/books/${book.slug}/chapters/${sectionIndex+1}`,{signal})
    if (typeof data.title!=='string' || !Array.isArray(data.lines) || data.lines.some(line=>typeof line!=='string') ||
      (data.blocks !== undefined && (!Array.isArray(data.blocks) || data.blocks.some(block =>
        !block || (block.type === 'text' ? typeof block.text !== 'string' : block.type === 'image' ? typeof block.image !== 'string' || !/^\d{6}\.(jpg|png|gif|webp)$/.test(block.image) : true)))) ||
      (!data.lines.length && !data.blocks?.length))
      throw new Error('chapter')
    return {lines:data.lines,blocks:data.blocks,chapterTitle:data.title,localEpub:true}
  }
  if (typeof id!=='number') throw new Error('page')
  const open = openBookFor(id)
  if(open) {
    const sections=await openBookSections(open,signal)
    const lines=sections[open.indexPage!-id]
    if(!lines) throw Error('page')
    return {lines,url:original(id),sourceLabel:'Khu đọc mở',credits:'https://github.com/khudocmo/'+open.slug+'/blob/main/LICENSE.md'}
  }
  const local = retellings.find(t => t.id === id)
  if (local) return {lines:local.text.split('\n\n'),original:local.original}
  if (id < 0) return readAfrican(id,signal)
  const url = source + 'w/api.php?action=parse&prop=text%7Crevid&formatversion=2&format=json&origin=*&pageid=' + id
  const response = await fetch(url, { signal, credentials:'omit', referrerPolicy:'no-referrer' })
  if (!response.ok) throw new Error(response.status===429?'rate-limit':'source')
  const data = (await response.json()).parse
  if (data?.pageid !== id || typeof data.text !== 'string' || !Number.isSafeInteger(data.revid)) throw new Error('page')
  // Template contents stay inert. Only plain text is passed to Vue, never source markup.
  const template = document.createElement('template')
  template.innerHTML = data.text
  const root = template.content
  root.querySelectorAll('style,script,table,nav,footer,.noprint,.ws-noexport,.mw-editsection,.reference,.references,.reflist,.licenseContainer,.mw-empty-elt').forEach(el => el.remove())
  root.querySelectorAll('br').forEach(br => br.replaceWith('\n'))
  const lines = Array.from(root.querySelectorAll('p'), p => p.textContent?.trim() || '').filter(Boolean)
  if (lines.join('').length < 150) throw new Error('empty')
  return { lines, url:source+'w/index.php?oldid='+data.revid, license:[21322,21399].includes(id) ? '3.0' : '4.0' }
}
