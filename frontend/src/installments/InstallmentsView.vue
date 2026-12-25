<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import * as compactIcons from '../shared/compactIcons'

import HistoryControls from "../shared/HistoryControls.vue"
import { mdiChevronDown, mdiFilterVariant, mdiPlus, mdiClose, mdiCheckboxMultipleMarkedOutline } from '@mdi/js'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { ref, computed, onUnmounted, watch } from "vue";
import {
  VDialog,
  VTextarea,
  VCheckbox,
  VCheckboxBtn,
  VProgressLinear,
  VExpandTransition,
} from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { money } from "../finance/ledger";
import RecordLifecycle from "../finance/RecordLifecycle.vue";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const filtersOpen = ref(false), overviewOpen = ref(false), historyOpen = ref(false)
type Period = {
  id: number;
  sequence: number;
  due_on: string;
  period_month?: string;
  statement_on?: string;
  payment_due_on?: string;
  overdue?: boolean;
  amount: string;
  payment_id: number | null;
  paid_on: string | null;
  payment_note: string | null;
};
type Contract = {
  id: number;
  created_by: number;
  name: string;
  provider: string | null;
  principal: string;
  total: string;
  terms: number;
  first_due_on: string;
  monthly_amount: string | null;
  note: string | null;
  version: number;
  closed: boolean;
  state: "scheduled" | "ongoing" | "completed";
  paid_count: number;
  paid_total: string;
  remaining: string;
  next_due_on: string | null;
  next_amount: string | null;
  overdue: boolean;
  month_period: Period | null;
  history_count: number;
};
type Payment = {
  id: number;
  sequence: number;
  due_on: string;
  paid_on: string | null;
  amount: string;
  voided_at: string | null;
  note: string | null;
  finance_linked: boolean;
};
type Detail = {
  contract: Contract;
  periods: Period[];
  history: Payment[];
  history_page: number;
  history_last_page: number;
};
defineEmits<{ finance: [] }>();
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id,
  root = "/installments/" + space.type + "/" + space.id;
const now = today(),
  year = ref(now.slice(0, 4)),
  month = ref(now.slice(5, 7)),
  monthKey = computed(() => year.value + "-" + month.value);
const shownMonth = ref(monthKey.value);
const shownPeriodMonth = ref('');
const monthText = (value:string) => value.slice(5,7)+'/'+value.slice(0,4)
const periodMonthLabel = computed(()=>monthText(shownPeriodMonth.value||shownMonth.value))
const periodLabel = (p:Period) => monthText(p.period_month??p.due_on.slice(0,7))
const dueDate = (p:Period) => p.payment_due_on??p.due_on
const monthLabel = computed(
  () => shownMonth.value.slice(5) + "/" + shownMonth.value.slice(0, 4),
);
const enabled = ref<boolean>(),
  rows = ref<Contract[]>([]),
  summary = ref({
    due: "0",
    covered: "0",
    remaining: "0",
    actual: "0",
    undated: "0",
  }),
  busy = ref(false),
  error = ref(""),
  notice = ref(""),
  query = ref(""),
  filter = ref("all");
const open = ref(false),
  mode = ref<"contract" | "pay" | "undo">("contract"),
  selected = ref<Contract>(),
  pending = ref<Period>(),
  name = ref(""),
  provider = ref(""),
  principal = ref(""),
  customTotal = ref(false),
  total = ref(""),
  terms = ref("12"),
  first = ref(today()),
  fixed = ref(false),
  monthly = ref(""),
  note = ref(""),
  paidOn = ref(today()),
  request = ref(""),
  payRecordExpense = ref(false),
  payFinanceRequest = ref("");
const historyQuery = ref("")
const periodQuery = ref("")
const periodPage = ref(1)
const periodStatus = ref("all")
const matchingPeriods = computed(() => (detail.value?.periods ?? []).filter((p) =>
  (periodStatus.value === "all" || (periodStatus.value === "paid" ? !!p.payment_id : !p.payment_id)) &&
  (!periodQuery.value.trim() || [String(p.sequence), periodLabel(p), viDate(dueDate(p)), p.statement_on?viDate(p.statement_on):'', p.payment_note ?? ""].some((v) => v.toLocaleLowerCase("vi").includes(periodQuery.value.trim().toLocaleLowerCase("vi"))))))
const periodLast = computed(() => Math.max(1, Math.ceil(matchingPeriods.value.length / 12)))
const visiblePeriods = computed(() => matchingPeriods.value.slice((periodPage.value - 1) * 12, periodPage.value * 12))
watch([periodQuery, periodStatus], () => { periodPage.value = 1 })
const detailOpen = ref(false),
  detail = ref<Detail>();
const batchMode = ref(false),
  batchOpen = ref(false),
  batchItems = ref<{ contract: Contract; period: Period }[]>([]);
const batchDate = ref(today()),
  batchNote = ref(""),
  batchRequest = ref("");
const financeLinkPayment = ref<Payment>(),
  financeLinkWalletId = ref<number | null>(null),
  financeLinkCategoryId = ref<number | null>(null),
  financeLinkRequest = ref("");
const batchExpense = ref(false),
  financeLoading = ref(false),
  financeWallets = ref<{ id: number; name: string }[]>([]),
  financeCategories = ref<{ id: number; name: string }[]>([]),
  financeWalletId = ref<number | null>(null),
  financeCategoryId = ref<number | null>(null),
  financeRequest = ref("");
const batchTotal = computed(() =>
  batchItems.value.reduce((sum, x) => sum + BigInt(x.period.amount), 0n),
);
const batchHas = (id: number) =>
  batchItems.value.some((x) => x.period.id === id);
