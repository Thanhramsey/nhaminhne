<script setup lang="ts">
import { ref, computed } from 'vue'
import { VCheckbox } from 'vuetify/components'
import DateField from '../calendar/DateField.vue'
import { today, viDate } from '../calendar/dates'
import { money, kinds, type Kind, type Entry, type Report, type Category, type WalletMeta } from './ledger'
import { useConfirmation } from '../shared/confirmation'
import { suggestExpense } from './expenseSuggestion'
import VoiceEntry from './VoiceEntry.vue'
import type { spokenEntry } from './spokenEntry'

const ask = useConfirmation()
const props = defineProps<{
  mode: 'wallet' | 'category' | 'entry' | 'budget'
  report: Report
  entry?: Entry
  duplicate?: Entry
  category?: Category
  wallet?: WalletMeta
  busy: boolean
  error: string
  space: string
}>()
const emit = defineEmits<{
  save: [method: 'post' | 'put', path: string, data: object, day?: string]
  close: []
}>()
const e = props.entry
const seed = e ?? props.duplicate
const editCategory = props.category
const editWallet = props.wallet
const title = {
  wallet: editWallet ? 'Sửa ví' : 'Thêm ví',
  category: editCategory ? 'Sửa danh mục' : 'Thêm danh mục',
  entry: e ? 'Sửa giao dịch' : props.duplicate ? 'Nhân bản giao dịch' : 'Ghi nhanh',
  budget: 'Ngân sách tháng',
}
const name = ref(editCategory?.name ?? editWallet?.name ?? ''),
  walletType = ref(editWallet?.kind ?? 'cash'),
  kind = ref<Kind>(editCategory?.kind ?? seed?.kind ?? 'expense')
const activeWallet = (id?: number | null) => props.report.wallets.find(w => w.id === id)?.id
const wallet = ref(props.duplicate ? activeWallet(seed?.wallet_id) : e?.wallet_id ?? props.report.wallets[0]?.id)
const target = ref(props.duplicate ? activeWallet(seed?.to_wallet_id) ?? null : e?.to_wallet_id)
const categories = computed(() =>
  props.report.categories.filter((c) => c.kind === kind.value),
)
const chosen = ref(props.duplicate ? categories.value.find(c => c.id === seed?.category_id)?.id : e?.category_id ?? categories.value[0]?.id)
const manual = ref(false)
const note = ref(seed?.note ?? ''),
  day = ref(e?.occurred_on ?? today()),
  monthly = ref(false)
const suggestion = computed(() => props.mode === 'entry' && kind.value === 'expense' && !manual.value &&
  (!seed || note.value !== (seed.note ?? '')) ? suggestExpense(note.value, categories.value) : undefined)
