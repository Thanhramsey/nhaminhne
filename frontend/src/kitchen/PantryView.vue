<script setup lang="ts">
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import ReceiptImport from "./ReceiptImport.vue";
import { ref, computed, onUnmounted } from "vue";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { units } from "./types";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
type Lot = {
  id: number;
  name: string;
  quantity: number;
  unit: string;
  expires_on: string | null;
  location: string;
  note: string | null;
  event_id: number | null;
  version: number;
  status: string;
};
const emit = defineEmits<{ ingredient: [name: string] }>();
const account = useAccount(),
  space = account.profile!.active,
  write = space.role !== "viewer";
const importing = ref(false);
function imported() {
  importing.value = false;
  load();
}
const root = "/households/" + space.id + "/kitchen/pantry";
const rows = ref<Lot[]>([]),
  busy = ref(false),
  error = ref(""),
  notice = ref(""),
  filter = ref("all"),
  search = ref(""),
  editing = ref(false),
  selected = ref<Lot>();
const name = ref(""),
  quantity = ref("1"),
  unit = ref("phần"),
  expiry = ref(today()),
  dated = ref(false),
  remind = ref(true),
  location = ref("fridge"),
  note = ref("");
const used = ref<Record<number, string>>({});
const statuses: Record<string, string> = {
  fresh: "Còn hạn",
  soon: "Sắp đến hạn",
  expired: "Đã qua hạn ghi trên bao bì",
  empty: "Đã dùng hết",
  undated: "Chưa ghi hạn",
};
const locations = {
  fridge: "Ngăn mát",
  freezer: "Ngăn đông",
  shelf: "Kệ / tủ khô",
};
const visible = computed(() =>
  rows.value.filter(
    (r) =>
      r.name
        .toLocaleLowerCase("vi")
        .includes(search.value.toLocaleLowerCase("vi")) &&
      (filter.value === "all" || r.status === filter.value),
  ),
);
const counts = computed(() => ({
  soon: rows.value.filter((r) => r.status === "soon").length,
  expired: rows.value.filter((r) => r.status === "expired").length,
}));
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
async function fetch() {
  rows.value = (await api.get<{ items: Lot[] }>(root, { signal })).data.items;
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
      editing.value = false;
    }
    error.value =
      code === 409
        ? "Lượng nguyên liệu đã thay đổi. Hãy làm mới trước khi thử lại."
        : code === 422
          ? "Kiểm tra số lượng nguyên, lượng đã dùng và hạn sử dụng."
          : "Không cập nhật được tủ lạnh. Kiểm tra kết nối và quyền.";
  } finally {
    busy.value = false;
  }
}
function load() {
  run(fetch);
}
function edit(row?: Lot) {
  if (busy.value) return;
  selected.value = row;
  name.value = row?.name ?? "";
  quantity.value = String(row?.quantity ?? 1);
  unit.value = row?.unit ?? "phần";
  dated.value = !!row?.expires_on;
  expiry.value = row?.expires_on ?? today();
  remind.value = row ? !!row.event_id : true;
  location.value = row?.location ?? "fridge";
  note.value = row?.note ?? "";
  editing.value = true;
  error.value = "";
}
function save() {
  run(async () => {
    const body = {
      name: name.value,
      quantity: quantity.value,
      unit: unit.value,
      expires_on: dated.value ? expiry.value : null,
      location: location.value,
      note: note.value,
      remind: dated.value && remind.value,
      version: selected.value?.version,
    };
    await api.request({
      url: root + (selected.value ? "/" + selected.value.id : ""),
      method: selected.value ? "put" : "post",
      data: body,
      signal,
    });
    editing.value = false;
    await fetch();
    notice.value = "Đã lưu nguyên liệu.";
  });
}
function consume(row: Lot) {
  const value = used.value[row.id];
  if (!/^[1-9]\d*$/.test(value ?? "")) return;
  run(async () => {
    await api.post(
      root + "/" + row.id + "/consume",
      { quantity: value, version: row.version },
      { signal },
    );
    used.value[row.id] = "";
    await fetch();
    notice.value = "Đã cập nhật lượng còn.";
  });
}
async function remove(row: Lot) {
  if (!await ask('Xóa', "Xóa lô " + row.name + " và gỡ lời nhắc hạn?")) return;
  run(async () => {
    await api.delete(root + "/" + row.id, {
      data: { version: row.version },
      signal,
    });
    await fetch();
  });
}
load();
</script>
<template>
  <div class="pantry utility-compact">
    <ReceiptImport v-if="importing" @saved="imported" />
    <section class="pantry-banner">
      <span aria-hidden="true">🧊</span>
      <div>
        <h2>Tủ lạnh nhà mình</h2>
        <p>{{ space.name }} · Mỗi dòng là một lô, có thể có hạn khác nhau.</p>
        <b>{{ counts.soon }} sắp đến hạn · {{ counts.expired }} đã qua hạn</b>
      </div>
    </section>
    <v-alert v-if="error" type="error">{{ error }}</v-alert>
    <p v-if="busy" role="status">Đang cập nhật tủ lạnh…</p>
    <p v-else-if="notice" role="status">{{ notice }}</p>

    <section v-if="editing">
      <h2>{{ selected ? "Sửa lô nguyên liệu" : "Thêm lô nguyên liệu" }}</h2>
      <form @submit.prevent="save">
        <fieldset :disabled="busy">
          <v-text-field
            label="Tên nguyên liệu"
            v-model.trim="name"
            maxlength="80"
            required
          />
          <div class="kitchen-filter">
            <v-text-field
              label="Lượng còn"
              v-model="quantity"
              type="number"
              min="0"
              max="1000000"
              required
            /><v-select
              label="Đơn vị tồn"
              v-model="unit"
              :items="units"
            /><v-select
              label="Vị trí bảo quản"
              v-model="location"
              :items="
                Object.entries(locations).map(([value, title]) => ({
                  value,
                  title,
                }))
              "
            />
          </div>
          <label
            ><input type="checkbox" v-model="dated" /> Có hạn sử dụng ghi trên
            bao bì</label
          >
          <DateField v-if="dated" v-model="expiry" label="Hạn sử dụng" />
          <label v-if="dated"
            ><input type="checkbox" v-model="remind" /> Nhắc kiểm tra trước hạn
            3 ngày qua lịch hộ</label
          >
          <v-text-field
            label="Ghi chú lô"
            v-model.trim="note"
            maxlength="240"
          />
          <div class="actions">
            <v-btn color="primary" type="submit" :disabled="!name"
              >Lưu nguyên liệu</v-btn
            ><v-btn @click="editing = false">Hủy</v-btn>
          </div>
        </fieldset>
      </form>
    </section>
    <template v-else>
      <section class="utility-controls-panel">
        <UtilityToolbar
          ><div class="utility-toolbar-fields">
            <v-text-field
              label="Tìm trong tủ"
              v-model="search"
              hide-details
            /><v-select
              label="Trạng thái nguyên liệu"
              v-model="filter"
              :items="[
                { title: 'Tất cả', value: 'all' },
                ...Object.entries(statuses).map(([value, title]) => ({
                  value,
                  title,
                })),
              ]"
              hide-details
            />
          </div>
          <div class="actions">
            <v-btn :disabled="busy" @click="load">Làm mới tủ lạnh</v-btn
            ><v-btn
              v-if="write"
              color="primary"
              :disabled="busy"
              @click="edit()"
              >Thêm nguyên liệu vào tủ</v-btn
            >
            <template v-if="write">
              <v-btn
                color="primary"
                variant="tonal"
                :disabled="busy"
                @click="importing = !importing"
                >{{
                  importing ? "Đóng đọc hóa đơn" : "📷 Chụp hóa đơn để nhập tủ"
                }}</v-btn
              >
            </template>
          </div></UtilityToolbar
        >
        <UtilityHelp><p>
          Hạn do người dùng nhập. Trạng thái và lời nhắc dựa trên ngày Việt Nam,
          không đánh giá chất lượng thực phẩm. Kiểm tra hướng dẫn trên bao bì.
        </p></UtilityHelp>
      </section>
      <p v-if="!visible.length">Chưa có nguyên liệu phù hợp.</p>
      <RecordView preference="pantry">
        <div data-records class="recipe-grid">
          <section
            v-for="row in visible"
            :key="row.id"
            class="pantry-lot"
            :class="row.status"
          >
            <div class="record-heading">
              <div class="kitchen-row">
                <h3>{{ row.name }}</h3>
                <b>{{ row.quantity }} {{ row.unit }}</b>
              </div>
            </div>

            <div class="record-body">
              <p>
                {{ locations[row.location as keyof typeof locations] }} ·
                {{ statuses[row.status] }}
              </p>
              <p>
                {{
                  row.expires_on
                    ? "Hạn " + viDate(row.expires_on)
                    : "Chưa ghi hạn"
                }}{{ row.event_id ? " · 🔔 Có lời nhắc" : "" }}
              </p>
              <p v-if="row.note">{{ row.note }}</p>
              <form
                v-if="write && row.quantity > 0"
                @submit.prevent="consume(row)"
                class="pantry-consume"
              >
                <v-text-field
                  :label="'Lượng đã dùng · ' + row.name"
                  v-model="used[row.id]"
                  type="number"
                  min="1"
                  :max="row.quantity"
                  required
                  hide-details
                  :disabled="busy"
                /><v-btn type="submit" :disabled="busy || !used[row.id]"
                  >Ghi đã dùng</v-btn
                >
              </form>
            </div>

            <div class="record-actions">
              <v-btn
                v-if="row.quantity > 0 && row.status !== 'expired'"
                variant="tonal"
                color="primary"
                @click="emit('ingredient', row.name)"
                >Tìm món với nguyên liệu này</v-btn
              >
              <div v-if="write" class="actions">
                <v-btn variant="text" :disabled="busy" @click="edit(row)"
                  >Sửa lô</v-btn
                ><v-btn
                  variant="text"
                  color="error"
                  :disabled="busy"
                  @click="remove(row)"
                  >Xóa lô</v-btn
                >
              </div>
            </div>
          </section>
        </div>
      </RecordView>
    </template>
  </div>
</template>
<style scoped>
.pantry-banner {
  display: flex;
  gap: 20px;
  align-items: center;
  background: var(--soft);
}
.pantry-banner > span {
  font-size: 50px;
}
.pantry-banner h2 {
  margin-bottom: 8px;
}
.pantry fieldset {
  border: 0;
  display: grid;
  gap: 14px;
  min-width: 0;
}
.pantry-lot {
  border-top: 4px solid var(--accent);
}
.pantry-lot.soon {
  border-top-color: var(--gold);
}
.pantry-lot.expired {
  border-top-color: rgb(var(--v-theme-error));
}
.pantry-lot.empty {
  opacity: 0.75;
}
.pantry-consume {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: center;
  margin: 16px 0;
}
.pantry-consume .v-input {
  flex: 1;
  min-width: 140px;
}
</style>
