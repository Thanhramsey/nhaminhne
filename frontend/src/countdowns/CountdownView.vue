<script setup lang="ts">
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { ref, onUnmounted } from "vue";
import { VDialog, VTextarea } from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
type Countdown = {
  id: number;
  created_by: number;
  version: number;
  name: string;
  target_on: string;
  category: string;
  note: string | null;
  days: number;
};
const categories = [
  { value: "celebration", title: "🎉 Kỷ niệm" },
  { value: "travel", title: "🧳 Chuyến đi" },
  { value: "goal", title: "🎯 Mục tiêu" },
  { value: "other", title: "✨ Ngày khác" },
];
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id;
const root = "/households/" + space.id + "/countdowns";
const rows = ref<Countdown[]>([]),
  count = ref(0),
  page = ref(1),
  last = ref(1),
  busy = ref(false),
  error = ref(""),
  notice = ref(""),
  q = ref(""),
  status = ref("upcoming"),
  asOf = ref("");
const open = ref(false),
  selected = ref<Countdown>(),
  name = ref(""),
  date = ref(today()),
  category = ref("celebration"),
  note = ref("");
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
const canEdit = (r: Countdown) =>
  space.role === "owner" || (space.role === "member" && r.created_by === user);
const categoryTitle = (value: string) =>
  categories.find((c) => c.value === value)?.title;
