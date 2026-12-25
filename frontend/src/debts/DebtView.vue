<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import * as compactIcons from '../shared/compactIcons'

import HistoryControls from "../shared/HistoryControls.vue"
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import RecordLifecycle from "../finance/RecordLifecycle.vue";
import { ref, onUnmounted } from "vue";
import { VDialog, VTextarea } from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { money } from "../finance/ledger";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
type Debt = {
  closed: boolean;
  id: number;
  version: number;
  counterparty: string;
  direction: string;
  principal: string;
  started_on: string;
  due_on: string | null;
  note: string | null;
  paid: string;
  remaining: string;
  payment_count: number;
  overdue: boolean;
};
type Payment = {
  id: number;
  amount: string;
  paid_on: string;
  note: string | null;
  voided_at: string | null;
};
defineEmits<{ finance: [] }>();
const account = useAccount(),
  rows = ref<Debt[]>([]),
  enabled = ref<boolean>(),
  busy = ref(false),
  error = ref(""),
  notice = ref(""),
  q = ref(""),
  page = ref(1),
  last = ref(1);
const open = ref(false),
  mode = ref<"debt" | "pay">("debt"),
  selected = ref<Debt>(),
  counterparty = ref(""),
  direction = ref("lend"),
  principal = ref(""),
  started = ref(today()),
  dated = ref(false),
  due = ref(today()),
  note = ref(""),
  amount = ref(""),
  paidOn = ref(today()),
  request = ref("");