function choose(r: Contract, p: Period) {
  if (busy.value || !canWrite(r) || p.payment_id) return;
  if (batchHas(p.id))
    batchItems.value = batchItems.value.filter((x) => x.period.id !== p.id);
  else if (batchItems.value.length < 120)
    batchItems.value.push({ contract: r, period: p });
  else error.value = "Chỉ chọn tối đa 120 kỳ mỗi lần.";
}
function selectAll(items: { contract: Contract; period: Period }[]) {
  for (const x of items)
    if (!batchHas(x.period.id)) choose(x.contract, x.period);
}
function selectMonth() {
  selectAll(
    filtered.value.flatMap((r) =>
      r.month_period ? [{ contract: r, period: r.month_period }] : [],
    ),
  );
}
function selectDetail() {
  if (detail.value)
    selectAll(
      detail.value.periods.map((period) => ({
        contract: detail.value!.contract,
        period,
      })),
    );
}
function toggleBatch() {
  batchMode.value = !batchMode.value;
  batchItems.value = [];
}
function prepareBatch() {
  if (!batchItems.value.length || busy.value) return;
  batchDate.value = today();
  batchNote.value = "";
  batchRequest.value = crypto.randomUUID();
  financeRequest.value = crypto.randomUUID();
  batchExpense.value = false;
  error.value = "";
  batchOpen.value = true;
}
async function toggleBatchExpense(value: boolean | null) {
  batchExpense.value = !!value;
  if (!batchExpense.value) return;
  financeLoading.value = true;
  error.value = "";
  try {
    const { data } = await api.get<{ wallets: { id: number; name: string }[]; categories: { id: number; name: string }[] }>(
      "/finance/" + space.type + "/" + space.id + "/link-options",
      { signal },
    );
    financeWallets.value = data.wallets;
    financeCategories.value = data.categories;
    financeWalletId.value = data.wallets[0]?.id ?? null;
    financeCategoryId.value = data.categories[0]?.id ?? null;
    if (!data.wallets.length || !data.categories.length)
      error.value = "Thêm ví và danh mục chi trong Thu chi trước khi liên kết.";
  } catch (e) {
    batchExpense.value = false;
    const code = axios.isAxiosError(e) ? e.response?.status : 0;
    error.value = code === 404
      ? "Thu chi chưa được bật trong không gian này."
      : code === 403
        ? "Bạn không có quyền ghi vào Thu chi trong không gian này."
        : "Không tải được ví và danh mục chi.";
  } finally {
    financeLoading.value = false;
  }
}
async function linkExistingPayment(payment: Payment) {
  if (!detail.value || payment.finance_linked || !payment.paid_on || payment.voided_at) return;
  financeLoading.value = true;
  error.value = "";
  try {
    const { data } = await api.get<{ wallets: { id: number; name: string }[]; categories: { id: number; name: string }[] }>(
      "/finance/" + space.type + "/" + space.id + "/link-options", { signal },
    );
    financeWallets.value = data.wallets;
    financeCategories.value = data.categories;
    financeLinkWalletId.value = data.wallets[0]?.id ?? null;
    financeLinkCategoryId.value = data.categories[0]?.id ?? null;
    financeLinkRequest.value = crypto.randomUUID();
    financeLinkPayment.value = payment;
  } catch (e) {
    const code = axios.isAxiosError(e) ? e.response?.status : 0;
    error.value = code === 404 ? "Thu chi chưa được bật trong không gian này." : "Không tải được ví và danh mục chi.";
  } finally {
    financeLoading.value = false;
  }
}
function saveExistingPaymentFinance() {
  if (!detail.value || !financeLinkPayment.value || !financeLinkWalletId.value || !financeLinkCategoryId.value) return;
  run(async () => {
    await api.post(root + "/" + detail.value!.contract.id + "/payments/" + financeLinkPayment.value!.id + "/finance", {
      wallet_id: financeLinkWalletId.value,
      category_id: financeLinkCategoryId.value,
      request_id: financeLinkRequest.value,
    }, { signal });
    financeLinkPayment.value = undefined;
    await refresh();
  });
}
function saveBatch() {
  run(async () => {
    const count = batchItems.value.length;
    const linkedExpense = batchExpense.value;
    await api.post(
      root + "/payments/batch",
      {
        request_id: batchRequest.value,
        paid_on: batchDate.value,
        note: batchNote.value,
        ...(linkedExpense
          ? {
              record_expense: true,
              finance_wallet_id: financeWalletId.value,
              finance_category_id: financeCategoryId.value,
              finance_request_id: financeRequest.value,
            }
          : {}),
        items: batchItems.value.map((x) => ({
          contract_id: x.contract.id,
          period_id: x.period.id,
          version: x.contract.version,
        })),
      },
      { signal },
    );
    batchOpen.value = batchMode.value = false;
    batchItems.value = [];
    batchExpense.value = false;
    await refresh();
    notice.value = linkedExpense
      ? "Đã ghi " + count + " kỳ và tổng khoản trả vào Thu chi."
      : "Đã ghi đóng " + count + " kỳ. Không tự thay đổi ví Thu chi.";
  });
}
const visibleNote = (s: string | null) =>
  s
    ?.replace(
      "Nhập theo sheet người dùng cung cấp. Hạn ngày 21. Làm tròn VND nguyên, điều chỉnh kỳ cuối; giữ ô đã tích, chưa rõ ngày đóng.",
      "",
    )
    .replace(/Nhập từ ô đã tích trong sheet;?\s*chưa xác định ngày thanh toán thực tế\.?/gi, '')
    .trim();
const cardIcon = (s: string) =>
  /điện thoại/i.test(s)
    ? "📱"
    : /xe/i.test(s)
      ? "🛵"
      : /điều hòa/i.test(s)
        ? "❄️"
        : "🛍️";
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
const labels = {
  scheduled: "Chưa đến kỳ",
  ongoing: "Đang trả",
  completed: "Đã trả đủ",
};
const filtered = computed(() =>
  rows.value.filter(
    (r) =>
      (filter.value === "all" || r.state === filter.value) &&
      (r.name + " " + (r.provider ?? ""))
        .toLocaleLowerCase("vi")
        .includes(query.value.toLocaleLowerCase("vi")),
  ),
);
const canWrite = (r: Contract) =>
  !r.closed &&
  (space.role === "owner" ||
    (space.role === "member" && r.created_by === user));
