<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import * as compactIcons from '../shared/compactIcons'

import HistoryControls from "../shared/HistoryControls.vue"
import ToolRecordDetail from "./ToolRecordDetail.vue";
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import FineLookup from "../daily/FineLookup.vue";
import DailyTools from "../daily/DailyTools.vue";
import type { DailyKey } from "../calendar/utilityCatalog";
import FamilyTree from "./FamilyTree.vue";
import {
  mdiArrowDownRight,
  mdiHeartOutline,
  mdiLinkOff,
  mdiLinkPlus,
  mdiClose,
  mdiCarOutline,
  mdiShieldCheckOutline,
  mdiReceiptTextClockOutline,
  mdiChevronRight,
  mdiPencilOutline,
  mdiTrashCanOutline,
} from "@mdi/js";
import { vehicleTypes, plateLabel, vehicleIcon, maintenanceStatus } from "./vehicles";
import {
  VDialog,
  VCard,
  VCardActions,
  VCheckbox,
  VDefaultsProvider,
} from "vuetify/components";
import { ref, computed, onUnmounted, watch } from "vue";
const props = defineProps<{ initialModule?: Module }>();
const inspection = ref<{ key: DailyKey; title: string }>();
const emit = defineEmits<{ "module-change": [module: Module] }>();
import { api, useAccount } from "../account/store";
import axios from "axios";
import DateField from "../calendar/DateField.vue";
import { today, viDate } from "../calendar/dates";
import { money } from "../finance/ledger";
import {
  modules,
  fields,
  dates,
  logKinds,
  type Module,
  type RecordItem,
  type Detail,
  type Edge,
} from "./config";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id;
const choices = (Object.keys(modules) as Module[]).filter((m) =>
  space.type === "family_group"
    ? m === "people"
    : space.type === "household"
      ? m !== "people"
      : m === "bills",
);
const module = ref<Module>(
  props.initialModule && choices.includes(props.initialModule)
    ? props.initialModule
    : choices[0],
);
const base = computed(
  () => "/tools/" + space.type + "/" + space.id + "/" + module.value,
);
const genderLabels: Record<string, string> = {
  male: "Nam",
  female: "Nữ",
  other: "Khác",
  unspecified: "Không tiết lộ",
};
const accountCandidates = ref<{ id: number; name: string }[]>([]),
  linkedUser = ref<number | null>(null);
const rows = ref<RecordItem[]>([]),
  recordPage = ref(1),
  recordLastPage = ref(1),
  recordCount = ref(0),
  edges = ref<Edge[]>([]),
  detail = ref<Detail>(),
  busy = ref(false),
  error = ref(""),
  editing = ref(false);
const editingId = ref<number>(),
  logEditing = ref(false);
const vehicleDetailOpen = ref(false);
const vehicleLogFilter = ref("all");
const vehicleServiceTotal = computed(() => BigInt(detail.value?.service_total ?? "0"));
const vehicleVisibleLogs = computed(() => detail.value?.logs ?? []);
const deletingRow = ref<RecordItem>();
const canManageRow = (row: RecordItem) =>
  space.role === "owner" ||
  (space.role === "member" && row.created_by === user);
async function editFromList(row: RecordItem) {
  if (busy.value) return;
  await run(() => show(row.id, false));
  if (!error.value && detail.value?.record.id === row.id)
    edit(detail.value.record);
}
function confirmDeleteRow(row: RecordItem) {
  error.value = "";
  deletingRow.value = row;
}
function deleteRow() {
  const row = deletingRow.value;
  if (!row) return;
  run(async () => {
    await api.delete(base.value + "/" + row.id, {
      data: { version: row.version },
      signal,
    });
    deletingRow.value = undefined;
    if (id.value === row.id) {
      detail.value = undefined;
      id.value = undefined;
      vehicleDetailOpen.value = false;
    }
    await list();
  });
}
const id = ref<number>(),
  name = ref(""),
  values = ref<Record<string, string | number>>({});
const extra = ref<{ label: string; date: string; recurrence: string }[]>([]);
const serviceAlert = ref(false);
const serviceLabel = "Bảo dưỡng xe";
function serviceSchedule() {
  const reminders = [...extra.value];
  if (module.value === "vehicles" && serviceAlert.value && values.value.maintenance) {
    const date = String(values.value.maintenance);
    if (!reminders.some(r => r.date === date && r.label === serviceLabel))
      reminders.push({ date, label: serviceLabel, recurrence: "once" });
  }
  return reminders;
}
const remind = ref(false),
  remindDay = ref(today()),
  recurrence = ref("once");
const day = ref(today()),
  kind = ref("fuel"),
  amount = ref("0"),
  odo = ref("0"),
  litres = ref(""),
  full = ref(false),
  note = ref("");
const recordExpense = ref(false);
const financeLoading = ref(false);
const financeWallets = ref<{ id: number; name: string }[]>([]);
const financeCategories = ref<{ id: number; name: string }[]>([]);
const financeWalletId = ref<number | null>(null);
const financeCategoryId = ref<number | null>(null);
const financeRequestId = ref(crypto.randomUUID());
const from = ref<number>(),
  to = ref<number>(),
  relation = ref("parent");
const linkEditing = ref(false);
function openRelationship() {
  from.value = id.value;
  to.value = undefined;
  relation.value = "parent";
  error.value = "";
  linkEditing.value = true;
}
watch(from, () => {
  if (to.value === from.value) to.value = undefined;
});
if (module.value === "bills") kind.value = "payment";
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
const write = computed(
  () =>
    space.role === "owner" ||
    (space.role === "member" &&
      (!detail.value || detail.value.record.created_by === user)),
);
async function run(work: () => Promise<void>) {
  if (busy.value) return;
  busy.value = true;
  error.value = "";
  try {
    await work();
  } catch (e) {
    if (signal.aborted) return;
    const code = axios.isAxiosError(e) ? e.response?.status : 0;
    if (code === 401 || code === 419) {
      account.$reset();
      return;
    }
    const responseMessage = axios.isAxiosError(e) ? e.response?.data?.message : undefined;
    const fieldErrors = axios.isAxiosError(e) ? e.response?.data?.errors : undefined;
    error.value =
      code === 422
        ? (typeof responseMessage === "string" && !/unprocessable|given data|validation/i.test(responseMessage)
            ? responseMessage
            : fieldErrors?.day
              ? "Ngày ghi nhận phải từ 01/01/2000 đến hôm nay."
              : fieldErrors?.odo
                ? "Kiểm tra lại số km."
                : fieldErrors?.amount
                  ? "Chi phí phải là số nguyên không âm."
                  : "Kiểm tra lại ngày, loại nhật ký và các thông tin đã nhập.")
        : code === 409
          ? "Dữ liệu đã thay đổi hoặc yêu cầu bị trùng. Hãy làm mới."
          : "Không cập nhật được. Kiểm tra kết nối và quyền.";
    if (code === 403 || code === 404) {
      detail.value = undefined;
      rows.value = [];
      editing.value = false;
      logEditing.value = false;
    }
  } finally {
    busy.value = false;
  }
}
async function list(targetPage = recordPage.value) {
  if (module.value === "people") {
    const all: RecordItem[] = [];
    let page = 1, last = 1;
    do {
      const { data } = await api.get(base.value, { params: { page }, signal });
      all.push(...data.items);
      edges.value = data.relationships;
      accountCandidates.value = data.account_candidates ?? [];
      last = data.last_page;
      page++;
    } while (page <= last);
    rows.value = all;
    recordPage.value = 1;
    recordLastPage.value = 1;
    recordCount.value = all.length;
    return;
  }
  const { data } = await api.get(base.value, { params: { page: targetPage }, signal });
  if (targetPage > data.last_page && data.last_page > 0) {
    return list(data.last_page);
  }
  rows.value = data.items;
  recordPage.value = targetPage;
  recordLastPage.value = data.last_page;
  recordCount.value = data.count ?? 0;
}
function load() {
  run(async () => {
    recordPage.value = 1;
    await list(1);
    if (id.value) await show(id.value, false);
  });
}
const logQuery = ref("")
async function show(key: number, reveal = true, logsPage = 1) {
  if (reveal || id.value !== key) logQuery.value = "";
  detail.value = (
    await api.get<Detail>(base.value + "/" + key, {
      params: { logs_q: logQuery.value || undefined, logs_page: logsPage, logs_kind: module.value === "vehicles" ? vehicleLogFilter.value : "all" },
      signal,
    })
  ).data;
  id.value = key;
  if (module.value === "vehicles" && reveal) vehicleDetailOpen.value = true;
  linkedUser.value = detail.value.record.linked_user_id ?? null;
  odo.value = String(detail.value.record.details.odo ?? 0);
  if (
    detail.value.record.vehicle_type === "electric_motorcycle" &&
    kind.value === "fuel"
  )
    kind.value = "maintenance";
}
function updateVehicleLogFilter(value: string | null) {
  vehicleLogFilter.value = value || "all";
  if (id.value && module.value === "vehicles") run(() => show(id.value!, false, 1));
}
function linkAccount() {
  run(async () => {
    await api.put(
      base.value + "/" + id.value + "/account",
      { user_id: linkedUser.value, version: detail.value!.record.version },
      { signal },
    );
    await list();
    await show(id.value!);
  });
}
function switchModule(m: Module) {
  if (busy.value) return;
  logEditing.value = false;
  vehicleDetailOpen.value = false;
  deletingRow.value = undefined;
  module.value = m;
  recordPage.value = 1;
  emit("module-change", m);
  detail.value = undefined;
  id.value = undefined;
  editing.value = false;
  kind.value = m === "bills" ? "payment" : "fuel";
  load();
}
const vehicleType = ref<RecordItem["vehicle_type"]>(null),
  licensePlate = ref("");
