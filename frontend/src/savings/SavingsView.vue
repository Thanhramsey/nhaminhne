<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import * as compactIcons from '../shared/compactIcons'

import HistoryControls from "../shared/HistoryControls.vue"
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { mdiMagnify, mdiPlus, mdiRefresh } from '@mdi/js';
import { ref, onUnmounted } from "vue";
import { VDialog, VTextarea, VProgressLinear } from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { money } from "../finance/ledger";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
type Goal = {
  closed: boolean;
  id: number;
  created_by: number;
  version: number;
  name: string;
  target: string;
  balance: string;
  target_on: string | null;
  note: string | null;
  entry_count: number;
};
type Entry = {
  id: number;
  kind: "deposit" | "withdraw";
  amount: string;
  occurred_on: string;
  note: string | null;
};
defineEmits<{ finance: [] }>();
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id;
const root = "/savings/" + space.type + "/" + space.id;
const rows = ref<Goal[]>([]),
  enabled = ref<boolean>(),
  count = ref(0),
  page = ref(1),
  last = ref(1),
  busy = ref(false),
  error = ref(""),
  notice = ref(""),
  q = ref("");
const open = ref(false),
  mode = ref<"goal" | "entry">("goal"),
  selected = ref<Goal>(),
  name = ref(""),
  target = ref(""),
  dated = ref(false),
  date = ref(today()),
  note = ref(""),
  kind = ref("deposit"),
  amount = ref(""),
  request = ref("");
const historyQuery = ref("")
const historyCount = ref(0)
const historyOpen = ref(false),
  historyGoal = ref<Goal>(),
  entries = ref<Entry[]>([]),
  historyPage = ref(1),
  historyLast = ref(1);
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
const canManage = (r: Goal) =>
  space.role === "owner" || (space.role === "member" && r.created_by === user);
const ratio = (r: Goal) =>
  Math.min(100, Number((BigInt(r.balance) * 100n) / BigInt(r.target)));
const preview = (value: string) =>
  /^[0-9]{1,12}$/.test(value)
    ? money(value)
    : "Nhập số đồng nguyên, tối đa 12 chữ số.";
