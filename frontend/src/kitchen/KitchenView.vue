<script setup lang="ts">
import UtilityHelp from '../shared/UtilityHelp.vue'
import UtilityToolbar from "../shared/UtilityToolbar.vue";
import RecordView from "../shared/RecordView.vue";
import PriceView from "./PriceView.vue";
import PantryView from "./PantryView.vue";
import { ref, computed, onUnmounted } from "vue";
import { VDialog } from "vuetify/components";
import { api, useAccount } from "../account/store";
import axios from "axios";
import { today, plus, viDate, weekday } from "../calendar/dates";
import DateField from "../calendar/DateField.vue";
import RecipeEditor from "./RecipeEditor.vue";
import {
  matching,
  slots,
  units,
  type Kitchen,
  type Recipe,
  type Meal,
  type Shopping,
} from "./types";
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const account = useAccount(),
  space = account.profile!.active,
  user = account.profile!.user.id;
const writable = space.role !== "viewer";
const root = "/households/" + space.id + "/kitchen";
const date = ref(today()),
  tab = ref("recipes"),
  busy = ref(false),
  error = ref(""),
  notice = ref("");
const data = ref<Kitchen>({
  recipes: [],
  meals: [],
  shopping: [],
  week: today(),
});
const name = ref(""),
  ingredient = ref(""),
  max = ref(600),
  picked = ref<Recipe>();
const open = ref(false),
  editing = ref<Recipe>();
const day = ref(today()),
  slot = ref("dinner"),
  recipeId = ref<number>();
const itemName = ref(""),
  quantity = ref(1),
  unit = ref("phần");
const filtered = computed(() =>
  matching(data.value.recipes, name.value, ingredient.value, max.value),
);
const days = computed(() =>
  Array.from({ length: 7 }, (_, i) => plus(data.value.week, i)),
);
const usePantry = ref(false);
function findIngredient(value: string) {
  ingredient.value = value;
  name.value = "";
  max.value = 600;
  tab.value = "recipes";
}
const checked = computed(
  () => data.value.shopping.filter((i) => i.checked).length,
);
const controller = new AbortController(),
  signal = controller.signal;
onUnmounted(() => controller.abort());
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
    if (code === 404 || code === 403)
      data.value = { recipes: [], meals: [], shopping: [], week: date.value };
    error.value =
      code === 409
        ? "Dữ liệu đã thay đổi hoặc món đang được dùng. Hãy làm mới để kiểm tra."
        : code === 422
          ? "Kiểm tra tên, nguyên liệu, số lượng và ngày."
          : "Không cập nhật được căn bếp. Hãy kiểm tra kết nối và quyền.";
  } finally {
    busy.value = false;
  }
}
async function fetch() {
  data.value = (
    await api.get<Kitchen>(root, { params: { week: date.value }, signal })
  ).data;
  if (picked.value)
    picked.value = data.value.recipes.find((r) => r.id === picked.value?.id);
}
function load() {
  run(fetch);
}
function mutate(
  method: "post" | "put" | "delete",
  path: string,
  body: object,
  done?: () => void,
) {
  run(async () => {
    await api.request({ method, url: root + path, data: body, signal });
    done?.();
    await fetch();
    notice.value = "Đã cập nhật căn bếp.";
  });
}
function editor(recipe?: Recipe) {
  editing.value = recipe;
  open.value = true;
}
function save(body: object) {
  mutate(
    editing.value ? "put" : "post",
    editing.value ? "/recipes/" + editing.value.id : "/recipes",
    body,
    () => (open.value = false),
  );
}
function choose() {
  if (!filtered.value.length) return;
  picked.value =
    filtered.value[Math.floor(Math.random() * filtered.value.length)];
}
function usePicked() {
  if (picked.value) {
    recipeId.value = picked.value.id;
    tab.value = "meals";
  }
}
async function plan() {
  const previous = data.value.meals.find(
    (m) => m.day === day.value && m.slot === slot.value,
  );
  if (previous && !await ask('Thay thế', "Thay món đã lên lịch cho bữa này?")) return;
  mutate("put", "/meals", {
    day: day.value,
    slot: slot.value,
    recipe_id: recipeId.value,
    version: previous?.version,
  });
}
const canEdit = (created: number) =>
  space.role === "owner" || (writable && created === user);
