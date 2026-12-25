<script setup lang="ts">
import CompactAction from '../shared/CompactAction.vue'
import * as compactIcons from '../shared/compactIcons'

import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import { ref, onUnmounted } from "vue";
import { VDialog, VTextarea } from "vuetify/components";
import axios from "axios";
import { api, useAccount } from "../account/store";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
type Contact = {
  id: number;
  created_by: number;
  version: number;
  name: string;
  category: string;
  visibility: "private" | "household";
  organization: string | null;
  phone: string | null;
  email: string | null;
  website: string | null;
  address: string | null;
  note: string | null;
};
const categories = {
  repair: "Thợ sửa chữa",
  garage: "Gara / xe cộ",
  shop: "Cửa hàng",
  service: "Dịch vụ gia đình",
  other: "Liên hệ khác",
};
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id;
const root = "/households/" + space.id + "/contacts";
const rows = ref<Contact[]>([]),
  count = ref(0),
  page = ref(1),
  last = ref(1),
  busy = ref(false),
  error = ref(""),
  notice = ref("");
const q = ref(""),
  categoryFilter = ref<string | null>(null),
  visibilityFilter = ref<string | null>(null);
const open = ref(false),
  selected = ref<Contact>();
const name = ref(""),
  category = ref("repair"),
  visibility = ref("private"),
  organization = ref(""),
  phone = ref(""),
  email = ref(""),
  website = ref(""),
  address = ref(""),
  note = ref("");
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
const canEdit = (r: Contact) =>
  space.role === "owner" || (space.role === "member" && r.created_by === user);
