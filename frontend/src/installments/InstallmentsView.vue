<script setup lang="ts">
import { ref, computed, onUnmounted } from 'vue'
import {
  VDialog,
  VTextarea,
  VCheckboxBtn,
  VProgressLinear,
} from 'vuetify/components'
import axios from 'axios'
import { api, useAccount } from '../account/store'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
import { money } from '../finance/ledger'
import RecordLifecycle from '../finance/RecordLifecycle.vue'
type Period = {
  id: number
  sequence: number
  due_on: string
  amount: string
  payment_id: number | null
  paid_on: string | null
  payment_note: string | null
}
type Contract = {
  id: number
  created_by: number
  name: string
  provider: string | null
  principal: string
  total: string
  terms: number
  first_due_on: string
  monthly_amount: string | null
  note: string | null
  version: number
  closed: boolean
  state: 'scheduled' | 'ongoing' | 'completed'
  paid_count: number
  paid_total: string
  remaining: string
  next_due_on: string | null
  next_amount: string | null
  overdue: boolean
  month_period: Period | null
  history_count: number
}
type Payment = {
  id: number
  sequence: number
  due_on: string
  paid_on: string | null
  amount: string
  voided_at: string | null
  note: string | null
}
type Detail = {
  contract: Contract
  periods: Period[]
  history: Payment[]
  history_page: number
  history_last_page: number
}
defineEmits<{ finance: [] }>()
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id,
  root = '/installments/' + space.type + '/' + space.id
const now = today(),
  year = ref(now.slice(0, 4)),
  month = ref(now.slice(5, 7)),
  monthKey = computed(() => year.value + '-' + month.value)
const shownMonth = ref(monthKey.value)
const monthLabel = computed(
  () => shownMonth.value.slice(5) + '/' + shownMonth.value.slice(0, 4),
)
const enabled = ref<boolean>(),
  rows = ref<Contract[]>([]),
  summary = ref({
    due: '0',
    covered: '0',
    remaining: '0',
    actual: '0',
    undated: '0',
  }),
  busy = ref(false),
  error = ref(''),
  notice = ref(''),
  query = ref(''),
  filter = ref('all')
const open = ref(false),
  mode = ref<'contract' | 'pay' | 'undo'>('contract'),
  selected = ref<Contract>(),
  pending = ref<Period>(),
  name = ref(''),
  provider = ref(''),
  principal = ref(''),
  customTotal = ref(false),
  total = ref(''),
  terms = ref('12'),
  first = ref(today()),
  fixed = ref(false),
  monthly = ref(''),
  note = ref(''),
  paidOn = ref(today()),
  request = ref('')
const detailOpen = ref(false),
  detail = ref<Detail>()
const controller = new AbortController(),
  signal = controller.signal
onUnmounted(() => controller.abort())
const labels = {
  scheduled: 'Chưa đến kỳ',
  ongoing: 'Đang trả',
  completed: 'Đã trả đủ',
}
const filtered = computed(() =>
  rows.value.filter(
    (r) =>
      (filter.value === 'all' || r.state === filter.value) &&
      (r.name + ' ' + (r.provider ?? ''))
        .toLocaleLowerCase('vi')
        .includes(query.value.toLocaleLowerCase('vi')),
  ),
)
const canWrite = (r: Contract) =>
  !r.closed &&
  (space.role === 'owner' || (space.role === 'member' && r.created_by === user))
