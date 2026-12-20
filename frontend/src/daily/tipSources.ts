import { api } from '../account/store'
import type { Tip } from './tips'

export type Article = Tip & { source:string; url:string; published?:string; wiki?:number }
const wiki = 'https://vi.wikibooks.org/'
const category = 'Thể loại:Món ăn đã hoàn thành'
async function wikiApi(params: Record<string,string>, signal: AbortSignal) {
  const query = new URLSearchParams({ format:'json', formatversion:'2', origin:'*', ...params })
  const response = await fetch(wiki + 'w/api.php?' + query, { signal, credentials:'omit', referrerPolicy:'no-referrer' })
  if (!response.ok) throw new Error('wiki')
  return response.json()
}
export function validArticle(a:Article) {
  if (!a || typeof a.title !== 'string' || !Array.isArray(a.steps) || !a.steps.every(s => typeof s === 'string')) return false
  if (a.wiki) return Number.isSafeInteger(a.wiki) && a.id === 'wiki-' + a.wiki && a.url === wiki + '?curid=' + a.wiki && a.topic === 'food'
  return ['house','food','travel','tech'].includes(a.topic) && /^rss-[a-f0-9]{64}$/.test(a.id)
    && /^https:\/\/(thanhnien\.vn|vnexpress\.net)\/[a-z0-9/-]+\.html?$/i.test(a.url)
    && typeof a.published === 'string' && Number.isFinite(Date.parse(a.published))
}
export async function recipes(signal:AbortSignal):Promise<Article[]> {
  const data = await wikiApi({action:'query', list:'categorymembers', cmtitle:category, cmlimit:'500', cmnamespace:'106'},signal)
  const pages: {pageid:number; title:string}[] = data.query.categorymembers
  return pages.map(({pageid,title}):Article => ({
    id:'wiki-' + pageid, title:title.replace(/^Nấu ăn:\s*/,''), topic:'food', steps:[],
    wiki:pageid, source:'Wikibooks', url:wiki + '?curid=' + pageid,
  })).filter(validArticle)
}
export async function news(channel:'life'|'travel'|'tech',signal:AbortSignal) {
  const { data } = await api.get<(Article & {summary:string})[]>('/tips/'+channel,{ signal })
  return data.map(({id,title,topic,url,published,summary}):Article => ({
    id,title,topic,url,published,steps:summary ? [summary] : [],
    source:channel === 'life' ? 'VnExpress' : 'Báo Thanh Niên',
  })).filter(validArticle)
}
export async function recipeText(id:number,signal:AbortSignal) {
  const { parse } = await wikiApi({action:'parse',pageid:String(id),prop:'text|revid'},signal)
  if (parse?.pageid !== id || !Number.isSafeInteger(parse.revid) || typeof parse.text !== 'string') throw new Error('page')
  // Read plain text from an inert document fragment, never embed remote markup.
  const template = document.createElement('template')
  template.innerHTML = parse.text
  const root = template.content
  root.querySelectorAll('script,style,nav,.infobox,.navbox,.noprint,.mw-editsection,.reference,.references,.toc,footer').forEach(node => node.remove())
  root.querySelectorAll('br').forEach(node => node.replaceWith('\n'))
  const lines: {label:boolean; text:string}[] = []
  let started = false
  for (const el of root.querySelectorAll('h2,h3,h4,p,li,dd,dt,tr')) {
    if (el.parentElement?.closest('li,dd,dt,tr,p')) continue
    const label = /^H[234]$/.test(el.tagName)
    const text = el.tagName === 'TR' ? Array.from(el.children,c => c.textContent?.trim()).join(' · ') : el.textContent?.trim()
    if (!text) continue
    if (label && /^(tham khảo|xem thêm|liên kết|nguồn|chú thích)/i.test(text)) break
    if (label && /nguyên liệu|vật liệu|thành phần|chuẩn bị|cách làm|chế biến/i.test(text)) started = true
    if (started) lines.push({label,text})
  }
  if (lines.length < 3) throw new Error('empty')
  return {lines, url:wiki+'w/index.php?oldid='+parse.revid}
}
