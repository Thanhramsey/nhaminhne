import { reactive } from 'vue'
import { loadMarket, type Product, type Quote } from './marketFeed'
export type { Product }
export type PricePoint = Quote
export const historyNotes=reactive<Record<Product,string>>({gold:'',coffee:'',fuel:''})
export async function loadPriceHistory(product:Product,_end:string,_period:number,
  update:(points:PricePoint[])=>void,active:()=>boolean,force=false) {
  const data=await loadMarket(product,true,force)
  if(active()) {
    historyNotes[product]=data.note+(data.stale?' Đang dùng bản nguồn gần nhất.':'')
    update(data.items)
  }
  return data.partial?1:0
}
