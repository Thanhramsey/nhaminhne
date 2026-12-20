<script setup lang="ts">
import { computed, ref } from 'vue'
import { mdiShieldAccountOutline, mdiCashMultiple, mdiPiggyBankOutline, mdiBankOutline, mdiAccountGroupOutline, mdiSaleOutline, mdiScaleBalance, mdiGasStationOutline, mdiTarget, mdiChevronDown } from '@mdi/js'
import { calculate } from './calculate'
import { money } from '../finance/ledger'
import { benefitSources, minimumWages2026, unemployment, socialLumpSum } from './benefits'
import { fieldError, fieldValue, readAmount, readDecimal, type Field, type Metric } from './lifeCalculators'
const tools=[
  {id:'unemployment',title:'Trợ cấp thất nghiệp',short:'BHTN',group:'insurance',icon:mdiShieldAccountOutline,description:'Mức hưởng và số tháng trợ cấp theo quy định 2026.'},
  {id:'social',title:'BHXH một lần',short:'BHXH một lần',group:'insurance',icon:mdiCashMultiple,description:'Ước tính từ thời gian đóng và bình quân lương đã điều chỉnh.'},
  {id:'saving',title:'Lãi tiết kiệm',short:'Tiết kiệm',group:'money',icon:mdiPiggyBankOutline,description:'So sánh lãi đơn và lãi nhập gốc hằng tháng.'},
  {id:'loan',title:'Vay trả góp',short:'Vay trả góp',group:'money',icon:mdiBankOutline,description:'Ước tính tiền gốc, lãi và khoản trả hằng tháng.'},
  {id:'goal',title:'Mục tiêu tiết kiệm',short:'Mục tiêu',group:'money',icon:mdiTarget,description:'Cần bao lâu để dành đủ khoản tiền mong muốn?'},
  {id:'trip',title:'Chia chi phí',short:'Chia tiền',group:'life',icon:mdiAccountGroupOutline,description:'Chia đều tổng tiền và xử lý phần lẻ đến từng đồng.'},
  {id:'discount',title:'Giảm giá liên tiếp',short:'Giảm giá',group:'life',icon:mdiSaleOutline,description:'Tính số tiền thực trả sau hai lần giảm giá.'},
  {id:'compare',title:'So sánh đơn giá',short:'So giá',group:'life',icon:mdiScaleBalance,description:'So sánh hai gói hàng theo cùng đơn vị.'},
  {id:'fuel',title:'Tiền xăng chuyến đi',short:'Tiền xăng',group:'life',icon:mdiGasStationOutline,description:'Dự trù nhiên liệu theo quãng đường và mức tiêu hao.'},
]
const groups=[{id:'all',title:'Tất cả'},{id:'insurance',title:'Bảo hiểm'},{id:'money',title:'Tiền bạc'},{id:'life',title:'Đời sống'}]
const mode=ref('unemployment'),group=ref('insurance'),region=ref(0),unit=ref('g')
const selected=computed(()=>tools.find(t=>t.id===mode.value)!)
const options=computed(()=>tools.filter(t=>group.value==='all'||t.group===group.value))
function chooseGroup(id:string) {group.value=id;if(!options.value.some(t=>t.id===mode.value))mode.value=options.value[0].id}
const form=ref<Record<string,string>>({
  salary:'10000000',insuredMonths:'36',average:'10000000',beforeYears:'0',beforeMonths:'0',afterYears:'5',afterMonths:'0',paid:'',
  principal:'10000000',rate:'6',months:'12',people:'3',target:'50000000',saved:'10000000',monthly:'2000000',
  price:'1000000',off1:'20',off2:'10',priceA:'50000',quantityA:'500',priceB:'85000',quantityB:'1000',
  distance:'100',consumption:'6.5',fuelPrice:'20000',
})
const amount=(id:string,label:string,min=0):Field=>({id,label,kind:'money',min,max:999999999999})
const integer=(id:string,label:string,min:number,max:number):Field=>({id,label,kind:'integer',min,max})
const decimal=(id:string,label:string,min:number,max:number):Field=>({id,label,kind:'decimal',min,max})
const before=computed(()=>readDecimal(form.value.beforeYears)*12+readDecimal(form.value.beforeMonths))
const after=computed(()=>readDecimal(form.value.afterYears)*12+readDecimal(form.value.afterMonths))
const fields=computed<Field[]>(()=>{
  switch(mode.value) {
    case 'unemployment':return [amount('salary','Bình quân 6 tháng đóng BHTN gần nhất (₫)',1),integer('insuredMonths','Số tháng đóng chưa hưởng',1,1200)]
    case 'social':return [
      amount('average','Bình quân lương đã điều chỉnh (₫/tháng)',1),
      integer('beforeYears','Năm trước 2014',0,60),integer('beforeMonths','Tháng lẻ trước 2014',0,11),
      integer('afterYears','Năm từ 2014',0,60),integer('afterMonths','Tháng lẻ từ 2014',0,11),
      ...(before.value+after.value<12?[{...amount('paid','Tổng đã đóng quỹ hưu trí, tử tuất (₫)',1),help:'Tổng phần của người lao động và đơn vị, theo số liệu đã đóng.'}]:[])]
    case 'saving':case 'loan':return [amount('principal',mode.value==='saving'?'Số tiền gửi (₫)':'Số tiền vay (₫)',1),decimal('rate','Lãi suất năm (%)',0,30),integer('months','Số tháng',1,600)]
    case 'trip':return [amount('principal','Tổng chi phí (₫)',1),integer('people','Số người',1,100)]
    case 'goal':return [amount('target','Mục tiêu (₫)',1),amount('saved','Đã có (₫)'),amount('monthly','Để dành mỗi tháng (₫)',1)]
    case 'discount':return [amount('price','Giá ban đầu (₫)',1),decimal('off1','Giảm lần đầu (%)',0,100),decimal('off2','Giảm tiếp trên giá còn lại (%)',0,100)]
    case 'compare':return [amount('priceA','Giá gói A (₫)',1),decimal('quantityA','Khối lượng / số lượng gói A',.001,10000000),amount('priceB','Giá gói B (₫)',1),decimal('quantityB','Khối lượng / số lượng gói B',.001,10000000)]
    default:return [decimal('distance','Tổng quãng đường (km)',.1,1000000),decimal('consumption','Tiêu hao (lít/100 km)',.1,100),{...amount('fuelPrice','Giá nhiên liệu (₫/lít)',1),max:10000000}]
  }
})
const errors=computed(()=>fields.value.map(f=>fieldError(f,form.value[f.id])).filter(Boolean))
const values=computed(()=>Object.fromEntries(fields.value.map(f=>[f.id,fieldValue(f,form.value[f.id])])))
const result=computed<{metrics:Metric[];note:string;error?:string}>(()=>{
  if(errors.value.length)return {metrics:[],note:'',error:errors.value[0]}
  const v=values.value,metrics:Metric[]=[]
  let note=''
  if(mode.value==='unemployment') {
    const r=unemployment(v.salary,v.insuredMonths,minimumWages2026[region.value])
    if(!r)return {metrics:[],note:'',error:'Kiểm tra mức lương và thời gian đóng.'}
    if(!r.duration)return {metrics:[],note:'',error:'Chưa đủ 12 tháng đóng để ước tính số tháng hưởng trợ cấp thất nghiệp.'}
    metrics.push({label:'Ước tính mỗi tháng',value:money(r.monthly),caption:r.capped?'Đã áp dụng trần hưởng theo vùng.':'60% mức bình quân đã nhập.'},
      {label:'Thời gian hưởng',value:r.duration+' tháng'},{label:'Tổng ước tính',value:money(r.total)})
    note='Áp dụng mức lương tối thiểu vùng năm 2026 tại tháng đóng cuối. Kết quả giả định hồ sơ đủ điều kiện hưởng theo Điều 38–39 Luật Việc làm 2025.'
  } else if(mode.value==='social') {
    const r=socialLumpSum(v.average,before.value,after.value,v.paid)
    if(!r)return {metrics:[],note:'',error:'Nhập ít nhất một tháng đóng và kiểm tra tổng tiền đã đóng nếu thời gian chưa đủ một năm.'}
    metrics.push({label:'BHXH một lần ước tính',value:money(r.amount)})
    if(!r.underYear) metrics.push({label:'Trước năm 2014',value:r.beforeYears+' năm',caption:'Hệ số 1,5 tháng bình quân/năm.'},{label:'Từ năm 2014',value:r.afterYears+' năm',caption:'Hệ số 2 tháng bình quân/năm.'})
    note=r.underYear?'Thời gian dưới 12 tháng, tính theo số tiền đã đóng vào quỹ hưu trí, tử tuất và giới hạn 2 tháng bình quân.':
      (r.transferred?r.transferred+' tháng lẻ trước 2014 đã cộng sang giai đoạn sau. ':'')+'Tháng lẻ 1–6 quy đổi nửa năm, 7–11 quy đổi một năm.'
    note+=' Bình quân đầu vào cần đã điều chỉnh theo quy định. Điều kiện được nhận áp dụng riêng theo Điều 70 Luật BHXH 2024; công cụ chỉ ước tính số tiền.'
  } else if(mode.value==='saving'||mode.value==='loan') {
    const r=calculate(String(v.principal),String(v.rate),String(v.months),'1')
    if(!r||!Number.isSafeInteger(v.principal+r.compound))return {metrics:[],note:'',error:'Kết quả vượt giới hạn tính toán. Hãy giảm số tiền hoặc thời hạn.'}
    if(mode.value==='saving')metrics.push({label:'Tiền lãi đơn',value:money(r.simple),caption:'Cuối kỳ có '+money(v.principal+r.simple)},{label:'Lãi nhập gốc mỗi tháng',value:money(r.compound),caption:'Cuối kỳ có '+money(v.principal+r.compound)})
    else metrics.push({label:'Trả đều mỗi tháng',value:money(r.payment)},{label:'Gốc cố định · kỳ đầu',value:money(r.first),caption:'Kỳ cuối '+money(r.last)},{label:'Tổng lãi khi gốc cố định',value:money(r.interest)})
    note='Ước tính theo kỳ tháng bằng nhau, lãi suất cố định. Chưa tính phí, thuế và tất toán sớm.'
  } else if(mode.value==='trip') {
    const base=Math.floor(v.principal/v.people),extra=v.principal%v.people
    metrics.push({label:'Mỗi người',value:money(base),caption:extra?extra+' người góp thêm 1 đồng để khớp tổng.':'Chia hết, không có phần lẻ.'})
    note='Chia đều trên tổng tiền đã nhập.'
  } else if(mode.value==='goal') {
    const remaining=Math.max(0,v.target-v.saved),months=Math.ceil(remaining/v.monthly)
    metrics.push({label:'Thời gian cần thêm',value:months+' tháng'},{label:'Còn thiếu',value:money(remaining)})
    note=months?'Giả định góp đều hằng tháng, chưa tính lãi và biến động giá.':'Số tiền hiện có đã đạt mục tiêu.'
  } else if(mode.value==='discount') {
    const final=Math.round(v.price*(1-v.off1/100)*(1-v.off2/100))
    metrics.push({label:'Số tiền phải trả',value:money(final)},{label:'Tiết kiệm được',value:money(v.price-final)})
    note='Lần giảm thứ hai tính trên giá sau lần giảm thứ nhất. Chưa cộng vận chuyển hoặc phụ phí.'
  } else if(mode.value==='compare') {
    const factor=unit.value==='unit'?1:1000,label=unit.value==='g'?'kg':unit.value==='ml'?'lít':'đơn vị'
    const a=v.priceA/v.quantityA*factor,b=v.priceB/v.quantityB*factor
    const fmt=(n:number)=>n.toLocaleString('vi-VN',{maximumFractionDigits:2})
    metrics.push({label:'Gói A',value:fmt(a)+' ₫/'+label},{label:'Gói B',value:fmt(b)+' ₫/'+label},
      {label:'Đơn giá tốt hơn',value:Math.abs(a-b)<.00001?'Tương đương':a<b?'Gói A':'Gói B'})
    note='So sánh trên cùng đơn vị và số lượng thực dùng; chưa tính phí giao hàng.'
  } else {
    const liters=v.distance*v.consumption/100,cost=Math.round(liters*v.fuelPrice)
    metrics.push({label:'Chi phí nhiên liệu',value:money(cost)},{label:'Lượng cần dùng',value:liters.toLocaleString('vi-VN',{maximumFractionDigits:2})+' lít'})
    note='Nhập tổng quãng đường cả đi và về nếu cần. Chưa tính cầu đường, gửi xe và sai lệch thực tế.'
  }
  return {metrics,note}
})
</script>
<template>
  <div class="calculator-module">
    <div class="calc-groups" role="group" aria-label="Nhóm tính toán">
      <v-btn v-for="g in groups" :key="g.id" :variant="group===g.id?'flat':'text'" color="primary" :aria-pressed="group===g.id" @click="chooseGroup(g.id)">{{ g.title }}</v-btn>
    </div>
    <div class="calc-picker">
      <button v-for="tool in options" :key="tool.id" :aria-pressed="mode===tool.id" @click="mode=tool.id">
        <v-icon :icon="tool.icon" size="22" /><span>{{ tool.title }}</span>
      </button>
    </div>
    <v-select class="calc-mobile-picker" v-model="mode" :items="options.map(t=>({title:t.title,value:t.id}))" label="Công cụ tính" density="compact" hide-details />
    <div class="calculator-workspace">
      <section class="calc-inputs">
        <header><span class="calc-symbol"><v-icon :icon="selected.icon" /></span><div><h2>{{ selected.title }}</h2><p>{{ selected.description }}</p></div></header>
        <div class="calc-fields">
          <v-select v-if="mode==='unemployment'" v-model="region" :items="minimumWages2026.map((value,i)=>({title:'Vùng '+['I','II','III','IV'][i]+' · '+money(value),value:i}))" label="Vùng áp dụng tháng đóng cuối · 2026" density="compact" hide-details />
          <v-select v-if="mode==='compare'" v-model="unit" :items="[{title:'Gam (g)',value:'g'},{title:'Mililít (ml)',value:'ml'},{title:'Cái / đơn vị',value:'unit'}]" label="Đơn vị của cả hai gói" density="compact" hide-details />
          <v-text-field v-for="field in fields" :key="field.id" v-model="form[field.id]" :label="field.label"
            :class="{'duration-field':/^(before|after)(Years|Months)$/.test(field.id)}"
            :inputmode="field.kind==='decimal'?'decimal':'numeric'" density="compact" variant="outlined"
            :hint="field.help ?? (field.kind==='money'&&Number.isFinite(readAmount(form[field.id]))?money(readAmount(form[field.id])):undefined)"
            :persistent-hint="field.kind==='money'||!!field.help"
            :error-messages="fieldError(field,form[field.id])||undefined" autocomplete="off" />
        </div>
        <small class="calc-privacy">Tính trên thiết bị · Không lưu thông tin nhập</small>
      </section>
      <section class="calc-results" aria-live="polite" aria-label="Kết quả tính toán">
        <span class="calc-eyebrow">Kết quả ước tính</span>
        <v-alert v-if="result.error" type="info" variant="tonal">{{ result.error }}</v-alert>
        <div v-else class="calc-metrics">
          <article v-for="(metric,i) in result.metrics" :key="metric.label" :class="{primary:i===0}">
            <span>{{ metric.label }}</span><strong>{{ metric.value }}</strong><small v-if="metric.caption">{{ metric.caption }}</small>
          </article>
        </div>
        <p class="calc-note">{{ result.note }}</p>
        <details v-if="mode==='unemployment'||mode==='social'" class="calc-sources">
          <summary>Nguồn & cách áp dụng <v-icon :icon="mdiChevronDown" size="16" /></summary>
          <template v-if="mode==='unemployment'">
            <p>12–36 tháng đóng tương ứng 3 tháng trợ cấp. Mỗi 12 tháng đóng thêm được 1 tháng, tối đa 12 tháng hưởng. Mức tháng không vượt 5 lần lương tối thiểu vùng.</p>
            <a :href="benefitSources.unemployment" target="_blank" rel="noopener noreferrer">Luật Việc làm 2025 · Hướng dẫn của BHXH ↗</a>
            <a :href="benefitSources.wages" target="_blank" rel="noopener noreferrer">Lương tối thiểu theo Nghị định 293/2025 ↗</a>
          </template>
          <template v-else>
            <p>Dùng mức bình quân tiền lương đã điều chỉnh, theo chế độ tiền lương áp dụng. Không dùng riêng lương tháng cuối. Bản này dành cho BHXH bắt buộc, chưa tính trường hợp kết hợp tự nguyện và khoản hỗ trợ.</p>
            <a :href="benefitSources.social" target="_blank" rel="noopener noreferrer">Điều kiện & mức hưởng · BHXH 2024 ↗</a>
            <a :href="benefitSources.rounding" target="_blank" rel="noopener noreferrer">Quy đổi tháng lẻ ↗</a>
          </template>
        </details>
      </section>
    </div>
  </div>
