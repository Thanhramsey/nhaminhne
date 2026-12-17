<script setup lang="ts">
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { ref, computed, onUnmounted } from "vue";
import {
  VDialog,
  VTextarea,
  VCheckboxBtn,
  VProgressLinear,
} from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { money } from "../finance/ledger";
import RecordLifecycle from "../finance/RecordLifecycle.vue";
type Period = {
  id: number;
  sequence: number;
  due_on: string;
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
  request = ref("");
const detailOpen = ref(false),
  detail = ref<Detail>();
const batchMode = ref(false),
  batchOpen = ref(false),
  batchItems = ref<{ contract: Contract; period: Period }[]>([]);
const batchDate = ref(today()),
  batchNote = ref(""),
  batchRequest = ref("");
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
  error.value = "";
  batchOpen.value = true;
}
function saveBatch() {
  run(async () => {
    const count = batchItems.value.length;
    await api.post(
      root + "/payments/batch",
      {
        request_id: batchRequest.value,
        paid_on: batchDate.value,
        note: batchNote.value,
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
    await refresh();
    notice.value = "Đã ghi đóng " + count + " kỳ. Ví thu chi không thay đổi.";
  });
}
const visibleNote = (s: string | null) =>
  s
    ?.replace(
      "Nhập theo sheet người dùng cung cấp. Hạn ngày 21. Làm tròn VND nguyên, điều chỉnh kỳ cuối; giữ ô đã tích, chưa rõ ngày đóng.",
      "",
    )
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
    params: { month: monthKey.value },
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
}
async function fetchDetail(id: number, page = 1) {
  const { data } = await api.get(root + "/" + id, { params: { page }, signal });
  if (!data.enabled) {
    disabled();
    return;
  }
  detail.value = data;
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
  error.value = "";
  open.value = true;
}
async function show(r: Contract, page = 1) {
  await run(async () => {
    await fetchDetail(r.id, page);
    if (detail.value) detailOpen.value = true;
  });
}
function save() {
  run(async () => {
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
        },
        { signal },
      );
    }
    open.value = false;
    await refresh();
    notice.value =
      mode.value === "undo"
        ? "Đã bỏ tích, vẫn giữ dấu trong lịch sử."
        : "Đã lưu ghi chép trả góp. Ví thu chi không thay đổi.";
  });
}
function remove(r: Contract) {
  if (!confirm("Xóa khoản trả góp chưa có lịch sử này?")) return;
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
    <p role="status">{{ busy ? "Đang cập nhật trả góp…" : notice }}</p>
    <section v-if="enabled === false">
      <h3>Sổ thu chi đang tắt</h3>
      <p>
        Chủ sổ cần chủ động bật thu chi trước. Khoản cá nhân chỉ bạn xem; khoản
        của hộ chia sẻ trong hộ.
      </p>
      <v-btn color="primary" @click="$emit('finance')">Mở sổ thu chi</v-btn>
    </section>
    <template v-if="enabled">
      <section class="utility-controls-panel">
        <UtilityToolbar
          ><div class="utility-toolbar-fields">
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
          </div></UtilityToolbar
        >
        <UtilityHelp><p>
          {{ space.type === "personal" ? "🔒 Riêng tư" : "🏠 Chia sẻ toàn hộ" }}
          · Theo dõi thủ công, không đối soát ngân hàng hoặc thay số dư ví. Chỉ
          tích khi bạn đã đóng đủ kỳ.
        </p></UtilityHelp>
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
      <section class="utility-controls-panel">
        <UtilityToolbar
          ><div class="utility-toolbar-fields">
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
          </div></UtilityToolbar
        >
      </section>
      <div class="installments-list-heading">
        <p>{{ filtered.length }} / {{ rows.length }} khoản phù hợp</p>
        <div class="actions" v-if="space.role !== 'viewer'">
          <v-btn
            :disabled="busy"
            variant="tonal"
            color="primary"
            @click="toggleBatch"
            >{{ batchMode ? "Kết thúc chọn nhiều" : "Chọn nhiều kỳ" }}</v-btn
          >
          <v-btn v-if="batchMode" :disabled="busy" @click="selectMonth"
            >Chọn tất cả kỳ tháng này</v-btn
          >
        </div>
      </div>
      <div v-if="batchMode" class="installment-batch-bar">
        <div>
          <strong
            >Đã chọn {{ batchItems.length }} kỳ ·
            {{ money(batchTotal) }}</strong
          >
          <p>Chọn các kỳ đã đóng đủ rồi xác nhận ngày đóng một lần.</p>
        </div>
        <v-btn
          color="primary"
          :disabled="busy || !batchItems.length"
          @click="prepareBatch"
          >Xác nhận các kỳ đã chọn</v-btn
        >
        <v-btn :disabled="busy" @click="batchItems = []">Bỏ chọn</v-btn>
      </div>
      <p v-if="!busy && !filtered.length">
        Chưa có khoản phù hợp. Thêm khoản mua góp bằng thông tin hợp đồng bạn
        muốn theo dõi.
      </p>
      <RecordView preference="installments">
        <div data-records class="installments-grid">
          <section
            class="installment-card"
            :class="{ completed: r.state === 'completed', overdue: r.overdue }"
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
                <span>{{ labels[r.state] }}</span>
              </div>
            </div>

            <div class="record-body">
              <p v-if="r.provider">{{ r.provider }}</p>
              <p v-if="r.closed">🔒 Hồ sơ đã đóng</p>
              <p class="installment-progress-label">
                <span>{{ r.paid_count }} / {{ r.terms }} kỳ đã ghi đóng</span
                ><strong>{{ percentage(r) }}%</strong>
              </p>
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
              <p class="installment-contract-total">
                Tổng hợp đồng {{ money(r.total)
                }}<span v-if="r.principal !== r.total">
                  · Gốc {{ money(r.principal) }}</span
                >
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
                    viDate(r.month_period.due_on) +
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
                    >Kỳ {{ r.month_period.sequence }} ·
                    {{ money(r.month_period.amount) }}</strong
                  >
                  <p>
                    Hạn {{ viDate(r.month_period.due_on)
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
              <p v-else class="installment-no-period">
                Không có kỳ trả góp trong tháng {{ monthLabel }}.
              </p>
              <p v-if="r.next_due_on">
                {{
                  r.overdue
                    ? "⏰ Kỳ chưa đóng đã quá hạn"
                    : "📅 Kỳ chưa đóng gần nhất"
                }}: {{ viDate(r.next_due_on) }} · {{ money(r.next_amount!) }}
              </p>
              <p v-if="visibleNote(r.note)" class="installment-user-note">
                {{ visibleNote(r.note) }}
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
              <details
                v-if="space.role === 'owner'"
                class="installment-management"
              >
                <summary>Quản lý hồ sơ</summary>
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
              </details>
            </div>
          </section>
        </div>
      </RecordView>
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
        <div v-if="canWrite(detail.contract)" class="actions">
          <v-btn :disabled="busy" @click="toggleBatch">{{
            batchMode ? "Kết thúc chọn nhiều" : "Chọn nhiều kỳ trong lịch"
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
          <div
            v-for="p in detail.periods"
            :key="p.id"
            class="installment-period-row"
          >
            <v-checkbox-btn
              :model-value="!!p.payment_id || batchHas(p.id)"
              :disabled="
                busy ||
                !canWrite(detail.contract) ||
                (batchMode && !!p.payment_id)
              "
              :aria-label="
                (batchMode ? 'Chọn kỳ ' : 'Đã đóng kỳ ') +
                viDate(p.due_on) +
                ' · ' +
                detail.contract.name
              "
              @update:model-value="
                batchMode
                  ? choose(detail.contract, p)
                  : tick(detail.contract, p)
              "
            />
            <div>
              <strong>Kỳ {{ p.sequence }} · {{ viDate(p.due_on) }}</strong>
              <p>
                {{
                  p.payment_id
                    ? p.paid_on
                      ? "Đã ghi đóng " + viDate(p.paid_on)
                      : "Đã đóng, chưa rõ ngày thực đóng"
                    : p.due_on < now
                      ? "Chưa đóng · quá hạn"
                      : "Chưa đóng"
                }}{{ p.payment_note ? " · " + p.payment_note : "" }}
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
            {{ h.voided_at ? "Đã bỏ tích" : "Đã tích đóng" }}</strong
          >
          <p>
            Ngày đóng
            {{ h.paid_on ? viDate(h.paid_on) : "chưa xác định (lịch sử nhập)"
            }}{{ h.note ? " · " + h.note : "" }}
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
                Kỳ {{ x.period.sequence }} · Hạn {{ viDate(x.period.due_on) }}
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
            />
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn
                color="primary"
                type="submit"
                :disabled="!batchItems.length"
                >Ghi đóng tất cả</v-btn
              ><v-btn @click="batchOpen = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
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
                {{ pending ? viDate(pending.due_on) : "" }}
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
.installment-dialog input[type="checkbox"] {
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

.installments-module .installment-card {
  padding: 22px;
  display: flex;
  flex-direction: column;
  border-top: 3px solid var(--accent);
}
.installments-module .installment-card.completed {
  border-top-color: var(--muted);
}
.installment-title {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
  min-width: 0;
}
.installment-title h3 {
  font-size: 18px;
  line-height: 1.5;
  margin: 0;
}
.installment-icon {
  display: grid;
  place-items: center;
  width: 44px;
  height: 44px;
  flex-shrink: 0;
  background: var(--soft);
  border-radius: 8px;
  font-size: 24px;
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
  padding: 16px 0;
  margin: 4px 0;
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
  margin: 0 0 16px;
}
.installment-month-period {
  border: 1px solid transparent;
  padding: 12px 8px;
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
  padding-top: 16px;
}
.installment-management {
  border-top: 1px solid var(--line);
  margin-top: 12px;
  padding-top: 12px;
  color: var(--muted);
  font-size: 13px;
}
.installment-management summary {
  cursor: pointer;
  padding: 6px 0;
}
.installments-list-heading,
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
@media (max-width: 599px) {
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
    padding: 18px;
  }
  .installment-batch-review > div {
    align-items: flex-start;
    flex-direction: column;
    gap: 4px;
  }
}
</style>