const category = computed({
  get: () => !seed && suggestion.value ? suggestion.value.id : chosen.value,
  set: (id: number | undefined) => { manual.value = true; chosen.value = id },
})
const amount = ref(
  String(
    seed?.amount ??
      (props.mode === 'wallet'
        ? 0
        : props.mode === 'budget'
          ? (props.report.budget ?? '')
          : ''),
  ),
)
const request_id = crypto.randomUUID()
const valid = computed(() => {
  if (props.mode === 'category') return !!name.value.trim()
  if (props.mode === 'wallet')
    return !!name.value.trim() && (editWallet !== undefined || /^-?\d{1,12}$/.test(amount.value))
  if (!/^[1-9]\d{0,11}$/.test(amount.value)) return false
  if (props.mode === 'budget') return true
  return (
    day.value <= today() &&
    !!wallet.value &&
    (kind.value === 'transfer'
      ? !!target.value && wallet.value !== target.value
      : !!category.value)
  )
})
function switchType(k: Kind) {
  if (k === kind.value) return
  kind.value = k
  chosen.value = categories.value[0]?.id
  manual.value = false
  monthly.value = false
}
function fillVoice(data: NonNullable<ReturnType<typeof spokenEntry>>) {
  if (props.busy || seed) return
  switchType(data.kind)
  amount.value = data.amount
  day.value = data.day
  note.value = data.note
}
async function save() {
  if (!valid.value || props.busy) return
  if (props.mode === 'wallet')
    return emit('save', editWallet ? 'put' : 'post', editWallet ? '/wallets/' + editWallet.id : '/wallets', editWallet ? {
      name: name.value,
      kind: walletType.value,
      version: editWallet.version,
    } : {
      name: name.value,
      kind: walletType.value,
      opening: amount.value,
    })
  if (props.mode === 'category')
    return emit('save', editCategory ? 'put' : 'post', editCategory ? '/categories/' + editCategory.id : '/categories', {
      name: name.value,
      kind: kind.value,
      version: editCategory?.version,
    })
  if (props.mode === 'budget')
    return emit('save', 'put', '/budgets', {
      month: props.report.month,
      amount: amount.value,
    })
  if (e && !await ask('Lưu thay đổi', 'Lưu thay đổi cho giao dịch này?')) return
  if (
    monthly.value &&
    day.value.slice(0, 7) < today().slice(0, 7) &&
    !await ask('Ghi nhận', 'Ghi cả các kỳ hằng tháng đã đến hạn từ ngày này?')
  )
    return
  emit(
    'save',
    e ? 'put' : 'post',
    e ? '/transactions/' + e.id : '/transactions',
    {
      request_id,
      version: e?.version,
      amount: amount.value,
      kind: kind.value,
      wallet_id: wallet.value,
      category_id: kind.value === 'transfer' ? null : category.value,
      to_wallet_id: kind.value === 'transfer' ? target.value : null,
      occurred_on: day.value,
      note: note.value,
      monthly: monthly.value,
    },
    day.value,
  )
}
</script>
<template>
  <section class="book-editor">
    <h2>{{ title[mode] }}</h2>
    <p>
      {{ space }}
      <span v-if="mode === 'budget'">
        · {{ viDate(report.month).slice(3) }}</span
      >
    </p>
    <form @submit.prevent="save">
      <div v-if="mode === 'entry' || mode === 'category'" class="calendar-tabs">
        <button
          v-for="k in (Object.keys(kinds) as Kind[]).filter(
            (k) => k !== 'transfer' || mode === 'entry',
          )"
          type="button"
          :key="k"
          :aria-pressed="kind === k"
          :disabled="!!editCategory"
          @click="switchType(k)"
        >
          {{ kinds[k] }}
        </button>
      </div>
      <VoiceEntry v-if="mode === 'entry' && !seed && kind !== 'transfer' && !busy" @apply="fillVoice" />
      <p v-if="mode === 'category' && editCategory" class="category-kind-hint">
        Loại thu hoặc chi được giữ nguyên để không thay đổi ý nghĩa của giao dịch cũ.
      </p>
      <v-text-field
        v-if="mode === 'wallet' || mode === 'category'"
        v-model.trim="name"
        required
        maxlength="60"
        :label="mode === 'wallet' ? 'Tên ví' : 'Tên danh mục'"
        hide-details
      />
      <v-select
        v-if="mode === 'wallet'"
        label="Loại ví"
        v-model="walletType"
        :items="[
          { title: 'Tiền mặt', value: 'cash' },
          { title: 'Tài khoản', value: 'account' },
        ]"
      />
      <v-text-field
        v-if="mode !== 'category' && !(mode === 'wallet' && editWallet)"
        v-model="amount"
        inputmode="numeric"
        maxlength="13"
        required
        :label="mode === 'wallet' ? 'Số dư ban đầu (₫)' : 'Số tiền (₫)'"
        :hint="
          /^-?\d{1,12}$/.test(amount)
            ? money(amount)
            : 'Nhập số nguyên, tối đa 12 chữ số'
        "
        persistent-hint
      />
      <template v-if="mode === 'entry'">
        <small v-if="duplicate" class="category-hint">
          Tạo giao dịch mới vào hôm nay. Kiểm tra ví, danh mục và ngày trước khi lưu.
        </small>
        <v-select
          v-if="kind !== 'transfer'"
          label="Danh mục"
          v-model="category"
          :items="categories"
          item-title="name"
          item-value="id"
          no-data-text="Chưa có danh mục phù hợp"
        />
        <v-select
          label="Ví"
          v-model="wallet"
          @update:model-value="target = null"
          :items="report.wallets"
          item-title="name"
          item-value="id"
        />
        <v-select
          v-if="kind === 'transfer'"
          label="Ví nhận"
          v-model="target"
          :items="report.wallets.filter((w) => w.id !== wallet)"
          item-title="name"
          item-value="id"
          no-data-text="Hãy thêm ví thứ hai trước khi chuyển"
        />
        <DateField v-model="day" label="Ngày giao dịch" />
        <p v-if="day > today()" role="alert">
          Ngày giao dịch không được sau hôm nay.
        </p>
        <v-text-field
          v-model.trim="note"
          label="Ghi chú"
          maxlength="240"
          hide-details
        />
        <div v-if="suggestion" class="category-hint" role="status">
          <template v-if="!seed">Tự chọn <strong>{{ suggestion.name }}</strong> theo ghi chú.
            <v-btn size="small" variant="text" @click="manual = true">Bỏ gợi ý</v-btn>
          </template>
          <v-btn v-else-if="category !== suggestion.id" size="small" variant="tonal" color="primary"
            @click="category = suggestion.id">Dùng danh mục {{ suggestion.name }}</v-btn>
        </div>
        <v-checkbox
          v-if="!e && kind !== 'transfer'"
          v-model="monthly"
          label="Lặp hằng tháng"
          hide-details
          color="primary"
        />
        <p v-if="monthly">
          Tháng thiếu ngày sẽ ghi vào cuối tháng. Sổ tự ghi các kỳ đến hạn khi
          người có quyền ghi mở sổ.
        </p>
        <p v-if="e?.rule_id">Thay đổi chỉ áp dụng cho lần này.</p>
      </template>
      <p v-if="mode === 'wallet'">
        {{ editWallet ? 'Số dư ban đầu được giữ nguyên; hãy dùng giao dịch để điều chỉnh số dư.' : 'Số dư ban đầu được giữ cố định sau khi tạo ví.' }}
      </p>
      <v-alert v-if="error" type="error">{{ error }}</v-alert>
      <div class="actions">
        <v-btn
          color="primary"
          type="submit"
          :disabled="!valid"
          :loading="busy"
          >{{ mode === 'entry' ? 'Lưu giao dịch' : 'Lưu' }}</v-btn><v-btn
          :disabled="busy"
          @click="emit('close')"
          >Hủy</v-btn
        >
      </div>
    </form>
  </section>
</template>
<style scoped>
.category-hint { font-size:13px; color:var(--muted); overflow-wrap:anywhere; }
.book-editor {
  overflow: auto;
  margin: 0;
  max-height: calc(100dvh - 32px);
}
form {
  display: grid;
  gap: 14px;
  margin-top: 16px;
  grid-template-columns: minmax(0, 1fr);
}
form .calendar-tabs,
form .actions,
form :deep(.mb-3) {
  margin: 0 !important;
}
</style>