async function removeMeal(m: Meal) {
  if (await ask('Gỡ', "Bỏ món khỏi bữa này?"))
    mutate("delete", "/meals/" + m.id, { version: m.version });
}
async function removeRecipe(r: Recipe) {
  if (
    await ask('Xóa',
      "Xóa món này khỏi kho? Món đang có trong thực đơn phải được bỏ khỏi lịch trước.",
    )
  )
    mutate("delete", "/recipes/" + r.id, { version: r.version });
}
async function generate() {
  if (
    await ask('Tính lại',
      "Tính lại nguyên liệu cho tuần đang xem? Mục tự thêm được giữ. Lượng thay đổi sẽ bỏ đánh dấu đã mua.",
    )
  )
    mutate("post", "/shopping/generate", {
      week: data.value.week,
      use_pantry: usePantry.value,
    });
}
function check(item: Shopping) {
  mutate("put", "/shopping/" + item.id, {
    checked: !item.checked,
    version: item.version,
  });
}
async function removeItem(item: Shopping) {
  if (
    await ask('Xóa',
      "Xóa mục đi chợ này? Mục từ thực đơn có thể trở lại khi tạo lại danh sách.",
    )
  )
    mutate("delete", "/shopping/" + item.id, { version: item.version });
}
load();
</script>
<template>
  <div class="kitchen utility-compact">
    <section class="kitchen-hero">
      <span class="kitchen-emblem" aria-hidden="true">🍲</span>
      <div>
        <h2>Căn bếp nhà mình</h2>
        <p>{{ space.name }} · Nấu gì hôm nay, cả nhà cùng chọn.</p>
      </div>
    </section>
    <div class="calendar-tabs">
      <button
        v-for="(label, key) in {
          prices: 'Giá lần trước',
          pantry: 'Tủ lạnh',
          recipes: 'Kho món',
          meals: 'Thực đơn tuần',
          shopping: 'Đi chợ',
        }"
        :key="key"
        :aria-pressed="tab === key"
        @click="tab = key"
      >
        {{ label }}
      </button>
    </div>
    <v-alert v-if="error" type="error">{{ error }}</v-alert>
    <p v-if="busy" role="status">Đang cập nhật…</p>
    <p v-else-if="notice" role="status">{{ notice }}</p>
    <div v-if="tab !== 'recipes'" class="actions mb-4">
      <v-btn :disabled="busy" variant="text" @click="load">Làm mới</v-btn
      ><v-btn
        v-if="writable && tab === 'recipes'"
        color="primary"
        :disabled="busy"
        @click="editor()"
        >Thêm món</v-btn
      ><v-btn
        v-if="writable && tab === 'recipes'"
        variant="tonal"
        :disabled="busy"
        @click="mutate('post', '/presets', {})"
        >Bổ sung món gợi ý</v-btn
      >
    </div>
    <PriceView v-if="tab === 'prices'" />
    <PantryView v-else-if="tab === 'pantry'" @ingredient="findIngredient" />
    <template v-else-if="tab === 'recipes'">
      <section class="utility-controls-panel">
        <h2>Hôm nay ăn gì?</h2>
        <UtilityHelp><p>Lọc kho món rồi chọn ngẫu nhiên để có một gợi ý mới.</p></UtilityHelp>
        <UtilityToolbar
          ><div class="utility-toolbar-fields">
            <v-text-field
              v-model="name"
              label="Tìm tên món"
              hide-details
            /><v-text-field
              v-model="ingredient"
              label="Có nguyên liệu"
              hide-details
            /><v-select
              label="Thời gian tối đa"
              v-model="max"
              :items="[
                { title: '15 phút', value: 15 },
                { title: '30 phút', value: 30 },
                { title: '60 phút', value: 60 },
                { title: 'Tất cả', value: 600 },
              ]"
              hide-details
            />
          </div>
          <v-btn
            color="primary"
            :disabled="!filtered.length || busy"
            @click="choose"
            >🎲 Chọn món giúp tôi</v-btn
          >
          <div class="actions">
            <v-btn :disabled="busy" variant="text" @click="load">Làm mới</v-btn
            ><v-btn
              v-if="writable && tab === 'recipes'"
              color="primary"
              :disabled="busy"
              @click="editor()"
              >Thêm món</v-btn
            ><v-btn
              v-if="writable && tab === 'recipes'"
              variant="tonal"
              :disabled="busy"
              @click="mutate('post', '/presets', {})"
              >Bổ sung món gợi ý</v-btn
            >
          </div></UtilityToolbar
        >
      </section>
      <section v-if="picked" class="picked-recipe" aria-live="polite">
        <h2>✨ {{ picked.name }}</h2>
        <p>⏱ {{ picked.minutes }} phút · {{ picked.servings }} khẩu phần</p>
        <ul>
          <li v-for="(i, index) in picked.ingredients" :key="index">
            {{ i.name }} · {{ i.quantity }} {{ i.unit }}
          </li>
        </ul>
        <p class="recipe-method">
          {{
            picked.method ||
            "Thêm cách làm riêng của nhà mình bằng nút sửa món."
          }}
        </p>
        <v-btn v-if="writable" variant="tonal" @click="usePicked"
          >Đưa vào thực đơn</v-btn
        >
      </section>
      <p v-if="!filtered.length">
        {{
          data.recipes.length
            ? "Chưa có món phù hợp bộ lọc."
            : "Kho món đang trống. Thêm món hoặc bổ sung món gợi ý để bắt đầu."
        }}
      </p>
      <RecordView preference="recipes">
        <div data-records class="recipe-grid">
          <section v-for="r in filtered" :key="r.id" class="recipe-card">
            <div class="record-heading">
              <button @click="picked = r">
                <span aria-hidden="true">🥗</span>
                <h3>{{ r.name }}</h3>
                <p>{{ r.minutes }} phút · {{ r.servings }} khẩu phần</p>
                <small>{{
                  r.ingredients.map((i) => i.name).join(" · ")
                }}</small>
              </button>
            </div>

            <div class="record-actions">
              <div v-if="canEdit(r.created_by)" class="actions">
                <v-btn variant="text" @click="editor(r)">Sửa món</v-btn
                ><v-btn
                  color="error"
                  variant="text"
                  :disabled="busy"
                  @click="removeRecipe(r)"
                  >Xóa món</v-btn
                >
              </div>
            </div>
          </section>
        </div>
      </RecordView>
    </template>
    <template v-else>
      <section>
        <DateField v-model="date" label="Chọn ngày trong tuần" /><v-btn
          :disabled="busy"
          color="primary"
          variant="tonal"
          @click="load"
          >Xem tuần</v-btn
        >
        <p>Tuần {{ viDate(data.week) }} – {{ viDate(plus(data.week, 6)) }}</p>
      </section>
      <template v-if="tab === 'meals'">
        <section v-if="writable">
          <h2>Xếp món vào bữa</h2>
          <form @submit.prevent="plan" class="kitchen-filter">
            <DateField v-model="day" label="Ngày ăn" />
            <v-select
              v-model="slot"
              label="Bữa ăn"
              :items="
                Object.entries(slots).map(([value, title]) => ({
                  value,
                  title,
                }))
              "
            />
            <v-select
              v-model="recipeId"
              label="Món ăn"
              :items="data.recipes"
              item-title="name"
              item-value="id"
            />
            <v-btn
              type="submit"
              color="primary"
              :disabled="
                busy || !recipeId || day < data.week || day > plus(data.week, 6)
              "
              >Lưu bữa ăn</v-btn
            >
          </form>
          <p>
            Mỗi ô là một món chính. Có thể ghi món kèm trong ghi chú công thức.
          </p>
        </section>
        <div class="week-grid">
          <section v-for="d in days" :key="d">
            <h3>{{ weekday(d) }}</h3>
            <p>{{ viDate(d) }}</p>
            <article v-for="(label, s) in slots" :key="s">
              <small>{{ label }}</small>
              <template
                v-if="data.meals.find((m) => m.day === d && m.slot === s)"
              >
                <strong>{{
                  data.recipes.find(
                    (r) =>
                      r.id ===
                      data.meals.find((m) => m.day === d && m.slot === s)
                        ?.recipe_id,
                  )?.name
                }}</strong>
                <v-btn
                  v-if="
                    canEdit(
                      data.meals.find((m) => m.day === d && m.slot === s)!
                        .created_by,
                    )
                  "
                  variant="text"
                  size="small"
                  :disabled="busy"
                  @click="
                    removeMeal(
                      data.meals.find((m) => m.day === d && m.slot === s)!,
                    )
                  "
                  >Bỏ bữa đã xếp</v-btn
                >
              </template>
              <p v-else>Chưa xếp món</p>
            </article>
          </section>
        </div>
      </template>
      <section v-else>
        <div class="kitchen-row">
          <h2>🧺 Danh sách đi chợ</h2>
          <span>{{ checked }} / {{ data.shopping.length }} đã mua</span>
        </div>
        <v-btn
          v-if="writable"
          color="primary"
          :disabled="busy"
          @click="generate"
          >Tạo từ thực đơn tuần</v-btn
        >
        <label v-if="writable" class="d-block mt-3"
          ><input type="checkbox" v-model="usePantry" /> Trừ lượng còn trong tủ
          (cùng tên và đơn vị, bỏ lô đã qua hạn)</label
        >
        <p>
          Tạo lại chỉ tính nhu cầu, không trừ kho thực tế. Lô chưa ghi hạn vẫn
          được tính nếu có lượng còn.
        </p>
        <p>
          Nguyên liệu cùng tên và đơn vị được cộng theo khẩu phần gốc của mỗi
          món. Gia vị không có trong công thức cần tự thêm.
        </p>
        <p v-if="!data.shopping.length">Danh sách đang trống.</p>
        <div
          v-for="item in data.shopping"
          :key="item.id"
          class="kitchen-row shopping-row"
        >
          <button
            :disabled="!writable || busy"
            :aria-pressed="!!item.checked"
            @click="check(item)"
          >
            {{ item.checked ? "✓" : "○" }} {{ item.name }} · {{ item.quantity }}
            {{ item.unit }} {{ item.manual ? "· Tự thêm" : "" }}</button
          ><v-btn
            v-if="writable"
            color="error"
            variant="text"
            :disabled="busy"
            @click="removeItem(item)"
            >Bỏ mục</v-btn
          >
        </div>
        <form
          v-if="writable"
          @submit.prevent="
            mutate(
              'post',
              '/shopping',
              { week: data.week, name: itemName, quantity, unit },
              () => (itemName = ''),
            )
          "
          class="kitchen-filter mt-5"
        >
          <v-text-field
            label="Mặt hàng"
            v-model.trim="itemName"
            required
            maxlength="80"
          />
          <v-text-field
            label="Số lượng mua"
            type="number"
            v-model.number="quantity"
            min="1"
            max="100000"
            required
          />
          <v-select label="Đơn vị mua" v-model="unit" :items="units" />
          <v-btn
            type="submit"
            variant="tonal"
            color="primary"
            :disabled="busy || !itemName"
            >Thêm vào đi chợ</v-btn
          >
        </form>
      </section>
    </template>
    <v-dialog
      v-model="open"
      class="recipe-dialog"
      attach=".v-application"
      :persistent="busy"
      aria-label="Công thức món ăn"
      ><RecipeEditor
        v-if="open"
        :recipe="editing"
        :busy="busy"
        @save="save"
        @close="open = false"
    /></v-dialog>
  </div>
