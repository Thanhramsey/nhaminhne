<script setup lang="ts">
import { ref, computed, onUnmounted, watch } from 'vue'
import { VCheckbox, VTextarea } from 'vuetify/components'
import { api, useAccount } from '../account/store'
import DateField from '../calendar/DateField.vue'
import { today } from '../calendar/dates'
import { units } from './types'
import { parseReceipt, draftRow, type ReceiptRow } from './receipt'
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const emit = defineEmits<{ saved: [] }>()
const root =
  '/households/' + useAccount().profile!.active.id + '/kitchen/prices'
const preview = ref<string>()
function clearPreview() {
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = undefined
}
const rows = ref<ReceiptRow[]>([]),
  text = ref(''),
  day = ref(today()),
  shop = ref(''),
  busy = ref(false),
  reading = ref(false),
  error = ref(''),
  notice = ref(''),
  percent = ref(0),
  reviewed = ref(false),
  hash = ref<string>()
const recordExpense = ref(false),
  financeLoading = ref(false),
  financeWallets = ref<{ id: number; name: string }[]>([]),
  financeCategories = ref<{ id: number; name: string }[]>([]),
  financeWalletId = ref<number | null>(null),
  financeCategoryId = ref<number | null>(null),
  financeRequest = ref(crypto.randomUUID())
let controller = new AbortController()
let generation = 0,
  closed = false
