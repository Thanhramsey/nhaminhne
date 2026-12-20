import { api } from '../account/store'
import type { Tip } from './tips'

export type Article = Tip & { source:string; url:string; published?:string; wiki?:number; foodApi?:boolean }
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
  if (a.foodApi) return /^vnfood-vn_\d+$/.test(a.id) && a.topic==='food' && a.url==='https://github.com/dangduycuong/vietnamese-food-api' && typeof a.ingredients==='string' && a.steps.length>0
  return ['house','food','travel','tech'].includes(a.topic) && /^rss-[a-f0-9]{64}$/.test(a.id)
    && /^https:\/\/(thanhnien\.vn|vnexpress\.net)\/[a-z0-9/-]+\.html?$/i.test(a.url)
    && typeof a.published === 'string' && Number.isFinite(Date.parse(a.published))
}
let recipeCache:Article[]|undefined
let recipeCacheAt=0
async function wikiRecipes(signal:AbortSignal):Promise<Article[]> {
  const pages: {pageid:number; title:string}[] = []
  try {
    const data = await wikiApi({action:'query', list:'categorymembers', cmtitle:category, cmlimit:'500', cmnamespace:'106'},signal)
    pages.push(...data.query.categorymembers)
  } catch { if(signal.aborted) throw Error('abort') }
  let next = ''
  try {
    for (let i=0;i<3;i++) {
      const result = await wikiApi({action:'query',list:'allpages',apnamespace:'106',aplimit:'500',...(next?{apcontinue:next}:{})},signal)
      pages.push(...result.query.allpages)
      next = result.continue?.apcontinue
      if (!next) break
    }
  } catch { if(signal.aborted&&!pages.length) throw Error('abort') }
  const unique = [...new Map(pages.filter(p=>!p.title.includes('/')).map(p=>[p.pageid,p])).values()]
  const result = unique.map(({pageid,title}):Article => ({
    id:'wiki-' + pageid, title:title.replace(/^Nấu ăn:\s*/,''), topic:'food', steps:[],
    wiki:pageid, source:'Wikibooks', url:wiki + '?curid=' + pageid,
  })).filter(validArticle)
  return result
}
async function vietnameseRecipes(signal:AbortSignal):Promise<Article[]> {
  const url='https://raw.githubusercontent.com/dangduycuong/vietnamese-food-api/c00c8fb2f2bb90622258c8e0da6b78824dc80e29/vietnamese_foods.json'
  const response=await fetch(url,{signal,credentials:'omit',referrerPolicy:'no-referrer'})
  if(!response.ok) throw Error('food')
  const data=await response.json()
  if(!Array.isArray(data.items)) throw Error('food')
  return data.items.filter((r:Record<string,unknown>)=>typeof r.id==='string'&&typeof r.name==='string'&&typeof r.instructions==='string'&&Array.isArray(r.ingredients)&&r.ingredients.every(i=>typeof i==='string'))
    .map((r:{id:string;name:string;instructions:string;ingredients:string[]}):Article=>({
      id:'vnfood-'+r.id,title:r.name,topic:'food',ingredients:r.ingredients.join('\n'),
      steps:r.instructions.split(/\n+/).map(s=>s.replace(/^\s*\d+[.)]\s*/,'').trim()).filter(Boolean),
      foodApi:true,source:'Ẩm thực Việt · Duy Cường',url:'https://github.com/dangduycuong/vietnamese-food-api',
    })).filter(validArticle)
}
export async function recipes(signal:AbortSignal,force=false,onPartial?:(items:Article[])=>void):Promise<Article[]> {
  if (!force && recipeCache && Date.now()-recipeCacheAt<15*60000) {onPartial?.(recipeCache);return recipeCache}
  const combined=new Map<string,Article>()
  await Promise.allSettled([vietnameseRecipes(signal),wikiRecipes(signal)].map(async task=>{
    const items=await task
    for(const item of items) combined.set(item.id,item)
    if(!signal.aborted) onPartial?.([...combined.values()])
  }))
  const result=[...combined.values()]
  if(!result.length) throw Error('recipes')
  recipeCache=result;recipeCacheAt=Date.now()
  return result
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