async function fetch(n = 1) {
  const { data } = await api.get(root, {
    params: {
      q: q.value || undefined,
      category: categoryFilter.value || undefined,
      visibility: visibilityFilter.value || undefined,
      page: n,
    },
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
        ? "Liên hệ đã thay đổi. Hãy làm mới trước khi sửa tiếp."
        : code === 422
          ? "Kiểm tra tên, số điện thoại, email và website http/https."
          : "Không cập nhật được sổ tay. Kiểm tra kết nối và quyền.";
  } finally {
    busy.value = false;
  }
}
function load(n = 1) {
  run(() => fetch(n));
}
function edit(row?: Contact) {
  if (busy.value) return;
  selected.value = row;
  name.value = row?.name ?? "";
  category.value = row?.category ?? "repair";
  visibility.value = row?.visibility ?? "private";
  organization.value = row?.organization ?? "";
  phone.value = row?.phone ?? "";
  email.value = row?.email ?? "";
  website.value = row?.website ?? "";
  address.value = row?.address ?? "";
  note.value = row?.note ?? "";
  error.value = "";
  open.value = true;
}
async function save() {
  if (
    visibility.value === "household" &&
    selected.value?.visibility !== "household" &&
    !await ask('Chia sẻ',
      "Chia sẻ toàn bộ thông tin liên hệ và ghi chú này với mọi thành viên trong hộ?",
    )
  )
    return;
  run(async () => {
    await api.request({
      method: selected.value ? "put" : "post",
      url: root + (selected.value ? "/" + selected.value.id : ""),
      data: {
        name: name.value,
        category: category.value,
        visibility: visibility.value,
        organization: organization.value,
        phone: phone.value || null,
        email: email.value || null,
        website: website.value || null,
        address: address.value,
        note: note.value,
        version: selected.value?.version,
      },
      signal,
    });
    open.value = false;
    await fetch();
    notice.value = "Đã lưu liên hệ.";
  });
}
async function remove(row: Contact) {
  if (!await ask('Xóa', "Xóa liên hệ này khỏi sổ tay?")) return;
  run(async () => {
    await api.delete(root + "/" + row.id, {
      data: { version: row.version },
      signal,
    });
    await fetch();
    notice.value = "Đã xóa liên hệ.";
  });
}
const tel = (value: string) => "tel:" + value.replace(/[^+0-9]/g, "");
load();
</script>
<template>
  <div class="contacts-module utility-compact">
    <section class="contacts-hero">
      <span aria-hidden="true">📒</span>
      <div>
        <h2>Sổ tay gia đình</h2>
        <p>{{ space.name }} · Giữ những liên hệ hữu ích ở một chỗ dễ tìm.</p>
      </div>
    </section>
    <v-alert v-if="error && !open" type="error">{{ error }}</v-alert>
    <p v-if="busy" role="status">Đang cập nhật sổ tay…</p>
    <p v-else-if="notice" role="status">{{ notice }}</p>
    <section class="utility-controls-panel">
      <UtilityToolbar
        ><form @submit.prevent="load()" class="contacts-filter">
          <v-text-field
            label="Tìm liên hệ"
            v-model.trim="q"
            maxlength="100"
            hide-details
          />
          <v-select
            label="Nhóm liên hệ"
            v-model="categoryFilter"
            :items="
              Object.entries(categories).map(([value, title]) => ({
                value,
                title,
              }))
            "
            clearable
            hide-details
          />
          <v-select
            label="Lọc chia sẻ"
            v-model="visibilityFilter"
            :items="[
              { title: 'Riêng tôi', value: 'private' },
              { title: 'Cả hộ', value: 'household' },
            ]"
            clearable
            hide-details
          />
          <CompactAction type="submit" color="primary" variant="tonal" :disabled="busy"
             label="Tìm liên hệ" :icon="compactIcons.mdiMagnify" />
        </form>
        <div class="actions">
          <v-btn
            v-if="space.role !== 'viewer'"
            color="primary"
            :disabled="busy"
            @click="edit()"
            >Thêm liên hệ</v-btn
          ><CompactAction :disabled="busy" @click="load()" label="Làm mới" :icon="compactIcons.mdiRefresh" />
        </div></UtilityToolbar
      >
      <UtilityHelp><p>
        Liên hệ mới mặc định riêng. Chọn Cả hộ khi bạn muốn chia sẻ thông tin và
        ghi chú với các thành viên của hộ này.
      </p></UtilityHelp>
    </section>
    <p>{{ count }} liên hệ bạn được xem</p>
    <p v-if="!busy && !rows.length">Chưa có liên hệ phù hợp.</p>
    <RecordView preference="contacts">
      <div data-records class="contacts-grid">
        <section v-for="r in rows" :key="r.id" class="contact-card">
          <div class="record-heading">
            <div class="contacts-row">
              <h3>{{ r.name }}</h3>
              <span>{{
                r.visibility === "private" ? "🔒 Riêng tôi" : "🏠 Cả hộ"
              }}</span>
            </div>
          </div>

          <div class="record-body">
            <p>
              {{ categories[r.category as keyof typeof categories]
              }}{{ r.organization ? " · " + r.organization : "" }}
            </p>
            <p v-if="r.phone">☎ {{ r.phone }}</p>
            <p v-if="r.email">✉ {{ r.email }}</p>
            <p v-if="r.address">📍 {{ r.address }}</p>
            <p v-if="r.note" class="contact-note">{{ r.note }}</p>
          </div>

          <div class="record-actions">
            <div class="actions">
              <v-btn
                v-if="r.phone"
                :href="tel(r.phone)"
                color="primary"
                variant="tonal"
                >Gọi điện</v-btn
              ><v-btn v-if="r.email" :href="'mailto:' + r.email" variant="tonal"
                >Soạn email</v-btn
              ><v-btn
                v-if="r.website"
                :href="r.website"
                target="_blank"
                rel="noopener noreferrer"
                variant="tonal"
                >Website</v-btn
              >
            </div>
            <div v-if="canEdit(r)" class="actions">
              <v-btn :disabled="busy" variant="text" @click="edit(r)"
                >Sửa liên hệ</v-btn
              ><v-btn
                :disabled="busy"
                variant="text"
                color="error"
                @click="remove(r)"
                >Xóa liên hệ</v-btn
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
      class="contact-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Liên hệ gia đình"
    >
      <section>
        <h2>{{ selected ? "Sửa liên hệ" : "Thêm liên hệ" }}</h2>
        <form @submit.prevent="save">
          <fieldset :disabled="busy">
            <v-text-field
              label="Tên liên hệ"
              v-model.trim="name"
              required
              maxlength="100"
            />
            <v-select
              label="Loại liên hệ"
              v-model="category"
              :items="
                Object.entries(categories).map(([value, title]) => ({
                  value,
                  title,
                }))
              "
            />
            <v-select
              label="Ai được xem"
              v-model="visibility"
              :disabled="!!selected && selected.created_by !== user"
              :items="[
                { title: 'Riêng tôi trong sổ hộ này', value: 'private' },
                { title: 'Mọi thành viên trong hộ', value: 'household' },
              ]"
            />
            <p>
              {{
                visibility === "private"
                  ? "Chỉ người tạo thấy liên hệ này khi còn là thành viên của hộ."
                  : "Tên, số liên hệ, địa chỉ và ghi chú sẽ được chia sẻ toàn hộ."
              }}
            </p>
            <v-text-field
              label="Đơn vị / cửa hàng"
              v-model.trim="organization"
              maxlength="100"
            />
            <div class="contacts-pair">
              <v-text-field
                label="Số điện thoại"
                v-model.trim="phone"
                type="tel"
                maxlength="30"
              /><v-text-field
                label="Email liên hệ"
                v-model.trim="email"
                type="email"
                maxlength="100"
              />
            </div>
            <v-text-field
              label="Website (https://…)"
              v-model.trim="website"
              maxlength="250"
            />
            <v-text-field
              label="Địa chỉ"
              v-model.trim="address"
              maxlength="240"
            />
            <v-textarea
              label="Ghi chú liên hệ"
              v-model.trim="note"
              maxlength="500"
              rows="3"
            />
            <v-alert v-if="error" type="error">{{ error }}</v-alert>
            <div class="actions">
              <v-btn type="submit" color="primary">Lưu liên hệ</v-btn
              ><v-btn @click="open = false">Hủy</v-btn>
            </div>
          </fieldset>
        </form>
      </section></v-dialog
    >
  </div>
</template>
<style>
.contacts-hero {
  display: flex;
  align-items: center;
  gap: 20px;
  background: var(--soft);
}
.contacts-hero > span {
  font-size: 48px;
}
.contacts-hero h2 {
  margin-bottom: 8px;
}
.contacts-filter,
.contacts-pair {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1fr);
}
.contacts-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
}
.contact-card {
  margin: 0;
}
.contacts-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.contacts-module p {
  margin: 12px 0;
  overflow-wrap: anywhere;
}
.contact-note {
  white-space: pre-wrap;
  padding: 12px;
  background: var(--shade);
  border-radius: 8px;
}
.contact-dialog.v-dialog > .v-overlay__content {
  width: min(800px, 100% - 24px);
  max-width: none;
  margin: 12px;
  max-height: calc(100dvh - 24px);
}
.contact-dialog section {
  margin: 0;
  overflow: auto;
}
.contact-dialog fieldset {
  border: 0;
  min-width: 0;
  display: grid;
  gap: 12px;
}
@media (min-width: 960px) {
  .contacts-filter {
    grid-template-columns: 2fr 1fr 1fr auto;
  }
  .contacts-pair {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
