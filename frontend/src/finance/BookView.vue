<script setup lang="ts">
import { ref, computed, defineAsyncComponent } from 'vue'
import { VDialog, VProgressLinear } from 'vuetify/components'
import {
  mdiWalletOutline,
  mdiPlus,
  mdiArrowTopRight,
  mdiArrowBottomLeft,
  mdiSwapHorizontal,
  mdiPencilOutline,
} from '@mdi/js'
import DateField from '../calendar/DateField.vue'
import { viDate, today } from '../calendar/dates'
import { useAccount } from '../account/store'
import { useLedger, money, net, kinds, type Entry, type Rule } from './ledger'
import BookEditor from './BookEditor.vue'
const ExpenseChart = defineAsyncComponent(() => import('./ExpenseChart.vue'))
defineProps<{ space: string }>()
const {
  scope,
  owner,
  write,
  from,
  to,
  data,
  busy,
  error,
  notice,
  page,
  load,
  change,
  download,
} = useLedger()
const account = useAccount()
const user = account.profile!.user.id
const book = computed(() => (data.value?.enabled ? data.value : null))
const ratio = computed(() =>
  book.value?.budget
    ? Math.min(
        100,
        Number((BigInt(book.value.spent) * 100n) / BigInt(book.value.budget)),
      )
    : 0,
)
const start = ref(from.value),
  end = ref(to.value)
const mode = ref<'entry' | 'budget' | 'wallet' | 'category'>('entry'),
  open = ref(false),
  editing = ref<Entry>()
