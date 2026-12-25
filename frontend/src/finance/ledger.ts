import { ref, onUnmounted } from 'vue'
import axios from 'axios'
import { api, useAccount } from '../account/store'
import { today } from '../calendar/dates'
export type Kind = 'expense' | 'income' | 'transfer'
export type Category = {
  id: number
  name: string
  version: number
  deleted_at: string | null
  kind: Exclude<Kind, 'transfer'>
}
export type WalletMeta = {
  id: number
  name: string
  kind: 'cash' | 'account'
  version: number
  deleted_at: string | null
}
export type Wallet = WalletMeta & { balance: string }
export type ArchivedWallet = WalletMeta & { balance: string }
export type Entry = {
  photos?: { id: number; mime: string; url: string }[]
  created_by_name?: string | null
  id: number
  created_by: number
  version: number
  kind: Kind
  wallet_id: number
  to_wallet_id: number | null
  category_id: number | null
  occurred_on: string
  note: string | null
  amount: number
  wallet: string
  destination: string | null
  category: string | null
  rule_id: number | null
}
export type Rule = Pick<
  Entry,
  'id' | 'wallet_id' | 'category_id' | 'created_by' | 'note' | 'amount' | 'kind'
> & { next_on: string }
export type Report = {
  media_limits?: { video_bytes: number; part_bytes: number }
  enabled: true
  wallets: Wallet[]
  archived_wallets: ArchivedWallet[]
  categories: Category[]
  archived_categories: Category[]
  items: Entry[]
  rules: Rule[]
  income: string
  expense: string
  breakdown: { category_id: number; total: string }[]
  spent: string
  budget: number | null
  month: string
  last_page: number
  count: number
}
export const kinds = { expense: 'Chi', income: 'Thu', transfer: 'Chuyển ví' }
export const money = (n: string | number | bigint) =>
  new Intl.NumberFormat('vi-VN').format(BigInt(n)) + ' ₫'
export const net = (r: Pick<Report, 'income' | 'expense'>) =>
  BigInt(r.income) - BigInt(r.expense)
export function useLedger() {
  const account = useAccount()
  const scope = account.profile!.active
  const base = '/finance/' + scope.type + '/' + scope.id
  const owner = scope.role === 'owner',
    write = scope.role !== 'viewer'
  const to = ref(today()),
    from = ref(to.value.slice(0, 7) + '-01')
  const categoryId = ref<number | null>(null), noteQuery = ref('')
  const page = ref(1),
    busy = ref(false),
    error = ref(''),
    notice = ref('')
  const data = ref<Report | { enabled: false }>()
  const controller = new AbortController()
  const signal = controller.signal
  onUnmounted(() => controller.abort())
  const range = () => ({ from: from.value, to: to.value, category_id: categoryId.value ?? undefined, q: noteQuery.value.trim() || undefined })
  async function execute(work: () => Promise<void>) {
    if (busy.value) return
    error.value = notice.value = ''
    busy.value = true
    try {
      await work()
    } catch (e) {
      if (signal.aborted) return
      const status = axios.isAxiosError(e) ? e.response?.status : 0
      if (status === 401 || status === 419) {
        account.$reset()
        account.error = 'Phiên đã hết hạn. Hãy đăng nhập lại.'
        return
      }
      if (status === 403 || status === 404) data.value = undefined
      if (status === 413) { error.value = 'Ảnh vượt dung lượng máy chủ. Thử lưu ít ảnh hơn mỗi lần.'; return }
      error.value =
        status === 409
          ? 'Tên đã có hoặc dữ liệu đã thay đổi. Hãy tải lại sổ trước khi thử lại.'
          : status === 422
            ? 'Kiểm tra ngày, ví, số tiền và tệp đính kèm (ảnh hoặc video MP4/WebM/MOV, tối đa 6 tệp).'
            : status === 403 || status === 404
              ? 'Sổ hoặc dữ liệu không còn khả dụng. Hãy kiểm tra quyền truy cập.'
              : 'Không thể cập nhật sổ. Kiểm tra kết nối và tải lại.'
    } finally {
      busy.value = false
    }
  }
  async function fetchPage(n: number, sync = false) {
    const get = async () =>
      (
        await api.get<Report | { enabled: false }>(base, {
          params: { ...range(), page: n },
          signal,
        })
      ).data
    let result = await get().catch((e) => {
      data.value = undefined
      throw e
    })
    if (
      sync &&
      write &&
      result.enabled &&
      result.rules.some((r) => r.next_on <= today())
    ) {
      while ((await api.post(base + '/sync', {}, { signal })).data.more) {
        if (signal.aborted) return
      }
      result = await get()
    }
    if (result.enabled && n > result.last_page) {
      n = Math.max(1, result.last_page)
      result = await get()
    }
    data.value = result
    page.value = n
  }
  function load(n = 1) {
    return execute(() => fetchPage(n, true))
  }
  function change(
    method: 'post' | 'put' | 'delete',
    endpoint: string,
    body: object,
    done?: () => void,
  ) {
    return execute(async () => {
      await api.request({ method, url: base + endpoint, data: body, signal })
      done?.()
      await fetchPage(1, true)
      notice.value = 'Đã cập nhật sổ.'
    })
  }
  function download(format: 'csv' | 'xlsx') {
    return execute(async () => {
      const file = await api.get(base + '/export/' + format, {
        params: range(),
        responseType: 'blob',
        signal,
        timeout: 120000,
      })
      const link = document.createElement('a')
      link.href = URL.createObjectURL(file.data)
      link.download = 'thu-chi-' + from.value + '-' + to.value + '.' + format
      link.click()
      setTimeout(() => URL.revokeObjectURL(link.href), 1000)
    })
  }
  load()
  return {
    scope,
    owner,
    write,
    to,
    from,
    categoryId,
    noteQuery,
    page,
    data,
    busy,
    error,
    notice,
    load,
    change,
    download,
  }
}
