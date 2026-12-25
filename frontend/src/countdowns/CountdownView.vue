<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import * as compactIcons from '../shared/compactIcons'

import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { ref, onUnmounted } from "vue";
import { mdiPencilOutline, mdiDeleteOutline, mdiPlus, mdiCalendarClockOutline } from '@mdi/js'
import { VDialog, VTextarea } from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
type Countdown = {
  id: number | string;
  automatic?: boolean;
  source?: string;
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
  source = ref('all'),
  automaticCount = ref(0);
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
  !r.automatic && (space.role === "owner" || (space.role === "member" && r.created_by === user));
const categoryTitle = (value: string) =>
  categories.find((c) => c.value === value)?.title ?? (({birthday:'🎂 Sinh nhật',anniversary:'🕯️ Ngày giỗ',holiday:'🎊 Ngày lễ',event:'📅 Sự kiện'} as Record<string,string>)[value] ?? '✨ Cột mốc');
async function fetch(n = 1) {
  const { data } = await api.get(root, {
    params: { q: q.value || undefined, status: status.value, source: source.value, page: n },
    signal,
  });
  rows.value = data.items;
  count.value = data.count;
  page.value = n;
  last.value = data.last_page;
  automaticCount.value = data.automatic_count ?? 0;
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
    if (code === 401) {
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
  if (busy.value || row?.automatic) return;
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
      <span class="countdown-hero-icon"><v-icon :icon="mdiCalendarClockOutline" size="28" /></span>
      <div><h2>Những ngày đáng chờ</h2><small>{{ automaticCount }} mốc tự động · {{ space.name }}</small></div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p v-if="busy||notice" role="status">{{ busy ? "Đang cập nhật cột mốc…" : notice }}</p>
    <section class="utility-controls-panel">
      <UtilityToolbar
        ><form class="countdowns-filter" @submit.prevent="load()">
          <v-text-field
            label="Tìm cột mốc"
            v-model.trim="q"
            maxlength="100"
            density="compact"
            :prepend-inner-icon="compactIcons.mdiMagnify"
            hide-details
          />
          <v-select
            label="Thời điểm"
            v-model="status"
            density="compact"
            :items="[
              { title: 'Sắp tới và hôm nay', value: 'upcoming' },
              { title: 'Đã qua', value: 'past' },
              { title: 'Tất cả', value: 'all' },
            ]"
            hide-details
          />
          <v-select v-model="source" label="Nguồn / nhóm" density="compact" hide-details :items="[
            {title:'Tất cả',value:'all'},{title:'Tự động',value:'automatic'},{title:'Tự thêm',value:'manual'},
            {title:'Sinh nhật',value:'birthday'},{title:'Ngày giỗ',value:'anniversary'},{title:'Ngày lễ',value:'holiday'},{title:'Lịch gia đình',value:'event'}]" />
          <div class="countdown-filter-actions">
          <v-btn v-if="space.role!=='viewer'" color="primary" :prepend-icon="mdiPlus" :disabled="busy" @click="edit()">Thêm mốc</v-btn>
          <CompactAction type="submit" color="primary" variant="tonal" :disabled="busy"
             label="Tìm cột mốc" :icon="compactIcons.mdiMagnify" />
          <CompactAction :disabled="busy" @click="load()" label="Làm mới" :icon="compactIcons.mdiRefresh" />
          </div>
        </form></UtilityToolbar
      >
    </section>
    <p>{{ count }} cột mốc phù hợp</p>
    <p v-if="!busy && !rows.length">
      Không có cột mốc phù hợp. Thử đổi nhóm hoặc thời điểm.
    </p>
    <RecordView preference="countdowns">
      <div data-records class="countdowns-grid">
        <section v-for="r in rows" :key="r.id" class="countdown-card" :class="{'is-today':r.days===0,'is-past':r.days<0}">
          <div class="countdown-heading">
            <span>{{ categoryTitle(r.category) }} <small v-if="r.automatic" class="countdown-auto">Tự động</small></span>
          </div>

          <div class="countdown-main">
            <div class="countdown-days"><strong>{{ r.days===0?'🎉':Math.abs(r.days) }}</strong><span>{{ r.days===0?'Hôm nay':r.days>0?'ngày nữa':'ngày đã qua' }}</span></div>
            <div class="countdown-meta"><h3>{{ r.name }}</h3><time :datetime="r.target_on">{{ viDate(r.target_on) }}</time></div>
          </div>
          <span v-if="r.note&&!r.automatic" class="countdown-note" :title="r.note">{{ r.note }}</span>
          <div class="countdown-footer">
            <small :title="r.source">{{ r.source }}</small>
            <div class="actions" v-if="canEdit(r)"><v-btn :icon="mdiPencilOutline" variant="tonal" color="primary" size="small" aria-label="Sửa cột mốc" :disabled="busy" @click="edit(r)" /><v-btn :icon="mdiDeleteOutline" variant="text" color="error" size="small" aria-label="Xóa cột mốc" :disabled="busy" @click="remove(r)" /></div>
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
.countdowns-module { min-width:0; }
.countdowns-module p { margin:10px 0;overflow-wrap:anywhere; }
.countdowns-module .countdowns-hero { display:flex;gap:12px;align-items:center;padding:16px;border:1px solid var(--line);border-radius:14px;background:linear-gradient(115deg,var(--soft),var(--card)); }
.countdown-hero-icon { width:44px;height:44px;display:grid;place-items:center;background:var(--card);border-radius:12px;color:var(--accent); }
.countdowns-hero h2 { margin:0;font-size:20px; }.countdowns-hero small { color:var(--muted);font-size:12px; }
.countdowns-module .utility-toolbar form.countdowns-filter { display:grid;grid-template-columns:minmax(150px,2fr) minmax(140px,1fr) minmax(140px,1fr) auto;gap:8px;align-items:center;flex-basis:100%; }
.countdowns-module .countdown-filter-actions { display:flex;align-items:center;justify-content:flex-end;gap:8px;min-width:0; }
.countdowns-module .countdown-filter-actions .v-btn { margin:0;flex-shrink:0;min-height:44px; }
.countdowns-module .record-view [data-records] { gap:12px; }
.countdowns-module .record-view [data-records]>.countdown-card { display:flex;flex-direction:column;gap:12px;padding:16px;border-radius:16px;min-width:0;background:var(--card);box-shadow:0 3px 12px #18364806; }
.countdowns-module .countdown-heading>span { display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:11px;color:var(--muted); }
.countdowns-module .countdown-auto { background:var(--soft);color:var(--accent);padding:3px 7px;border-radius:6px;font-size:10px;white-space:nowrap; }
.countdowns-module .countdown-main { display:grid;grid-template-columns:76px minmax(0,1fr);align-items:center;gap:14px; }
.countdowns-module .countdown-days { display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:80px;padding:8px 4px;background:var(--soft);color:var(--accent);border-radius:14px; }
.countdowns-module .countdown-days strong { font-size:34px;line-height:1.1;letter-spacing:-1px;font-variant-numeric:tabular-nums; }
.countdowns-module .countdown-days span { font-size:10px;margin-top:4px;line-height:1.3; }
.countdowns-module .countdown-meta { display:grid;gap:7px;min-width:0; }
.countdowns-module .countdown-meta h3 { margin:0;font-size:16px;line-height:1.45;overflow-wrap:anywhere;color:var(--ink); }
.countdowns-module .countdown-meta time { font-size:12px;color:var(--muted);font-variant-numeric:tabular-nums; }
.countdowns-module .countdown-footer { display:flex;align-items:center;gap:8px;border-top:1px solid var(--line);padding-top:9px;margin-top:auto;min-width:0; }
.countdowns-module .countdown-footer>small { flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px;color:var(--muted); }
.countdowns-module .countdown-footer .actions { display:flex;flex-wrap:nowrap;gap:2px;margin:0 0 0 auto; }
.countdowns-module .countdown-footer .v-btn { min-width:40px;width:40px;min-height:44px; }
.countdowns-module .countdown-note { color:var(--muted);font-size:11px;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden; }
.countdowns-module .record-view [data-records]>.is-today { border-color:var(--accent);background:linear-gradient(145deg,var(--soft),var(--card)); }
.countdowns-module .is-past .countdown-days { color:var(--muted);background:var(--shade); }
.countdowns-module .record-view-list [data-records]>.countdown-card { display:grid;grid-template-columns:150px minmax(0,1fr) minmax(140px,220px);align-items:center;gap:16px; }
.countdowns-module .record-view-list .countdown-heading>span { flex-wrap:wrap;justify-content:flex-start; }
.countdowns-module .record-view-list .countdown-footer { border:0;padding:0;margin:0; }
.countdowns-module .record-view-list .countdown-note { grid-column:2/-1; }
.countdown-dialog.v-dialog>.v-overlay__content { width:min(800px,100% - 24px);max-width:none;margin:12px;max-height:calc(100dvh - 24px); }
.countdown-dialog section { margin:0;overflow:auto; }.countdown-dialog fieldset { border:0;min-width:0;display:grid;gap:12px; }
@media(max-width:959px) {
 .countdowns-module .utility-toolbar form.countdowns-filter { grid-template-columns:repeat(2,minmax(0,1fr));gap:8px; }
 .countdowns-module .countdowns-filter>.v-text-field:first-child,.countdowns-module .countdown-filter-actions { grid-column:1/-1; }
 .countdowns-module .countdown-filter-actions>.v-btn:not(.compact-action) { margin-right:auto; }
 .countdowns-module .record-view [data-records] { grid-template-columns:repeat(auto-fill,minmax(min(270px,100%),1fr));gap:10px; }
 .countdowns-module .record-view [data-records]>.countdown-card { padding:13px;gap:10px; }
 .countdowns-module .countdown-main { grid-template-columns:68px minmax(0,1fr);gap:12px; }.countdowns-module .countdown-days { min-height:72px;border-radius:12px; }.countdowns-module .countdown-days strong { font-size:30px; }.countdowns-module .countdown-meta h3 { font-size:15px; }
 .countdowns-module .record-view-list [data-records]>.countdown-card { grid-template-columns:minmax(0,1fr);gap:9px; }.countdowns-module .record-view-list .countdown-heading>span { justify-content:space-between;flex-wrap:nowrap; }.countdowns-module .record-view-list .countdown-footer { border-top:1px solid var(--line);padding-top:8px; }.countdowns-module .record-view-list .countdown-note { grid-column:auto; }
}
@media(prefers-reduced-motion:no-preference) { .countdowns-module .countdown-card { animation:countdown-enter .18s ease-out; }@keyframes countdown-enter { from {opacity:0;transform:translateY(3px)}to {opacity:1;transform:none} } }
</style>
