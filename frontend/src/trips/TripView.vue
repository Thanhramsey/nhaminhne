<script setup lang="ts">
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { ref, onUnmounted } from "vue";
import { VDialog, VTextarea, VProgressLinear } from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";

type Task = { id: string; text: string; checked: boolean };
type Trip = {
  id: number;
  created_by: number;
  version: number;
  name: string;
  starts_on: string;
  destination: string | null;
  note: string | null;
  items: Task[];
};
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id;
const root = "/households/" + space.id + "/trips";
const rows = ref<Trip[]>([]),
  count = ref(0),
  page = ref(1),
  last = ref(1),
  busy = ref(false),
  error = ref(""),
  notice = ref(""),
  q = ref("");
const open = ref(false),
  selected = ref<Trip>(),
  name = ref(""),
  starts = ref(today()),
  destination = ref(""),
  note = ref(""),
  tasks = ref<Task[]>([]),
  preset = ref("travel");
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
const canEdit = (r: Trip) =>
  space.role === "owner" || (space.role === "member" && r.created_by === user);
const done = (r: Trip) => r.items.filter((i) => i.checked).length;
const templates: Record<string, string[]> = {
  travel: [
    "Kiểm tra giấy tờ cần mang",
    "Chuẩn bị quần áo và đồ vệ sinh",
    "Kiểm tra vé và nơi lưu trú",
    "Sạc điện thoại và pin dự phòng",
    "Kiểm tra phương tiện và hành lý",
    "Tắt điện, nước và khóa cửa",
  ],
  homecoming: [
    "Thống nhất giờ về với người nhà",
    "Chuẩn bị hành lý và quà",
    "Kiểm tra giấy tờ cần mang",
    "Kiểm tra phương tiện hoặc vé xe",
    "Sạc điện thoại",
    "Tắt điện, nước và khóa cửa",
  ],
  blank: ["Việc cần chuẩn bị"],
};
function task(text = ""): Task {
  return { id: crypto.randomUUID(), text, checked: false };
}
async function fetch(n = 1) {
  const { data } = await api.get(root, {
    params: { q: q.value || undefined, page: n },
    signal,
  });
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
      open.value = false;
    }
    error.value =
      code === 409
        ? "Danh sách đã thay đổi. Hãy làm mới trước khi thao tác tiếp."
        : code === 422
          ? "Kiểm tra tên, ngày và 1–80 việc không để trống."
          : "Không cập nhật được checklist. Kiểm tra kết nối và quyền.";
  } finally {
    busy.value = false;
  }
}
function load(n = 1) {
  run(() => fetch(n));
}
function edit(row?: Trip) {
  if (busy.value) return;
  selected.value = row;
  name.value = row?.name ?? "";
  starts.value = row?.starts_on ?? today();
  destination.value = row?.destination ?? "";
  note.value = row?.note ?? "";
  preset.value = "travel";
  tasks.value = row
    ? row.items.map((i) => ({ ...i }))
    : templates.travel!.map((text) => task(text));
  error.value = "";
  open.value = true;
}
function applyPreset() {
  if (!confirm("Thay các việc đang soạn bằng mẫu đã chọn?")) return;
  tasks.value = templates[preset.value]!.map((text) => task(text));
}
function addTask() {
  if (tasks.value.length < 80) tasks.value.push(task());
}
function removeTask(id: string) {
  tasks.value = tasks.value.filter((i) => i.id !== id);
}
function save() {
  run(async () => {
    await api.request({
      method: selected.value ? "put" : "post",
      url: root + (selected.value ? "/" + selected.value.id : ""),
      data: {
        name: name.value,
        starts_on: starts.value,
        destination: destination.value,
        note: note.value,
        items: tasks.value,
        version: selected.value?.version,
      },
      signal,
    });
    open.value = false;
    await fetch();
    notice.value = "Đã lưu chuyến đi.";
  });
}
function check(row: Trip, item: Task) {
  run(async () => {
    await api.patch(
      root + "/" + row.id + "/items/" + item.id,
      { version: row.version, checked: !item.checked },
      { signal },
    );
    await fetch(page.value);
    notice.value = item.checked
      ? "Đã bỏ đánh dấu."
      : "Đã đánh dấu chuẩn bị xong.";
  });
}
function remove(row: Trip) {
  if (!confirm("Xóa chuyến đi và toàn bộ checklist?")) return;
  run(async () => {
    await api.delete(root + "/" + row.id, {
      data: { version: row.version },
      signal,
    });
    await fetch();
    notice.value = "Đã xóa chuyến đi.";
  });
}
load();
</script>
<template>
  <div class="trips-module utility-compact">
    <section class="trips-hero">
      <span aria-hidden="true">🧳</span>
      <div>
        <h2>Checklist du lịch / về quê</h2>
        <p>{{ space.name }} · Cùng chuẩn bị để chuyến đi nhẹ nhàng hơn.</p>
      </div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p role="status">{{ busy ? "Đang cập nhật checklist…" : notice }}</p>
    <section class="utility-controls-panel">
      <UtilityToolbar
        ><form class="trips-search" @submit.prevent="load()">
          <v-text-field
            label="Tìm chuyến đi"
            v-model.trim="q"
            maxlength="100"
            hide-details
          />
          <v-btn type="submit" :disabled="busy" variant="tonal" color="primary"
            >Tìm chuyến đi</v-btn
          >
        </form>
        <div class="actions">
          <v-btn
            v-if="space.role !== 'viewer'"
            color="primary"
            :disabled="busy"
            @click="edit()"
            >Tạo chuyến đi</v-btn
          >
          <v-btn :disabled="busy" @click="load()">Làm mới</v-btn>
        </div></UtilityToolbar
      >
      <UtilityHelp><p>
        Danh sách chia sẻ trong hộ. Thành viên cùng đánh dấu; người tạo và chủ
        hộ sửa nội dung hoặc xóa chuyến đi.
      </p></UtilityHelp>
    </section>
    <p>{{ count }} chuyến đi</p>
    <p v-if="!busy && !rows.length">
      Chưa có chuyến đi phù hợp. Bắt đầu bằng một danh sách gợi ý nhé.
    </p>
    <RecordView preference="trips">
      <div data-records class="trips-grid">
        <section class="trip-card" v-for="r in rows" :key="r.id">
          <div class="record-heading">
            <div class="trips-row">
              <h3>{{ r.name }}</h3>
              <span>{{
                done(r) === r.items.length ? "✅ Sẵn sàng" : "🧳 Đang chuẩn bị"
              }}</span>
            </div>
          </div>

          <div class="record-body">
            <p>
              📅 {{ viDate(r.starts_on)
              }}{{ r.destination ? " · 📍 " + r.destination : "" }}
            </p>
            <p>{{ done(r) }} / {{ r.items.length }} việc đã chuẩn bị</p>
            <v-progress-linear
              :model-value="(100 * done(r)) / r.items.length"
              color="primary"
              height="6"
              :aria-label="'Tiến độ ' + r.name"
            />
            <p v-if="r.note" class="trip-note">{{ r.note }}</p>
            <ul class="trip-tasks">
              <li v-for="item in r.items" :key="item.id">
                <label
                  ><input
                    type="checkbox"
                    :checked="item.checked"
                    :disabled="busy || space.role === 'viewer'"
                    @change="check(r, item)"
                  /><span :class="{ 'trip-done': item.checked }">{{
                    item.text
                  }}</span></label
                >
              </li>
            </ul>
          </div>

          <div class="record-actions">
            <div v-if="canEdit(r)" class="actions">
              <v-btn variant="text" :disabled="busy" @click="edit(r)"
                >Sửa chuyến đi</v-btn
              >
              <v-btn
                variant="text"
                color="error"
                :disabled="busy"
                @click="remove(r)"
                >Xóa chuyến đi</v-btn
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
      class="trip-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Chuẩn bị chuyến đi"
    >
      <section>
        <h2>{{ selected ? "Sửa chuyến đi" : "Tạo chuyến đi" }}</h2>
        <p>
          🏠 Toàn bộ nội dung sẽ được chia sẻ với các thành viên trong
          {{ space.name }}.
        </p>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <v-text-field
              label="Tên chuyến đi"
              v-model.trim="name"
              required
              maxlength="100"
            />
            <DateField label="Ngày khởi hành" v-model="starts" />
            <v-text-field
              label="Điểm đến"
              v-model.trim="destination"
              maxlength="160"
            />
            <v-textarea
              label="Ghi chú chuyến đi"
              v-model.trim="note"
              rows="2"
              maxlength="500"
            />
            <div class="trips-presets">
              <v-select
                label="Danh sách gợi ý"
                v-model="preset"
                :items="[
                  { title: 'Du lịch', value: 'travel' },
                  { title: 'Về quê', value: 'homecoming' },
                  { title: 'Tự soạn', value: 'blank' },
                ]"
                hide-details
              />
              <v-btn variant="tonal" @click="applyPreset">Dùng mẫu</v-btn>
            </div>
            <p>
              Mẫu chỉ là gợi ý. Bạn có thể sửa theo nhu cầu; dùng mẫu sẽ thay
              danh sách đang soạn.
            </p>
            <div
              v-for="(item, index) in tasks"
              :key="item.id"
              class="trip-edit-task"
            >
              <v-text-field
                :label="'Việc ' + (index + 1)"
                v-model.trim="item.text"
                maxlength="160"
                required
                hide-details
              />
              <v-btn
                variant="text"
                color="error"
                :aria-label="'Bỏ việc ' + (index + 1)"
                @click="removeTask(item.id)"
                >Bỏ</v-btn
              >
            </div>
            <v-btn
              variant="tonal"
              :disabled="tasks.length >= 80"
              @click="addTask"
              >Thêm việc</v-btn
            >
            <p>
              {{ tasks.length }} / 80 việc. Việc đã đánh dấu vẫn được giữ khi
              sửa nội dung; áp dụng mẫu sẽ đặt lại.
            </p>
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn type="submit" color="primary" :disabled="!tasks.length"
                >Lưu chuyến đi</v-btn
              ><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section>
    </v-dialog>
  </div>
