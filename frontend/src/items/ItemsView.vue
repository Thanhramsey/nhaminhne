<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import * as compactIcons from '../shared/compactIcons'

import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { ref, onUnmounted } from "vue";
import { VDialog } from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
type Loan = {
  id: number;
  borrower: string;
  lent_on: string;
  due_on: string | null;
  returned_on: string | null;
  note: string | null;
};
type Item = {
  id: number;
  name: string;
  room: string;
  cabinet: string | null;
  compartment: string | null;
  note: string | null;
  version: number;
  created_by: number;
  loan: Loan | null;
  loans: Loan[];
};
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id;
const root = "/households/" + space.id + "/items";
const rows = ref<Item[]>([]),
  rooms = ref<string[]>([]),
  page = ref(1),
  last = ref(1),
  count = ref(0),
  busy = ref(false),
  error = ref(""),
  notice = ref(""),
  q = ref(""),
  roomFilter = ref<string | null>(),
  status = ref("all");
const open = ref(false),
  mode = ref<"create" | "change" | "lend" | "return">("create"),
  selected = ref<Item>();
const name = ref(""),
  room = ref(""),
  cabinet = ref(""),
  compartment = ref(""),
  note = ref(""),
  borrower = ref(""),
  lent = ref(today()),
  due = ref(today()),
  hasDue = ref(false),
  returned = ref(today());
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
const itemStatus = (r: Item) =>
  r.loan
    ? r.loan.due_on && r.loan.due_on < today()
      ? "Quá hẹn trả"
      : "Đang cho mượn"
    : "Đang ở nhà";
const labels = {
  all: "Tất cả",
  home: "Đang ở nhà",
  lent: "Đang cho mượn",
  overdue: "Quá hẹn trả",
};
const canWrite = (r: Item) =>
  space.role === "owner" || (space.role === "member" && r.created_by === user);