const financialLocked = computed(() => !!selected.value?.history_count)
const planPreview = computed(() => {
  const value = customTotal.value ? total.value : principal.value
  if (!/^[1-9][0-9]{0,11}$/.test(value) || !/^\d{1,3}$/.test(terms.value))
    return null
  const n = Number(terms.value)
  if (n < 1 || n > 120 || BigInt(value) < BigInt(n)) return null
  if (fixed.value && !/^[1-9][0-9]{0,11}$/.test(monthly.value)) return null
  const base = fixed.value ? BigInt(monthly.value) : BigInt(value) / BigInt(n),
    last = BigInt(value) - base * BigInt(n - 1)
  return last > 0n && (!fixed.value || n !== 1 || base === last)
    ? { base, last, n }
    : null
})
const percentage = (r: Contract) => Math.floor((r.paid_count * 100) / r.terms)
function disabled() {
  enabled.value = false
  rows.value = []
  detail.value = undefined
  open.value = detailOpen.value = false
}
async function fetch() {
  const { data } = await api.get(root, {
    params: { month: monthKey.value },
    signal,
  })
  if (!data.enabled) {
    disabled()
    return
  }
  enabled.value = true
  rows.value = data.items
  summary.value = data.summary
  shownMonth.value = data.month
}
async function fetchDetail(id: number, page = 1) {
  const { data } = await api.get(root + '/' + id, { params: { page }, signal })
  if (!data.enabled) {
    disabled()
    return
  }
  detail.value = data
}
async function refresh() {
  await fetch()
  if (detailOpen.value && detail.value)
    await fetchDetail(detail.value.contract.id, detail.value.history_page)
}
async function run(work: () => Promise<void>) {
  if (busy.value) return
  busy.value = true
  error.value = notice.value = ''
  try {
    await work()
  } catch (e) {
    if (signal.aborted) return
    const code = axios.isAxiosError(e) ? e.response?.status : 0
    if (code === 401 || code === 419) {
      account.$reset()
      return
    }
    if (code === 403 || code === 404) {
      rows.value = []
      detail.value = undefined
      open.value = detailOpen.value = false
    }
    error.value =
      code === 409
        ? 'Dữ liệu đã thay đổi, kỳ đã được ghi, yêu cầu trùng hoặc hồ sơ đã đóng. Làm mới và kiểm tra trước khi ghi lại.'
        : code === 422
          ? 'Kiểm tra tổng tiền, số kỳ, ngày và tiền tháng. Lịch tiền không sửa khi đã có lịch sử, kể cả đã bỏ tích.'
          : 'Không cập nhật được trả góp. Kiểm tra kết nối, quyền và lịch sử trước khi ghi lại.'
  } finally {
    busy.value = false
  }
}
function load() {
  run(refresh)
}
function edit(r?: Contract) {
  if (busy.value) return
  selected.value = r
  mode.value = 'contract'
  name.value = r?.name ?? ''
  provider.value = r?.provider ?? ''
  principal.value = r?.principal ?? ''
  customTotal.value = !!r && r.total !== r.principal
  total.value = r?.total ?? ''
  terms.value = String(r?.terms ?? 12)
  first.value = r?.first_due_on ?? today()
  fixed.value = r?.monthly_amount !== null && r?.monthly_amount !== undefined
  monthly.value = r?.monthly_amount ?? ''
  note.value = r?.note ?? ''
  error.value = ''
  open.value = true
}
function tick(r: Contract, p: Period) {
  if (busy.value || !canWrite(r)) return
  selected.value = r
  pending.value = p
  mode.value = p.payment_id ? 'undo' : 'pay'
  paidOn.value = today()
  note.value = ''
  request.value = crypto.randomUUID()
  error.value = ''
  open.value = true
}
async function show(r: Contract, page = 1) {
  await run(async () => {
    await fetchDetail(r.id, page)
    if (detail.value) detailOpen.value = true
  })
}
function save() {
  run(async () => {
    if (mode.value === 'contract') {
      await api.request({
        method: selected.value ? 'put' : 'post',
        url: root + (selected.value ? '/' + selected.value.id : ''),
        data: {
          name: name.value,
          provider: provider.value,
          principal: principal.value,
          total: customTotal.value ? total.value : principal.value,
          terms: terms.value,
          first_due_on: first.value,
          monthly_amount: fixed.value ? monthly.value : null,
          note: note.value,
          version: selected.value?.version,
        },
        signal,
      })
    } else {
      await api.patch(
        root + '/' + selected.value!.id + '/periods/' + pending.value!.id,
        {
          version: selected.value!.version,
          paid: mode.value === 'pay',
          paid_on: paidOn.value,
          note: note.value,
          request_id: request.value,
        },
        { signal },
      )
    }
    open.value = false
    await refresh()
    notice.value =
      mode.value === 'undo'
        ? 'Đã bỏ tích, vẫn giữ dấu trong lịch sử.'
        : 'Đã lưu ghi chép trả góp. Ví thu chi không thay đổi.'
  })
}
function remove(r: Contract) {
  if (!confirm('Xóa khoản trả góp chưa có lịch sử này?')) return
  run(async () => {
    await api.delete(root + '/' + r.id, {
      data: { version: r.version },
      signal,
    })
    if (detail.value?.contract.id === r.id) {
      detailOpen.value = false
      detail.value = undefined
    }
    await fetch()
  })
}
load()
</script>
<template>
  <div class="installments-module">
    <section class="installments-hero">
      <span aria-hidden="true">💳</span>
      <div>
        <h2>Quản lý trả góp</h2>
        <p>{{ space.name }} · Biết kỳ nào đã đóng, tháng này còn bao nhiêu.</p>
      </div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p role="status">{{ busy ? 'Đang cập nhật trả góp…' : notice }}</p>
    <section v-if="enabled === false">
      <h3>Sổ thu chi đang tắt</h3>
      <p>
        Chủ sổ cần chủ động bật thu chi trước. Khoản cá nhân chỉ bạn xem; khoản
        của hộ chia sẻ trong hộ.
      </p>
      <v-btn color="primary" @click="$emit('finance')">Mở sổ thu chi</v-btn>
    </section>
    <template v-if="enabled">
      <section>
        <div class="installments-toolbar">
          <v-select
            label="Tháng theo dõi"
            v-model="month"
            :disabled="busy"
            :items="
              Array.from({ length: 12 }, (_, i) => ({
                title: 'Tháng ' + (i + 1),
                value: String(i + 1).padStart(2, '0'),
              }))
            "
            hide-details
          />
          <v-select
            label="Năm theo dõi"
            v-model="year"
            :disabled="busy"
            :items="Array.from({ length: 100 }, (_, i) => String(2000 + i))"
            hide-details
          />
          <v-btn
            :disabled="busy"
            color="primary"
            variant="tonal"
            @click="load()"
            >Xem tháng</v-btn
          ><v-btn
            v-if="space.role !== 'viewer'"
            :disabled="busy"
            color="primary"
            @click="edit()"
            >Thêm khoản mua góp</v-btn
          >
        </div>
        <p>
          {{ space.type === 'personal' ? '🔒 Riêng tư' : '🏠 Chia sẻ toàn hộ' }}
          · Theo dõi thủ công, không đối soát ngân hàng hoặc thay số dư ví. Chỉ
          tích khi bạn đã đóng đủ kỳ.
        </p>
      </section>
      <div class="installments-summary">
        <section>
          <span>Theo lịch tháng {{ monthLabel }}</span
          ><strong>{{ money(summary.due) }}</strong
          ><small>Tổng các kỳ của tháng trong toàn sổ</small>
        </section>
        <section>
          <span>Đã ghi cho các kỳ tháng này</span
          ><strong>{{ money(summary.covered) }}</strong
          ><small>Có thể ghi đóng sớm hoặc muộn</small>
        </section>
        <section>
          <span>Còn phải đóng cho tháng này</span
          ><strong>{{ money(summary.remaining) }}</strong
          ><small>Chỉ những kỳ chưa được tích</small>
        </section>
        <section>
          <span>Thực đóng trong tháng</span
          ><strong>{{ money(summary.actual) }}</strong
          ><small>Theo ngày đóng, có thể khác tháng đến hạn</small>
        </section>
      </div>
      <p v-if="summary.undated && BigInt(summary.undated) > 0n" class="note">
        Có {{ money(summary.undated) }} đã tích từ lịch sử chưa rõ ngày thực
        đóng trong toàn sổ; chưa tính vào tổng thực đóng theo tháng.
      </p>
      <section>
        <div class="installments-filters">
          <v-text-field
            label="Tìm khoản trả góp"
            v-model.trim="query"
            hide-details
            maxlength="100"
          /><v-select
            label="Lọc trạng thái trả góp"
            v-model="filter"
            :items="[
              { title: 'Tất cả', value: 'all' },
              ...Object.entries(labels).map(([value, title]) => ({
                value,
                title,
              })),
            ]"
            hide-details
          /><v-btn :disabled="busy" @click="load()">Làm mới</v-btn>
        </div>
      </section>
      <p>{{ filtered.length }} / {{ rows.length }} khoản phù hợp</p>
      <p v-if="!busy && !filtered.length">
        Chưa có khoản phù hợp. Thêm khoản mua góp bằng thông tin hợp đồng bạn
        muốn theo dõi.
      </p>
      <div class="installments-grid">
        <section class="installment-card" v-for="r in filtered" :key="r.id">
          <div class="installment-card-top">
            <h3>{{ r.name }}</h3>
            <span>{{ labels[r.state] }}</span>
          </div>
          <p v-if="r.provider">{{ r.provider }}</p>
          <p v-if="r.closed">🔒 Hồ sơ đã đóng</p>
          <p>{{ r.paid_count }} / {{ r.terms }} kỳ đã ghi đóng</p>
          <v-progress-linear
            :model-value="percentage(r)"
            color="primary"
            height="6"
            :aria-label="'Tiến độ ' + r.name"
          />
          <div class="installment-money">
            <div>
              <span>Đã đóng</span><strong>{{ money(r.paid_total) }}</strong>
            </div>
            <div>
              <span>Còn lại</span><strong>{{ money(r.remaining) }}</strong>
            </div>
          </div>
          <p>
            Gốc {{ money(r.principal) }} · Tổng theo hợp đồng
            {{ money(r.total) }}
          </p>
          <div v-if="r.month_period" class="installment-month-period">
            <v-checkbox-btn
              :model-value="!!r.month_period.payment_id"
              :disabled="busy || !canWrite(r)"
              :aria-label="
                'Đã đóng kỳ ' + viDate(r.month_period.due_on) + ' · ' + r.name
              "
              @update:model-value="tick(r, r.month_period)"
            />
            <div>
              <strong
                >Kỳ {{ r.month_period.sequence }} ·
                {{ money(r.month_period.amount) }}</strong
              >
              <p>
                Hạn {{ viDate(r.month_period.due_on)
                }}{{
                  r.month_period.payment_id
                    ? r.month_period.paid_on
                      ? ' · Đã ghi ngày ' + viDate(r.month_period.paid_on)
                      : ' · Đã đóng, chưa rõ ngày thực đóng'
                    : ' · Chưa tích'
                }}
              </p>
            </div>
          </div>
          <p v-else class="installment-no-period">
            Không có kỳ trả góp trong tháng {{ monthLabel }}.
          </p>
          <p v-if="r.next_due_on">
            {{
              r.overdue
                ? '⏰ Kỳ chưa đóng đã quá hạn'
                : '📅 Kỳ chưa đóng gần nhất'
            }}: {{ viDate(r.next_due_on) }} · {{ money(r.next_amount!) }}
          </p>
          <p v-if="r.note">{{ r.note }}</p>
          <div class="actions">
            <v-btn :disabled="busy" @click="show(r)">Lịch các kỳ</v-btn
            ><v-btn
              v-if="canWrite(r)"
              :disabled="busy"
              variant="text"
              @click="edit(r)"
              >Sửa khoản góp</v-btn
            ><v-btn
              v-if="canWrite(r) && !r.history_count"
              :disabled="busy"
              color="error"
              variant="text"
              @click="remove(r)"
              >Xóa khoản góp</v-btn
            >
          </div>
          <RecordLifecycle
            v-if="space.role === 'owner'"
            :root="root"
            :id="r.id"
            :version="r.version"
            :name="r.name"
            :closed="r.closed"
            :disabled="busy"
            @refresh="load()"
          />
        </section>
      </div>
    </template>
    <v-dialog
      v-model="detailOpen"
      class="installment-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Lịch trả góp"
      ><section v-if="detail">
        <h2>{{ detail.contract.name }}</h2>
        <p>
          {{ detail.contract.paid_count }} / {{ detail.contract.terms }} kỳ ·
          Còn {{ money(detail.contract.remaining) }}
        </p>
        <p>
          Tích kỳ nào đã đóng đủ. Bỏ tích sẽ giữ dấu điều chỉnh trong lịch sử.
        </p>
        <div class="installment-timeline">
          <div
            v-for="p in detail.periods"
            :key="p.id"
            class="installment-period-row"
          >
            <v-checkbox-btn
              :model-value="!!p.payment_id"
              :disabled="busy || !canWrite(detail.contract)"
              :aria-label="
                'Đã đóng kỳ ' + viDate(p.due_on) + ' · ' + detail.contract.name
              "
              @update:model-value="tick(detail.contract, p)"
            />
            <div>
              <strong>Kỳ {{ p.sequence }} · {{ viDate(p.due_on) }}</strong>
              <p>
                {{
                  p.payment_id
                    ? p.paid_on
                      ? 'Đã ghi đóng ' + viDate(p.paid_on)
                      : 'Đã đóng, chưa rõ ngày thực đóng'
                    : p.due_on < now
                      ? 'Chưa đóng · quá hạn'
                      : 'Chưa đóng'
                }}{{ p.payment_note ? ' · ' + p.payment_note : '' }}
              </p>
            </div>
            <strong>{{ money(p.amount) }}</strong>
          </div>
        </div>
        <h3>Lịch sử ghi nhận</h3>
        <p v-if="!detail.history.length">Chưa có lịch sử.</p>
        <article
          class="installment-history"
          v-for="h in detail.history"
          :key="h.id"
        >
          <strong
            >Kỳ {{ h.sequence }} · {{ money(h.amount) }} ·
            {{ h.voided_at ? 'Đã bỏ tích' : 'Đã tích đóng' }}</strong
          >
          <p>
            Ngày đóng
            {{ h.paid_on ? viDate(h.paid_on) : 'chưa xác định (lịch sử nhập)'
            }}{{ h.note ? ' · ' + h.note : '' }}
          </p>
        </article>
        <div class="actions">
          <v-btn
            :disabled="busy || detail.history_page === 1"
            @click="show(detail.contract, detail.history_page - 1)"
            >Trước</v-btn
          >{{ detail.history_page }} / {{ detail.history_last_page
          }}<v-btn
            :disabled="busy || detail.history_page === detail.history_last_page"
            @click="show(detail.contract, detail.history_page + 1)"
            >Sau</v-btn
          ><v-btn :disabled="busy" @click="detailOpen = false"
            >Đóng lịch các kỳ</v-btn
          >
        </div>
      </section></v-dialog
    >
    <v-dialog
      v-model="open"
      class="installment-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Biểu mẫu trả góp"
      ><section>
        <h2>
          {{
            mode === 'contract'
              ? selected
                ? 'Sửa khoản mua góp'
                : 'Thêm khoản mua góp'
              : mode === 'pay'
                ? 'Ghi đóng kỳ trả góp'
                : 'Bỏ tích kỳ trả góp'
          }}
        </h2>
        <p>
          {{ space.name }} ·
          {{
            space.type === 'personal' ? '🔒 Chỉ bạn xem' : '🏠 Chia sẻ toàn hộ'
          }}
        </p>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <template v-if="mode === 'contract'">
              <v-text-field
                label="Tên món / khoản mua góp"
                v-model.trim="name"
                required
                maxlength="100"
              /><v-text-field
                label="Đơn vị trả góp (tùy chọn)"
                v-model.trim="provider"
                maxlength="100"
              />
              <div class="installment-pair">
                <v-text-field
                  label="Giá trị gốc (đồng)"
                  v-model="principal"
                  inputmode="numeric"
                  pattern="[1-9][0-9]{0,11}"
                  maxlength="12"
                  required
                  :readonly="financialLocked"
                /><v-text-field
                  label="Số kỳ (tháng)"
                  v-model="terms"
                  inputmode="numeric"
                  pattern="[1-9][0-9]{0,2}"
                  maxlength="3"
                  required
                  :readonly="financialLocked"
                />
              </div>
              <label
                ><input
                  type="checkbox"
                  v-model="customTotal"
                  :disabled="financialLocked"
                />
                Tổng trả qua các kỳ khác giá trị gốc</label
              ><v-text-field
                v-if="customTotal"
                label="Tổng phải trả qua các kỳ (đồng)"
                v-model="total"
                inputmode="numeric"
                pattern="[1-9][0-9]{0,11}"
                maxlength="12"
                required
                :readonly="financialLocked"
              />
              <DateField
                v-if="!financialLocked"
                label="Ngày đến hạn kỳ đầu"
                v-model="first"
              />
              <p v-else>
                Ngày đến hạn kỳ đầu {{ viDate(first) }}. Lịch tiền giữ nguyên vì
                đã có lịch sử.
              </p>
              <v-select
                label="Cách chia kỳ"
                :model-value="fixed ? 'fixed' : 'equal'"
                :disabled="financialLocked"
                :items="[
                  {
                    title: 'Chia đều, điều chỉnh phần lẻ kỳ cuối',
                    value: 'equal',
                  },
                  { title: 'Nhập tiền tháng theo hợp đồng', value: 'fixed' },
                ]"
                @update:model-value="fixed = $event === 'fixed'"
              />
              <v-text-field
                v-if="fixed"
                label="Tiền mỗi tháng (đồng)"
                v-model="monthly"
                inputmode="numeric"
                pattern="[1-9][0-9]{0,11}"
                maxlength="12"
                required
                :readonly="financialLocked"
              />
              <div v-if="planPreview" class="installment-plan-preview">
                <p v-if="planPreview.n > 1">
                  {{ planPreview.n - 1 }} kỳ đầu:
                  {{ money(planPreview.base) }} / kỳ
                </p>
                <strong>Kỳ cuối: {{ money(planPreview.last) }}</strong>
                <p>
                  Tổng {{ money(customTotal ? total : principal) }}. Dùng số
                  theo hợp đồng; không tự tính lãi/phí/phạt.
                </p>
              </div>
              <p v-else>
                Nhập tiền nguyên dương và 1–120 kỳ. Tổng phải đủ cho mỗi kỳ ít
                nhất 1 đồng; kỳ cuối không được âm hoặc bằng 0.
              </p>
              <v-textarea
                label="Ghi chú khoản góp"
                v-model.trim="note"
                maxlength="240"
                rows="2"
              />
            </template>
            <template v-else
              ><h3>{{ selected?.name }}</h3>
              <p>
                Kỳ {{ pending?.sequence }} · Hạn
                {{ pending ? viDate(pending.due_on) : '' }}
              </p>
              <strong class="installment-paid-amount">{{
                pending ? money(pending.amount) : ''
              }}</strong><template v-if="mode === 'pay'"
                ><DateField
                  label="Ngày thực đóng"
                  v-model="paidOn"
                /><v-textarea
                  label="Ghi chú đóng kỳ"
                  v-model.trim="note"
                  maxlength="240"
                  rows="2"
                />
                <p>
                  Ghi nhận đủ kỳ theo số tiền trên. Không tự tạo giao dịch ví
                  hoặc xác minh ngân hàng.
                </p></template
              >
              <p v-else>
                Bỏ tích kỳ đã ghi nhầm, giữ dấu trong lịch sử và tính lại số còn
                phải đóng.
              </p></template
            >
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn
                type="submit"
                :color="mode === 'undo' ? 'error' : 'primary'"
                :disabled="mode === 'contract' && !planPreview"
                >{{
                  mode === 'contract'
                    ? 'Lưu khoản mua góp'
                    : mode === 'pay'
                      ? 'Xác nhận đã đóng kỳ'
                      : 'Xác nhận bỏ tích'
                }}</v-btn><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section></v-dialog
    >
  </div>