const historyQuery = ref("")
const historyCount = ref(0)
const historyOpen = ref(false),
  historyDebt = ref<Debt>(),
  payments = ref<Payment[]>([]),
  historyPage = ref(1),
  historyLast = ref(1),
  historyVersion = ref(0);
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
function disable() {
  enabled.value = false;
  rows.value = [];
  payments.value = [];
  open.value = historyOpen.value = false;
}
async function fetch(n = 1) {
  const { data } = await api.get("/debts", {
    params: { q: q.value || undefined, page: n },
    signal,
  });
  if (!data.enabled) {
    disable();
    return;
  }
  enabled.value = true;
  rows.value = data.items;
  page.value = n;
  last.value = data.last_page;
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
      rows.value = [];
      payments.value = [];
      open.value = historyOpen.value = false;
    }
    error.value =
      code === 409
        ? "Dữ liệu đã thay đổi, yêu cầu trùng hoặc sổ đang tắt. Làm mới và kiểm tra lịch sử trước khi ghi lại."
        : code === 422
          ? "Kiểm tra số tiền nguyên, ngày và số còn lại. Không đổi tiền gốc/chiều vay/ngày bắt đầu khi đã có lịch sử."
          : "Không cập nhật được sổ nợ. Kiểm tra kết nối và lịch sử trước khi ghi lại.";
  } finally {
    busy.value = false;
  }
}
function load(n = 1) {
  run(() => fetch(n));
}
function edit(r?: Debt) {
  selected.value = r;
  mode.value = "debt";
  counterparty.value = r?.counterparty ?? "";
  direction.value = r?.direction ?? "lend";
  principal.value = r?.principal ?? "";
  started.value = r?.started_on ?? today();
  dated.value = !!r?.due_on;
  due.value = r?.due_on ?? today();
  note.value = r?.note ?? "";
  error.value = "";
  open.value = true;
}
function pay(r: Debt) {
  selected.value = r;
  mode.value = "pay";
  amount.value = "";
  paidOn.value = today();
  request.value = crypto.randomUUID();
  note.value = "";
  error.value = "";
  open.value = true;
}
function save() {
  run(async () => {
    if (mode.value === "debt") {
      await api.request({
        method: selected.value ? "put" : "post",
        url: "/debts" + (selected.value ? "/" + selected.value.id : ""),
        data: {
          counterparty: counterparty.value,
          direction: direction.value,
          principal: principal.value,
          started_on: started.value,
          due_on: dated.value ? due.value : null,
          note: note.value,
          version: selected.value?.version,
        },
        signal,
      });
    } else {
      await api.post(
        "/debts/" + selected.value!.id + "/payments",
        {
          amount: amount.value,
          paid_on: paidOn.value,
          note: note.value,
          request_id: request.value,
          version: selected.value!.version,
        },
        { signal },
      );
    }
    open.value = false;
    await fetch();
    notice.value = "Đã lưu ghi chép. Ví thu chi không thay đổi.";
  });
}
async function remove(r: Debt) {
  if (!await ask('Xóa', "Xóa khoản nợ chưa có lịch sử?")) return;
  run(async () => {
    await api.delete("/debts/" + r.id, {
      data: { version: r.version },
      signal,
    });
    await fetch();
  });
}
async function fetchHistory(r: Debt, n = 1) {
  const { data } = await api.get("/debts/" + r.id + "/payments", {
    params: { page: n, q: historyQuery.value || undefined },
    signal,
  });
  if (!data.enabled) {
    disable();
    return;
  }
  historyDebt.value = r;
  payments.value = data.items;
  historyPage.value = n;
  historyLast.value = data.last_page;
  historyCount.value = data.count;
  historyVersion.value = data.version;
  historyOpen.value = true;
}
function history(r: Debt, n = 1) {
  if (!historyOpen.value || historyDebt.value?.id !== r.id) historyQuery.value = "";
  run(() => fetchHistory(r, n));
}
async function voidPayment(p: Payment) {
  if (
    !await ask('Xác nhận hủy',
      "Hủy khoản trả ghi nhầm? Giữ dấu hủy trong lịch sử và tính lại số còn lại.",
    )
  )
    return;
  run(async () => {
    await api.delete("/debts/" + historyDebt.value!.id + "/payments/" + p.id, {
      data: { version: historyVersion.value },
      signal,
    });
    await fetchHistory(historyDebt.value!, historyPage.value);
    await fetch();
    historyDebt.value = rows.value.find((r) => r.id === historyDebt.value?.id) ?? historyDebt.value;
    notice.value = "Đã hủy khoản trả.";
  });
}
load();
</script>
<template>
  <div class="debt-module utility-compact">
    <section class="debt-hero">
      <span aria-hidden="true">📓</span>
      <div>
        <h2>Sổ nợ riêng</h2>
        <p>
          {{ account.profile?.user.name }} · Theo dõi khoản cho vay và đi vay
          của bạn.
        </p>
      </div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p role="status">{{ busy ? "Đang cập nhật…" : notice }}</p>
    <section v-if="enabled === false">
      <h3>Sổ cá nhân đang tắt</h3>
      <p>Chủ động bật thu chi cá nhân trước khi dùng sổ nợ riêng.</p>
      <v-btn color="primary" @click="$emit('finance')"
        >Mở thu chi cá nhân</v-btn
      >
    </section>
    <template v-if="enabled">
      <section class="utility-controls-panel">
        <UtilityToolbar
          ><form class="debt-filter" @submit.prevent="load()">
            <v-text-field
              label="Tìm người ghi nợ"
              v-model.trim="q"
              maxlength="100"
              hide-details
            /><CompactAction type="submit" :disabled="busy" label="Tìm khoản nợ" :icon="compactIcons.mdiMagnify" />
          </form>
          <div class="actions">
            <v-btn color="primary" :disabled="busy" @click="edit()"
              >Thêm khoản nợ</v-btn
            ><CompactAction :disabled="busy" @click="load()" label="Làm mới" :icon="compactIcons.mdiRefresh" />
          </div></UtilityToolbar
        >
        <UtilityHelp><p>
          🔒 Chỉ bạn xem. Đây là ghi chép thủ công, không xác nhận thanh toán,
          không nhắc đòi nợ và không thay số dư ví.
        </p></UtilityHelp>
      </section>
      <p v-if="!busy && !rows.length">Chưa có khoản nợ phù hợp.</p>
      <RecordView preference="debts">
        <div data-records class="debt-grid">
          <section class="debt-card" v-for="r in rows" :key="r.id">
            <div class="record-body">
              <p>
                {{ r.direction === "lend" ? "↗ Bạn cho vay" : "↙ Bạn đi vay" }}
              </p>
              <h3>{{ r.counterparty }}</h3>
              <p>Còn lại</p>
              <strong class="debt-remaining">{{ money(r.remaining) }}</strong>
              <p>Gốc {{ money(r.principal) }} · Đã trả {{ money(r.paid) }}</p>
              <p>
                {{
                  BigInt(r.remaining) === 0n
                    ? "✅ Đã trả đủ"
                    : r.overdue
                      ? "⏰ Đã qua ngày hẹn trả"
                      : "Đang theo dõi"
                }}
              </p>
              <p>
                Bắt đầu {{ viDate(r.started_on)
                }}{{ r.due_on ? " · Hẹn trả " + viDate(r.due_on) : "" }}
              </p>
              <p v-if="r.note">{{ r.note }}</p>
            </div>

            <div class="record-actions">
              <div class="actions">
                <v-btn
                  v-if="BigInt(r.remaining) > 0n && !r.closed"
                  color="primary"
                  variant="tonal"
                  :disabled="busy"
                  @click="pay(r)"
                  >Ghi khoản trả</v-btn
                ><v-btn :disabled="busy" @click="history(r)">Lịch sử trả</v-btn
                ><v-btn
                  variant="text"
                  :disabled="busy"
                  @click="edit(r)"
                  v-if="!r.closed"
                  >Sửa khoản nợ</v-btn
                ><v-btn
                  v-if="!r.payment_count && !r.closed"
                  color="error"
                  variant="text"
                  :disabled="busy"
                  @click="remove(r)"
                  >Xóa khoản nợ</v-btn
                >
              </div>
              <RecordLifecycle
                root="/debts"
                :id="r.id"
                :version="r.version"
                :name="r.counterparty"
                :closed="!!r.closed"
                :disabled="busy"
                @refresh="load()"
              />
            </div>
          </section>
        </div>
      </RecordView>
      <div v-if="last > 1" class="actions">
        <v-btn :disabled="busy || page === 1" @click="load(page - 1)"
          >Trước</v-btn
        >{{ page }}/{{ last
        }}<v-btn :disabled="busy || page === last" @click="load(page + 1)"
          >Sau</v-btn
        >
      </div>
    </template>
    <v-dialog
      v-model="open"
      class="debt-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Biểu mẫu sổ nợ"
      ><section>
        <h2>
          {{
            mode === "pay"
              ? "Ghi khoản trả"
              : selected
                ? "Sửa khoản nợ"
                : "Thêm khoản nợ"
          }}
        </h2>
        <p>🔒 Riêng tư · {{ account.profile?.user.name }}</p>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <template v-if="mode === 'debt'">
              <v-text-field
                label="Tên người ghi nợ"
                v-model.trim="counterparty"
                required
                maxlength="100"
              />
              <v-select
                label="Chiều vay"
                v-model="direction"
                :disabled="!!selected?.payment_count"
                :items="[
                  { title: 'Tôi cho vay', value: 'lend' },
                  { title: 'Tôi đi vay', value: 'borrow' },
                ]"
              />
              <v-text-field
                label="Tiền gốc (đồng)"
                v-model="principal"
                inputmode="numeric"
                pattern="[1-9][0-9]{0,11}"
                maxlength="12"
                required
                :readonly="!!selected?.payment_count"
              />
              <DateField
                v-if="!selected?.payment_count"
                label="Ngày bắt đầu"
                v-model="started"
              />
              <p v-else>
                Ngày bắt đầu {{ viDate(started) }}. Giữ nguyên gốc, chiều vay và
                ngày khi đã có lịch sử.
              </p>
              <label
                ><input type="checkbox" v-model="dated" /> Có ngày hẹn
                trả</label
              ><DateField
                v-if="dated"
                label="Ngày hẹn trả"
                v-model="due"
                :earliest="started"
              /> </template
            ><template v-else
              ><p>
                {{ selected?.counterparty }} · Còn
                {{ selected ? money(selected.remaining) : "" }}
              </p>
              <v-text-field
                label="Số tiền trả (đồng)"
                v-model="amount"
                inputmode="numeric"
                pattern="[1-9][0-9]{0,11}"
                maxlength="12"
                required /><DateField
                label="Ngày trả"
                v-model="paidOn"
                :earliest="selected?.started_on"
            /></template>
            <v-textarea
              label="Ghi chú sổ nợ"
              v-model.trim="note"
              maxlength="240"
              rows="2"
            /><v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn type="submit" color="primary">{{
                mode === "pay" ? "Lưu khoản trả" : "Lưu khoản nợ"
              }}</v-btn><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section></v-dialog
    >
    <v-dialog
      v-model="historyOpen"
      class="debt-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Lịch sử sổ nợ"
      ><section>
        <h2>Lịch sử · {{ historyDebt?.counterparty }}</h2>
        <div v-if="historyDebt && !historyDebt.closed && Number(historyDebt.remaining) > 0" class="history-top-actions"><v-btn color="primary" :disabled="busy" @click="pay(historyDebt); historyOpen = false">Ghi khoản trả</v-btn></div>
        <HistoryControls v-model:query="historyQuery" :page="historyPage" :last="historyLast" :count="historyCount" :busy="busy" label="Tìm ghi chú khoản trả" @search="history(historyDebt!)" @page="history(historyDebt!, $event)" />
        <p v-if="!payments.length">Chưa ghi khoản trả.</p>
        <article class="debt-payment compact-history-row" v-for="p in payments" :key="p.id">
          <strong
            >{{ money(p.amount) }} ·
            {{ p.voided_at ? "Đã hủy" : "Đã ghi trả" }}</strong
          >
          <p>{{ viDate(p.paid_on) }}{{ p.note ? " · " + p.note : "" }}</p>
          <v-btn
            v-if="!p.voided_at && !historyDebt?.closed"
            variant="text"
            color="error"
            :disabled="busy"
            @click="voidPayment(p)"
            >Hủy khoản trả</v-btn
          >
        </article>
        <div class="actions">
          <v-btn
            :disabled="busy || historyPage === 1"
            @click="history(historyDebt!, historyPage - 1)"
            >Trước</v-btn
          >{{ historyPage }}/{{ historyLast
          }}<v-btn
            :disabled="busy || historyPage === historyLast"
            @click="history(historyDebt!, historyPage + 1)"
            >Sau</v-btn
          ><v-btn :disabled="busy" @click="historyOpen = false"
            >Đóng lịch sử</v-btn
          >
        </div>
        <v-alert v-if="error" type="error">{{ error }}</v-alert>
      </section></v-dialog
    >
  </div>