function edit(row?: RecordItem) {
  vehicleType.value = row?.vehicle_type ?? null;
  licensePlate.value = row?.license_plate ?? "";
  if (busy.value) return;
  editingId.value = row?.id;
  name.value = row?.name ?? "";
  values.value = { ...(row?.details ?? {}) };
  remind.value = !!detail.value?.reminder && !!row;
  remindDay.value = detail.value?.reminder?.starts_on ?? today();
  recurrence.value = detail.value?.reminder?.recurrence ?? "once";
  extra.value =
    (row ? detail.value?.reminders : [])?.map((r) => ({ ...r })) ?? [];
  const index = module.value === "vehicles" ? extra.value.findIndex(r =>
    r.label === serviceLabel && r.date === values.value.maintenance && r.recurrence === "once") : -1;
  serviceAlert.value = index >= 0;
  if (index >= 0) extra.value.splice(index, 1);
  editing.value = true;
}
function dateToggle(key: string, checked: boolean) {
  if (checked) values.value[key] = today();
  else delete values.value[key];
}
async function save() {
  await run(async () => {
    const body = {
      reminders: serviceSchedule(),
      name: name.value,
      details: values.value,
      ...(module.value === "vehicles"
        ? {
            vehicle_type: vehicleType.value,
            license_plate: licensePlate.value.trim() || null,
          }
        : {}),
      version: detail.value?.record.version,
      reminder: remind.value
        ? {
            date: remindDay.value,
            label: module.value === "people" ? "Ngày giỗ" : "Nhắc hạn",
            recurrence: recurrence.value,
          }
        : null,
    };
    if (editingId.value) {
      await api.put(base.value + "/" + editingId.value, body, { signal });
      id.value = editingId.value;
    } else id.value = (await api.post(base.value, body, { signal })).data.id;
    editing.value = false;
    await list();
    await show(id.value!, module.value !== "vehicles");
  });
}
async function remove() {
  if (
    !detail.value ||
    !await ask('Xóa',
      "Xóa vĩnh viễn hồ sơ, quan hệ, nhật ký, hóa đơn và mọi nhắc lịch liên kết?",
    )
  )
    return;
  run(async () => {
    await api.delete(base.value + "/" + id.value, {
      data: { version: detail.value!.record.version },
      signal,
    });
    detail.value = undefined;
    id.value = undefined;
    await list();
  });
}
const editingLog = ref<Detail["logs"][number]>();
const editedLogAmount = ref("");
const editedLogNote = ref("");
const editRecordExpense = ref(false);
const editFinanceRequestId = ref("");
watch(module, () => {
  inspection.value = undefined
  editingLog.value = undefined;
});
async function changeLog(item: Detail["logs"][number], drop = false) {
  if (!drop) {
    editingLog.value = item;
    editedLogAmount.value = String(item.amount);
    editedLogNote.value = item.note ?? "";
    editRecordExpense.value = false;
    editFinanceRequestId.value = crypto.randomUUID();
    error.value = "";
    return;
  }
  if (
    !await ask(drop ? 'Xóa' : 'Lưu thay đổi',
      drop
        ? "Xóa nhật ký? Chỉ hoàn kỳ hóa đơn mới nhất khi hạn chưa bị sửa."
        : "Sửa số tiền và ghi chú?",
    )
  )
    return;
  run(async () => {
    await api.request({
      method: drop ? "delete" : "put",
      url: base.value + "/" + id.value + "/logs/" + item.id,
      data: { version: item.version },
      signal,
    });
    await show(id.value!);
  });
}
async function toggleEditExpense(value: boolean | null) {
  editRecordExpense.value = !!value;
  if (!editRecordExpense.value) return;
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
    editRecordExpense.value = false;
    const code = axios.isAxiosError(e) ? e.response?.status : 0;
    error.value = code === 404 ? "Thu chi chưa được bật trong không gian này." : code === 403
      ? "Bạn không có quyền ghi vào Thu chi trong không gian này."
      : "Không tải được ví và danh mục chi.";
  } finally {
    financeLoading.value = false;
  }
}
function saveLogEdit() {
  if (!editingLog.value) return;
  const item = editingLog.value;
  run(async () => {
    await api.put(
      base.value + "/" + id.value + "/logs/" + item.id,
      {
        version: item.version,
        amount: editedLogAmount.value,
        note: editedLogNote.value,
        ...(editRecordExpense.value ? {
          record_expense: true,
          finance_wallet_id: financeWalletId.value,
          finance_category_id: financeCategoryId.value,
          finance_request_id: editFinanceRequestId.value,
        } : {}),
      },
      { signal },
    );
    editingLog.value = undefined;
    editRecordExpense.value = false;
    await show(id.value!);
  });
}
function link() {
  run(async () => {
    await api.post(
      base.value + "/relationships",
      {
        from_person_id: from.value,
        to_person_id: to.value,
        kind: relation.value,
      },
      { signal },
    );
    await list();
    linkEditing.value = false;
  });
}
async function unlink(edge: Edge) {
  if (await ask('Gỡ', "Gỡ quan hệ này?"))
    run(async () => {
      await api.delete(base.value + "/relationships/" + edge.id, { signal });
      await list();
    });
}
const logId = ref(crypto.randomUUID());
watch(logEditing, (open) => {
  if (!open) recordExpense.value = false;
});
function closeLog() {
  recordExpense.value = false;
  logEditing.value = false;
  error.value = "";
}
async function toggleExpense(value: boolean | null) {
  recordExpense.value = !!value;
  if (!recordExpense.value) return;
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
      error.value = "Thêm ví và danh mục chi trong Thu chi trước khi liên kết khoản này.";
  } catch (e) {
    recordExpense.value = false;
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
function log() {
  run(async () => {
    const ml = /^\d+(?:[.,]\d{1,3})?$/.test(litres.value)
      ? Math.round(Number(litres.value.replace(",", ".")) * 1000)
      : null;
    await api.post(
      base.value + "/" + id.value + "/logs",
      {
        day: day.value,
        kind: kind.value,
        amount: amount.value,
        ...(module.value === "vehicles"
          ? { odo: odo.value, millilitres: ml, full: full.value }
          : {}),
        note: note.value,
        request_id: logId.value,
        ...(recordExpense.value
          ? {
              record_expense: true,
              finance_wallet_id: financeWalletId.value,
              finance_category_id: financeCategoryId.value,
              finance_request_id: financeRequestId.value,
            }
          : {}),
      },
      { signal },
    );
    logEditing.value = false;
    logId.value = crypto.randomUUID();
    financeRequestId.value = crypto.randomUUID();
    recordExpense.value = false;
    await show(id.value!);
  });
}
function upload(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0];
  if (!file) return;
  run(async () => {
    const data = new FormData();
    data.append("file", file);
    await api.post(base.value + "/" + id.value + "/attachments", data, {
      signal,
    });
    await show(id.value!);
  });
}
function download(file: number) {
  run(async () => {
    const data = (
      await api.get(base.value + "/" + id.value + "/attachments/" + file, {
        signal,
        responseType: "blob",
      })
    ).data;
    const a = document.createElement("a");
    a.href = URL.createObjectURL(data);
    a.download = "hoa-don";
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  });
}
const label = (key: number) =>
  rows.value.find((r) => r.id === key)?.name ?? "Thành viên";