</template>
<style>
.installments-hero {
  display: flex;
  gap: 20px;
  align-items: center;
  background: var(--soft);
}
.installments-hero > span {
  font-size: 48px;
}
.installments-module p {
  margin: 12px 0;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}
.installments-toolbar,
.installments-filters {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1fr);
  align-items: center;
}
.installments-summary {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
  margin-bottom: 20px;
}
.installments-summary section {
  margin: 0;
  display: grid;
  gap: 12px;
  min-width: 0;
}
.installments-summary strong {
  font-size: clamp(20px, 2.1vw, 28px);
  color: var(--accent);
  overflow-wrap: anywhere;
}
.installments-summary small {
  color: var(--muted);
  line-height: 1.6;
}
.installments-grid {
  display: grid;
  gap: 20px;
  grid-template-columns: repeat(auto-fit, minmax(min(350px, 100%), 1fr));
}
.installment-card {
  margin: 0;
  min-width: 0;
}
.installment-card-top {
  display: flex;
  gap: 12px;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
}
.installment-card-top > span {
  font-size: 12px;
  background: var(--soft);
  padding: 6px 10px;
  border-radius: 6px;
}
.installment-money {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin: 16px 0;
}
.installment-money > div {
  display: grid;
  gap: 8px;
}
.installment-money strong {
  color: var(--accent);
  font-size: 20px;
  overflow-wrap: anywhere;
}
.installment-month-period,
.installment-period-row {
  display: flex;
  gap: 12px;
  align-items: center;
  background: var(--soft);
  padding: 12px;
  border-radius: 8px;
  min-width: 0;
}
.installment-month-period > .v-selection-control,
.installment-period-row > .v-selection-control {
  flex: 0 0 44px;
}
.installment-no-period {
  color: var(--muted);
}
.installment-dialog.v-dialog > .v-overlay__content {
  width: min(960px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.installment-dialog section {
  margin: 0;
  overflow: auto;
}
.installment-dialog fieldset {
  display: grid;
  gap: 14px;
  border: 0;
  min-width: 0;
}
.installment-dialog input[type='checkbox'] {
  width: 20px;
  height: 20px;
  vertical-align: middle;
  margin-right: 8px;
}
.installment-pair {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1fr);
}
.installment-plan-preview {
  background: var(--soft);
  border-radius: 8px;
  padding: 16px;
}
.installment-paid-amount {
  font-size: 28px;
  color: var(--accent);
}
.installment-timeline {
  display: grid;
  gap: 10px;
  margin: 20px 0;
}
.installment-period-row > div:not(.v-selection-control) {
  flex: 1;
  min-width: 0;
}
.installment-period-row > strong {
  flex-shrink: 0;
}
.installment-history {
  padding: 16px 0;
  border-bottom: 1px solid var(--line);
}
.installment-period-row p {
  margin: 6px 0;
}
.installment-dialog h3 {
  margin-top: 20px;
}
.installment-dialog p {
  overflow-wrap: anywhere;
}
@media (min-width: 600px) {
  .installment-pair {
    grid-template-columns: 1fr 1fr;
  }
  .installments-toolbar {
    grid-template-columns: 1fr 1fr auto auto;
  }
  .installments-filters {
    grid-template-columns: 2fr 1fr auto;
  }
}
@media (max-width: 599px) {
  .installment-period-row {
    flex-wrap: wrap;
  }
  .installment-period-row > strong {
    flex-basis: calc(100% - 56px);
    margin-left: 56px;
  }
}
</style>