function disabled() {
  enabled.value = false;
  rows.value = [];
  entries.value = [];
  open.value = historyOpen.value = false;
}
async function fetch(n = 1) {
  const { data } = await api.get(root, {
    params: { q: q.value || undefined, page: n },
    signal,
  });
  if (!data.enabled) {
    disabled();
    return;
  }
  enabled.value = true;
  rows.value = data.items;
  count.value = data.count;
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
      entries.value = [];
      open.value = historyOpen.value = false;
    }
    error.value =
      code === 409
        ? "Quỹ hoặc quyền truy cập đã thay đổi, khoản ghi trùng hoặc sổ đang tắt. Hãy làm mới và kiểm tra lịch sử trước khi ghi lại."
        : code === 422
          ? "Kiểm tra số đồng nguyên, ngày và số dư. Không rút quá số hiện có; quỹ tối đa 1000 khoản ghi."
          : "Không cập nhật được quỹ. Kiểm tra kết nối, quyền và lịch sử trước khi ghi lại.";
  } finally {
    busy.value = false;
  }
}
function load(n = 1) {
  run(() => fetch(n));
}
function edit(row?: Goal) {
  if (busy.value) return;
  selected.value = row;
  mode.value = "goal";
  name.value = row?.name ?? "";
  target.value = row?.target ?? "";
  dated.value = !!row?.target_on;
  date.value = row?.target_on ?? today();
  note.value = row?.note ?? "";
  error.value = "";
  open.value = true;
}
function entry(row: Goal) {
  if (busy.value) return;
  selected.value = row;
  mode.value = "entry";
  kind.value = "deposit";
  amount.value = "";
  date.value = today();
  note.value = "";
  request.value = crypto.randomUUID();
  error.value = "";
  open.value = true;
}
function save() {
  run(async () => {
    if (mode.value === "goal") {
      await api.request({
        method: selected.value ? "put" : "post",
        url: root + (selected.value ? "/" + selected.value.id : ""),
        data: {
          name: name.value,
          target: target.value,
          target_on: dated.value ? date.value : null,
          note: note.value,
          version: selected.value?.version,
        },
        signal,
      });
    } else {
      await api.post(
        root + "/" + selected.value!.id + "/entries",
        {
          kind: kind.value,
          amount: amount.value,
          occurred_on: date.value,
          note: note.value,
          request_id: request.value,
          version: selected.value!.version,
        },
        { signal },
      );
    }
    open.value = false;
    await fetch();
    notice.value =
      "Đã lưu quỹ. Đây là ghi chép, số dư ví thu chi không thay đổi.";
  });
}
async function remove(row: Goal) {
  if (!await ask('Xóa', "Xóa quỹ chưa có khoản ghi này?")) return;
  run(async () => {
    await api.delete(root + "/" + row.id, {
      data: { version: row.version },
      signal,
    });
    await fetch();
    notice.value = "Đã xóa quỹ trống.";
  });
}
async function fetchHistory(row: Goal, n = 1) {
  const { data } = await api.get(root + "/" + row.id + "/entries", {
    params: { page: n, q: historyQuery.value || undefined },
    signal,
  });
  if (!data.enabled) {
    disabled();
    return;
  }
  historyGoal.value = row;
  entries.value = data.items;
  historyPage.value = n;
  historyLast.value = data.last_page;
  historyCount.value = data.count;
  historyOpen.value = true;
}
function history(row: Goal, n = 1) {
  if (!historyOpen.value || historyGoal.value?.id !== row.id) historyQuery.value = "";
  run(() => fetchHistory(row, n));
}
load();
</script>
<template>
  <div class="savings-module utility-compact">
    <section class="savings-hero">
      <span aria-hidden="true">🐷</span>
      <div>
        <h2>Quỹ tiết kiệm</h2>
        <p>{{ space.name }} · Từng khoản nhỏ, gần hơn một mục tiêu.</p>
      </div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p role="status">{{ busy ? "Đang cập nhật quỹ…" : notice }}</p>
    <section v-if="enabled === false">
      <h3>Quỹ theo sổ thu chi đang bật</h3>
      <p>
        Chủ sổ cần chủ động bật thu chi trước khi dùng quỹ. Quỹ cá nhân chỉ mình
        bạn xem; quỹ hộ dùng chung với thành viên hộ.
      </p>
      <v-btn color="primary" @click="$emit('finance')">Mở sổ thu chi</v-btn>
    </section>
    <template v-if="enabled">
      <section class="utility-controls-panel">
        <UtilityToolbar class="savings-toolbar"
          ><form class="savings-filter" @submit.prevent="load()">
            <v-text-field
              label="Tìm quỹ"
              v-model.trim="q"
              maxlength="100"
              hide-details
            /><v-btn type="submit" variant="tonal" color="primary" :disabled="busy" :icon="mdiMagnify" aria-label="Tìm quỹ" title="Tìm quỹ" />
          </form>
          <div class="actions">
            <v-btn
              v-if="space.role !== 'viewer'"
              color="primary"
              :prepend-icon="mdiPlus"
              :disabled="busy"
              @click="edit()"
              >Tạo quỹ</v-btn
            ><CompactAction variant="tonal" :disabled="busy" @click="load()" label="Làm mới" :icon="compactIcons.mdiRefresh" />
          </div></UtilityToolbar
        >
        <UtilityHelp><p>
          {{
            space.type === "personal"
              ? "🔒 Chỉ bạn được xem quỹ cá nhân."
              : "🏠 Quỹ này chia sẻ trong hộ, kể cả thành viên chỉ xem."
          }}
          Góp/rút là ghi chép thủ công; không chuyển tiền hoặc thay đổi ví.
        </p></UtilityHelp>
      </section>
      <p>{{ count }} quỹ phù hợp</p>
      <p v-if="!busy && !rows.length">
        Chưa có quỹ. Bắt đầu với một mục tiêu nhỏ của nhà mình nhé.
      </p>
      <RecordView preference="savings">
        <div data-records class="savings-grid">
          <section v-for="r in rows" :key="r.id" class="savings-card">
            <div class="record-heading">
              <h3>🐷 {{ r.name }}</h3>
            </div>

            <div class="record-body">
              <p class="savings-balance">{{ money(r.balance) }}</p>
              <p>Mục tiêu {{ money(r.target) }} · {{ ratio(r) }}%</p>
              <v-progress-linear
                :model-value="ratio(r)"
                height="8"
                color="primary"
                :aria-label="'Tiến độ ' + r.name"
              />
              <p>
                {{
                  BigInt(r.balance) >= BigInt(r.target)
                    ? "🎉 Đã đạt mục tiêu!"
                    : "Còn " +
                      money(BigInt(r.target) - BigInt(r.balance)) +
                      " để đạt mục tiêu."
                }}
              </p>
              <p v-if="r.target_on">
                📅 Mục tiêu đến {{ viDate(r.target_on) }}
              </p>
              <p v-if="r.note" class="savings-note">{{ r.note }}</p>
              <p v-if="r.entry_count">
                {{ r.entry_count }} khoản ghi được giữ lịch sử. Ghi khoản ngược
                chiều để điều chỉnh, kèm ghi chú.
              </p>
            </div>

            <div class="record-actions">
              <div class="actions">
                <v-btn
                  v-if="space.role !== 'viewer' && !r.closed"
                  color="primary"
                  variant="tonal"
                  :disabled="busy"
                  @click="entry(r)"
                  >Ghi góp / rút</v-btn
                ><v-btn :disabled="busy" @click="history(r)">Lịch sử</v-btn>
              </div>
              <div v-if="canManage(r) && !r.closed" class="actions">
                <v-btn variant="text" :disabled="busy" @click="edit(r)"
                  >Sửa mục tiêu</v-btn
                ><v-btn
                  v-if="!r.entry_count"
                  variant="text"
                  color="error"
                  :disabled="busy"
                  @click="remove(r)"
                  >Xóa quỹ trống</v-btn
                >
              </div>
            </div>
          </section>
        </div>
      </RecordView>
      <div v-if="last > 1" class="actions">
        <v-btn :disabled="busy || page === 1" @click="load(page - 1)"
          >Trước</v-btn
        >{{ page }} / {{ last
        }}<v-btn :disabled="busy || page === last" @click="load(page + 1)"
          >Sau</v-btn
        >
      </div>
    </template>
    <v-dialog
      v-model="open"
      class="savings-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Biểu mẫu quỹ"
    >
      <section>
        <h2>
          {{
            mode === "entry"
              ? "Ghi khoản quỹ"
              : selected
                ? "Sửa mục tiêu"
                : "Tạo quỹ"
          }}
        </h2>
        <p>
          {{ space.name }} ·
          {{ space.type === "personal" ? "🔒 Cá nhân" : "🏠 Chia sẻ toàn hộ" }}
        </p>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <template v-if="mode === 'goal'">
              <v-text-field
                label="Tên quỹ"
                v-model.trim="name"
                required
                maxlength="100"
              />
              <v-text-field
                label="Số tiền mục tiêu (đồng)"
                v-model="target"
                inputmode="numeric"
                pattern="[1-9][0-9]{0,11}"
                maxlength="12"
                required
                :hint="preview(target)"
                persistent-hint
              />
              <label
                ><input type="checkbox" v-model="dated" /> Đặt ngày mục
                tiêu</label
              ><DateField v-if="dated" label="Ngày mục tiêu" v-model="date" />
            </template>
            <template v-else>
              <p>
                {{ selected?.name }} · Hiện có
                {{ selected ? money(selected.balance) : "" }}
              </p>
              <v-select
                label="Loại khoản ghi"
                v-model="kind"
                :items="[
                  { title: 'Góp vào quỹ', value: 'deposit' },
                  ...(selected && canManage(selected)
                    ? [{ title: 'Rút khỏi quỹ', value: 'withdraw' }]
                    : []),
                ]"
              />
              <v-text-field
                label="Số tiền ghi (đồng)"
                v-model="amount"
                inputmode="numeric"
                pattern="[1-9][0-9]{0,11}"
                maxlength="12"
                required
                :hint="preview(amount)"
                persistent-hint
              />
              <DateField label="Ngày ghi quỹ" v-model="date" />
              <p>
                Chỉ ghi ngày hôm nay hoặc trước đó. Khoản đã ghi được giữ nguyên
                trong lịch sử.
              </p>
            </template>
            <v-textarea
              label="Ghi chú quỹ"
              v-model.trim="note"
              rows="2"
              maxlength="240"
            />
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn type="submit" color="primary">{{
                mode === "entry" ? "Lưu khoản ghi" : "Lưu mục tiêu"
              }}</v-btn><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section>
    </v-dialog>
    <v-dialog
      v-model="historyOpen"
      class="savings-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Lịch sử quỹ"
    >
      <section>
        <h2>Lịch sử · {{ historyGoal?.name }}</h2>
        <div v-if="historyGoal && !historyGoal.closed && space.role !== 'viewer'" class="history-top-actions"><v-btn color="primary" :disabled="busy" @click="entry(historyGoal); historyOpen = false">Ghi góp / rút</v-btn></div>
        <HistoryControls v-model:query="historyQuery" :page="historyPage" :last="historyLast" :count="historyCount" :busy="busy" label="Tìm ghi chú góp / rút" @search="history(historyGoal!)" @page="history(historyGoal!, $event)" />
        <p v-if="!entries.length">Chưa có khoản ghi.</p>
        <article class="savings-entry compact-history-row" v-for="r in entries" :key="r.id">
          <strong
            >{{ r.kind === "deposit" ? "＋ Góp" : "− Rút" }}
            {{ money(r.amount) }}</strong
          >
          <p>{{ viDate(r.occurred_on) }}</p>
          <p v-if="r.note" class="savings-note">{{ r.note }}</p>
        </article>
        <div class="actions">
          <v-btn
            :disabled="busy || historyPage === 1"
            @click="history(historyGoal!, historyPage - 1)"
            >Trước</v-btn
          >{{ historyPage }} / {{ historyLast
          }}<v-btn
            :disabled="busy || historyPage === historyLast"
            @click="history(historyGoal!, historyPage + 1)"
            >Sau</v-btn
          ><v-btn :disabled="busy" @click="historyOpen = false"
            >Đóng lịch sử</v-btn
          >
        </div>
      </section>
    </v-dialog>
  </div>