const relatives = computed(() =>
  id.value
    ? edges.value.filter(
        (e) => e.from_person_id === id.value || e.to_person_id === id.value,
      )
    : edges.value,
);
load();
</script>
<template>
  <div class="tool-module utility-compact">
    <div class="tool-toolbar">
      <div class="tool-toolbar-heading">
        <h2>🏡 {{ modules[module] }}</h2>
        <p>{{ space.name }} · Hồ sơ và những điều cần nhớ.</p>
      </div>
      <UtilityToolbar>
        <v-select
          :model-value="module"
          label="Phân hệ"
          :items="choices.map((value) => ({ value, title: modules[value] }))"
          :disabled="busy"
          @update:model-value="switchModule"
        />
        <div class="actions">
          <CompactAction :disabled="busy" @click="load" label="Làm mới" :icon="compactIcons.mdiRefresh" /><v-btn
            v-if="space.role !== 'viewer'"
            color="primary"
            :disabled="busy"
            @click="edit()"
            >Thêm mới</v-btn
          >
        </div>
      </UtilityToolbar>
    </div>
    <v-alert
      v-if="error && !editing && !logEditing && !editingLog"
      type="error"
      >{{ error }}</v-alert
    >
    <p v-if="busy" role="status">Đang xử lý…</p>
    <v-dialog
      :model-value="!!deletingRow"
      max-width="520"
      class="tool-dialog"
      attach=".v-application"
      :persistent="busy"
      @update:model-value="
        (value) => {
          if (!value) deletingRow = undefined;
        }
      "
      aria-label="Xác nhận xóa hồ sơ"
    >
      <v-card class="tool-edit-card">
        <header class="tool-edit-header">
          <h2>Xóa hồ sơ?</h2>
          <v-btn
            icon
            variant="text"
            :disabled="busy"
            aria-label="Hủy xóa"
            @click="deletingRow = undefined"
            ><v-icon :icon="mdiClose"
          /></v-btn>
        </header>
        <div class="registry-delete-body">
          <p>
            Bạn muốn xóa <strong>{{ deletingRow?.name }}</strong>?
          </p>
          <p>
            Nhật ký, hóa đơn và lời nhắc liên kết cũng bị xóa. Thao tác này
            không thể hoàn tác.
          </p>
          <v-alert v-if="error" type="error">{{ error }}</v-alert>
        </div>
        <v-card-actions class="tool-edit-footer"
          ><v-btn :disabled="busy" @click="deletingRow = undefined">Hủy</v-btn
          ><v-btn
            color="error"
            variant="flat"
            :loading="busy"
            :disabled="busy"
            @click="deleteRow"
            >Xóa hồ sơ</v-btn
          ></v-card-actions
        >
      </v-card>
    </v-dialog>
    <v-dialog
      :model-value="!!editingLog"
      max-width="640"
      class="tool-dialog"
      attach=".v-application"
      :persistent="busy"
      @update:model-value="
        (value) => {
          if (!value) editingLog = undefined;
        }
      "
      aria-label="Sửa chi phí nhật ký"
    >
      <v-card class="tool-edit-card">
        <header class="tool-edit-header">
          <div>
            <span class="tool-edit-eyebrow">{{ modules[module] }}</span>
            <h2>Sửa chi phí nhật ký</h2>
          </div>
          <v-btn
            icon
            variant="text"
            :disabled="busy"
            aria-label="Đóng sửa chi phí"
            @click="editingLog = undefined"
            ><v-icon :icon="mdiClose"
          /></v-btn>
        </header>
        <form
          id="tool-log-edit"
          class="tool-edit-body"
          @submit.prevent="saveLogEdit"
        >
          <fieldset class="tool-fields" :disabled="busy">
            <v-text-field
              v-model="editedLogAmount"
              class="tool-field-wide"
              label="Chi phí (₫)"
              variant="outlined"
              hide-details="auto"
              inputmode="numeric"
              pattern="[0-9]+"
              required
            />
            <v-text-field
              v-model="editedLogNote"
              class="tool-field-wide"
              label="Ghi chú nhật ký"
              variant="outlined"
              hide-details="auto"
              maxlength="240"
            />
            <p v-if="editingLog?.finance_linked" class="tool-finance-status">
              Đã ghi khoản này vào Thu chi.
            </p>
            <template v-else-if="['vehicles', 'bills'].includes(module)">
              <v-checkbox
                :model-value="editRecordExpense"
                label="Bổ sung khoản này vào Thu chi"
                :loading="financeLoading"
                :disabled="busy || financeLoading"
                hide-details
                @update:model-value="toggleEditExpense"
              />
              <div v-if="editRecordExpense" class="tool-fields">
                <v-select v-model="financeWalletId" :items="financeWallets" item-title="name" item-value="id" label="Ví chi" variant="outlined" hide-details="auto" />
                <v-select v-model="financeCategoryId" :items="financeCategories" item-title="name" item-value="id" label="Danh mục chi" variant="outlined" hide-details="auto" />
              </div>
            </template>
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
          </fieldset>
        </form>
        <v-card-actions class="tool-edit-footer"
          ><v-btn :disabled="busy" @click="editingLog = undefined">Hủy</v-btn
          ><v-btn
            type="submit"
            form="tool-log-edit"
            variant="flat"
            color="primary"
            :loading="busy"
            :disabled="busy || financeLoading || (editRecordExpense && (!financeWalletId || !financeCategoryId || Number(editedLogAmount) < 1))"
            >Lưu thay đổi</v-btn
          ></v-card-actions
        >
      </v-card>
    </v-dialog>
    <v-dialog
      v-model="editing"
      class="tool-dialog"
      attach=".v-application"
      max-width="960"
      :persistent="busy"
      aria-label="Biểu mẫu hồ sơ"
      ><v-card class="tool-edit-card">
        <header class="tool-edit-header">
          <div>
            <span class="tool-edit-eyebrow">{{ modules[module] }}</span>
            <h2>{{ editingId ? "Chỉnh sửa hồ sơ" : "Thêm hồ sơ mới" }}</h2>
          </div>
          <v-btn
            :disabled="busy"
            icon
            variant="text"
            aria-label="Đóng biểu mẫu"
            @click="editing = false"
            ><v-icon :icon="mdiClose"
          /></v-btn>
        </header>
        <v-defaults-provider
          :defaults="{
            VTextField: {
              variant: 'outlined',
              density: 'comfortable',
              hideDetails: 'auto',
            },
            VSelect: { density: 'comfortable' },
          }"
        >
          <form
            id="tool-profile-form"
            class="tool-edit-body"
            @submit.prevent="save"
          >
            <fieldset :disabled="busy" class="tool-fields">
              <v-text-field
                v-model.trim="name"
                required
                maxlength="100"
                :label="module === 'people' ? 'Họ tên' : 'Tên'"
              />
              <template v-if="module === 'vehicles'">
                <v-select
                  v-model="vehicleType"
                  label="Loại xe"
                  :items="vehicleTypes"
                />
                <v-text-field
                  v-model.trim="licensePlate"
                  label="Biển số xe"
                  maxlength="20"
                  autocomplete="off"
                  hint="Có thể nhập dấu cách, chấm hoặc gạch ngang; bỏ trống nếu chưa có."
                  persistent-hint
                />
              </template>
              <template v-for="(label, key) in fields[module]" :key="key">
                <div v-if="dates.includes(key)" class="tool-date-field">
                  <label
                    ><input
                      type="checkbox"
                      :checked="key in values"
                      @change="
                        dateToggle(
                          key,
                          ($event.target as HTMLInputElement).checked,
                        )
                      "
                    />
                    {{ label }}</label
                  >
                  <DateField
                    v-if="key in values"
                    v-model="values[key] as string"
                    :label="label"
                    :earliest="
                      module === 'people' ? '1900-01-01' : '2000-01-01'
                    "
                  />
                  <v-checkbox v-if="module === 'vehicles' && key === 'maintenance' && key in values"
                    v-model="serviceAlert" color="primary" hide-details
                    :disabled="!serviceAlert && extra.length >= 8"
                    label="Nhắc cả hộ trước 3 ngày" />
                  <small v-if="module === 'vehicles' && key === 'maintenance' && key in values && !serviceAlert && extra.length >= 8">Đã đủ 8 hạn nhắc. Gỡ một hạn để thêm.</small>
                </div>
                <v-text-field
                  v-else
                  v-model="values[key]"
                  :label="label"
                  :inputmode="
                    ['odo', 'amount', 'period', 'next_km'].includes(key)
                      ? 'numeric'
                      : 'text'
                  "
                />
              </template>
              <v-text-field
                v-model="values.note"
                class="tool-field-wide"
                label="Ghi chú chia sẻ trong không gian này"
                maxlength="240"
              />
              <label
                ><input type="checkbox" v-model="remind" /> Liên kết lời nhắc
                vào lịch chung</label
              >
              <template v-if="remind"
                ><DateField v-model="remindDay" label="Ngày nhắc" /><v-select
                  v-model="recurrence"
                  label="Lặp nhắc"
                  :items="[
                    { title: 'Một lần', value: 'once' },
                    { title: 'Hằng tháng', value: 'monthly' },
                    { title: 'Hằng năm dương', value: 'yearly' },
                    { title: 'Hằng năm âm (tháng thường)', value: 'lunar' },
                  ]"
              /></template>
              <p v-if="remind">
                Nhắc trước 3 ngày. Ngày nhắc là ngày dương đối chiếu, chọn lặp
                âm để giữ ngày âm tương ứng. Có thể tra bằng tiện ích đổi ngày.
              </p>
              <h3>Các hạn nhắc bổ sung</h3>
              <div v-for="(r, i) in extra" :key="i" class="tool-fields">
                <v-text-field
                  v-model="r.label"
                  label="Tên hạn nhắc"
                  maxlength="30"
                />
                <DateField v-model="r.date" label="Ngày hạn" />
                <v-select
                  v-model="r.recurrence"
                  label="Chu kỳ nhắc"
                  :items="[
                    { title: 'Một lần', value: 'once' },
                    { title: 'Hằng tháng', value: 'monthly' },
                    { title: 'Hằng năm', value: 'yearly' },
                    { title: 'Hằng năm âm', value: 'lunar' },
                  ]"
                />
                <v-btn @click="extra.splice(i, 1)" color="error" variant="text"
                  >Gỡ hạn nhắc</v-btn
                >
              </div>
              <v-btn
                :disabled="serviceSchedule().length >= 8"
                @click="
                  extra.push({
                    label: module === 'bills' ? 'Hạn thanh toán' : 'Hạn nhắc',
                    date: today(),
                    recurrence: 'once',
                  })
                "
                >Thêm hạn nhắc</v-btn
              >
              <v-alert v-if="error" type="error">{{ error }}</v-alert>
            </fieldset>
          </form>
        </v-defaults-provider>
        <v-card-actions class="tool-edit-footer">
          <v-btn :disabled="busy" variant="text" @click="editing = false"
            >Hủy</v-btn
          >
          <v-btn
            type="submit"
            form="tool-profile-form"
            color="primary"
            variant="flat"
            :loading="busy"
            :disabled="busy || !name"
            >Lưu hồ sơ</v-btn
          >
        </v-card-actions>
      </v-card></v-dialog
    >
    <div
      class="tool-grid"
      :class="{
        'has-detail': !!detail && module !== 'vehicles',
        'people-grid': module === 'people',
      }"
    >
      <section>
        <h2>{{ module === "people" ? "🌳 Cây gia đình" : modules[module] }}</h2>
        <div v-if="module === 'vehicles'" class="d-flex flex-wrap align-center ga-2">
          <FineLookup />
          <v-btn variant="tonal" color="primary" @click="inspection = { key: 'inspection', title: 'Tra cứu đăng kiểm' }">Tra đăng kiểm</v-btn>
          <DailyTools v-model="inspection" />
        </div>
        <FamilyTree
          v-if="module === 'people'"
          :people="rows"
          :edges="edges"
          :selected="id"
          @pick="run(() => show($event))"
        />
        <p v-if="!rows.length">
          Chưa có dữ liệu. Chỉ nhập thông tin giả khi thử nghiệm.
        </p>
        <details v-if="module === 'people'" class="family-directory">
          <summary>Danh sách thành viên</summary>
          <div class="tool-record-list">
            <button
              v-for="row in rows"
              :key="row.id"
              class="tool-person"
              :aria-pressed="id === row.id"
              @click="run(() => show(row.id))"
            >
              {{ row.name }}
            </button>
          </div>
        </details>
        <RecordView v-else :preference="`registry-${module}`"
          ><div data-records class="tool-record-list">
            <article
              v-for="row in rows"
              :key="row.id"
              class="registry-record"
              :class="{ 'is-selected': id === row.id }"
            >
              <button
                type="button"
                class="tool-person"
                :disabled="busy"
                :aria-label="'Xem chi tiết ' + row.name"
                @click="run(() => show(row.id))"
              >
                <span class="registry-record-icon" aria-hidden="true"
                  ><v-icon
                    :icon="
                      module === 'vehicles'
                        ? mdiCarOutline
                        : module === 'assets'
                          ? mdiShieldCheckOutline
                          : mdiReceiptTextClockOutline
                    "
                    size="23"
                /></span>
                <span class="registry-record-copy">
                  <strong>{{ row.name }}</strong>
                  <small v-if="module === 'vehicles'"
                    >{{
                      vehicleTypes.find((t) => t.value === row.vehicle_type)
                        ?.title ?? "Chưa phân loại"
                    }}
                    ·
                    {{ plateLabel(row.license_plate, row.vehicle_type) }}</small
                  >
                  <small v-else>{{ modules[module] }}</small>
                  <small v-if="module === 'vehicles' && maintenanceStatus(row)" class="text-primary">{{ maintenanceStatus(row) }}</small>
                </span>
                <v-icon
                  :icon="mdiChevronRight"
                  size="18"
                  class="registry-record-arrow"
                />
              </button>
              <div v-if="canManageRow(row)" class="registry-record-actions">
                <v-btn
                  variant="tonal"
                  color="primary"
                  :disabled="busy"
                  :aria-label="'Sửa ' + row.name"
                  @click="editFromList(row)"
                  :title="'Sửa ' + row.name"
                  ><v-icon :icon="mdiPencilOutline" size="18" /><span class="registry-action-label">Sửa</span></v-btn
                >
                <v-btn
                  variant="text"
                  color="error"
                  :disabled="busy"
                  :aria-label="'Xóa ' + row.name"
                  @click="confirmDeleteRow(row)"
                  :title="'Xóa ' + row.name"
                  ><v-icon :icon="mdiTrashCanOutline" size="18" /><span class="registry-action-label">Xóa</span></v-btn
                >
              </div>
            </article>
          </div></RecordView
        >
        <div v-if="module !== 'people' && recordLastPage > 1" class="actions registry-pagination" aria-label="Phân trang hồ sơ tiện ích">
          <span>{{ recordCount }} hồ sơ · Trang {{ recordPage }}/{{ recordLastPage }}</span>
          <v-btn size="small" variant="tonal" :disabled="busy || recordPage <= 1" @click="run(() => list(recordPage - 1))">Trước</v-btn>
          <v-btn size="small" variant="tonal" :disabled="busy || recordPage >= recordLastPage" @click="run(() => list(recordPage + 1))">Sau</v-btn>
        </div>
        <template v-if="module === 'people'">
          <div class="family-relations-heading">
            <h3>Quan hệ trong gia đình</h3>
            <span
              >{{ relatives.length }} mối quan hệ{{
                id ? " · Của người đang chọn" : ""
              }}</span
            ><v-btn
              v-if="space.role !== 'viewer' && rows.length > 1"
              color="primary"
              variant="tonal"
              :prepend-icon="mdiLinkPlus"
              :disabled="busy"
              @click="openRelationship"
              >Thêm quan hệ</v-btn
            >
          </div>
          <div v-if="relatives.length" class="family-relations">
            <article
              v-for="edge in relatives"
              :key="edge.id"
              class="family-edge"
            >
              <v-icon
                size="18"
                aria-hidden="true"
                :icon="
                  edge.kind === 'parent' ? mdiArrowDownRight : mdiHeartOutline
                "
              />
              <div class="family-edge-people">
                <button @click="run(() => show(edge.from_person_id))">
                  {{ label(edge.from_person_id) }}
                </button>
                <span>{{
                  edge.kind === "parent" ? "là cha/mẹ của" : "là vợ/chồng của"
                }}</span>
                <button @click="run(() => show(edge.to_person_id))">
                  {{ label(edge.to_person_id) }}
                </button>
              </div>
              <v-btn
                v-if="space.role !== 'viewer'"
                :icon="mdiLinkOff"
                size="small"
                variant="text"
                color="error"
                :disabled="busy"
                :aria-label="
                  'Gỡ quan hệ giữa ' +
                  label(edge.from_person_id) +
                  ' và ' +
                  label(edge.to_person_id)
                "
                title="Gỡ quan hệ"
                @click="unlink(edge)"
              />
            </article>
          </div>
          <p v-else class="family-relations-empty">
            Chưa có quan hệ nào. Hãy liên kết các thành viên để hoàn thiện cây
            gia phả.
          </p>
          <v-dialog
            v-model="linkEditing"
            class="tool-dialog"
            :persistent="busy"
            scrollable
            aria-labelledby="family-link-title"
          >
            <section class="family-link-dialog">
              <header class="family-link-header">
                <div>
                  <h2 id="family-link-title">Liên kết hai người</h2>
                  <p>Chọn đúng chiều cha/mẹ → con khi tạo quan hệ.</p>
                </div>
                <v-btn
                  :icon="mdiClose"
                  variant="text"
                  aria-label="Đóng liên kết"
                  :disabled="busy"
                  @click="linkEditing = false"
                />
              </header>
              <form @submit.prevent="link">
                <fieldset class="family-link-fields" :disabled="busy">
                  <v-select
                    v-model="from"
                    label="Người thứ nhất"
                    :items="rows"
                    item-title="name"
                    item-value="id"
                    variant="outlined"
                    density="compact"
                    hide-details="auto"
                    :disabled="busy"
                  />
                  <v-select
                    v-model="relation"
                    label="Quan hệ"
                    :items="[
                      { title: 'Cha/mẹ → con', value: 'parent' },
                      { title: 'Vợ/chồng', value: 'spouse' },
                    ]"
                    variant="outlined"
                    density="compact"
                    hide-details="auto"
                    :disabled="busy"
                  />
                  <v-select
                    v-model="to"
                    label="Người thứ hai"
                    :items="rows.filter((r) => r.id !== from)"
                    item-title="name"
                    item-value="id"
                    variant="outlined"
                    density="compact"
                    hide-details="auto"
                    :disabled="busy"
                  />
                </fieldset>
                <p v-if="from && to" class="family-link-preview">
                  <b>{{ label(from) }}</b>
                  {{
                    relation === "parent" ? "là cha/mẹ của" : "là vợ/chồng của"
                  }}
                  <b>{{ label(to) }}</b>
                </p>
                <v-alert v-if="error" type="error">{{ error }}</v-alert>
                <div class="actions family-link-actions">
                  <v-btn
                    variant="text"
                    :disabled="busy"
                    @click="linkEditing = false"
                    >Hủy</v-btn
                  ><v-btn
                    type="submit"
                    color="primary"
                    :prepend-icon="mdiLinkPlus"
                    :loading="busy"
                    :disabled="busy || !from || !to || from === to"
                    >Tạo quan hệ</v-btn
                  >
                </div>
              </form>
            </section>
          </v-dialog>
        </template>
      </section>
      <ToolRecordDetail
        v-if="detail"
        v-model="vehicleDetailOpen"
        :dialog="module === 'vehicles'"
        :title="detail.record.name"
        :busy="busy || editing || logEditing || !!editingLog"
      >
        <h2 v-if="module !== 'vehicles'">{{ detail.record.name }}</h2>
        <v-alert
          v-if="
            module === 'vehicles' &&
            error &&
            !editing &&
            !logEditing &&
            !editingLog
          "
          type="error"
          >{{ error }}</v-alert
        >
        <div
          v-if="module === 'people' && detail.record.account_profile"
          class="linked-profile-card"
        >
          <img
            v-if="detail.record.account_profile.avatar_url"
            :src="detail.record.account_profile.avatar_url"
            alt=""
            width="64"
            height="64"
            style="border-radius: 50%; object-fit: cover"
          />
          <p v-if="detail.record.account_profile.nickname">
            Tên gọi: {{ detail.record.account_profile.nickname }}
          </p>
          <p v-if="detail.record.account_profile.birth_on">
            Ngày sinh chia sẻ:
            {{ viDate(detail.record.account_profile.birth_on) }}
          </p>
          <p v-if="detail.record.account_profile.gender">
            Giới tính: {{ genderLabels[detail.record.account_profile.gender] }}
          </p>
        </div>
        <form
          v-if="module === 'people' && space.role === 'owner'"
          @submit.prevent="linkAccount"
        >
          <h3>Liên kết tài khoản</h3>
          <v-select
            v-model="linkedUser"
            label="Tài khoản của người này"
            :disabled="busy"
            :items="[{ id: null, name: 'Chưa liên kết' }, ...accountCandidates]"
            item-title="name"
            item-value="id"
          />
          <p>
            Chỉ hiện thông tin người đó tự chia sẻ trong hồ sơ. CCCD không xuất
            hiện ở gia phả.
          </p>
          <v-btn type="submit" :disabled="busy">Lưu liên kết tài khoản</v-btn>
        </form>
        <div v-if="module === 'vehicles'" class="vehicle-profile-summary">
          <div class="vehicle-profile-main">
            <span class="vehicle-profile-icon">{{ vehicleIcon(detail.record.vehicle_type) }}</span>
            <div>
              <span class="vehicle-profile-type">{{ vehicleTypes.find((t) => t.value === detail?.record.vehicle_type)?.title ?? "Chưa phân loại" }}</span>
              <strong>{{ plateLabel(detail.record.license_plate, detail.record.vehicle_type) }}</strong>
              <small>{{ Number(detail.record.details.odo || 0).toLocaleString('vi-VN') }} km hiện tại</small>
            </div>
          </div>
          <div class="vehicle-service-stat">
            <span>Tổng chi phí dịch vụ</span>
            <strong>{{ money(vehicleServiceTotal) }}</strong>
            <small>Sửa chữa · bảo dưỡng</small>
          </div>
        </div>
        <p v-for="(value, key) in Object.fromEntries(Object.entries(detail.record.details).filter(([key]) => module !== 'vehicles' || key !== 'odo'))" :key="key">
          {{ key === "note" ? "Ghi chú" : fields[module][key] }} ·
          {{ dates.includes(key) ? viDate(String(value)) : value }}
        </p>
        <p v-if="detail.reminder">
          🔔 Lịch nhắc {{ viDate(detail.reminder.starts_on) }} ·
          {{ detail.reminder.recurrence }}
        </p>
        <v-btn
          v-if="write && module !== 'vehicles'"
          variant="tonal"
          color="primary"
          :disabled="busy"
          @click="edit(detail.record)"
          >Sửa hồ sơ</v-btn
        >
        <v-btn
          v-if="write && module !== 'vehicles'"
          color="error"
          variant="text"
          :disabled="busy"
          @click="remove"
          >Xóa hồ sơ</v-btn
        >
        <p v-for="r in detail.reminders" :key="r.label + r.date">
          🔔 {{ r.label }} · {{ viDate(r.date) }}
        </p>
        <template v-if="module === 'assets'">
          <h3>Hóa đơn riêng tư</h3>
          <p>PDF, PNG hoặc JPEG, tối đa 2 MB mỗi tệp và 5 tệp.</p>
          <input
            v-if="write"
            type="file"
            accept=".pdf,.jpg,.jpeg,.png"
            aria-label="Tải hóa đơn"
            :disabled="busy"
            @change="upload"
          />
          <v-btn
            v-for="file in detail.attachments"
            :key="file.id"
            variant="text"
            @click="download(file.id)"
            >Tải hóa đơn #{{ file.id }} ·
            {{ Math.ceil(file.size / 1024) }} KB</v-btn
          >
        </template>
        <template v-if="module === 'vehicles' || module === 'bills'">
          <p v-if="module === 'vehicles' && maintenanceStatus(detail.record)">🔧 {{ maintenanceStatus(detail.record) }}</p>
          <div v-if="write" class="vehicle-log-create">
            <v-btn color="primary" :disabled="busy" @click="logEditing = true">{{ module === 'bills' ? 'Ghi nhận thanh toán' : 'Ghi nhật ký xe' }}</v-btn>
          </div>
          <div v-if="module === 'vehicles'" class="vehicle-history-toolbar">
            <div><h3>Lịch sử xe</h3><span>{{ detail.logs_count }} khoản</span></div>
            <v-select :model-value="vehicleLogFilter" label="Loại nhật ký" density="compact" hide-details :items="[{ title: 'Tất cả', value: 'all' }, { title: 'Đổ xăng', value: 'fuel' }, { title: 'Sửa chữa', value: 'repair' }, { title: 'Bảo dưỡng', value: 'maintenance' }]" @update:model-value="updateVehicleLogFilter" />
          </div>
          <h3 v-else>Lịch sử · {{ detail.logs_count }} khoản</h3>
          <HistoryControls v-model:query="logQuery" :page="detail.logs_page" :last="detail.logs_last_page" :count="detail.logs_count" :busy="busy" label="Tìm ghi chú lịch sử" @search="run(() => show(id!, false, 1))" @page="run(() => show(id!, false, $event))" />
          <p
            v-if="
              module === 'vehicles' &&
              detail.record.vehicle_type !== 'electric_motorcycle' && detail.consumption !== null
            "
          >
            {{
              detail.consumption === null
                ? "Cần hai lần đổ đầy và số km tăng để tính tiêu hao."
                : detail.consumption + " L/100 km (hai mốc đầy gần nhất)"
            }}
          </p>
          <p v-if="!vehicleVisibleLogs.length" class="vehicle-history-empty">Chưa có nhật ký phù hợp.</p>
          <article v-for="item in vehicleVisibleLogs" :key="item.id" class="vehicle-log-record">
            <div class="vehicle-log-heading">
            <b
              >{{ logKinds[item.kind as keyof typeof logKinds] }} ·
              {{ money(item.amount) }}</b
            >
            <div v-if="write" class="vehicle-log-actions">
              <v-btn icon variant="text" color="primary" :disabled="busy" :aria-label="'Sửa khoản ngày ' + viDate(item.day)" title="Sửa khoản" @click="changeLog(item)"><v-icon :icon="mdiPencilOutline" size="18" /></v-btn>
              <v-btn icon variant="text" color="error" :disabled="busy" :aria-label="'Xóa khoản ngày ' + viDate(item.day)" title="Xóa khoản" @click="changeLog(item, true)"><v-icon :icon="mdiTrashCanOutline" size="18" /></v-btn>
            </div>
            </div>
            <p class="vehicle-log-meta">
              {{ viDate(item.day) }}
              {{ item.odo ? " · " + item.odo + " km" : "" }}
              {{
                item.millilitres ? " · " + item.millilitres / 1000 + " L" : ""
              }}
              {{ item.full ? " · Đầy bình" : "" }}
            </p>
            <p v-if="item.note" class="vehicle-log-note">{{ item.note }}</p>
          </article>
          <div v-if="detail.logs_last_page > 1" class="actions vehicle-history-pagination">
            <span>Trang {{ detail.logs_page }}/{{ detail.logs_last_page }}</span>
            <v-btn size="small" variant="tonal" :disabled="busy || detail.logs_page <= 1" @click="run(() => show(id!, false, detail!.logs_page - 1))">Trước</v-btn>
            <v-btn size="small" variant="tonal" :disabled="busy || detail.logs_page >= detail.logs_last_page" @click="run(() => show(id!, false, detail!.logs_page + 1))">Sau</v-btn>
          </div>
          <v-dialog
            v-model="logEditing"
            class="tool-dialog"
            attach=".v-application"
            :persistent="busy"
            aria-label="Biểu mẫu nhật ký"
            ><v-card class="tool-edit-card">
              <header class="tool-edit-header">
                <div>
                  <span class="tool-edit-eyebrow">{{ modules[module] }}</span>
                  <h2>
                    {{
                      module === "bills"
                        ? "Ghi nhận thanh toán"
                        : "Ghi nhật ký xe"
                    }}
                  </h2>
                </div>
                <v-btn
                  icon
                  variant="text"
                  :disabled="busy"
                  aria-label="Đóng nhật ký"
                  @click="closeLog"
                  ><v-icon :icon="mdiClose"
                /></v-btn>
              </header>
              <v-defaults-provider
                :defaults="{
                  VTextField: { variant: 'outlined', hideDetails: 'auto' },
                }"
              >
                <form
                  id="tool-log-create"
                  class="tool-edit-body"
                  @submit.prevent="log"
                >
                  <fieldset :disabled="busy" class="tool-fields">
                    <DateField v-model="day" label="Ngày ghi nhận" />
                    <v-select
                      v-if="module === 'vehicles'"
                      v-model="kind"
                      density="compact"
                      class="vehicle-log-kind"
                      label="Loại nhật ký"
                      :items="
                        Object.entries(logKinds)
                          .filter(
                            ([k]) =>
                              k !== 'payment' &&
                              !(
                                k === 'fuel' &&
                                detail?.record.vehicle_type ===
                                  'electric_motorcycle'
                              ),
                          )
                          .map(([value, title]) => ({ value, title }))
                      "
                    />
                    <v-text-field
                      v-model="amount"
                      label="Chi phí (₫)"
                      inputmode="numeric"
                      required
                    />
                    <div v-if="space.type !== 'family_group'" class="tool-finance-link">
                      <v-checkbox
                        :model-value="recordExpense"
                        label="Ghi khoản này vào Thu chi"
                        color="primary"
                        hide-details
                        :loading="financeLoading"
                        :disabled="financeLoading"
                        @update:model-value="toggleExpense"
                      />
                      <template v-if="recordExpense">
                        <v-select
                          v-model="financeWalletId"
                          :items="financeWallets"
                          item-title="name"
                          item-value="id"
                          label="Ví chi"
                          density="compact"
                        />
                        <v-select
                          v-model="financeCategoryId"
                          :items="financeCategories"
                          item-title="name"
                          item-value="id"
                          label="Danh mục chi"
                          density="compact"
                        />
                        <p class="tool-finance-hint">Dùng ngày và số tiền ở trên; khoản chi sẽ được ghi cùng lúc với nhật ký.</p>
                      </template>
                    </div>

                    <template v-if="module === 'vehicles'"
                      ><v-text-field
                        v-model="odo"
                        label="Số km"
                        inputmode="numeric"
                        required
                      /><v-text-field
                        v-if="kind === 'fuel'"
                        v-model="litres"
                        label="Số lít"
                        inputmode="decimal"
                        required
                      /><label v-if="kind === 'fuel'"
                        ><input type="checkbox" v-model="full" /> Đổ đầy
                        bình</label
                      ></template
                    >
                    <v-text-field
                      v-model="note"
                      label="Ghi chú nhật ký"
                      maxlength="240"
                    />
                    <v-alert v-if="error" type="error">{{ error }}</v-alert>
                  </fieldset>
                </form>
              </v-defaults-provider>
              <v-card-actions class="tool-edit-footer"
                ><v-btn :disabled="busy" @click="closeLog">Hủy</v-btn
                ><v-btn
                  type="submit"
                  form="tool-log-create"
                  variant="flat"
                  color="primary"
                  :loading="busy"
                  :disabled="busy || (recordExpense && (!financeWalletId || !financeCategoryId))"
                  >Lưu nhật ký</v-btn
                ></v-card-actions
              >
            </v-card></v-dialog
          ></template
        >
      </ToolRecordDetail>
    </div>
  </div>
