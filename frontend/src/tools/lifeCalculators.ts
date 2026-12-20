export type Metric={label:string;value:string;caption?:string}
export type Field={id:string;label:string;kind:'money'|'integer'|'decimal';min:number;max:number;help?:string}
export function readAmount(raw:string) {
  const s=raw.trim()
  if(/^\d{1,3}([., ])\d{3}(?:\1\d{3})*$/.test(s))return Number(s.replace(/[., ]/g,''))
  return /^\d+$/.test(s)?Number(s):NaN
}
export function readDecimal(raw:string) {
  const s=raw.trim().replace(',','.')
  return /^\d+(?:\.\d+)?$/.test(s)?Number(s):NaN
}
export function fieldValue(field:Field,raw:string) {
  return field.kind==='money'?readAmount(raw):readDecimal(raw)
}
export function fieldError(field:Field,raw:string) {
  const value=fieldValue(field,raw)
  if(!Number.isFinite(value)||(field.kind!=='decimal'&&!Number.isSafeInteger(value))||value<field.min||value>field.max)
    return field.label+' cần từ '+field.min.toLocaleString('vi-VN')+' đến '+field.max.toLocaleString('vi-VN')+(field.kind!=='decimal'?', dùng số nguyên.':'.')
  return ''
}