async function fetch(n = 1) {
  const { data } = await api.get(root, {
    params: { q: q.value || undefined, status: status.value, page: n },
    signal,
  });
  rows.value = data.items;
  count.value = data.count;
  page.value = n;
  last.value = data.last_page;
  asOf.value = data.today;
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
        ? "Cột mốc đã thay đổi. Hãy làm mới rồi mở lại."
        : code === 422
          ? "Kiểm tra tên, ngày và nhóm cột mốc."
          : "Không cập nhật được cột mốc. Kiểm tra kết nối và quyền.";
  } finally {
    busy.value = false;
  }
}
function load(n = 1) {
  run(() => fetch(n));
}
function edit(row?: Countdown) {
  if (busy.value) return;
  selected.value = row;
  name.value = row?.name ?? "";
  date.value = row?.target_on ?? today();
  category.value = row?.category ?? "celebration";
  note.value = row?.note ?? "";
  error.value = "";
  open.value = true;
}
function save() {
  run(async () => {
    await api.request({
      method: selected.value ? "put" : "post",
      url: root + (selected.value ? "/" + selected.value.id : ""),
      data: {
        name: name.value,
        target_on: date.value,
        category: category.value,
        note: note.value,
        version: selected.value?.version,
      },
      signal,
    });
    open.value = false;
    await fetch();
    notice.value =
      "Đã lưu cột mốc. Nếu ngày nằm ngoài bộ lọc, chọn Tất cả để xem.";
  });
}
async function remove(row: Countdown) {
  if (!await ask('Xóa', "Xóa cột mốc này?")) return;
  run(async () => {
    await api.delete(root + "/" + row.id, {
      data: { version: row.version },
      signal,
    });
    await fetch();
    notice.value = "Đã xóa cột mốc.";
  });
}
load();
</script>
<template>
  <div class="countdowns-module utility-compact">
    <section class="countdowns-hero">
      <span aria-hidden="true">⏳</span>
      <div>
        <h2>Đếm ngược ngày quan trọng</h2>
        <p>{{ space.name }} · Cùng chờ một ngày đáng nhớ.</p>
      </div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p role="status">{{ busy ? "Đang cập nhật cột mốc…" : notice }}</p>
    <section class="utility-controls-panel">
      <UtilityToolbar
        ><form class="countdowns-filter" @submit.prevent="load()">
          <v-text-field
            label="Tìm cột mốc"
            v-model.trim="q"
            maxlength="100"
            hide-details
          />
          <v-select
            label="Thời điểm"
            v-model="status"
            :items="[
              { title: 'Sắp tới và hôm nay', value: 'upcoming' },
              { title: 'Đã qua', value: 'past' },
              { title: 'Tất cả', value: 'all' },
            ]"
            hide-details
          />
          <v-btn type="submit" color="primary" variant="tonal" :disabled="busy"
            >Tìm cột mốc</v-btn
          >
        </form>
        <div class="actions">
          <v-btn
            v-if="space.role !== 'viewer'"
            color="primary"
            :disabled="busy"
            @click="edit()"
            >Thêm cột mốc</v-btn
          ><v-btn :disabled="busy" @click="load()">Làm mới</v-btn>
        </div></UtilityToolbar
      >
      <UtilityHelp><p>
        Mọi thành viên trong hộ được xem. Số ngày tính theo ngày Việt Nam{{
          asOf ? " · " + viDate(asOf) : ""
        }}. Bấm Làm mới sau khi qua ngày.
      </p></UtilityHelp>
    </section>
    <p>{{ count }} cột mốc phù hợp</p>
    <p v-if="!busy && !rows.length">
      Chưa có cột mốc. Thêm một ngày để cả nhà cùng chờ nhé.
    </p>
    <RecordView preference="countdowns">
      <div data-records class="countdowns-grid">
        <section v-for="r in rows" :key="r.id" class="countdown-card">
          <div class="record-heading">
            <span>{{ categoryTitle(r.category) }}</span>
            <h3>{{ r.name }}</h3>
          </div>

          <div class="record-body">
            <div class="countdown-number" v-if="r.days !== 0">
              <span>{{ r.days > 0 ? "Còn" : "Đã qua" }}</span><strong>{{
                Math.abs(r.days)
              }}</strong
              ><span>ngày</span>
            </div>
            <p v-else class="countdown-today">🎉 Chính là hôm nay!</p>
            <p>📅 {{ viDate(r.target_on) }}</p>
            <p v-if="r.note" class="countdown-note">{{ r.note }}</p>
          </div>

          <div class="record-actions">
            <div class="actions" v-if="canEdit(r)">
              <v-btn variant="text" :disabled="busy" @click="edit(r)"
                >Sửa cột mốc</v-btn
              ><v-btn
                variant="text"
                color="error"
                :disabled="busy"
                @click="remove(r)"
                >Xóa cột mốc</v-btn
              >
            </div>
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
      class="countdown-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Biểu mẫu cột mốc"
    >
      <section>
        <h2>{{ selected ? "Sửa cột mốc" : "Thêm cột mốc" }}</h2>
        <p>
          🏠 Nội dung được chia sẻ với mọi thành viên trong {{ space.name }}.
        </p>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <v-text-field
              label="Tên cột mốc"
              v-model.trim="name"
              required
              maxlength="100"
            />
            <DateField label="Ngày quan trọng" v-model="date" />
            <v-select
              label="Nhóm cột mốc"
              v-model="category"
              :items="categories"
            />
            <v-textarea
              label="Ghi chú cột mốc"
              v-model.trim="note"
              maxlength="500"
              rows="3"
            />
            <p>
              Cột mốc một lần theo ngày dương lịch. Chưa tạo lịch nhắc tự động.
            </p>
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn type="submit" color="primary">Lưu cột mốc</v-btn
              ><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section>
    </v-dialog>
  </div>
</template>
<style>
.countdowns-hero {
  display: flex;
  align-items: center;
  gap: 20px;
  background: var(--soft);
}
.countdowns-hero > span {
  font-size: 48px;
}
.countdowns-module p {
  margin: 12px 0;
  overflow-wrap: anywhere;
}
.countdowns-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
  gap: 20px;
}
.countdown-card {
  margin: 0;
  min-width: 0;
}
.countdown-card h3 {
  margin: 12px 0;
}
.countdown-number {
  display: flex;
  align-items: baseline;
  gap: 12px;
  margin: 20px 0;
  color: var(--accent);
}
.countdown-number strong {
  font-size: 48px;
  line-height: 1.2;
}
.countdown-today {
  font-size: 24px;
  font-weight: 700;
  color: var(--accent);
}
.countdown-note {
  white-space: pre-wrap;
}
.countdowns-filter {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 12px;
  align-items: center;
}
.countdown-dialog.v-dialog > .v-overlay__content {
  width: min(800px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.countdown-dialog section {
  margin: 0;
  overflow: auto;
}
.countdown-dialog fieldset {
  border: 0;
  min-width: 0;
  display: grid;
  gap: 12px;
}
@media (min-width: 960px) {
  .countdowns-filter {
    grid-template-columns: 2fr 1fr auto;
  }
}
</style>