</template>
<style>
.tool-grid {
  display: grid;
  gap: 18px;
  grid-template-columns: minmax(0, 1fr);
}
.tools-form {
  max-width: none;
}
.tool-module form {
  display: grid;
  gap: 14px;
  margin: 18px 0;
}
.tool-person {
  display: block;
  width: 100%;
  text-align: left;
  padding: 14px;
  border-bottom: 1px solid var(--line);
}
.tool-person[aria-pressed="true"] {
  background: var(--soft);
  color: var(--accent);
}
.family-relations-heading {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-top: 24px;
}
.family-relations-heading h3 {
  margin: 0;
}
.family-relations-heading > span,
.family-edge-people span,
.family-relations-empty {
  color: var(--muted);
}
.family-relations-heading > span {
  font-size: 13px;
}
.family-relations {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(310px, 100%), 1fr));
  gap: 8px;
  margin-top: 12px;
}
.family-edge {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  min-height: 54px;
  padding: 6px 8px 6px 12px;
  border: 1px solid var(--line);
  border-left: 3px solid var(--accent);
  border-radius: 8px;
  background: var(--card);
}
.family-edge-people button {
  color: var(--accent);
  font-weight: 600;
  text-align: left;
}
.family-edge-people {
  display: flex;
  align-items: baseline;
  flex: 1;
  flex-wrap: wrap;
  gap: 3px 6px;
  min-width: 0;
  font-size: 13px;
}
.family-relations-empty {
  margin: 12px 0;
  padding: 14px 16px;
  border-radius: 8px;
  background: var(--shade);
}
@media (max-width: 599px) {
  .family-relations {
    grid-template-columns: 1fr;
  }
  .family-edge {
    min-height: 48px;
  }
}
.tool-module h3 {
  margin: 20px 0 12px;
}
.tool-module p {
  margin: 12px 0;
  overflow-wrap: anywhere;
}
@media (min-width: 960px) {
  .tool-grid.has-detail {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr);
  }
}
</style>