function editor(kind: typeof mode.value, item?: Entry) {
  if (busy.value) return
  error.value = notice.value = ''
  mode.value = kind
  editing.value = item
  open.value = true
}
function save(
  method: 'post' | 'put',
  path: string,
  body: object,
  day?: string,
) {
  change(method, path, body, () => {
    open.value = false
    if (day && (day < from.value || day > to.value)) {
      from.value = start.value = day.slice(0, 7) + '-01'
      to.value = end.value = day
    }
  })
}
function filter(reset = false) {
  if (busy.value) return
  if (reset) {
    start.value = today().slice(0, 7) + '-01'
    end.value = today()
  }
  if (end.value < start.value) return
  from.value = start.value
  to.value = end.value
  load()
}
function remove(e: Entry) {
  if (
    confirm(
      e.kind === 'transfer'
        ? 'Xóa cả hai bên của lần chuyển ví này?'
        : 'Xóa vĩnh viễn giao dịch này? Các kỳ khác vẫn được giữ.',
    )
  )
    change('delete', '/transactions/' + e.id, { version: e.version })
}
function stop(r: Rule) {
  if (confirm('Dừng các kỳ sau và giữ giao dịch đã ghi?'))
    change('delete', '/recurring/' + r.id, {})
}
function toggle(enabled: boolean) {
  if (
    !enabled &&
    !confirm(
      'Tắt sổ sẽ dừng mọi lịch ghi định kỳ. Các giao dịch đã ghi vẫn được giữ. Tiếp tục?',
    )
  )
    return
  change('put', '/settings', { enabled })
}
const canEdit = (e: Entry | Rule) => owner || (write && e.created_by === user)
</script>
<template>
  <div class="ledger">
    <v-alert v-if="error && (!open || !book)" type="error" class="mb-4"
      >{{ error }} <v-btn @click="load()">Tải lại</v-btn></v-alert
    >
    <p v-if="busy" role="status">Đang cập nhật…</p>
    <p v-else-if="notice" role="status">{{ notice }}</p>
    <section v-if="data && !data.enabled" class="book-intro">
      <v-icon :icon="mdiWalletOutline" size="42" color="primary" />
      <h2>
        {{
          scope.type === 'personal' ? 'Sổ riêng của bạn' : 'Sổ thu chi của hộ'
        }}
      </h2>
      <p>{{ space }}</p>
      <p>
        {{
          scope.type === 'personal'
            ? 'Chỉ bạn xem được các ví và khoản thu chi trong sổ này.'
            : 'Khi bật, tất cả thành viên trong hộ đều xem được các giao dịch. Ví cá nhân vẫn riêng tư.'
        }}
      </p>
      <v-btn v-if="owner" color="primary" @click="toggle(true)" :disabled="busy"
        >Bật thu chi</v-btn
      >
      <p v-else>Chủ hộ chưa bật thu chi.</p>
    </section>
    <template v-if="book">
      <div class="book-bar">
        <strong>{{ space }}</strong>
        <div class="actions">
          <v-btn
            v-if="write && book.wallets.length"
            :disabled="busy"
            color="primary"
            :prepend-icon="mdiPlus"
            @click="editor('entry')"
            >Ghi nhanh</v-btn
          >
          <v-btn
            v-if="owner"
            color="primary"
            variant="tonal"
            @click="editor('wallet')"
            >Thêm ví</v-btn
          >
          <v-btn v-if="owner" variant="tonal" @click="editor('category')"
            >Thêm danh mục</v-btn
          >
        </div>
      </div>
      <v-btn v-if="owner" class="mb-4" variant="text" :disabled="busy" @click="change('post','/category-presets',{})">Bổ sung danh mục gợi ý</v-btn>
      <section v-if="!book.wallets.length" class="book-intro">
        <h2>Chưa có ví</h2>
        <p>
          {{
            owner
              ? 'Tạo ví tiền mặt hoặc tài khoản để ghi khoản đầu tiên.'
              : 'Chủ sổ cần tạo ví trước khi ghi giao dịch.'
          }}
        </p>
      </section>
      <template v-else>
        <div class="book-grid">
          <div>
            <section>
              <h2>Báo cáo</h2>
              <div class="period">
                <DateField v-model="start" label="Từ ngày" /><DateField
                  v-model="end"
                  label="Đến ngày"
                />
                <v-btn
                  color="primary"
                  variant="tonal"
                  :disabled="busy || start > end"
                  @click="filter()"
                  >Áp dụng</v-btn
                >
                <v-btn variant="text" :disabled="busy" @click="filter(true)"
                  >Tháng này</v-btn
                >
              </div>
              <p v-if="start > end" role="alert">
                Ngày kết thúc phải từ ngày bắt đầu trở đi.
              </p>
              <p>
                {{ viDate(from) }} – {{ viDate(to) }} · Không tính chuyển ví
              </p>
              <div class="book-stats">
                <div>
                  <span>Thu</span><b class="income">{{ money(book.income) }}</b>
                </div>
                <div>
                  <span>Chi</span
                  ><b class="expense">{{ money(book.expense) }}</b>
                </div>
                <div>
                  <span>Chênh lệch</span><b>{{ money(net(book)) }}</b>
                </div>
              </div>
            </section>
            <section>
              <div class="book-bar">
                <h2>Giao dịch · {{ book.count }}</h2>
                <div v-if="owner && book.count">
                  <v-btn
                    variant="text"
                    :disabled="busy"
                    @click="download('csv')"
                    >Xuất CSV</v-btn
                  ><v-btn
                    variant="text"
                    :disabled="busy"
                    @click="download('xlsx')"
                    >Xuất XLSX</v-btn
                  >
                </div>
              </div>
              <p v-if="!book.count">Chưa có giao dịch trong khoảng này.</p>
              <article v-for="e in book.items" :key="e.id" class="book-entry">
                <div class="book-row">
                  <span
                    ><v-icon
                      :icon="
                        e.kind === 'income'
                          ? mdiArrowBottomLeft
                          : e.kind === 'expense'
                            ? mdiArrowTopRight
                            : mdiSwapHorizontal
                      "
                      :class="e.kind"
                    />
                    <strong>{{ e.category || kinds[e.kind] }}</strong></span
                  >
                  <strong :class="e.kind"
                    >{{
                      e.kind === 'income'
                        ? '+ '
                        : e.kind === 'expense'
                          ? '− '
                          : ''
                    }}{{ money(e.amount) }}</strong
                  >
                </div>
                <p>
                  {{ viDate(e.occurred_on) }} · {{ e.wallet
                  }}{{ e.destination ? ' → ' + e.destination : ''
                  }}{{ e.rule_id ? ' · Định kỳ' : '' }}
                </p>
                <p v-if="e.note">{{ e.note }}</p>
                <div v-if="canEdit(e)" class="actions">
                  <v-btn
                    size="small"
                    variant="text"
                    :prepend-icon="mdiPencilOutline"
                    @click="editor('entry', e)"
                    >Sửa</v-btn
                  >
                  <v-btn
                    size="small"
                    variant="text"
                    color="error"
                    :disabled="busy"
                    @click="remove(e)"
                    >Xóa</v-btn
                  >
                </div>
              </article>
              <div v-if="book.last_page > 1" class="actions">
                <v-btn :disabled="busy || page === 1" @click="load(page - 1)"
                  >Trước</v-btn
                >{{ page }} / {{ book.last_page }}
                <v-btn
                  :disabled="busy || page === book.last_page"
                  @click="load(page + 1)"
                  >Sau</v-btn
                >
              </div>
            </section>
          </div>
          <div>
            <section class="wallets">
              <h2><v-icon :icon="mdiWalletOutline" /> Số dư hiện tại</h2>
              <div v-for="w in book.wallets" :key="w.id" class="book-row">
                <span
                  >{{ w.name
                  }}<small>{{
                    w.kind === 'account' ? 'Tài khoản' : 'Tiền mặt'
                  }}</small></span
                ><strong>{{ money(w.balance) }}</strong>
              </div>
            </section>
            <section class="book-limit">
              <h2>Ngân sách · {{ viDate(book.month).slice(3) }}</h2>
              <p>Đã chi cả tháng {{ money(book.spent) }}</p>
              <template v-if="book.budget">
                <v-progress-linear
                  :model-value="ratio"
                  :color="
                    BigInt(book.spent) > BigInt(book.budget)
                      ? 'error'
                      : 'primary'
                  "
                  height="9"
                  rounded
                  class="my-3"
                />
                <p>Hạn mức {{ money(book.budget) }}</p>
                <strong
                  v-if="BigInt(book.spent) > BigInt(book.budget)"
                  class="expense"
                  >Vượt
                  {{ money(BigInt(book.spent) - BigInt(book.budget)) }}</strong
                >
                <strong v-else
                  >Còn
                  {{ money(BigInt(book.budget) - BigInt(book.spent)) }}</strong
                >
              </template>
              <p v-else>Chưa đặt hạn mức.</p>
              <div v-if="owner" class="actions">
                <v-btn
                  color="primary"
                  variant="tonal"
                  @click="editor('budget')"
                  >{{ book.budget ? 'Sửa ngân sách' : 'Đặt ngân sách' }}</v-btn
                >
              </div>
            </section>
            <section v-if="book.breakdown.length">
              <h2>Chi theo danh mục</h2>
              <ExpenseChart :report="book" />
            </section>
            <section v-if="book.rules.length">
              <h2>Định kỳ hằng tháng</h2>
              <article v-for="rule in book.rules" :key="rule.id">
                <strong
                  >{{ kinds[rule.kind] }} · {{ money(rule.amount) }}</strong
                >
                <p>
                  {{ book.wallets.find((w) => w.id === rule.wallet_id)?.name }}
                  ·
                  {{
                    book.categories.find((c) => c.id === rule.category_id)?.name
                  }}
                </p>
                <p>{{ rule.note }}</p>
                <p>Kỳ tới {{ viDate(rule.next_on) }}</p>
                <v-btn
                  v-if="canEdit(rule)"
                  variant="text"
                  :disabled="busy"
                  @click="stop(rule)"
                  >Dừng lặp</v-btn
                >
              </article>
            </section>
          </div>
        </div></template
      >
      <v-btn
        v-if="owner"
        variant="text"
        color="error"
        :disabled="busy"
        @click="toggle(false)"
        >Tắt thu chi</v-btn
      >
      <v-dialog
        v-model="open"
        attach=".v-application"
        class="book-dialog"
        :persistent="busy"
        aria-label="Sổ thu chi"
      >
        <BookEditor
          v-if="open"
          :mode="mode"
          :entry="editing"
          :busy="busy"
          :error="error"
          :report="book"
          :space="space"
          @save="save"
          @close="open = false"
        />
      </v-dialog>
    </template>
  </div>
