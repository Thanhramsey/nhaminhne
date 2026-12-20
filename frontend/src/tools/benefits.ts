// Rules reviewed against official sources on 20 December 2026.
// Input amounts are adjusted averages supplied by the user, never inferred.
export const minimumWages2026 = [5310000,4730000,4140000,3700000] as const
export const benefitSources = {
  unemployment:'https://baochinhphu.vn/bon-dieu-kien-huong-tro-cap-that-nghiep-tu-2026-102260116155112955.htm',
  wages:'https://baochinhphu.vn/chi-dao-dieu-hanh-cua-chinh-phu-thu-tuong-chinh-phu-ngay-10-11-2025-102251110184225621.htm',
  social:'https://baochinhphu.vn/dieu-kien-va-muc-huong-bhxh-mot-lan-102260413155753513.htm',
  rounding:'https://baohiemxahoi.gov.vn/hoidap/Pages/default.aspx?ItemID=316088',
}
const positiveMoney=(n:number)=>Number.isSafeInteger(n)&&n>0&&n<=999999999999
const months=(n:number)=>Number.isInteger(n)&&n>=0&&n<=1200
export function unemployment(average:number,contributed:number,minimum:number) {
  if(!positiveMoney(average)||!months(contributed)||!positiveMoney(minimum))return null
  const duration=contributed<12?0:Math.min(12,3+Math.floor(Math.max(0,contributed-36)/12))
  const cap=minimum*5,monthly=Math.round(Math.min(average*.6,cap))
  return {duration,monthly,total:monthly*duration,cap,capped:average*.6>cap}
}
const halfYears=(n:number)=>Math.floor(n/12)+(n%12===0?0:n%12<=6?.5:1)
export function socialLumpSum(average:number,before:number,after:number,paid?:number) {
  if(!positiveMoney(average)||!months(before)||!months(after)||before+after===0)return null
  const total=before+after
  if(total<12) {
    if(!paid||!positiveMoney(paid))return null
    return {amount:Math.min(paid,average*2),beforeYears:0,afterYears:0,transferred:0,underYear:true}
  }
  const transferred=after>0?before%12:0
  const beforeYears=after>0?Math.floor(before/12):halfYears(before)
  const afterYears=after>0?halfYears(after+transferred):0
  const amount=Math.round(average*(beforeYears*1.5+afterYears*2))
  if(!Number.isSafeInteger(amount))return null
  return {amount,beforeYears,afterYears,transferred,underYear:false}
}