<style>
.tool-fields {
  border: 0;
  display: grid;
  gap: 14px;
  min-width: 0;
}
</style>

<style>
.tool-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}
.tool-toolbar-heading h2 {
  margin-bottom: 8px;
}
.tool-picker {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  min-width: 0;
}
.tool-picker > .v-input {
  width: 300px;
  max-width: 100%;
}
.tool-picker .actions {
  margin: 0;
}
.tool-grid > section {
  min-width: 0;
  margin: 0;
}
.tool-record-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
  gap: 12px;
}
.tool-record-list .tool-person {
  border: 1px solid var(--line);
  border-radius: 8px;
  min-height: 56px;
  overflow-wrap: anywhere;
}
.tool-dialog.v-dialog > .v-overlay__content {
  width: min(960px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.tool-dialog section {
  margin: 0;
  overflow: auto;
}
.tool-dialog form {
  margin: 18px 0 0;
}
.tool-dialog .tool-fields {
  border: 0;
  display: grid;
  gap: 14px;
  min-width: 0;
}
.tool-dialog input[type="checkbox"] {
  width: 20px;
  height: 20px;
  vertical-align: middle;
  margin-right: 8px;
}
.tool-edit-card.v-card {
  display: flex;
  flex-direction: column;
  max-height: calc(100dvh - 24px);
  border-radius: 16px;
  color: rgb(var(--v-theme-on-surface));
  background: rgb(var(--v-theme-surface));
}
.tool-edit-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 22px 24px;
  border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.1);
  flex-shrink: 0;
}
.tool-edit-eyebrow {
  display: block;
  margin-bottom: 5px;
  color: rgb(var(--v-theme-primary));
  font-size: 12px;
  font-weight: 600;
}
.tool-edit-header h2 {
  margin: 0;
  font-size: 21px;
  letter-spacing: -0.4px;
}
.tool-dialog form.tool-edit-body {
  overflow: auto;
  padding: 24px;
  margin: 0;
  min-height: 0;
}
.tool-edit-body .tool-fields {
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px 18px;
  padding: 0;
}
.tool-edit-body .tool-fields > label,
.tool-edit-body .tool-fields > h3,
.tool-edit-body .tool-fields > p,
.tool-edit-body .tool-fields > .tool-fields,
.tool-edit-body .tool-fields > .tool-field-wide,
.tool-edit-body .tool-fields > .tool-finance-link,
.tool-edit-body .tool-fields > .v-alert {
  grid-column: 1 / -1;
}
.tool-finance-link {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px 16px;
  padding: 14px 16px 4px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--soft);
}
.tool-finance-link > .v-checkbox,
.tool-finance-hint { grid-column: 1 / -1; }
.tool-finance-hint { margin: -8px 0 4px; color: var(--muted); font-size: 12px; }
.tool-edit-body .tool-fields > label {
  display: flex;
  align-items: center;
  gap: 8px;
  min-height: 32px;
  font-size: 13px;
}
.tool-edit-body .tool-fields > h3 {
  margin: 10px 0 0;
  font-size: 14px;
  border-top: 1px solid rgba(var(--v-theme-on-surface), 0.1);
  padding-top: 20px;
}
.tool-edit-body .v-input * {
  box-sizing: border-box;
}
.tool-edit-body .vehicle-log-kind .v-field,
.tool-edit-body .vehicle-log-kind .v-field__input { min-height: 56px; }
.vehicle-profile-summary { display:grid; grid-template-columns:minmax(0,1fr) minmax(220px,.6fr); gap:16px; align-items:stretch; margin:4px 0 22px; padding:18px; border:1px solid var(--line); border-radius:14px; background:linear-gradient(120deg,var(--soft),var(--card) 72%); }
.vehicle-profile-main { display:flex; align-items:center; gap:14px; min-width:0; }
.vehicle-profile-icon { display:grid; place-items:center; width:54px; height:54px; flex:none; border-radius:14px; background:var(--card); font-size:27px; }
.vehicle-profile-main > div,.vehicle-service-stat { display:grid; gap:4px; }
.vehicle-profile-type,.vehicle-service-stat span,.vehicle-service-stat small,.vehicle-profile-main small { color:var(--muted); font-size:12px; }
.vehicle-profile-main strong { font-size:17px; }
.vehicle-service-stat { align-content:center; padding:12px 16px; border-left:1px solid var(--line); }
.vehicle-service-stat strong { color:var(--accent); font-size:22px; }
.vehicle-history-toolbar { display:flex; align-items:center; justify-content:space-between; gap:16px; margin:22px 0 12px; }
.vehicle-history-toolbar > div { display:flex; align-items:baseline; gap:10px; }
.vehicle-history-toolbar h3 { margin:0; }
.vehicle-history-toolbar span,.vehicle-history-empty { color:var(--muted); font-size:13px; }
.vehicle-history-toolbar .v-select { width:min(260px,45%); flex:none; }
.vehicle-detail-content article { background:var(--card); border-radius:12px; box-shadow:0 2px 10px rgba(24,54,72,.04); }
.vehicle-detail-content article b { color:var(--ink); }
.vehicle-detail-content article .actions .v-btn[color="error"] { color:#a72d3a; background:#fff0f1; }
.vehicle-log-record {
  display: block;
  padding: 8px 12px 12px;
  margin: 0 0 8px;
  border: 1px solid var(--line);
  border-radius: 10px;
  box-shadow: none;
}
.vehicle-log-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.vehicle-log-heading b { font-size: 14px; min-width: 0; overflow-wrap: anywhere; }
.vehicle-log-actions { display: flex; gap: 2px; flex: none; margin-left: auto; }
.vehicle-log-create { display: flex; justify-content: flex-end; margin: 12px 0; }
.vehicle-log-actions .v-btn { width: 44px; height: 44px; }
.vehicle-log-record p { margin: 2px 0 0; line-height: 1.5; font-size: 13px; }
.vehicle-log-meta { color: var(--muted); }
@media(max-width:600px) {
  .vehicle-profile-summary { grid-template-columns: minmax(0,1fr) auto; gap: 10px; padding: 12px; margin-bottom: 14px; }
  .vehicle-profile-main { gap: 8px; }
  .vehicle-profile-icon { width: 34px; height: 34px; border-radius: 10px; font-size: 22px; }
  .vehicle-profile-main strong { font-size: 14px; overflow-wrap: anywhere; }
  .vehicle-profile-main small, .vehicle-profile-type, .vehicle-service-stat span { font-size: 10px; }
  .vehicle-service-stat { padding: 0 0 0 10px; border-left: 1px solid var(--line); border-top: 0; }
  .vehicle-service-stat strong { font-size: 16px; white-space: nowrap; }
  .vehicle-service-stat small { display: none; }
  .vehicle-history-toolbar { align-items: center; flex-direction: row; gap: 8px; margin-top: 16px; }
  .vehicle-history-toolbar > div { gap: 6px; flex-wrap: wrap; }
  .vehicle-history-toolbar h3 { font-size: 14px; }
  .vehicle-history-toolbar span { font-size: 11px; }
  .vehicle-history-toolbar .v-select { width: 145px; }
}
.tool-date-field {
  display: grid;
  align-content: start;
  gap: 10px;
}
.tool-date-field > label {
  display: flex;
  align-items: center;
  min-height: 32px;
  font-size: 13px;
}
.tool-edit-footer.v-card-actions {
  flex-shrink: 0;
  justify-content: flex-end;
  gap: 8px;
  padding: 16px 24px;
  border-top: 1px solid rgba(var(--v-theme-on-surface), 0.1);
}
.tool-record-list .tool-person {
  display: grid;
  grid-template-columns: 44px minmax(0, 1fr) 18px;
  align-items: center;
  gap: 14px;
}
.registry-record-icon {
  display: grid;
  place-items: center;
  width: 44px;
  height: 44px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--shade);
  color: var(--accent);
}
.registry-record-copy {
  display: grid;
  gap: 6px;
  min-width: 0;
}
.registry-record-copy strong {
  font-size: 15px;
  line-height: 1.5;
}
.registry-record-copy small {
  color: var(--muted);
  font-size: 12px;
  line-height: 1.5;
}
.registry-record-arrow {
  color: var(--muted);
}
.registry-delete-body {
  padding: 20px 24px;
}
@media (max-width: 699px) {
  .tool-edit-header {
    padding: 18px;
  }
  .tool-dialog form.tool-edit-body {
    padding: 18px;
  }
  .tool-edit-body .tool-fields {
    grid-template-columns: minmax(0, 1fr);
    gap: 16px;
  }
  .tool-finance-link { grid-template-columns: minmax(0, 1fr); }
  .tool-edit-footer.v-card-actions {
    padding: 14px 18px;
  }
}
@media (max-width: 599px) {
  .tool-picker {
    width: 100%;
  }
  .tool-picker > .v-input {
    width: 100%;
  }
}
</style>