</template>
<style>
.book-dialog.v-dialog > .v-overlay__content {
  margin: 12px;
  width: min(640px, 100% - 24px);
  max-width: none;
  max-height: calc(100dvh - 24px);
}
.book-intro {
  max-width: 680px;
}
.book-intro p,
.book-intro h2 {
  margin: 14px 0;
}
.book-grid {
  display: grid;
  gap: 0;
  grid-template-columns: minmax(0, 1fr);
}
.book-bar,
.book-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}
.book-row {
  padding: 9px 0;
  font-size: 14px;
}
.book-bar {
  margin-bottom: 14px;
}
.book-bar h2,
.ledger .book-bar .actions {
  margin: 0;
}
.ledger p {
  font-size: 14px;
  color: var(--muted);
  margin-bottom: 6px;
}
.wallets {
  background: linear-gradient(120deg, #164e43, #167c68);
  color: white;
}
.wallets small {
  display: block;
  color: #ccf6ed;
}
.wallets .book-row {
  border-top: 1px solid #ffffff36;
}
.book-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(140px, 100%), 1fr));
  gap: 8px;
  margin-top: 14px;
}
.book-stats div {
  background: var(--shade);
  border-radius: 8px;
  padding: 14px;
}
.book-stats b {
  display: block;
  font-size: 18px;
  margin-top: 6px;
}
.ledger .income {
  color: var(--accent);
}
.ledger .expense {
  color: rgb(var(--v-theme-error));
}
.period {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  align-items: center;
  margin-bottom: 12px;
}
.period .v-input {
  margin: 0 !important;
}
@media (max-width: 959px) {
  .book-grid > div {
    display: contents;
  }
  .book-grid .wallets {
    order: -2;
  }
  .book-grid .book-limit {
    order: -1;
  }
}
@media (max-width: 460px) {
  .period .v-field__append-inner {
    display: none;
  }
  .period .v-field__input {
    font-size: 14px;
    padding-inline: 8px;
  }
  .book-stats div {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .book-stats {
    grid-template-columns: 1fr;
  }
  .book-stats b {
    margin: 0;
    font-size: 16px;
  }
}
@media (min-width: 960px) {
  .book-grid {
    grid-template-columns: minmax(0, 1.65fr) minmax(290px, 1fr);
    gap: 18px;
  }
}
@media (min-width: 1350px) {
  .period {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto auto;
  }
}
</style>
