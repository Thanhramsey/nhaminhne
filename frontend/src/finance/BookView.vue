<script setup lang="ts">
import { ref, computed, defineAsyncComponent, nextTick, watch } from 'vue'
import { useDisplay } from 'vuetify'
import { VDialog, VProgressLinear, VMenu, VList, VListItem } from 'vuetify/components'
import {
  mdiWalletOutline,
  mdiPlus,
  mdiArrowTopRight,
  mdiArrowBottomLeft,
  mdiSwapHorizontal,
  mdiPencilOutline,
  mdiContentCopy,
  mdiTrashCanOutline,
  mdiDotsHorizontal,
  mdiDownload,
  mdiChevronLeft,
  mdiChevronRight,
  mdiChevronDown,
} from '@mdi/js'
import DateField from '../calendar/DateField.vue'
import { viDate, today } from '../calendar/dates'
import { useAccount } from '../account/store'
import { useLedger, money, net, kinds, type Entry, type Rule, type Category, type WalletMeta } from './ledger'
import BookEditor from './BookEditor.vue'
import CompactAction from '../shared/CompactAction.vue'
import { mdiMagnify } from '@mdi/js'
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const ExpenseChart = defineAsyncComponent(() => import('./ExpenseChart.vue'))
const TransactionMedia = defineAsyncComponent(() => import('../children/JournalMedia.vue'))
const { mdAndUp } = useDisplay()
const transactionsTop = ref<HTMLElement>()
const chartOpen = ref(false)
const props = defineProps<{ space: string; entryRequest?: number }>()
const emit = defineEmits<{ entryRequestHandled: [] }>()
const {
  scope,
  owner,
  write,
  from,
  to,
  categoryId,
  noteQuery,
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
const selectedCategory = ref<number | null>(categoryId.value), searchNote = ref(noteQuery.value)
const filterCategories = computed(() => [
  { title: 'Tất cả danh mục', value: null },
  ...[...(book.value?.categories ?? []), ...(book.value?.archived_categories ?? [])].map(c => ({
    title: `${c.kind === 'income' ? 'Thu' : 'Chi'} · ${c.name}${c.deleted_at ? ' (đã ẩn)' : ''}`, value: c.id,
  })),
])
const periodError = computed(() => !start.value || !end.value ? 'Chọn đủ từ ngày và đến ngày.' : start.value > end.value ? 'Ngày kết thúc phải từ ngày bắt đầu trở đi.' : '')
const firstItem = computed(() => book.value?.count ? (page.value - 1) * 20 + 1 : 0)
const lastItem = computed(() => Math.min(page.value * 20, book.value?.count || 0))
async function goPage(n: number) {
  if (busy.value || !book.value || n < 1 || n > book.value.last_page) return
  await load(n)
  if (!error.value) { await nextTick(); transactionsTop.value?.scrollIntoView({ block: 'start', behavior: 'auto' }) }
}
const walletManager = ref(false)
const categoryManager = ref(false), categoryEditing = ref<Category>()
const walletEditing = ref<WalletMeta>()
const confirmation = ref<{ title: string; message: string; run: () => void }>()
const mode = ref<'entry' | 'budget' | 'wallet' | 'category'>('entry'),
  open = ref(false),
  editing = ref<Entry>()
const duplicate = ref<Entry>()
watch([() => props.entryRequest, busy, data], () => {
  if (!props.entryRequest || busy.value || !data.value) return
  emit('entryRequestHandled')
  if (!write) return
  if (!book.value) {
    notice.value = 'Bật Thu chi để bắt đầu ghi giao dịch.'
  } else if (!book.value.wallets.length) {
    notice.value = owner ? 'Thêm ví trước khi ghi giao dịch.' : 'Chủ sổ cần thêm ví trước khi ghi giao dịch.'
  } else if (!open.value) {
    editor('entry')
  }
})
function copyEntry(item: Entry) {
  if (!write || busy.value) return
  editor('entry')
  duplicate.value = item
}
function editor(kind: typeof mode.value, item?: Entry, category?: Category, wallet?: WalletMeta) {
  if (busy.value) return
  duplicate.value = undefined
  error.value = notice.value = ''
  mode.value = kind
  editing.value = item
  categoryEditing.value = kind === 'category' ? category : undefined
  walletEditing.value = kind === 'wallet' ? wallet : undefined
  open.value = true
}
function editCategory(category: Category) { editor('category', undefined, category) }
function editWallet(wallet: WalletMeta) { editor('wallet', undefined, undefined, wallet) }
function archiveWallet(wallet: WalletMeta) {
  confirmation.value = {
    title: 'Xóa ví này?',
    message: `Ví “${wallet.name}” sẽ được lưu trữ để giữ lịch sử, không còn dùng cho giao dịch mới và có thể khôi phục sau. Lịch định kỳ dùng ví này sẽ dừng.`,
    run: () => change('delete', '/wallets/' + wallet.id, { version: wallet.version }),
  }
}
function restoreWallet(wallet: WalletMeta) { change('post', '/wallets/' + wallet.id + '/restore', { version: wallet.version }) }
function deleteCategory(category: Category) {
  confirmation.value = {
    title: 'Ẩn danh mục thu chi?',
    message: 'Danh mục sẽ không xuất hiện khi ghi giao dịch mới. Các giao dịch cũ vẫn giữ nguyên lịch sử.',
    run: () => change('delete', '/categories/' + category.id, { version: category.version }),
  }
}
function restoreCategory(category: Category) {
  change('post', '/categories/' + category.id + '/restore', { version: category.version })
}
function runConfirmation() {
  const action = confirmation.value?.run
  confirmation.value = undefined
  action?.()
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
    selectedCategory.value = null
    searchNote.value = ''
  }
  if (periodError.value) return
  from.value = start.value
  to.value = end.value
  categoryId.value = selectedCategory.value
  noteQuery.value = searchNote.value.trim()
  load(1)
}
async function remove(e: Entry) {
  if (
    await ask('Xóa',
      e.kind === 'transfer'
        ? 'Xóa cả hai bên của lần chuyển ví này?'
        : 'Xóa vĩnh viễn giao dịch này? Các kỳ khác vẫn được giữ.',
    )
  )
    change('delete', '/transactions/' + e.id, { version: e.version })
}
async function stop(r: Rule) {
  if (await ask('Dừng', 'Dừng các kỳ sau và giữ giao dịch đã ghi?'))
    change('delete', '/recurring/' + r.id, {})
}
async function toggle(enabled: boolean) {
  if (
    !enabled &&
    !await ask('Tắt sổ',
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
      <div v-if="mdAndUp || owner || (write && book.wallets.length)" class="book-bar book-commandbar">
        <strong class="book-context-label">{{ space }}</strong>
        <div class="actions" :class="{ 'book-actions-single': !owner || !book.wallets.length }">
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
            class="book-desktop-only"
            color="primary"
            variant="tonal"
            @click="editor('wallet')"
            >Thêm ví</v-btn
          >
          <v-btn v-if="owner" class="book-desktop-only" variant="tonal" @click="editor('category')"
            >Thêm danh mục</v-btn
          >
          <v-btn v-if="owner" class="book-desktop-only" variant="text" @click="categoryManager = !categoryManager">{{ categoryManager ? 'Ẩn danh mục' : 'Sửa danh mục' }}</v-btn>
          <v-btn v-if="owner" class="book-desktop-only" variant="text" @click="walletManager = !walletManager">{{ walletManager ? 'Ẩn ví' : 'Quản lý ví' }}</v-btn>
          <v-menu v-if="owner" location="bottom end"><template #activator="{ props: menuProps }"><v-btn v-bind="menuProps" class="book-mobile-only" variant="tonal" :prepend-icon="mdiDotsHorizontal" :disabled="busy">Quản lý</v-btn></template><v-list density="compact"><v-list-item title="Thêm ví" @click="editor('wallet')" /><v-list-item :title="walletManager ? 'Ẩn quản lý ví' : 'Quản lý ví'" @click="walletManager = !walletManager; categoryManager = false" /><v-list-item title="Thêm danh mục" @click="editor('category')" /><v-list-item :title="categoryManager ? 'Ẩn danh mục' : 'Quản lý danh mục'" @click="categoryManager = !categoryManager; walletManager = false" /><v-list-item title="Tắt thu chi" base-color="error" @click="toggle(false)" /></v-list></v-menu>
        </div>
      </div>
      <section v-if="walletManager && owner" class="category-manager">
        <h2>Quản lý ví</h2>
        <div v-for="wallet in [...book.wallets, ...book.archived_wallets]" :key="wallet.id" class="category-row">
          <span>{{ wallet.name }} · {{ wallet.kind === 'account' ? 'Tài khoản' : 'Tiền mặt' }}{{ wallet.deleted_at ? ' · Đã xóa · Số dư cũ ' + money(wallet.balance) : '' }}</span>
          <div class="actions" v-if="wallet.deleted_at"><v-btn size="small" variant="tonal" :disabled="busy" @click="restoreWallet(wallet)">Khôi phục</v-btn></div>
          <div class="actions" v-else><v-btn size="small" variant="tonal" :disabled="busy" @click="editWallet(wallet)">Sửa</v-btn><v-btn size="small" variant="text" color="error" :disabled="busy" @click="archiveWallet(wallet)">Xóa</v-btn></div>
        </div>
        <p>Số dư ban đầu được giữ nguyên; số dư sau đó thay đổi qua giao dịch.</p>
      </section>
      <section v-if="categoryManager && owner" class="category-manager">
        <h2>Danh mục thu chi</h2>
        <v-btn class="mb-3" variant="tonal" :disabled="busy" @click="change('post','/category-presets',{})">Bổ sung danh mục gợi ý</v-btn>
        <div v-for="category in [...book.categories, ...book.archived_categories]" :key="category.id" class="category-row">
          <span>{{ category.kind === 'income' ? 'Thu' : 'Chi' }} · {{ category.name }}{{ category.deleted_at ? ' · Đã ẩn' : '' }}</span>
          <div class="actions" v-if="category.deleted_at"><v-btn size="small" variant="tonal" :disabled="busy" @click="restoreCategory(category)">Khôi phục</v-btn></div>
          <div class="actions" v-else><v-btn size="small" variant="tonal" :disabled="busy" @click="editCategory(category)">Sửa</v-btn><v-btn size="small" variant="text" color="error" :disabled="busy" @click="deleteCategory(category)">Ẩn</v-btn></div>
        </div>
      </section>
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
            <section class="book-overview">
              <h2>Tổng quan</h2>
              <p class="book-applied-period">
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
            <section ref="transactionsTop" class="book-transactions">
              <div class="book-bar">
                <h2>Giao dịch · {{ book.count }}</h2>
                <v-menu v-if="owner && book.count" location="bottom end"><template #activator="{ props: menuProps }"><v-btn v-bind="menuProps" variant="text" :icon="mdiDownload" :disabled="busy" aria-label="Xuất giao dịch trong khoảng ngày đã áp dụng" title="Xuất giao dịch" /></template><v-list density="compact"><v-list-item title="Xuất CSV" @click="download('csv')" /><v-list-item title="Xuất XLSX" @click="download('xlsx')" /></v-list></v-menu>
              </div>
              <form class="period book-transaction-filter" @submit.prevent="filter()">
                <DateField v-model="start" label="Từ ngày" :disabled="busy" /><DateField v-model="end" label="Đến ngày" :disabled="busy" />
                <v-select v-model="selectedCategory" label="Danh mục thu / chi" :items="filterCategories" density="compact" variant="outlined" hide-details :disabled="busy" />
                <v-text-field v-model="searchNote" label="Tìm trong ghi chú" maxlength="100" density="compact" variant="outlined" hide-details :disabled="busy" />
                <div class="book-filter-actions"><CompactAction type="submit" color="primary" variant="tonal" :disabled="busy || !!periodError" label="Tìm giao dịch" :icon="mdiMagnify" /><v-btn variant="text" :disabled="busy" @click="filter(true)">Tháng này</v-btn></div>
              </form>
              <p v-if="periodError" role="alert" class="expense">{{ periodError }}</p>
              <p class="book-applied-period">{{ viDate(from) }} – {{ viDate(to) }}</p>
              <p v-if="categoryId || noteQuery" class="book-applied-period">Đang lọc{{ categoryId ? ' · ' + filterCategories.find(c => c.value === categoryId)?.title : '' }}{{ noteQuery ? ' · Ghi chú: ' + noteQuery : '' }}. Tổng quan và tệp xuất theo bộ lọc; số dư ví và ngân sách vẫn tính toàn sổ.</p>
              <div class="book-pagination"><small>{{ firstItem }}–{{ lastItem }} / {{ book.count }} giao dịch</small><div v-if="book.last_page > 1"><v-btn :icon="mdiChevronLeft" variant="text" :disabled="busy || page <= 1" aria-label="Trang giao dịch trước" @click="goPage(page - 1)" /><span>{{ page }} / {{ book.last_page }}</span><v-btn :icon="mdiChevronRight" variant="text" :disabled="busy || page >= book.last_page" aria-label="Trang giao dịch sau" @click="goPage(page + 1)" /></div></div>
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
                  · Người ghi: {{ e.created_by === user ? 'Bạn' : (e.created_by_name || 'Tài khoản trước đây') }}
                </p>
                <p v-if="e.note">{{ e.note }}</p>
                <div v-if="e.photos?.length" class="book-entry-photos"><TransactionMedia :r="{ title: e.note || e.category || 'Giao dịch', photos: e.photos }" gallery-label="Ảnh và video giao dịch" media-alt="Tệp đính kèm giao dịch" /></div>
                <div v-if="write" class="actions book-entry-actions">
                  <v-btn variant="text" :icon="mdiContentCopy" :disabled="busy"
                    :aria-label="'Nhân bản giao dịch ' + (e.category || kinds[e.kind])"
                    title="Nhân bản giao dịch" @click="copyEntry(e)" />
                  <template v-if="canEdit(e)">
                  <v-btn
                    variant="text"
                    color="primary"
                    :icon="mdiPencilOutline"
                    :disabled="busy"
                    :aria-label="'Sửa giao dịch ' + (e.category || kinds[e.kind])"
                    title="Sửa giao dịch"
                    @click="editor('entry', e)"
                  />
                  <v-btn
                    variant="text"
                    color="error"
                    :icon="mdiTrashCanOutline"
                    :disabled="busy"
                    :aria-label="'Xóa giao dịch ' + (e.category || kinds[e.kind])"
                    title="Xóa giao dịch"
                    @click="remove(e)"
                  />
                  </template>
                </div>
              </article>
              <div v-if="book.last_page > 1" class="book-pagination book-pagination-bottom">
                <v-btn variant="tonal" :disabled="busy || page === 1" @click="goPage(page - 1)"
                  >Trước</v-btn
                >{{ page }} / {{ book.last_page }}
                <v-btn
                  :disabled="busy || page === book.last_page"
                  variant="tonal"
                  @click="goPage(page + 1)"
                  >Sau</v-btn
                >
              </div>
            </section>
          </div>
          <div>
            <details class="book-secondary book-secondary-wallets" :open="mdAndUp"><summary><span>Ví · {{ book.wallets.length }}</span><v-icon :icon="mdiChevronDown" size="20" /></summary><section class="wallets">
              <h2><v-icon :icon="mdiWalletOutline" /> Số dư hiện tại</h2>
              <div v-for="w in book.wallets" :key="w.id" class="book-row">
                <span
                  >{{ w.name
                  }}<small>{{
                    w.kind === 'account' ? 'Tài khoản' : 'Tiền mặt'
                  }}</small></span
                ><strong>{{ money(w.balance) }}</strong>
              </div>
            </section></details>
            <details class="book-secondary" :open="mdAndUp"><summary><span>Ngân sách · {{ viDate(book.month).slice(3) }}</span><small v-if="book.budget && BigInt(book.spent) > BigInt(book.budget)" class="expense">Vượt hạn mức</small><v-icon :icon="mdiChevronDown" size="20" /></summary><section class="book-limit">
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
            </section></details>
            <details v-if="book.breakdown.length" class="book-secondary" :open="mdAndUp" @toggle="chartOpen = ($event.target as HTMLDetailsElement).open"><summary><span>Chi theo danh mục</span><v-icon :icon="mdiChevronDown" size="20" /></summary><section>
              <h2>Chi theo danh mục</h2>
              <ExpenseChart v-if="mdAndUp || chartOpen" :report="book" />
            </section></details>
            <details v-if="book.rules.length" class="book-secondary" :open="mdAndUp"><summary><span>Định kỳ · {{ book.rules.length }}</span><v-icon :icon="mdiChevronDown" size="20" /></summary><section>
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
            </section></details>
          </div>
        </div></template
      >
      <v-btn
        v-if="owner"
        class="book-desktop-only"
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
          :duplicate="duplicate"
          :category="categoryEditing"
          :wallet="walletEditing"
          :busy="busy"
          :error="error"
          :report="book"
          :space="space"
          @save="save"
          @close="open = false"
        />
      </v-dialog>
    </template>
    <v-dialog :model-value="!!confirmation" max-width="460" aria-label="Xác nhận thay đổi" @update:model-value="(open) => { if (!open) confirmation = undefined }">
      <section v-if="confirmation" class="book-manager">
        <h2>{{ confirmation.title }}</h2>
        <p>{{ confirmation.message }}</p>
        <div class="actions">
          <v-btn variant="text" @click="confirmation = undefined">Hủy</v-btn>
          <v-btn color="error" @click="runConfirmation">Xác nhận</v-btn>
        </div>
      </section>
    </v-dialog>
  </div>
</template>
<style>
.book-dialog.v-dialog > .v-overlay__content {
  margin: 12px;
  width: min(640px, 100% - 24px);
  max-width: none;
  max-height: calc(100dvh - 24px);
}
.category-manager,
.book-manager {
  padding: 22px;
  max-height: min(80dvh, 720px);
  overflow: auto;
  border-radius: 14px;
  background: rgb(var(--v-theme-surface));
}
.category-manager h2,
.book-manager h2 { margin: 0 0 14px; }
.category-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 0;
  border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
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
.ledger article.book-entry {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 3px 12px;
  padding: 9px 0;
}
.ledger .book-entry .book-row { grid-column: 1 / -1; padding: 0 0 2px; }
.ledger .book-entry > p { grid-column: 1; min-width: 0; max-width: 100%; margin: 0; font-size: 12px; line-height: 1.45; white-space: normal; overflow-wrap: anywhere; }
.ledger .book-entry-photos { grid-column:1/-1; min-width:0; }
.ledger .book-entry-photos :deep(.child-photo-grid) { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(80px,100%),100px)); gap:6px; margin:6px 0; }
.ledger .book-entry-photos :deep(.child-media-thumb) { grid-column:auto !important; grid-row:auto !important; aspect-ratio:1 !important; }
.ledger .book-entry-photos :deep(.child-media-thumb :is(img,video)) { width:100%; height:90px; object-fit:cover; }
.ledger, .ledger .book-grid > div, .ledger article.book-entry, .ledger .book-entry > * { min-width: 0; }
.ledger .book-entry .actions { grid-column: 2; grid-row: 2 / span 2; gap: 2px; margin: 0; flex-wrap: nowrap; }
.ledger .book-entry .actions .v-btn { min-height: 32px; padding-inline: 7px; }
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
  background: linear-gradient(120deg, var(--brand-deep, #164e43), var(--brand-solid, #167c68));
  color: white;
}
.wallets small {
  display: block;
  color: #ffffffde;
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
  color: var(--finance-income, #087964);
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
  .ledger article.book-entry { gap: 3px 6px; }
  .ledger .book-entry .actions { gap: 0; }
  .ledger .book-entry .actions .v-btn { padding-inline: 4px; }
  .category-row { align-items: flex-start; }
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
.ledger .book-mobile-only { display: none !important; }
.ledger .book-transactions { scroll-margin-top: 88px; min-width: 0; }
.ledger .book-transaction-filter { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 10px; margin: 16px 0 8px; }
.ledger .book-filter-actions { grid-column: 1 / -1; display: flex; justify-content: flex-end; gap: 8px; }
.ledger .book-filter-actions .v-btn { height: 44px; min-width: 0; }
.ledger .book-applied-period { font-size: 12px; margin: 8px 0; line-height: 1.5; }
.ledger .book-pagination { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin: 8px 0; color: var(--muted); }
.ledger .book-pagination > div { display: flex; align-items: center; gap: 4px; font-size: 12px; }
.ledger .book-pagination .v-btn { min-height: 44px; height: 44px; }
.ledger .book-pagination .v-btn--icon { width: 44px; }
.ledger .book-pagination-bottom { border-top: 1px solid var(--line); padding-top: 10px; margin-top: 8px; }
.ledger .book-entry .book-entry-actions .v-btn { width: 44px; min-width: 44px; height: 44px; min-height: 44px; padding: 0; }
.ledger .book-entry-actions .v-icon { font-size: 18px; }
@media (max-width: 480px) {
  .ledger .book-entry .book-entry-actions { grid-column:1 / -1; grid-row:auto; justify-content:flex-end; }
}
.ledger .book-secondary { min-width: 0; margin: 0; }
.ledger .book-secondary > summary { display: none; }
@media (max-width: 959px) {
  .ledger .book-mobile-only { display: inline-flex !important; }
  .ledger .book-desktop-only, .ledger .book-context-label { display: none !important; }
  .ledger .book-commandbar { margin-bottom: 12px; }
  .ledger .book-commandbar > .actions { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px; width: 100%; margin: 0; }
  .ledger .book-commandbar > .book-actions-single { grid-template-columns: minmax(0, 1fr); }
  .ledger .book-commandbar > .actions > .v-btn { min-height: 44px; font-size: 13px; }
  .ledger .book-commandbar > .actions > .v-btn:only-child { grid-column: 1 / -1; }
  .ledger .book-overview, .ledger .book-transactions { padding: 14px; margin: 0 0 12px; }
  .ledger .book-overview h2, .ledger .book-transactions h2 { font-size: 16px; margin: 0; }
  .ledger .book-overview .book-applied-period { margin-block: 6px 10px; }
  .ledger .book-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); margin-top: 0; gap: 8px; }
  .ledger .book-stats > div { display: block; padding: 10px; min-width: 0; }
  .ledger .book-stats span { font-size: 12px; }
  .ledger .book-stats b { font-size: 15px; margin: 5px 0 0; overflow-wrap: anywhere; }
  .ledger .book-stats > div:last-child { grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center; gap: 8px; }
  .ledger .book-stats > div:last-child b { margin: 0; }
  .ledger .book-transactions > .book-bar { margin-bottom: 4px; }
  .ledger .book-entry .book-row { align-items: baseline; gap: 4px 8px; font-size: 13px; }
  .ledger .book-entry .book-row > span { display: flex; align-items: center; gap: 4px; min-width: 0; flex: 1 1 100px; overflow-wrap: anywhere; }
  .ledger .book-entry .book-row > span .v-icon { font-size: 18px; flex-shrink: 0; }
  .ledger .book-entry .book-row > strong { font-size: 14px; overflow-wrap: anywhere; }
  .ledger article.book-entry { padding-block: 10px; gap: 4px 8px; }
  .ledger .book-entry > p { font-size: 12px; line-height: 1.55; overflow-wrap: anywhere; }
  .ledger .book-secondary { margin: 0 0 10px; border: 1px solid var(--line); border-radius: 10px; background: var(--card); overflow: hidden; }
  .ledger .book-secondary-wallets { order: -1; }
  .ledger .book-secondary > summary { display: flex; justify-content: space-between; align-items: center; gap: 8px; min-height: 52px; padding: 12px 14px; font-size: 14px; font-weight: 600; cursor: pointer; list-style: none; }
  .ledger .book-secondary > summary::-webkit-details-marker { display: none; }
  .ledger .book-secondary > summary:focus-visible { outline: 2px solid var(--accent); outline-offset: -3px; }
  .ledger .book-secondary > summary .v-icon { transition: transform 180ms ease; }
  .ledger .book-secondary[open] > summary .v-icon { transform: rotate(180deg); }
  .ledger .book-secondary > section { padding: 12px 14px; margin: 0; border: 0; border-radius: 0; box-shadow: none; }
  .ledger .book-secondary > section h2 { display: none; }
  .ledger .book-secondary .book-row { font-size: 13px; }
  .ledger .category-manager { padding: 14px; margin-bottom: 12px; }
  .ledger .category-manager h2 { font-size: 16px; }
  .ledger .period .v-field__input { font-size: 16px; }
}
@media (min-width: 1350px) {
  .ledger .book-transaction-filter { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .ledger .book-filter-actions { grid-column: 1 / -1; justify-self: end; }
}
@media (prefers-reduced-motion: reduce) { .ledger .book-secondary > summary .v-icon { transition: none; } }
</style>