const financialLocked = computed(() => !!selected.value?.history_count);
const planPreview = computed(() => {
  const value = customTotal.value ? total.value : principal.value;
  if (!/^[1-9][0-9]{0,11}$/.test(value) || !/^\d{1,3}$/.test(terms.value))
    return null;
  const n = Number(terms.value);
  if (n < 1 || n > 120 || BigInt(value) < BigInt(n)) return null;
  if (fixed.value && !/^[1-9][0-9]{0,11}$/.test(monthly.value)) return null;
  const base = fixed.value ? BigInt(monthly.value) : BigInt(value) / BigInt(n),
    last = BigInt(value) - base * BigInt(n - 1);
  return last > 0n && (!fixed.value || n !== 1 || base === last)
    ? { base, last, n }
    : null;
});
const percentage = (r: Contract) => Math.floor((r.paid_count * 100) / r.terms);
function disabled() {
  batchOpen.value = batchMode.value = false;
  batchItems.value = [];
  enabled.value = false;
  rows.value = [];
  detail.value = undefined;
  open.value = detailOpen.value = false;
}
async function fetch() {
  const { data } = await api.get(root, {
    params: { month: monthKey.value, cycle:'statement21_due15' },
    signal,
  });
  if (!data.enabled) {
    disabled();
    return;
  }
  enabled.value = true;
  rows.value = data.items;
  batchItems.value = [];
  summary.value = data.summary;
  shownMonth.value = data.month;
  shownPeriodMonth.value = data.period_month;
}
async function fetchDetail(id: number, page = 1) {
  const { data } = await api.get(root + "/" + id, { params: { page, q: historyQuery.value || undefined, cycle:'statement21_due15' }, signal });
  if (!data.enabled) {
    disabled();
    return;
  }
  detail.value = data;
  periodPage.value = Math.min(periodPage.value, periodLast.value);
}
async function refresh() {
  await fetch();
  if (detailOpen.value && detail.value)
    await fetchDetail(detail.value.contract.id, detail.value.history_page);
}
async function run(work: () => Promise<void>) {
  if (busy.value) return;
  busy.value = true;
  error.value = notice.value = "";
  try {
    await work();
  } catch (e) {
    if (signal.aborted) return;
    const code = axios.isAxiosError(e) ? e.response?.status : 0;
    if (code === 401 || code === 419) {
      account.$reset();
      return;
    }
    if (code === 403 || code === 404) {
      batchOpen.value = false;
      batchItems.value = [];
      rows.value = [];
      detail.value = undefined;
      open.value = detailOpen.value = false;
    }
    error.value =
      code === 409
        ? "Dữ liệu đã thay đổi, kỳ đã được ghi, yêu cầu trùng hoặc hồ sơ đã đóng. Làm mới và kiểm tra trước khi ghi lại."
        : code === 422
          ? "Kiểm tra tổng tiền, số kỳ, ngày và tiền tháng. Lịch tiền không sửa khi đã có lịch sử, kể cả đã bỏ tích."
          : "Không cập nhật được trả góp. Kiểm tra kết nối, quyền và lịch sử trước khi ghi lại.";
  } finally {
    busy.value = false;
  }
}
function load() {
  run(refresh);
}
function edit(r?: Contract) {
  if (busy.value) return;
  selected.value = r;
  mode.value = "contract";
  name.value = r?.name ?? "";
  provider.value = r?.provider ?? "";
  principal.value = r?.principal ?? "";
  customTotal.value = !!r && r.total !== r.principal;
  total.value = r?.total ?? "";
  terms.value = String(r?.terms ?? 12);
  first.value = r?.first_due_on ?? today();
  fixed.value = r?.monthly_amount !== null && r?.monthly_amount !== undefined;
  monthly.value = r?.monthly_amount ?? "";
  note.value = r?.note ?? "";
  error.value = "";
  open.value = true;
}
function tick(r: Contract, p: Period) {
  if (busy.value || !canWrite(r)) return;
  selected.value = r;
  pending.value = p;
  mode.value = p.payment_id ? "undo" : "pay";
  paidOn.value = today();
  note.value = "";
  request.value = crypto.randomUUID();
  payRecordExpense.value = false;
  payFinanceRequest.value = crypto.randomUUID();
  error.value = "";
  open.value = true;
}
async function togglePayExpense(value: boolean | null) {
  payRecordExpense.value = !!value;
  if (!payRecordExpense.value) return;
  financeLoading.value = true;
  error.value = "";
  try {
    const { data } = await api.get<{ wallets: { id: number; name: string }[]; categories: { id: number; name: string }[] }>(
      "/finance/" + space.type + "/" + space.id + "/link-options", { signal },
    );
    financeWallets.value = data.wallets;
    financeCategories.value = data.categories;
    financeWalletId.value = data.wallets[0]?.id ?? null;
    financeCategoryId.value = data.categories[0]?.id ?? null;
    if (!data.wallets.length || !data.categories.length)
      error.value = "Thêm ví và danh mục chi trong Thu chi trước khi liên kết.";
  } catch (e) {
    payRecordExpense.value = false;
    const code = axios.isAxiosError(e) ? e.response?.status : 0;
    error.value = code === 404 ? "Thu chi chưa được bật trong không gian này." : code === 403
      ? "Bạn không có quyền ghi vào Thu chi trong không gian này."
      : "Không tải được ví và danh mục chi.";
  } finally {
    financeLoading.value = false;
  }
}
async function show(r: Contract, page = 1) {
  if (!detailOpen.value || detail.value?.contract.id !== r.id) { historyOpen.value = false; historyQuery.value = ""; periodQuery.value = ""; periodStatus.value = "all"; periodPage.value = 1; }
  await run(async () => {
    await fetchDetail(r.id, page);
    if (detail.value) detailOpen.value = true;
  });
}
function save() {
  run(async () => {
    const recordingExpense = mode.value === "pay" && payRecordExpense.value;
    if (mode.value === "contract") {
      await api.request({
        method: selected.value ? "put" : "post",
        url: root + (selected.value ? "/" + selected.value.id : ""),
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
      });
    } else {
      await api.patch(
        root + "/" + selected.value!.id + "/periods/" + pending.value!.id,
        {
          version: selected.value!.version,
          paid: mode.value === "pay",
          paid_on: paidOn.value,
          note: note.value,
          request_id: request.value,
          ...(recordingExpense ? {
            record_expense: true,
            finance_wallet_id: financeWalletId.value,
            finance_category_id: financeCategoryId.value,
            finance_request_id: payFinanceRequest.value,
          } : {}),
        },
        { signal },
      );
    }
    open.value = false;
    await refresh();
    notice.value =
      mode.value === "undo"
        ? "Đã bỏ tích, vẫn giữ dấu trong lịch sử."
        : recordingExpense
          ? "Đã ghi kỳ trả góp và khoản chi vào Thu chi."
          : "Đã lưu ghi chép trả góp. Không tạo giao dịch Thu chi.";
    payRecordExpense.value = false;
  });
}
async function remove(r: Contract) {
  if (!await ask('Xóa', "Xóa khoản trả góp chưa có lịch sử này?")) return;
  run(async () => {
    await api.delete(root + "/" + r.id, {
      data: { version: r.version },
      signal,
    });
    if (detail.value?.contract.id === r.id) {
      detailOpen.value = false;
      detail.value = undefined;
    }
    await fetch();
  });
}
load();
</script>
<template>
  <div class="installments-module utility-compact">
    <section class="installments-hero">
      <span aria-hidden="true">💳</span>
      <div>
        <h2>Quản lý trả góp</h2>
        <p>{{ space.name }} · Biết kỳ nào đã đóng, tháng này còn bao nhiêu.</p>
      </div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p v-if="busy||notice" role="status">{{ busy ? "Đang cập nhật trả góp…" : notice }}</p>
    <section v-if="enabled === false">
      <h3>Sổ thu chi đang tắt</h3>
      <p>
        Chủ sổ cần chủ động bật thu chi trước. Khoản cá nhân chỉ bạn xem; khoản
        của hộ chia sẻ trong hộ.
      </p>
      <v-btn color="primary" @click="$emit('finance')">Mở sổ thu chi</v-btn>
    </section>
    <template v-if="enabled">
      <div class="installment-topbar">
        <v-btn variant="tonal" color="primary" :prepend-icon="mdiFilterVariant" :aria-expanded="filtersOpen" @click="filtersOpen=!filtersOpen">{{ monthLabel }} <v-icon :icon="mdiChevronDown" :class="{'installment-rotated':filtersOpen}" /></v-btn>
        <v-btn v-if="space.role!=='viewer'" color="primary" :prepend-icon="mdiPlus" :disabled="busy" @click="edit()">Thêm khoản</v-btn>
      </div>
      <VExpandTransition><section v-show="filtersOpen" class="utility-controls-panel installment-filters">
        <UtilityToolbar><div class="installment-filter-fields">
          <v-select v-model="month" label="Tháng sao kê" :disabled="busy" hide-details :items="Array.from({length:12},(_,i)=>({title:'Tháng '+(i+1),value:String(i+1).padStart(2,'0')}))" />
          <v-select v-model="year" label="Năm" :disabled="busy" hide-details :items="Array.from({length:100},(_,i)=>String(2000+i))" />
          <v-text-field v-model.trim="query" label="Tìm tên, đơn vị" maxlength="100" hide-details :disabled="busy" :prepend-inner-icon="compactIcons.mdiMagnify" />
          <v-select v-model="filter" label="Trạng thái" hide-details :items="[{title:'Tất cả',value:'all'},...Object.entries(labels).map(([value,title])=>({value,title}))]" />
          <div class="installment-filter-actions"><v-btn variant="tonal" color="primary" :disabled="busy" @click="load()">Xem tháng</v-btn><CompactAction :disabled="busy" label="Làm mới" :icon="compactIcons.mdiRefresh" @click="load()" /></div>
        </div></UtilityToolbar>
      </section></VExpandTransition>
      <div class="installment-overview">
        <button type="button" class="installment-overview-toggle" :aria-expanded="overviewOpen" @click="overviewOpen=!overviewOpen">
          <span><strong>Sao kê {{ monthLabel }} · Kỳ {{ periodMonthLabel }}</strong><small>Còn phải đóng {{ money(summary.remaining) }}</small></span><v-icon :icon="mdiChevronDown" :class="{'installment-rotated':overviewOpen}" />
        </button>
        <VExpandTransition><div v-show="overviewOpen" class="installment-overview-body">
          <div class="installments-summary">
            <section><span>Tổng kỳ {{ periodMonthLabel }}</span><strong>{{ money(summary.due) }}</strong></section>
            <section><span>Đã ghi cho kỳ</span><strong>{{ money(summary.covered) }}</strong></section>
            <section><span>Còn phải đóng</span><strong>{{ money(summary.remaining) }}</strong></section>
            <section><span>Thực đóng tháng {{ monthLabel }}</span><strong>{{ money(summary.actual) }}</strong></section>
          </div>
          <small v-if="summary.undated&&BigInt(summary.undated)>0n" class="installment-undated">{{ money(summary.undated) }} đã đóng chưa có ngày, không tính vào thực đóng tháng.</small>
        </div></VExpandTransition>
      </div>
      <RecordView preference="installments" class="installment-records">
        <template #toolbar-start>
          <div class="installments-list-heading">
            <p :aria-label="`${filtered.length} / ${rows.length} khoản phù hợp`">{{ filtered.length }}/{{ rows.length }} khoản</p>
            <CompactAction
              v-if="space.role !== 'viewer'"
              :label="batchMode ? 'Kết thúc chọn nhiều' : 'Chọn nhiều kỳ'"
              :icon="batchMode ? mdiClose : mdiCheckboxMultipleMarkedOutline"
              :aria-pressed="batchMode"
              :disabled="busy"
              variant="tonal"
              color="primary"
              @click="toggleBatch"
            />
          </div>
        </template>
      <div v-if="batchMode" class="installment-batch-bar">
        <div>
          <strong
            >Đã chọn {{ batchItems.length }} kỳ ·
            {{ money(batchTotal) }}</strong
          >
          <p>Chọn các kỳ đã đóng đủ rồi xác nhận ngày đóng một lần.</p>
        </div>
        <div class="installment-batch-actions">
        <v-btn :disabled="busy" @click="selectMonth">Chọn tất cả kỳ tháng này</v-btn>
        <v-btn
          color="primary"
          :disabled="busy || !batchItems.length"
          @click="prepareBatch"
          >Xác nhận các kỳ đã chọn</v-btn
        >
        <v-btn :disabled="busy" @click="batchItems = []">Bỏ chọn</v-btn>
        </div>
      </div>
      <p v-if="!busy && !filtered.length">
        Chưa có khoản phù hợp. Thêm khoản mua góp bằng thông tin hợp đồng bạn
        muốn theo dõi.
      </p>
        <div data-records class="installments-grid">
          <section
            class="installment-card"
            :class="[
              `state-${r.state}`,
              { completed: r.state === 'completed', overdue: r.overdue },
            ]"
            v-for="r in filtered"
            :key="r.id"
          >
            <div class="record-heading">
              <div class="installment-card-top">
                <div class="installment-title">
                  <span class="installment-icon" aria-hidden="true">{{
                    cardIcon(r.name)
                  }}</span>
                  <h3>{{ r.name }}</h3>
                </div>
                <span class="installment-status" :class="`status-${r.state}`">
                  {{ labels[r.state] }}
                </span>
              </div>
            </div>

            <div class="record-body">
              <p v-if="r.closed">🔒 Hồ sơ đã đóng</p>
              <p class="installment-progress-label">
                <span>{{ r.paid_count }}/{{ r.terms }} kỳ</span
                ><strong>{{ percentage(r) }}%</strong>
              </p>
              <v-progress-linear
                :model-value="percentage(r)"
                color="primary"
                height="4"
                :aria-label="'Tiến độ ' + r.name"
              />
              <div class="installment-money">
                <div>
                  <span>Còn lại</span><strong>{{ money(r.remaining) }}</strong>
                </div>
              </div>
              <p class="installment-contract-total">
                Đã đóng {{ money(r.paid_total) }} / {{ money(r.total) }}
              </p>
              <div v-if="r.month_period" class="installment-month-period">
                <v-checkbox-btn
                  :model-value="
                    !!r.month_period.payment_id || batchHas(r.month_period.id)
                  "
                  :disabled="
                    busy ||
                    !canWrite(r) ||
                    (batchMode && !!r.month_period.payment_id)
                  "
                  :aria-label="
                    (batchMode ? 'Chọn kỳ ' : 'Đã đóng kỳ ') +
                    viDate(dueDate(r.month_period)) +
                    ' · ' +
                    r.name
                  "
                  @update:model-value="
                    batchMode
                      ? choose(r, r.month_period)
                      : tick(r, r.month_period)
                  "
                />
                <div>
                  <strong
                    >Kỳ {{ r.month_period.sequence }} · {{ periodLabel(r.month_period) }} ·
                    {{ money(r.month_period.amount) }}</strong
                  >
                  <p>
                    Hạn {{ viDate(dueDate(r.month_period))
                    }}{{
                      r.month_period.payment_id
                        ? r.month_period.paid_on
                          ? " · Đã ghi ngày " + viDate(r.month_period.paid_on)
                          : " · Đã đóng, chưa rõ ngày thực đóng"
                        : " · Chưa tích"
                    }}
                  </p>
                </div>
              </div>
              <p v-else-if="r.state !== 'completed'" class="installment-no-period">
                Sao kê {{ monthLabel }} không có kỳ đóng.
              </p>
              <p v-if="r.overdue && r.next_due_on" class="installment-overdue-note">
                Quá hạn {{ viDate(r.next_due_on) }} · {{ money(r.next_amount!) }}
              </p>
            </div>

            <div class="record-actions">
              <div class="actions">
                <v-btn :disabled="busy" @click="show(r)">Lịch các kỳ</v-btn
                ><v-btn
                  v-if="canWrite(r)"
                  :disabled="busy"
                  variant="text"
                  @click="edit(r)"
                  >Sửa</v-btn
                ><v-btn
                  v-if="canWrite(r) && !r.history_count"
                  :disabled="busy"
                  color="error"
                  variant="text"
                  @click="remove(r)"
                  >Xóa</v-btn
                >
                <RecordLifecycle
                  v-if="space.role === 'owner'"
                  inline
                  hide-export
                  state-color="error"
                  :root="root"
                  :id="r.id"
                  :version="r.version"
                  :name="r.name"
                  :closed="r.closed"
                  :disabled="busy"
                  @refresh="load()"
                />
              </div>
            </div>
          </section>
        </div>
      </RecordView>
    </template>
    <v-dialog
      v-model="detailOpen"
      class="installment-dialog installment-schedule-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Lịch trả góp"
      ><section v-if="detail">
        <header class="installment-detail-header"><div><small>Lịch đóng kỳ</small><h2>{{ detail.contract.name }}</h2></div><v-btn :icon="mdiClose" variant="text" aria-label="Đóng lịch các kỳ" :disabled="busy" @click="detailOpen=false" /></header>
        <div class="installment-detail-summary">
          <div><small>Đã đóng {{ detail.contract.paid_count }}/{{ detail.contract.terms }} kỳ</small><strong>{{ money(detail.contract.paid_total) }}</strong></div>
          <div><small>Còn lại</small><strong>{{ money(detail.contract.remaining) }}</strong></div>
          <v-progress-linear :model-value="detail.contract.paid_count*100/detail.contract.terms" color="primary" height="4" rounded />
          <small class="installment-detail-total">Tổng {{ money(detail.contract.total) }}<span v-if="detail.contract.principal!==detail.contract.total"> · Gốc {{ money(detail.contract.principal) }}</span></small>
        </div>
        <p v-if="detail.contract.provider">{{ detail.contract.provider }}</p>
        <p v-if="visibleNote(detail.contract.note)">{{ visibleNote(detail.contract.note) }}</p>
        <div v-if="canWrite(detail.contract)" class="actions">
          <v-btn :disabled="busy" @click="toggleBatch">{{
            batchMode ? "Xong chọn kỳ" : "Chọn nhiều kỳ"
          }}</v-btn>
          <v-btn v-if="batchMode" :disabled="busy" @click="selectDetail"
            >Chọn tất cả kỳ chưa đóng</v-btn
          >
        </div>
        <div v-if="batchMode" class="installment-batch-bar">
          <strong
            >Đã chọn {{ batchItems.length }} kỳ ·
            {{ money(batchTotal) }}</strong
          >
          <v-btn
            color="primary"
            :disabled="busy || !batchItems.length"
            @click="prepareBatch"
            >Xác nhận các kỳ đã chọn</v-btn
          >
        </div>
        <div class="installment-timeline">
          <HistoryControls v-model:query="periodQuery" :page="periodPage" :last="periodLast" :count="matchingPeriods.length" :busy="busy" label="Tìm kỳ, ngày hạn, ghi chú" @search="periodPage = 1" @page="periodPage = $event">
            <v-select v-model="periodStatus" label="Trạng thái kỳ" density="compact" hide-details :disabled="busy" :items="[{ title: 'Tất cả kỳ', value: 'all' }, { title: 'Đã đóng', value: 'paid' }, { title: 'Chưa đóng', value: 'unpaid' }]" @update:model-value="periodPage = 1" />
          </HistoryControls>
          <article
            v-for="p in visiblePeriods"
            :key="p.id"
            class="installment-schedule-item"
            :class="{'is-paid':!!p.payment_id,'is-selected':batchHas(p.id)}"
          >
            <div class="schedule-item-check">
            <v-checkbox-btn
              :model-value="!!p.payment_id || batchHas(p.id)"
              :disabled="
                busy ||
                !canWrite(detail.contract) ||
                (batchMode && !!p.payment_id)
              "
              :aria-label="
                (batchMode ? 'Chọn kỳ ' : 'Đã đóng kỳ ') +
                viDate(dueDate(p)) +
                ' · ' +
                detail.contract.name
              "
              @update:model-value="
                batchMode
                  ? choose(detail.contract, p)
                  : tick(detail.contract, p)
              "
            />
            </div>
            <div class="schedule-item-body">
              <header class="schedule-item-heading"><strong>Kỳ {{ p.sequence }} · {{ periodLabel(p) }}</strong><strong class="schedule-item-amount">{{ money(p.amount) }}</strong></header>
              <div class="schedule-item-dates"><span v-if="p.statement_on">Sao kê {{ viDate(p.statement_on) }}</span><span>Hạn {{ viDate(dueDate(p)) }}</span></div>
              <p class="schedule-item-status">
                {{
                  p.payment_id
                    ? p.paid_on
                      ? "Đã đóng " + viDate(p.paid_on)
                      : "Đã đóng · Chưa có ngày"
                    : p.overdue
                      ? "Chưa đóng · quá hạn"
                      : "Chưa đóng"
                }}<span v-if="visibleNote(p.payment_note)"> · {{ visibleNote(p.payment_note) }}</span>
              </p>
            </div>
          </article>
        </div>
        <button type="button" class="installment-history-toggle" :aria-expanded="historyOpen" @click="historyOpen=!historyOpen">Lịch sử ghi nhận <v-icon :icon="mdiChevronDown" :class="{'installment-rotated':historyOpen}" /></button>
        <VExpandTransition><div v-show="historyOpen">
        <HistoryControls v-model:query="historyQuery" :page="detail.history_page" :last="detail.history_last_page" :busy="busy" label="Tìm ghi chú đóng kỳ" @search="show(detail.contract)" @page="show(detail.contract, $event)" />
        <p v-if="!detail.history.length">Chưa có lịch sử.</p>
        <article
          class="installment-history compact-history-row"
          v-for="h in detail.history"
          :key="h.id"
        >
          <strong
            >Kỳ {{ h.sequence }} · {{ money(h.amount) }} ·
            {{ h.voided_at ? "Đã bỏ tích" : "Đã tích đóng" }}</strong
          >
          <p>
            Ngày đóng
            {{ h.paid_on ? viDate(h.paid_on) : "chưa xác định"
            }}<span v-if="visibleNote(h.note)"> · {{ visibleNote(h.note) }}</span>
          </p>
          <p v-if="h.finance_linked" class="installment-finance-status">Đã ghi vào Thu chi.</p>
          <v-btn v-else-if="detail && canWrite(detail.contract) && h.paid_on && !h.voided_at" size="small" variant="tonal" :disabled="busy" @click="linkExistingPayment(h)">Bổ sung vào Thu chi</v-btn>
        </article>
        </div></VExpandTransition>
        <div class="actions installment-detail-close">
          <v-btn :disabled="busy" @click="detailOpen = false"
            >Đóng lịch các kỳ</v-btn
          >
        </div>
      </section></v-dialog
    >
    <v-dialog
      v-model="batchOpen"
      class="installment-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Ghi đóng nhiều kỳ"
    >
      <section>
        <h2>Ghi đóng nhiều kỳ</h2>
        <p>
          Kiểm tra các kỳ và ngày thực đóng trước khi lưu. Nếu các kỳ đóng khác
          ngày, hãy chia thành từng nhóm.
        </p>
        <div class="installment-batch-review">
          <div v-for="x in batchItems" :key="x.period.id">
            <div>
              <strong>{{ x.contract.name }}</strong>
              <p>
                Kỳ {{ x.period.sequence }} · {{ periodLabel(x.period) }} · Hạn {{ viDate(dueDate(x.period)) }}
              </p>
            </div>
            <strong>{{ money(x.period.amount) }}</strong>
          </div>
        </div>
        <p class="installment-paid-amount">Tổng {{ money(batchTotal) }}</p>
        <form @submit.prevent="saveBatch">
          <fieldset :disabled="busy">
            <DateField
              v-model="batchDate"
              label="Ngày đóng các kỳ đã chọn"
              :latest="now"
            />
            <v-textarea
              v-model.trim="batchNote"
              label="Ghi chú đóng nhiều kỳ"
              maxlength="240"
              rows="2"
            />            <v-checkbox
              :model-value="batchExpense"
              label="Ghi tổng khoản trả vào Thu chi"
              color="primary"
              hide-details
              :loading="financeLoading"
              :disabled="financeLoading"
              @update:model-value="toggleBatchExpense"
            />
            <div v-if="batchExpense" class="installment-finance-link">
              <v-select v-model="financeWalletId" :items="financeWallets" item-title="name" item-value="id" label="Ví chi" density="compact" />
              <v-select v-model="financeCategoryId" :items="financeCategories" item-title="name" item-value="id" label="Danh mục chi" density="compact" />
              <p>Một giao dịch chi duy nhất cho tổng các kỳ đã chọn.</p>
            </div>
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn
                color="primary"
                type="submit"
                :disabled="!batchItems.length || (batchExpense && (!financeWalletId || !financeCategoryId))"
                >Ghi đóng tất cả</v-btn
              ><v-btn @click="batchOpen = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section>
    </v-dialog>
    <v-dialog :model-value="!!financeLinkPayment" max-width="560" class="installment-dialog" attach=".v-application" @update:model-value="value => { if (!value) financeLinkPayment = undefined }">
      <section v-if="financeLinkPayment">
        <h2>Bổ sung kỳ trả góp vào Thu chi</h2>
        <p>{{ detail?.contract.name }} · {{ viDate(financeLinkPayment.paid_on!) }} · {{ money(financeLinkPayment.amount) }}</p>
        <v-select v-model="financeLinkWalletId" :items="financeWallets" item-title="name" item-value="id" label="Ví chi" variant="outlined" />
        <v-select v-model="financeLinkCategoryId" :items="financeCategories" item-title="name" item-value="id" label="Danh mục chi" variant="outlined" />
        <v-alert v-if="error" type="error">{{ error }}</v-alert>
        <div class="actions"><v-btn :disabled="busy" @click="financeLinkPayment = undefined">Hủy</v-btn><v-btn color="primary" :loading="busy" :disabled="busy || !financeLinkWalletId || !financeLinkCategoryId" @click="saveExistingPaymentFinance">Ghi vào Thu chi</v-btn></div>
      </section>
    </v-dialog>
    <v-dialog
      v-model="open"
      class="installment-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Biểu mẫu trả góp"
      ><section>
        <h2>
          {{
            mode === "contract"
              ? selected
                ? "Sửa khoản mua góp"
                : "Thêm khoản mua góp"
              : mode === "pay"
                ? "Ghi đóng kỳ trả góp"
                : "Bỏ tích kỳ trả góp"
          }}
        </h2>
        <p>
          {{ space.name }} ·
          {{
            space.type === "personal" ? "🔒 Chỉ bạn xem" : "🏠 Chia sẻ toàn hộ"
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
                label="Ngày thuộc tháng kỳ đầu"
                v-model="first"
              />
              <p v-else>
                Tháng kỳ đầu {{ monthText(first.slice(0,7)) }}. Lịch tiền giữ nguyên vì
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
                {{ pending ? viDate(dueDate(pending)) : "" }}
              </p>
              <strong class="installment-paid-amount">{{
                pending ? money(pending.amount) : ""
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
                <v-checkbox
                  :model-value="payRecordExpense"
                  label="Ghi khoản chi kỳ này vào Thu chi"
                  :loading="financeLoading"
                  :disabled="busy || financeLoading"
                  color="primary"
                  hide-details
                  @update:model-value="togglePayExpense"
                />
                <div v-if="payRecordExpense" class="installment-finance-link">
                  <v-select v-model="financeWalletId" :items="financeWallets" item-title="name" item-value="id" label="Ví chi" variant="outlined" />
                  <v-select v-model="financeCategoryId" :items="financeCategories" item-title="name" item-value="id" label="Danh mục chi" variant="outlined" />
                  <p>Ghi một khoản chi bằng số tiền và ngày đóng của kỳ này.</p>
                </div>
                <p>
                  Chỉ tạo giao dịch khi bật tùy chọn trên. Ứng dụng không xác minh ngân hàng hay chuyển khoản.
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
                :disabled="(mode === 'contract' && !planPreview) || (mode === 'pay' && (financeLoading || (payRecordExpense && (!financeWalletId || !financeCategoryId))))"
                >{{
                  mode === "contract"
                    ? "Lưu khoản mua góp"
                    : mode === "pay"
                      ? "Xác nhận đã đóng kỳ"
                      : "Xác nhận bỏ tích"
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
  gap: 14px;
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

.installments-module .installment-card {
  padding: 16px;
  display: flex;
  flex-direction: column;
  border-top: 3px solid var(--accent);
}
.installments-module .installment-card.completed {
  border-top-color: #14816d;
}
.installments-module .installment-card.state-ongoing {
  border-top-color: #b7791f;
}
.installments-module .installment-card.state-scheduled {
  border-top-color: #4b78a8;
}
.installments-module .installment-status {
  flex-shrink: 0;
  padding: 4px 9px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
  line-height: 1.35;
}
.installments-module .installment-status.status-ongoing {
  color: #80520d;
  background: #fff0c2;
}
.installments-module .installment-status.status-scheduled {
  color: #315f8b;
  background: #e8f1fb;
}
.installments-module .installment-status.status-completed {
  color: #0d6b59;
  background: #dff2ec;
}
.installment-title {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
  min-width: 0;
}
.installment-title h3 {
  font-size: 16px;
  line-height: 1.35;
  margin: 0;
}
.installment-icon {
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  flex-shrink: 0;
  background: var(--soft);
  border-radius: 8px;
  font-size: 21px;
}
.installment-card-top {
  align-items: flex-start;
  flex-wrap: nowrap;
}
.installment-card-top > span {
  white-space: nowrap;
}
.installment-progress-label {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  font-size: 13px;
  color: var(--muted);
}
.installment-money {
  padding: 10px 0;
  margin: 2px 0;
}
.installment-money span {
  font-size: 13px;
  color: var(--muted);
}
.installment-money strong {
  font-size: clamp(19px, 1.4vw, 24px);
  font-variant-numeric: tabular-nums;
}
.installments-module .installment-contract-total {
  font-size: 13px;
  color: var(--muted);
  margin: 0 0 10px;
}
.installment-month-period {
  border: 1px solid transparent;
  padding: 9px 8px;
}
.installment-month-period p {
  font-size: 13px;
  margin: 6px 0 0;
}
.installment-card.overdue .installment-month-period {
  border-color: var(--accent);
}
.installments-module .installment-no-period {
  padding: 14px;
  background: var(--soft);
  border-radius: 6px;
}
.installment-user-note {
  font-size: 13px;
  border-left: 2px solid var(--line);
  padding-left: 12px;
}
.installment-card > .actions {
  margin-top: auto;
  padding-top: 10px;
}
.installment-management {
  border-top: 1px solid var(--line);
  margin-top: 8px;
  padding-top: 8px;
  color: var(--muted);
  font-size: 13px;
}
.installment-management summary {
  cursor: pointer;
  padding: 6px 0;
}
.installments-list-heading {
  display: flex;
  flex: 1;
  min-width: 0;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin: 0 !important;
}
.installments-list-heading p {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
  white-space: nowrap;
}
.installment-batch-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}
.installment-batch-bar {
  background: var(--soft);
  padding: 16px;
  border: 1px solid var(--accent);
  border-radius: 8px;
}
.installment-batch-bar p {
  margin: 4px 0 0;
  font-size: 13px;
}
.installment-batch-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 8px;
  margin-left: auto;
}
.installment-batch-review {
  max-height: 36dvh;
  overflow: auto;
  margin: 16px 0;
}
.installment-batch-review > div {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  border-bottom: 1px solid var(--line);
  padding: 12px 0;
}
.installment-batch-review p {
  margin: 4px 0;
  font-size: 13px;
}
.installment-finance-link {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--soft);
}
.installment-finance-link p {
  grid-column: 1 / -1;
  margin: 0;
  color: var(--muted);
  font-size: 12px;
}
@media (max-width: 599px) {
  .installment-finance-link { grid-template-columns: 1fr; }
  .installments-summary {
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }
  .installments-summary section {
    padding: 14px;
    gap: 8px;
  }
  .installments-summary strong {
    font-size: 19px;
  }
  .installments-summary small {
    font-size: 11px;
  }
  .installments-hero {
    gap: 12px;
  }
  .installments-hero > span {
    font-size: 32px;
  }
  .installments-module .installment-card {
    padding: 14px;
  }
  .installment-batch-review > div {
    align-items: flex-start;
    flex-direction: column;
    gap: 4px;
  }
}
/* Keep installment summaries compact in both RecordView modes. */
.installments-module .installment-records .installments-grid {
  align-items: start;
}
.installments-module .installment-records .installments-grid > .installment-card {
  gap: 12px;
  padding: 16px;
  border: 1px solid var(--line);
}
.installments-module .installment-records .installments-grid > .installment-card.overdue {
  border-color: var(--line);
  border-left-width: 1px;
}
.installments-module .installment-records .installment-card .record-body {
  gap: 6px;
  line-height: 1.45;
}
.installments-module .installment-records .installment-card-top {
  flex-wrap: wrap;
  align-items: center;
}
.installments-module .installment-records .installment-status.status-ongoing {
  color: #80520d;
  background: #fff0c2;
}
.installments-module .installment-records .installment-status.status-completed {
  color: #0d6b59;
  background: #dff2ec;
}
.installments-module .installment-records .installment-status.status-scheduled {
  color: #315f8b;
  background: #e8f1fb;
}
.installments-module .installment-records .installment-title {
  gap: 8px;
}
.installments-module .installment-records .installment-icon {
  width: 32px;
  height: 32px;
  font-size: 18px;
}
.installments-module .installment-records .installment-money {
  display: block;
  padding: 5px 0 0;
  margin: 0;
}
.installments-module .installment-records .installment-money > div {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 8px;
}
.installments-module .installment-records .installment-money strong {
  font-size: 20px;
  white-space: nowrap;
}
.installments-module .installment-records .installment-contract-total {
  margin: 0 0 4px;
  font-size: 12px;
}
.installments-module .installment-records .installment-month-period {
  padding: 4px 6px;
  gap: 6px;
  border: 0;
}
.installments-module .installment-records .installment-month-period p {
  margin: 3px 0 0;
  font-size: 12px;
}
.installments-module .installment-records .installment-no-period {
  padding: 6px 0;
  background: transparent;
  font-size: 12px;
}
.installments-module .installment-records .installment-overdue-note {
  color: rgb(var(--v-theme-error));
  font-size: 12px;
}
.installments-module .installment-records .record-actions {
  display: flex;
  flex-flow: row wrap;
  align-items: center;
  justify-content: space-between;
  margin: 0;
  padding: 6px 0 0;
  gap: 4px;
}
.installments-module .installment-records .installment-management {
  margin: 0;
  padding: 0;
  border: 0;
}
.installments-module .installment-records .installment-management summary {
  padding: 10px 6px;
}
.installments-module .installment-records .installment-management[open] {
  flex-basis: 100%;
}
.installments-module .installment-records.record-view-list .installment-card {
  grid-template-columns: minmax(180px, 1fr) minmax(260px, 1.4fr) auto;
  align-items: center;
  border-top: 0;
  border-radius: 0;
}
.installments-module .installment-records.record-view-list .record-actions {
  padding: 0 0 0 12px;
  border-top: 0;
  border-left: 1px solid var(--line);
}
@media (max-width: 1100px) {
  .installments-module .installment-records.record-view-list .installment-card {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr);
  }
  .installments-module .installment-records.record-view-list .record-actions {
    grid-column: 1 / -1;
    padding: 4px 0 0;
    border-left: 0;
  }
}
@media (max-width: 599px) {
  .installment-batch-bar > div:first-child {
    flex-basis: 100%;
  }
  .installment-batch-actions {
    width: 100%;
    margin-left: 0;
    justify-content: flex-start;
  }
  .installments-module .installment-records.record-view-list .installment-card {
    grid-template-columns: minmax(0, 1fr);
    padding: 12px;
    gap: 8px;
  }
  .installments-module .installment-records.record-view-list .record-body {
    grid-column: 1;
  }
}
</style>

<style>
.installments-module .installment-topbar { display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 10px; }
.installments-module .installment-topbar .v-btn { min-height:44px;font-size:13px; }
.installments-module .installment-overview { border:1px solid var(--line);border-radius:13px;background:var(--card);margin-bottom:12px;overflow:hidden; }
.installment-overview-toggle { display:flex;align-items:center;justify-content:space-between;gap:12px;width:100%;padding:13px 15px;text-align:left;color:var(--ink);min-height:60px; }
.installment-overview-toggle>span { display:grid;gap:4px;min-width:0; }.installment-overview-toggle strong { font-size:13px; }.installment-overview-toggle small { font-size:12px;color:var(--accent);font-weight:600; }
.installment-overview-body { padding:0 12px 12px; }
.installments-module .installments-summary { display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0; }
.installments-module .installments-summary>section { display:grid;gap:6px;padding:12px;margin:0;border:0;background:var(--shade);border-radius:9px;box-shadow:none;min-width:0; }
.installments-module .installments-summary span { font-size:11px;color:var(--muted); }.installments-module .installments-summary strong { font-size:16px;overflow-wrap:anywhere;margin:0; }
.installment-undated { display:block;margin-top:9px;color:var(--muted);font-size:11px;line-height:1.5; }
.installments-module .installment-filters .installment-filter-fields { display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;width:100%;min-width:0; }
.installments-module .installment-filter-actions { grid-column:1/-1;display:flex;align-items:center;justify-content:flex-end;gap:8px; }
.installments-module .installment-filters .v-input { min-width:0; }.installments-module .installment-filters .utility-toolbar { margin:0; }
.installment-overview-toggle .v-icon,.installment-topbar .v-icon,.installment-history-toggle .v-icon { transition:transform .18s ease; }.installment-rotated { transform:rotate(180deg); }
.installment-schedule-dialog.v-dialog>.v-overlay__content>section { padding:18px; }
.installment-detail-header { display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid var(--line);padding-bottom:12px;margin-bottom:12px; }
.installment-detail-header>div { min-width:0; }.installment-detail-header h2 { margin:3px 0 0;font-size:18px;line-height:1.4;overflow-wrap:anywhere; }.installment-detail-header small { color:var(--muted);font-size:11px; }
.installment-detail-summary { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:12px;background:var(--soft);border-radius:12px;margin-bottom:12px; }
.installment-detail-summary>div:not(.v-progress-linear) { display:grid;gap:5px;min-width:0; }.installment-detail-summary small { font-size:11px;color:var(--muted); }.installment-detail-summary strong { font-size:17px;overflow-wrap:anywhere;color:var(--accent); }.installment-detail-summary>.v-progress-linear,.installment-detail-total { grid-column:1/-1; }
.installment-schedule-dialog .installment-timeline { display:grid;gap:7px;margin-top:10px; }
.installment-schedule-dialog .history-controls { margin:4px 0 6px; }.installment-schedule-dialog .history-controls .utility-toolbar form { display:grid;grid-template-columns:minmax(0,1fr) 44px;gap:8px; }.installment-schedule-dialog .history-controls .utility-toolbar form>.v-select { grid-column:1/-1; }.installment-schedule-dialog .history-controls .utility-toolbar form>.v-text-field:first-child { grid-column:auto; }
.installment-schedule-dialog .history-controls-pages { font-size:11px; }.installment-schedule-dialog .history-controls-pages .v-btn { padding:0;min-width:36px; }
.installment-history-toggle { display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;font-size:13px;font-weight:600;text-align:left;min-height:48px;padding:10px 0;border-bottom:1px solid var(--line);margin-top:12px;color:var(--ink); }
.installment-schedule-dialog .installment-detail-close { justify-content:flex-end;margin-top:12px; }
@media(max-width:959px) {
 .installments-module .installment-filters .installment-filter-fields { grid-template-columns:repeat(2,minmax(0,1fr)); }.installments-module .installment-filters .installment-filter-fields>.v-text-field:not(.v-select) { grid-column:1/-1; }
 .installments-module .installments-summary { grid-template-columns:repeat(2,minmax(0,1fr));gap:6px; }.installments-module .installments-summary>section { padding:10px; }.installments-module .installments-summary strong { font-size:15px; }
 .installment-schedule-dialog.v-dialog>.v-overlay__content>section { padding:13px; }.installment-detail-header h2 { font-size:16px; }.installment-detail-summary strong { font-size:15px; }
 .installment-schedule-dialog> .v-overlay__content>section>.actions .v-btn { font-size:12px;min-height:44px; }
}
@media(prefers-reduced-motion:reduce) { .installment-overview-toggle .v-icon,.installment-topbar .v-icon,.installment-history-toggle .v-icon { transition:none; } }
</style>

<style>
.installment-schedule-dialog .installment-schedule-item { display:grid;grid-template-columns:40px minmax(0,1fr);gap:8px;align-items:start;min-width:0;padding:12px 10px;margin:0;border:1px solid var(--line);border-radius:11px;background:var(--card); }
.installment-schedule-dialog .installment-schedule-item.is-paid { background:var(--soft);border-color:transparent; }
.installment-schedule-dialog .installment-schedule-item.is-selected { border-color:var(--accent); }
.installment-schedule-dialog .schedule-item-check { grid-column:1;grid-row:1;display:flex;align-items:center;justify-content:center;width:40px;min-width:0;min-height:44px; }
.installment-schedule-dialog .schedule-item-check>.v-selection-control { flex:0 0 auto;min-width:0;margin:0; }
.installment-schedule-dialog .schedule-item-body { grid-column:2;grid-row:1;display:grid;gap:5px;min-width:0; }
.installment-schedule-dialog .schedule-item-heading { display:flex;align-items:baseline;justify-content:space-between;flex-wrap:wrap;gap:4px 10px;min-width:0; }
.installment-schedule-dialog .schedule-item-heading>strong { font-size:13px;line-height:1.5;margin:0; }
.installment-schedule-dialog .schedule-item-heading>.schedule-item-amount { margin-left:auto;white-space:nowrap;font-variant-numeric:tabular-nums; }
.installment-schedule-dialog .schedule-item-dates { display:flex;flex-wrap:wrap;gap:2px 12px;min-width:0;font-size:11px;line-height:1.5;color:var(--muted); }
.installment-schedule-dialog .schedule-item-dates>span { white-space:nowrap; }
.installment-schedule-dialog .schedule-item-status { margin:0;font-size:11px;line-height:1.5;color:var(--muted);overflow-wrap:anywhere; }
@media(max-width:599px) {
 .installment-schedule-dialog .installment-schedule-item { grid-template-columns:36px minmax(0,1fr);padding:10px 8px;gap:6px; }
 .installment-schedule-dialog .schedule-item-check { width:36px; }
 .installment-schedule-dialog .schedule-item-heading>strong { font-size:12px; }
}
</style>