</template>
<style>
.kitchen-hero {
  display: flex;
  align-items: center;
  gap: 20px;
  background: linear-gradient(120deg, var(--brand-deep), var(--brand-solid));
  color: white;
}
.kitchen-emblem {
  font-size: 54px;
}
.kitchen-hero h2 {
  margin: 0 0 8px;
}
.kitchen-filter {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 12px;
}
.recipe-grid,
.week-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr));
  gap: 16px;
}
.recipe-card {
  margin: 0;
}
.recipe-card > button {
  text-align: left;
  width: 100%;
}
.recipe-card > button > span {
  font-size: 36px;
}
.recipe-card h3 {
  margin: 12px 0;
}
.recipe-card small {
  color: var(--muted);
}
.picked-recipe {
  border-left: 4px solid var(--accent);
}
.picked-recipe ul {
  padding-left: 24px;
  margin: 14px 0;
}
.recipe-method {
  white-space: pre-wrap;
}
.week-grid strong {
  display: block;
}
.kitchen-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}
.shopping-row {
  border-bottom: 1px solid var(--line);
  padding: 8px 0;
}
.shopping-row button:first-child {
  min-height: 44px;
  text-align: left;
  flex: 1;
}
.shopping-row button[aria-pressed="true"] {
  text-decoration: line-through;
  color: var(--accent);
}
.recipe-dialog.v-dialog > .v-overlay__content {
  margin: 12px;
  width: min(800px, 100% - 24px);
  max-width: none;
  max-height: calc(100dvh - 24px);
}
.recipe-editor {
  overflow: auto;
  margin: 0;
}
.recipe-editor fieldset {
  border: 0;
  min-width: 0;
  display: grid;
  gap: 14px;
}
.kitchen-pair,
.ingredient-form {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 10px;
}
.kitchen h2 {
  margin-bottom: 12px;
}
.kitchen p {
  margin: 10px 0;
}
@media (min-width: 700px) {
  .kitchen-filter {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
  .kitchen-pair {
    grid-template-columns: 1fr 1fr;
  }
  .ingredient-form {
    grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) minmax(0, 1fr) auto;
  }
}
</style>

<style>
.kitchen > .calendar-tabs {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(90px, 1fr));
}
</style>