</template>
<style scoped>
.calculator-module{width:100%;min-width:0;display:grid;gap:16px}
.calc-groups{display:flex;flex-wrap:wrap;gap:4px}
.calc-picker{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}
.calc-picker button{display:flex;align-items:center;gap:12px;text-align:left;padding:14px;border:1px solid var(--line);border-radius:12px;background:var(--card);font-size:14px;font-weight:600}
.calc-picker [aria-pressed=true]{background:var(--soft);color:var(--accent);border-color:var(--accent)}
.calc-mobile-picker{display:none}
.calculator-workspace{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;align-items:start}
.calc-inputs,.calc-results{min-width:0;border:1px solid var(--line);border-radius:14px;padding:20px;background:var(--card)}
.calc-inputs header{display:flex;gap:12px;align-items:flex-start;margin-bottom:22px}
.calc-symbol{background:var(--soft);color:var(--accent);padding:10px;border-radius:12px;flex:none}
.calc-inputs h2{font-size:18px;margin:0 0 6px}
.calc-inputs header p{font-size:13px;color:var(--muted);margin:0;line-height:1.6}
.calc-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 10px}
.calc-fields>.v-input{grid-column:1/-1;min-width:0}
.calc-fields>.duration-field{grid-column:auto}
.calc-privacy{display:block;color:var(--muted);font-size:11px;margin-top:16px}
.calc-eyebrow{display:block;color:var(--muted);font-size:12px;margin-bottom:12px}
.calc-metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(180px,100%),1fr));gap:10px}
.calc-metrics article{border:1px solid var(--line);border-radius:12px;padding:16px;display:grid;gap:8px;align-content:start}
.calc-metrics article.primary{grid-column:1/-1;background:var(--soft);border:0}
.calc-metrics span{font-size:13px;color:var(--muted)}
.calc-metrics strong{font-size:clamp(20px,2vw,28px);color:var(--accent);overflow-wrap:anywhere}
.calc-metrics .primary strong{font-size:clamp(26px,3vw,36px)}
.calc-metrics small{font-size:12px;color:var(--muted);line-height:1.6}
.calc-note{font-size:12px;line-height:1.8;color:var(--muted);margin:14px 0 0}
.calc-sources{font-size:12px;border-top:1px solid var(--line);margin-top:16px;padding-top:12px;line-height:1.8}
.calc-sources summary{cursor:pointer;color:var(--accent);font-weight:600}
.calc-sources a{display:block;margin-top:8px;color:var(--accent)}
@media(min-width:960px){.calculator-workspace{grid-template-columns:minmax(300px,.85fr) minmax(0,1.15fr)}.calc-results{position:sticky;top:88px}}
@media(max-width:599px){.calc-picker{display:none}.calc-mobile-picker{display:block}.calc-inputs,.calc-results{padding:16px}.calc-groups{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0}.calc-groups .v-btn{min-width:0;padding-inline:4px;font-size:12px}.calc-metrics{grid-template-columns:minmax(0,1fr)}}
</style>