</template>
<style>
.trips-hero {
  display: flex;
  align-items: center;
  gap: 20px;
  background: var(--soft);
}
.trips-hero > span {
  font-size: 48px;
}
.trips-module p {
  margin: 12px 0;
  overflow-wrap: anywhere;
}
.trips-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(380px, 100%), 1fr));
  gap: 16px;
}
.trip-card {
  margin: 0;
  min-width: 0;
}
.trips-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
}
.trip-note {
  white-space: pre-wrap;
}
.trip-tasks {
  list-style: none;
  padding: 0;
  margin: 16px 0;
}
.trip-tasks label {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 48px;
  cursor: pointer;
  overflow-wrap: anywhere;
}
.trip-tasks input {
  width: 22px;
  height: 22px;
  flex-shrink: 0;
  accent-color: var(--primary);
}
.trip-done {
  text-decoration: line-through;
  opacity: 0.75;
}
.trips-search,
.trips-presets {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 12px;
  align-items: center;
}
.trip-edit-task {
  display: flex;
  align-items: center;
  gap: 8px;
}
.trip-edit-task .v-input {
  min-width: 0;
}
.trip-dialog.v-dialog > .v-overlay__content {
  width: min(800px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.trip-dialog section {
  margin: 0;
  overflow: auto;
}
.trip-dialog fieldset {
  border: 0;
  min-width: 0;
  display: grid;
  gap: 12px;
}
@media (min-width: 600px) {
  .trips-search,
  .trips-presets {
    grid-template-columns: minmax(0, 1fr) auto;
  }
}
</style>