const request = ref(crypto.randomUUID())
onUnmounted(() => {
  clearPreview()
  closed = true
  generation++
  controller.abort()
  text.value = ''
  rows.value = []
})
watch(
  [rows, day, shop],
  () => {
    reviewed.value = false
  },
  { deep: true },
)
const picked = computed(() => rows.value.filter((r) => r.selected))
const expenseTotal = computed(() => picked.value.reduce(
  (sum, row) => sum + (/^[1-9]\d{0,11}$/.test(row.total) ? BigInt(row.total) : 0n),
  0n,
))
const valid = computed(
  () =>
    picked.value.length > 0 &&
    picked.value.every(
      (r) =>
        r.name.trim() &&
        Number.isInteger(Number(r.quantity)) &&
        r.quantity > 0 &&
        r.quantity <= 1000000 &&
        /^[1-9]\d{0,11}$/.test(r.total),
    ),
)
async function image(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file) return
  const run = ++generation
  controller.abort()
  controller = new AbortController()
  clearPreview()
  rows.value = []
  text.value = ''
  reading.value = true
  error.value = notice.value = ''
  reviewed.value = false
  hash.value = undefined
  request.value = crypto.randomUUID()
  try {
    if (file.size > 10 * 1024 * 1024) throw Error('Ảnh phải dưới 10 MB.')
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type))
      throw Error('Chọn ảnh JPEG/PNG/WebP.')
    preview.value = URL.createObjectURL(file)
    const fingerprint = Array.from(
      new Uint8Array(
        await crypto.subtle.digest('SHA-256', await file.arrayBuffer()),
      ),
      (v) => v.toString(16).padStart(2, '0'),
    ).join('')
    const { readReceipt } = await import('./ocr')
    const result = await readReceipt(
      file,
      (_status, p) => {
        if (run === generation && !closed) percent.value = p
      },
      controller.signal,
    )
    if (run !== generation || closed) return
    text.value = result
    rows.value = parseReceipt(result)
    hash.value = fingerprint
    notice.value = rows.value.length
      ? 'Đã đọc ảnh. Kiểm tra lại từng dòng trước khi lưu.'
      : 'Chưa tách được món. Bạn có thể sửa phần chữ hoặc thêm dòng.'
  } catch (e) {
    if (run === generation && !closed)
      error.value =
        e instanceof Error
          ? e.message
          : 'Không đọc được ảnh. Thử ảnh sáng, thẳng và rõ hơn.'
  } finally {
    if (run === generation && !closed) reading.value = false
  }
}
function cancel() {
  generation++
  controller.abort()
  reading.value = false
  notice.value = 'Đã dừng đọc ảnh.'
}
async function parse() {
  if (
    rows.value.length &&
    !await ask('Thay thế', 'Thay các dòng đang sửa bằng phần chữ đã nhận dạng?')
  )
    return
  rows.value = parseReceipt(text.value)
  reviewed.value = false
  request.value = crypto.randomUUID()
}
async function toggleExpense(value: boolean | null) {
  recordExpense.value = !!value
  if (!recordExpense.value) return
  financeLoading.value = true
  error.value = ''
  try {
    const { data } = await api.get<{ wallets: { id: number; name: string }[]; categories: { id: number; name: string }[] }>(
      '/finance/household/' + useAccount().profile!.active.id + '/link-options',
    )
    financeWallets.value = data.wallets
    financeCategories.value = data.categories
    financeWalletId.value = data.wallets[0]?.id ?? null
    financeCategoryId.value = data.categories[0]?.id ?? null
    if (!data.wallets.length || !data.categories.length)
      error.value = 'Thêm ví và danh mục chi trong Thu chi trước khi liên kết.'
  } catch (e) {
    recordExpense.value = false
    const status = (e as { response?: { status?: number } }).response?.status
    error.value = status === 404
      ? 'Thu chi chưa được bật trong hộ này.'
      : status === 403
        ? 'Bạn không có quyền ghi vào Thu chi trong hộ này.'
        : 'Không tải được ví và danh mục chi.'
  } finally {
    financeLoading.value = false
  }
}
async function save() {
  if (!valid.value || !reviewed.value || busy.value || reading.value) return
  if (
    !await ask('Ghi nhận',
      'Lưu ' +
        picked.value.length +
        ' dòng đã kiểm tra vào lịch sử giá và tạo lô được chọn?',
    )
  )
    return
  busy.value = true
  error.value = notice.value = ''
  try {
    const body = {
      request_id: request.value,
      image_hash: hash.value ?? null,
      shop: shop.value,
      purchased_on: day.value,
      ...(recordExpense.value
        ? {
            record_expense: true,
            finance_wallet_id: financeWalletId.value,
            finance_category_id: financeCategoryId.value,
            finance_request_id: financeRequest.value,
          }
        : {}),
      rows: picked.value.map(
        ({
          name,
          quantity,
          unit,
          total,
          add_to_pantry,
          expires_on,
          location,
        }) => ({
          name,
          quantity,
          unit,
          total,
          add_to_pantry,
          expires_on,
          location,
        }),
      ),
    }
    const { data } = await api.post(root, body)
    if (closed) return
    notice.value =
      'Đã lưu ' + data.saved + ' dòng giá và tạo ' + data.lots + ' lô trong tủ.'
    rows.value = []
    text.value = ''
    hash.value = undefined
    reviewed.value = false
    request.value = crypto.randomUUID()
    financeRequest.value = crypto.randomUUID()
    recordExpense.value = false
    emit('saved')
  } catch (e) {
    if (closed) return
    const status = (e as { response?: { status: number } }).response?.status
    if (status === 401 || status === 419) {
      useAccount().$reset()
      return
    }
    error.value =
      status === 409
        ? 'Ảnh hoặc yêu cầu này đã được nhập. Kiểm tra lịch sử giá và tủ trước khi thử lại.'
        : status === 422
          ? 'Kiểm tra các dòng, ngày mua và số tiền nguyên VND.'
          : 'Không lưu được. Hãy kiểm tra kết nối và quyền.'
  } finally {
    busy.value = false
  }
}
</script>
<template>
  <section class="receipt-import">
    <h2>📷 Nhập từ hóa đơn</h2>
    <p>
      Chụp thẳng, đủ sáng, nhìn rõ từng dòng và tổng dòng. Ảnh JPEG/PNG/WebP
      dưới 10 MB. Chữ được đọc ngay trên thiết bị; ảnh không gửi lên máy chủ.
    </p>
    <label class="receipt-camera"
      >Chụp / chọn ảnh hóa đơn<input
        type="file"
        accept="image/jpeg,image/png,image/webp"
        capture="environment"
        :disabled="busy || reading"
        @change="image"
    /></label>
    <img
      v-if="preview"
      :src="preview"
      alt="Ảnh hóa đơn bạn chọn, chỉ hiển thị trên thiết bị"
      class="receipt-preview"
    />
    <p v-if="reading" role="status">
      Đang đọc ảnh… {{ percent }}% <v-btn @click="cancel">Dừng đọc</v-btn>
    </p>
    <v-alert v-if="error" type="error">{{ error }}</v-alert>
    <p v-if="notice" role="status">{{ notice }}</p>
    <details v-if="text">
      <summary>Chữ nhận dạng để đối chiếu</summary>
      <v-textarea
        v-model="text"
        rows="7"
        label="Chữ hóa đơn"
        :disabled="busy || reading"
      /><v-btn @click="parse" :disabled="busy || reading">Tách lại dòng</v-btn>
    </details>
    <p>
      Ảnh không rõ có thể sai tên, cột số lượng và giá. Không tự suy ra hạn
      dùng. Giá cần nhập là tổng tiền của dòng sau giảm giá, không phải đơn giá.
    </p>
    <fieldset :disabled="busy || reading">
      <div class="kitchen-filter">
        <DateField v-model="day" label="Ngày mua (kiểm tra lại)" /><v-text-field
          v-model.trim="shop"
          label="Cửa hàng"
          maxlength="100"
        />
      </div>
      <div v-for="(row, i) in rows" :key="i" class="receipt-row">
        <div class="kitchen-row">
          <label
            ><input type="checkbox" v-model="row.selected" /> Lưu dòng
            {{ i + 1 }}</label
          ><v-btn color="error" variant="text" @click="rows.splice(i, 1)"
            >Bỏ dòng</v-btn
          >
        </div>
        <p v-if="row.uncertain">
          ⚠ Chưa chắc số lượng hoặc đơn vị. Cần kiểm tra.
        </p>
        <v-text-field
          :label="'Tên hàng ' + (i + 1)"
          v-model.trim="row.name"
          maxlength="80"
        />
        <div class="kitchen-filter">
          <v-text-field
            :label="'Số lượng ' + (i + 1)"
            v-model.number="row.quantity"
            type="number"
            min="1"
            max="1000000"
          /><v-select
            :label="'Đơn vị ' + (i + 1)"
            v-model="row.unit"
            :items="units"
          /><v-text-field
            :label="'Tổng dòng ' + (i + 1) + ' (₫)'"
            v-model="row.total"
            inputmode="numeric"
            maxlength="12"
          />
        </div>
        <label
          ><input type="checkbox" v-model="row.add_to_pantry" /> Đưa vào tủ
          lạnh</label
        >
        <div v-if="row.add_to_pantry" class="kitchen-filter">
          <v-select
            :label="'Nơi cất dòng ' + (i + 1)"
            v-model="row.location"
            :items="[
              { title: 'Ngăn mát', value: 'fridge' },
              { title: 'Ngăn đông', value: 'freezer' },
              { title: 'Kệ / tủ khô', value: 'shelf' },
            ]"
          />
          <div>
            <label
              ><input
                type="checkbox"
                :checked="!!row.expires_on"
                @change="
                  row.expires_on = ($event.target as HTMLInputElement).checked
                    ? today()
                    : null
                "
              />
              Nhập hạn trên bao bì</label
            ><DateField
              v-if="row.expires_on"
              v-model="row.expires_on"
              label="Hạn dùng trên bao bì"
            />
          </div>
        </div>
      </div>
      <v-btn
        variant="tonal"
        :disabled="rows.length >= 60"
        @click="rows.push(draftRow())"
        >Thêm dòng thủ công</v-btn
      >
      <label v-if="rows.length" class="d-block my-4"
        ><input type="checkbox" v-model="reviewed" /> Tôi đã đối chiếu tên,
        lượng, đơn vị, giá và các mục đưa vào tủ.</label
      >
      <div v-if="rows.length" class="receipt-finance-link">
        <v-checkbox
          :model-value="recordExpense"
          label="Ghi tổng hóa đơn đã chọn vào Thu chi"
          color="primary"
          hide-details
          :loading="financeLoading"
          :disabled="financeLoading || !valid || !reviewed"
          @update:model-value="toggleExpense"
        />
        <template v-if="recordExpense">
          <strong>Tổng chi: {{ new Intl.NumberFormat('vi-VN').format(expenseTotal) }} ₫</strong>
          <v-select v-model="financeWalletId" :items="financeWallets" item-title="name" item-value="id" label="Ví chi" density="compact" />
          <v-select v-model="financeCategoryId" :items="financeCategories" item-title="name" item-value="id" label="Danh mục chi" density="compact" />
          <p>Chỉ tổng các dòng đã chọn được ghi một lần vào Thu chi. Ảnh và nội dung OCR không được gửi cùng giao dịch.</p>
        </template>
      </div>      <v-btn
        v-if="rows.length"
        color="primary"
        :disabled="!valid || !reviewed || (recordExpense && (!financeWalletId || !financeCategoryId || expenseTotal > 999999999999n))"
        :loading="busy"
        @click="save"
        >Xác nhận và lưu {{ picked.length }} dòng</v-btn
      >
    </fieldset>
  </section>
</template>
<style scoped>
.receipt-import fieldset {
  border: 0;
  min-width: 0;
}
.receipt-row {
  border: 1px solid var(--line);
  border-left: 4px solid var(--accent);
  padding: 16px;
  border-radius: 8px;
  margin: 16px 0;
}
.receipt-finance-link {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--soft);
}
.receipt-finance-link > .v-checkbox,
.receipt-finance-link > strong,
.receipt-finance-link > p { grid-column: 1 / -1; }
.receipt-finance-link > p { margin: 0; color: var(--muted); font-size: 12px; }
.receipt-camera {
  display: grid;
  gap: 12px;
  padding: 16px;
  background: var(--soft);
  border-radius: 8px;
}
.receipt-import p {
  margin: 12px 0;
}
.receipt-import details {
  margin: 16px 0;
}
@media (max-width: 599px) {
  .receipt-finance-link { grid-template-columns: minmax(0, 1fr); }
}
</style>

<style scoped>
.receipt-preview {
  display: block;
  max-width: 100%;
  max-height: 420px;
  object-fit: contain;
  margin: 16px auto;
  border: 1px solid var(--line);
}
</style>