<style>
.tool-grid.people-grid {
  grid-template-columns: minmax(0, 1fr) !important;
}
.linked-profile-card {
  background: var(--soft);
  border-radius: 8px;
  padding: 16px;
  margin: 16px 0;
}
</style>

<style>
.family-directory {
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 0 14px;
  margin-top: 16px;
}
.family-directory summary {
  cursor: pointer;
  padding: 14px 0;
  font-size: 14px;
  font-weight: 600;
}
.family-directory .tool-record-list {
  padding-bottom: 14px;
  grid-template-columns: repeat(auto-fit, minmax(min(170px, 100%), 1fr));
  gap: 8px;
}
.family-directory .tool-person {
  min-height: 44px;
  padding: 8px 12px;
  font-size: 13px;
}
.family-relations-heading {
  flex-wrap: wrap;
}
.tool-module .family-relations-heading h3 {
  margin: 0;
}
.family-relations-heading > .v-btn {
  margin-left: auto;
  min-height: 44px;
}
.family-edge > .v-icon {
  color: var(--accent);
  flex-shrink: 0;
}
.family-edge > .v-btn {
  width: 44px;
  height: 44px;
  flex-shrink: 0;
}
.family-edge-people button {
  min-height: 28px;
  overflow-wrap: anywhere;
}
.family-edge-people button:hover {
  text-decoration: underline;
}
.family-link-dialog {
  --card: rgb(var(--v-theme-surface));
  --ink: rgb(var(--v-theme-on-surface));
  --accent: rgb(var(--v-theme-primary));
  --line: rgba(var(--v-theme-on-surface), 0.16);
  --soft: rgba(var(--v-theme-primary), 0.08);
  background: var(--card);
  color: var(--ink);
  overflow-y: auto;
}
.family-link-header p {
  margin: 8px 0 16px;
  font-size: 14px;
  opacity: 0.75;
}
.family-link-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}
.family-link-header h2 {
  margin: 0;
}
.family-link-fields {
  display: grid;
  gap: 16px;
  border: 0;
  padding: 8px 0;
  min-width: 0;
}
.family-link-fields .v-input,
.family-link-fields .v-input * {
  box-sizing: border-box;
}
.family-link-preview {
  padding: 12px 16px;
  background: var(--soft);
  border-radius: 6px;
  color: var(--accent);
}
.family-link-actions {
  justify-content: flex-end;
}
@media (min-width: 700px) {
  .family-link-fields {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  }
  .family-link-fields > :nth-child(2) {
    grid-column: 1 / -1;
    grid-row: 2;
  }
}
@media (max-width: 599px) {
  .family-relations-heading > .v-btn {
    margin-left: 0;
  }
}
</style>