</template>
<style>
.debt-hero {
  display: flex;
  align-items: center;
  gap: 20px;
  background: var(--soft);
}
.debt-hero > span {
  font-size: 48px;
}
.debt-module p {
  margin: 12px 0;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}
.debt-grid {
  display: grid;
  gap: 20px;
  grid-template-columns: repeat(auto-fit, minmax(min(340px, 100%), 1fr));
}
.debt-card {
  margin: 0;
  min-width: 0;
}
.debt-remaining {
  font-size: clamp(24px, 3vw, 34px);
  color: var(--accent);
  overflow-wrap: anywhere;
}
.debt-filter {
  display: grid;
  gap: 12px;
  align-items: center;
  grid-template-columns: minmax(0, 1fr);
}
.debt-dialog.v-dialog > .v-overlay__content {
  width: min(960px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.debt-dialog section {
  margin: 0;
  overflow: auto;
}
.debt-dialog fieldset {
  display: grid;
  gap: 14px;
  border: 0;
  min-width: 0;
}
.debt-dialog input[type="checkbox"] {
  width: 20px;
  height: 20px;
  vertical-align: middle;
  margin-right: 8px;
}
.debt-payment {
  padding: 16px 0;
  border-bottom: 1px solid var(--line);
}
@media (min-width: 600px) {
  .debt-filter {
    grid-template-columns: minmax(0, 1fr) auto;
  }
}
</style>
