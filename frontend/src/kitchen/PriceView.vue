<script setup lang="ts">
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { ref, onUnmounted } from "vue";
import axios from "axios";
import { api, useAccount } from "../account/store";
import { viDate } from "../calendar/dates";
import { money } from "../finance/ledger";
import { units } from "./types";
import { unitPrice, comparison } from "./receipt";
import ReceiptImport from "./ReceiptImport.vue";
type Price = {
  id: number;
  name: string;
  quantity: number;
  unit: string;
  total: string | number;
  purchased_on: string;
  shop: string | null;
  created_by: number;
  previous?: Price | null;
};
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id;
const root = "/households/" + space.id + "/kitchen/prices";
const rows = ref<Price[]>([]),
  busy = ref(false),
  error = ref(""),
  name = ref(""),
  unit = ref<string | null>(null),
  page = ref(1),
  last = ref(1),
  count = ref(0),
  adding = ref(false);
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
async function load(n = 1) {
  if (busy.value) return;
  busy.value = true;
  error.value = "";
  try {
    const { data } = await api.get(root, {
      params: {
        name: name.value || undefined,
        unit: unit.value || undefined,
        page: n,
      },
      signal,
    });
    rows.value = data.items;
    page.value = n;
    last.value = data.last_page;
    count.value = data.count;
  } catch (e) {
    if (signal.aborted) return;
    const code = axios.isAxiosError(e) ? e.response?.status : 0;
    if (code === 401 || code === 419) account.$reset();
    if (code === 403 || code === 404) rows.value = [];
    error.value = "Không tải được lịch sử giá. Kiểm tra kết nối và quyền.";
  } finally {
    busy.value = false;
  }
}
function done() {
  adding.value = false;
  load();
}
async function remove(row: Price) {
  if (
    !confirm(
      "Hủy dòng lịch sử giá này? Lô đã đưa vào tủ vẫn được giữ để bạn kiểm tra riêng.",
    )
  )
    return;
  busy.value = true;
  error.value = "";
  try {
    await api.delete(root + "/" + row.id, { signal });
  } catch {
    error.value = "Không hủy được dòng này. Hãy làm mới và kiểm tra quyền.";
  } finally {
    busy.value = false;
  }
  if (!error.value) load();
}
const scale = (unit: string) =>
  unit === "g" ? "100 g" : unit === "ml" ? "100 ml" : "1 " + unit;
load();
</script>
<template>
  <div class="utility-compact">
    <section class="utility-controls-panel">
      <h2>🏷️ Giá lần trước</h2>
      <UtilityHelp><p>
        {{ space.name }} · So sánh cùng tên hàng và đơn vị. Giá g/ml hiển thị
        theo 100 g hoặc 100 ml.
      </p></UtilityHelp>
      <UtilityToolbar
        ><div class="utility-toolbar-fields">
          <v-text-field
            label="Tìm mặt hàng đã mua"
            v-model.trim="name"
            maxlength="80"
            hide-details
          /><v-select
            label="Lọc đơn vị giá"
            v-model="unit"
            :items="units"
            clearable
            hide-details
          /><v-btn
            color="primary"
            variant="tonal"
            :disabled="busy"
            @click="load()"
            >Tìm giá</v-btn
          >
        </div>
        <div class="actions">
          <v-btn
            v-if="space.role !== 'viewer'"
            color="primary"
            @click="adding = !adding"
            >{{
              adding ? "Đóng nhập hóa đơn" : "Thêm lần mua / đọc hóa đơn"
            }}</v-btn
          >
        </div></UtilityToolbar
      >
    </section>
    <ReceiptImport v-if="adding" @saved="done" />
    <v-alert v-if="error" type="error">{{ error }}</v-alert>
    <p v-if="busy" role="status">Đang tải giá…</p>
    <p>{{ count }} dòng giá · Trang {{ page }}/{{ last }}</p>
    <p v-if="!busy && !rows.length">
      Chưa có lịch sử phù hợp. Thêm lần mua hoặc nhập ảnh hóa đơn để bắt đầu.
    </p>
    <RecordView preference="prices">
      <div data-records class="recipe-grid">
        <section v-for="row in rows" :key="row.id" class="price-card">
          <div class="record-heading">
            <div class="kitchen-row">
              <h3>{{ row.name }}</h3>
              <strong>{{ money(row.total) }}</strong>
            </div>
          </div>

          <div class="record-body">
            <p>
              {{ row.quantity }} {{ row.unit }} ·
              {{ viDate(row.purchased_on) }} ·
              {{ row.shop || "Chưa ghi cửa hàng" }}
            </p>
            <h3>
              {{ money(unitPrice(row.total, row.quantity, row.unit)) }} /
              {{ scale(row.unit) }}
            </h3>
            <template v-if="row.previous">
              <p>
                <strong
                  >{{ comparison(row, row.previous).direction }}
                  {{ comparison(row, row.previous).percent }}%</strong
                >
                so với lần trước.
              </p>
              <p>
                {{ viDate(row.previous.purchased_on) }} ·
                {{ row.previous.shop || "Chưa ghi cửa hàng" }} ·
                {{
                  money(
                    unitPrice(
                      row.previous.total,
                      row.previous.quantity,
                      row.unit,
                    ),
                  )
                }}
                / {{ scale(row.unit) }}
              </p>
            </template>
            <p v-else>Chưa có lần mua trước cùng tên và đơn vị.</p>
          </div>

          <div class="record-actions">
            <v-btn
              v-if="
                space.role === 'owner' ||
                (space.role === 'member' && row.created_by === user)
              "
              variant="text"
              color="error"
              :disabled="busy"
              @click="remove(row)"
              >Hủy dòng giá</v-btn
            >
          </div>
        </section>
      </div>
    </RecordView>
    <div v-if="last > 1" class="actions">
      <v-btn :disabled="busy || page === 1" @click="load(page - 1)">Trước</v-btn
      ><v-btn :disabled="busy || page === last" @click="load(page + 1)"
        >Sau</v-btn
      >
    </div>
  </div>
</template>