async function fetch(n = 1) {
  const { data } = await api.get(root, {
    params: {
      q: q.value || undefined,
      room: roomFilter.value || undefined,
      status: status.value,
      page: n,
    },
    signal,
  });
  rows.value = data.items;
  rooms.value = data.rooms;
  page.value = n;
  last.value = data.last_page;
  count.value = data.count;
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
      open.value = false;
    }
    error.value =
      code === 409
        ? "Đồ đang cho mượn hoặc dữ liệu đã thay đổi. Hãy làm mới trước khi thử lại."
        : code === 422
          ? "Kiểm tra tên, vị trí và các ngày mượn/trả."
          : "Không cập nhật được. Kiểm tra kết nối và quyền.";
  } finally {
    busy.value = false;
  }
}
function load(n = 1) {
  run(() => fetch(n));
}
function edit(next: typeof mode.value, row?: Item) {
  if (busy.value) return;
  selected.value = row;
  mode.value = next;
  name.value = row?.name ?? "";
  room.value = row?.room ?? "";
  cabinet.value = row?.cabinet ?? "";
  compartment.value = row?.compartment ?? "";
  note.value = next === "lend" ? "" : (row?.note ?? "");
  borrower.value = "";
  lent.value = today();
  due.value = today();
  returned.value = today();
  hasDue.value = false;
  error.value = "";
  open.value = true;
}
function save() {
  run(async () => {
    let path = root + (selected.value ? "/" + selected.value.id : "");
    let body: object;
    if (mode.value === "lend") {
      path += "/lend";
      body = {
        borrower: borrower.value,
        lent_on: lent.value,
        due_on: hasDue.value ? due.value : null,
        note: note.value,
      };
    } else if (mode.value === "return") {
      path += "/return";
      body = { returned_on: returned.value };
    } else
      body = {
        name: name.value,
        room: room.value,
        cabinet: cabinet.value,
        compartment: compartment.value,
        note: note.value,
      };
    await api.request({
      method: mode.value === "change" ? "put" : "post",
      url: path,
      data: { ...body, version: selected.value?.version },
      signal,
    });
    open.value = false;
    await fetch();
    notice.value = "Đã cập nhật đồ dùng.";
  });
}
async function remove(r: Item) {
  if (!await ask('Xóa', "Xóa đồ này và toàn bộ lịch sử cho mượn?")) return;
  run(async () => {
    await api.delete(root + "/" + r.id, {
      data: { version: r.version },
      signal,
    });
    await fetch();
    notice.value = "Đã xóa đồ dùng.";
  });
}
load();
</script>
<template>
  <div class="items-module utility-compact">
    <section class="items-hero">
      <span aria-hidden="true">🔎</span>
      <div>
        <h2>Đồ này cất đâu?</h2>
        <p>{{ space.name }} · Ghi chỗ cất để cả nhà cùng tìm.</p>
      </div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p v-if="busy" role="status">Đang cập nhật đồ dùng…</p>
    <p v-else-if="notice" role="status">{{ notice }}</p>
    <section class="utility-controls-panel">
      <UtilityToolbar
        ><form @submit.prevent="load()" class="items-filters">
          <v-text-field
            label="Tìm đồ hoặc vị trí"
            v-model.trim="q"
            maxlength="100"
            hide-details
          />
          <v-select
            label="Lọc phòng"
            v-model="roomFilter"
            :items="rooms"
            clearable
            hide-details
          />
          <v-select
            label="Tình trạng đồ"
            v-model="status"
            :items="
              Object.entries(labels).map(([value, title]) => ({ value, title }))
            "
            hide-details
          />
          <CompactAction type="submit" color="primary" variant="tonal" :disabled="busy"
             label="Tìm đồ" :icon="compactIcons.mdiMagnify" />
        </form>
        <div class="actions">
          <v-btn
            v-if="space.role !== 'viewer'"
            color="primary"
            :disabled="busy"
            @click="edit('create')"
            >Thêm đồ dùng</v-btn
          ><CompactAction :disabled="busy" @click="load()" label="Làm mới" :icon="compactIcons.mdiRefresh" />
        </div></UtilityToolbar
      >
    </section>
    <p>{{ count }} đồ dùng</p>
    <p v-if="!busy && !rows.length">
      Chưa có đồ phù hợp. Thêm một đồ hoặc bộ đồ và ghi chỗ cất nhé!
    </p>
    <RecordView preference="items">
      <div data-records class="items-grid">
        <section v-for="r in rows" :key="r.id" class="item-card">
          <div class="record-heading">
            <div class="items-row">
              <h3>📦 {{ r.name }}</h3>
              <strong>{{ itemStatus(r) }}</strong>
            </div>
          </div>

          <div class="record-body">
            <p class="item-location">
              📍
              {{
                [r.room, r.cabinet, r.compartment].filter(Boolean).join(" → ")
              }}
            </p>
            <p v-if="r.note">{{ r.note }}</p>
            <div v-if="r.loan" class="item-loan">
              <strong>{{ r.loan.borrower }} đang mượn</strong>
              <p>
                Mượn {{ viDate(r.loan.lent_on)
                }}{{
                  r.loan.due_on
                    ? " · Hẹn trả " + viDate(r.loan.due_on)
                    : " · Chưa hẹn ngày trả"
                }}
              </p>
              <p v-if="r.loan.note">{{ r.loan.note }}</p>
            </div>
          </div>

          <div class="record-actions">
            <div v-if="canWrite(r)" class="actions">
              <v-btn
                variant="tonal"
                color="primary"
                :disabled="busy"
                @click="edit(r.loan ? 'return' : 'lend', r)"
                >{{ r.loan ? "Ghi nhận đã trả" : "Cho mượn" }}</v-btn
              >
              <v-btn variant="text" :disabled="busy" @click="edit('change', r)"
                >Sửa chỗ cất</v-btn
              ><v-btn
                variant="text"
                color="error"
                :disabled="busy || !!r.loan"
                @click="remove(r)"
                >Xóa đồ</v-btn
              >
            </div>
            <details v-if="r.loans.length">
              <summary>Lịch sử cho mượn · {{ r.loans.length }}</summary>
              <article v-for="loan in r.loans" :key="loan.id">
                <strong>{{ loan.borrower }}</strong>
                <p>
                  {{ viDate(loan.lent_on) }} →
                  {{
                    loan.returned_on
                      ? "Đã trả " + viDate(loan.returned_on)
                      : "Đang mượn"
                  }}
                </p>
                <p v-if="loan.note">{{ loan.note }}</p>
              </article>
            </details>
          </div>
        </section>
      </div>
    </RecordView>
    <div v-if="last > 1" class="actions">
      <v-btn :disabled="busy || page === 1" @click="load(page - 1)">Trước</v-btn
      >{{ page }} / {{ last
      }}<v-btn :disabled="busy || page === last" @click="load(page + 1)"
        >Sau</v-btn
      >
    </div>
    <v-dialog
      v-model="open"
      class="item-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Thông tin đồ dùng"
    >
      <section>
        <h2>
          {{
            mode === "create"
              ? "Thêm đồ dùng"
              : mode === "change"
                ? "Sửa chỗ cất"
                : mode === "lend"
                  ? "Cho mượn đồ"
                  : "Nhận lại đồ"
          }}
        </h2>
        <p v-if="selected">{{ selected.name }}</p>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <template v-if="mode === 'create' || mode === 'change'">
              <v-text-field
                label="Tên đồ dùng"
                v-model.trim="name"
                required
                maxlength="100"
              />
              <v-text-field
                label="Phòng / khu vực"
                v-model.trim="room"
                required
                maxlength="60"
                placeholder="Ví dụ: Phòng khách"
              />
              <v-text-field
                label="Tủ / kệ"
                v-model.trim="cabinet"
                maxlength="60"
              />
              <v-text-field
                label="Ngăn / hộp"
                v-model.trim="compartment"
                maxlength="60"
              />
            </template>
            <template v-if="mode === 'lend'">
              <v-text-field
                label="Người mượn"
                v-model.trim="borrower"
                required
                maxlength="100"
              />
              <DateField v-model="lent" label="Ngày cho mượn" />
              <label
                ><input type="checkbox" v-model="hasDue" /> Có hẹn ngày
                trả</label
              ><DateField v-if="hasDue" v-model="due" label="Ngày hẹn trả" />
            </template>
            <DateField
              v-if="mode === 'return'"
              v-model="returned"
              label="Ngày nhận lại"
            />
            <v-text-field
              v-if="mode !== 'return'"
              label="Ghi chú"
              v-model.trim="note"
              maxlength="240"
            />
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn type="submit" color="primary">Lưu đồ dùng</v-btn
              ><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section>
    </v-dialog>
  </div>
</template>
<style>
.items-hero {
  display: flex;
  align-items: center;
  gap: 20px;
  background: var(--soft);
}
.items-hero > span {
  font-size: 48px;
}
.items-hero h2 {
  margin-bottom: 8px;
}
.items-filters {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1fr);
}
.items-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
  gap: 16px;
}
.item-card {
  margin: 0;
}
.items-row {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
}
.items-module p {
  margin: 12px 0;
}
.item-location {
  padding: 12px;
  background: var(--shade);
  border-radius: 8px;
}
.item-loan {
  padding: 12px;
  border-left: 3px solid var(--gold);
  background: var(--soft);
}
.item-dialog.v-dialog > .v-overlay__content {
  width: min(700px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.item-dialog section {
  margin: 0;
  overflow: auto;
}
.item-dialog fieldset {
  border: 0;
  min-width: 0;
  display: grid;
  gap: 12px;
}
.items-module details {
  margin-top: 16px;
}
@media (min-width: 960px) {
  .items-filters {
    grid-template-columns: 2fr 1fr 1fr auto;
  }
}
</style>