</template>
<style>
.savings-hero {
  display: flex;
  gap: 20px;
  align-items: center;
  background: var(--soft);
}
.savings-hero > span {
  font-size: 48px;
}
.savings-module p {
  margin: 12px 0;
  overflow-wrap: anywhere;
}
.savings-grid {
  display: grid;
  gap: 20px;
  grid-template-columns: repeat(auto-fit, minmax(min(320px, 100%), 1fr));
}
.savings-card {
  margin: 0;
  min-width: 0;
}
.savings-card .record-actions {
  display: grid;
  gap: 2px;
  margin-top: 16px;
  padding-top: 10px;
  border-top: 1px solid var(--line);
}
.savings-card .record-actions .actions {
  gap: 6px;
  margin: 0;
}
.savings-card .record-actions .v-btn {
  min-height: 38px;
  padding: 6px 10px;
  font-size: 12px;
}
.savings-card .record-actions .actions:first-child .v-btn:first-child {
  font-weight: 700;
}
.savings-card .record-actions .actions + .actions .v-btn {
  min-height: 34px;
}
.savings-balance {
  font-size: clamp(24px, 3vw, 34px);
  color: var(--accent);
  font-weight: 700;
}
.savings-note {
  white-space: pre-wrap;
}
.savings-module .savings-toolbar {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 8px 12px;
}
.savings-module .savings-toolbar .savings-filter {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: 8px;
  min-width: 0;
}
.savings-module .savings-toolbar .savings-filter .v-input {
  flex: 1 1 0;
  min-width: 0;
}
.savings-module .savings-toolbar .v-btn {
  height: 44px;
  min-height: 44px;
}
.savings-module .savings-toolbar .savings-filter > .v-btn {
  flex: 0 0 44px;
  width: 44px;
  border-radius: 7px;
}
.savings-module .savings-toolbar > .actions {
  margin: 0;
  gap: 8px;
}
.savings-entry {
  padding: 16px 0;
  border-bottom: 1px solid var(--line);
}
.savings-dialog.v-dialog > .v-overlay__content {
  width: min(800px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.savings-dialog section {
  margin: 0;
  overflow: auto;
}
.savings-dialog fieldset {
  border: 0;
  min-width: 0;
  display: grid;
  gap: 12px;
}
.savings-dialog input[type="checkbox"] {
  width: 20px;
  height: 20px;
  vertical-align: middle;
  margin-right: 8px;
}
@media (max-width: 599px) {
  .savings-module .savings-toolbar {
    grid-template-columns: minmax(0, 1fr);
  }
  .savings-module .savings-toolbar > .actions {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    width: 100%;
  }
  .savings-module .savings-toolbar > .actions > .v-btn:only-child {
    grid-column: 1 / -1;
  }
}
</style>
