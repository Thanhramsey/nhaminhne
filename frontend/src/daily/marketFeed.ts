import { api } from '../account/store'
export type Product = 'gold'|'coffee'|'fuel'
export type Quote = { name:string; date:string; price:number; zone:number; buy?:number; change?:number }
export type MarketData = { items:Quote[]; source:string; label:string; note:string; stale:boolean; partial:boolean; checked:string }
const memory=new Map<string,{at:number;data:MarketData}>()
const pending=new Map<string,Promise<MarketData>>()
export async function loadMarket(product:Product,history=false,force=false):Promise<MarketData> {
  const key=product+'|'+history, saved=memory.get(key)
  if(!force&&saved&&Date.now()-saved.at<600000) return saved.data
  const running=pending.get(key)
  if(running) return running
  const request=api.get<MarketData>('/market/'+product,{params:history?{history:1}:undefined,timeout:15000}).then(({data})=>{
    if(!Array.isArray(data.items)||!data.items.length) throw Error('empty')
    memory.set(key,{at:Date.now(),data});return data
  })
  pending.set(key,request)
  try{return await request} finally{pending.delete(key)}
}
