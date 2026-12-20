import { africanStories } from './africanStories'

export type Story = { title: string; author: string; genre: string; pages: number[] }
function collection(author: string, genre: string, items: [number,string][]): Story[] {
  return items.map(([id,title]) => ({ title, author, genre, pages:[id] }))
}

// Stable page IDs on Vietnamese Wikisource. Each entry of the novel is a chapter, in print order.
export const books: Story[] = [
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
  ...africanStories.map(([id,title,author]) => ({ title, author, genre:'Thiếu nhi', pages:[-id] })),
]

const source = 'https://vi.wikisource.org/'
const version = '37aa41c3bf929b09adaebbefb763d8c6770ff2bf'
const images = '0df409752c86adc92685816e19e6085c4e4496f1'
const code = (id:number) => String(-id).padStart(4,'0')
export function original(id:number) {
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

export async function readPage(id: number, signal: AbortSignal) {
  if (id < 0) return readAfrican(id,signal)
  const url = source + 'w/api.php?action=parse&prop=text%7Crevid&formatversion=2&format=json&origin=*&pageid=' + id
  const response = await fetch(url, { signal, credentials:'omit', referrerPolicy:'no-referrer' })
  if (!response.ok) throw new Error('source')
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
  return { lines, url:source+'w/index.php?oldid='+data.revid }
}
