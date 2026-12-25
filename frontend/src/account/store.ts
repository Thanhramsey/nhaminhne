import { defineStore } from 'pinia'
import { currentDevice, fingerprint } from '../reminders/device'
import axios from 'axios'
import type { ContactDetails } from './contactFields'
export const api = axios.create({
  baseURL: '/api/v1',
  headers: { Accept: 'application/json' },
  timeout: 12000,
})
export const scopes = {
  personal: 'Cá nhân',
  household: 'Hộ gia đình',
  family_group: 'Đại gia đình',
}
export const roles = {
  owner: 'Chủ nhóm',
  member: 'Thành viên',
  viewer: 'Chỉ xem',
}
type Role = keyof typeof roles
type Space = {
  type: keyof typeof scopes
  id: number
  name: string
  role: Role
  account_admin?: boolean
}
type Profile = {
  user: Partial<ContactDetails> & {
    id: number
    username: string
    email: string | null
    name: string
    birth_on?: string | null
    gender?: string | null
    nickname?: string | null
    avatar_url?: string | null
    must_change_password?: boolean
    calendar_basis: 'solar-term' | 'lunar-month'
    color_theme?: string
  }
  spaces: Space[]
  active: Space
}
type Details = {
  members: { user_id: number; name: string; role: Role }[]
  invitations: { id: number; email: string; role: Role }[]
}
type ValidationResponse = { errors?: Record<string, string | string[]> }

function validationMessage(error: unknown): string | undefined {
  if (!axios.isAxiosError<ValidationResponse>(error)) return
  const errors = error.response?.data?.errors
  if (!errors || typeof errors !== 'object') return

  for (const [field, raw] of Object.entries(errors)) {
    const messages = Array.isArray(raw) ? raw : [raw]
    for (const message of messages) {
      if (typeof message !== 'string') continue
      if (
        (field === 'password' || field === 'password_confirmation') &&
        /confirmation does not match/i.test(message)
      )
        return 'Mật khẩu mới và phần xác nhận không khớp.'
      if (field === 'current_password' && /required/i.test(message))
        return 'Vui lòng nhập mật khẩu hiện tại.'
      if (
        field === 'current_password' &&
        /(incorrect|invalid|wrong)/i.test(message)
      )
        return 'Mật khẩu hiện tại không đúng.'
      if (field === 'password' && /required/i.test(message))
        return 'Vui lòng nhập mật khẩu mới.'
      const minLength = message.match(/at least (\d+) characters/i)
      if (field === 'password' && minLength)
        return `Mật khẩu mới cần có ít nhất ${minLength[1]} ký tự.`
      const maxLength = message.match(/greater than (\d+)/i)
      if (field === 'password' && maxLength)
        return `Mật khẩu mới không được dài quá ${maxLength[1]} ký tự.`
      if (
        field === 'password' &&
        /and current password must be different/i.test(message)
      )
        return 'Mật khẩu mới phải khác mật khẩu hiện tại.'
      if (field === 'password_confirmation' && /required/i.test(message))
        return 'Vui lòng nhập lại mật khẩu mới.'
      if (field === 'password_confirmation')
        return 'Vui lòng nhập lại mật khẩu mới.'
    }
  }
}

export const useAccount = defineStore('account', {
  state: () => ({
    profile: null as Profile | null,
    details: null as Details | null,
    busy: false,
    error: '',
    notice: '',
    code: '',
  }),
  getters: {
    path(state) {
      const a = state.profile?.active
      return a ? '/spaces/' + a.type + '/' + a.id : ''
    },
  },
  actions: {
    async load() {
      this.details = null
      this.profile = (await api.get<Profile>('/me')).data
      if (this.profile.user.must_change_password) return
      if (this.profile.active.type !== 'personal')
        this.details = (await api.get<Details>(this.path)).data
    },
    async run(work: () => Promise<void>, message = '', initial = false) {
      if (this.busy) return
      this.busy = true
      this.error = this.notice = this.code = ''
      try {
        await work()
        this.notice = message
      } catch (e) {
        const status = axios.isAxiosError(e) ? e.response?.status : 0
        if (status === 419 && this.profile) {
          try {
            await axios.get('/sanctum/csrf-cookie')
            await this.load()
            this.error =
              'Đã làm mới phiên biểu mẫu. Hãy kiểm tra dữ liệu rồi thử lại thao tác.'
          } catch (check) {
            const authLost =
              axios.isAxiosError(check) && check.response?.status === 401
            if (authLost) this.profile = this.details = null
            this.error = authLost
              ? 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'
              : 'Chưa kiểm tra được phiên. Hãy kiểm tra kết nối và thử lại.'
          }
          return
        }
        if (status === 401 || status === 419) {
          this.profile = this.details = null
        }
        if (initial && status === 401) return
        this.error =
          status === 401
            ? 'Hãy kiểm tra tên đăng nhập và mật khẩu hoặc đăng nhập lại.'
            : status === 419
              ? 'Phiên đã hết hạn. Vui lòng thử lại.'
              : status === 422
                ? validationMessage(e) ??
                  'Kiểm tra thông tin, mật khẩu hiện tại và phần xác nhận.'
                : status === 409
                  ? 'Thông tin đã thay đổi hoặc tài khoản đã tồn tại. Hãy tải lại và kiểm tra.'
                  : status === 404
                    ? 'Không tìm thấy không gian hoặc mã mời còn hiệu lực.'
                    : status === 403
                      ? 'Bạn chưa được cấp quyền.'
                      : status === 429
                        ? 'Bạn thử quá nhiều lần. Hãy chờ một phút.'
                        : 'Không kết nối được. Vui lòng thử lại.'
      } finally {
        this.busy = false
      }
    },
    async select(type: string, id: number) {
      await api.put('/me/space', { type, id })
      await this.load()
    },
    async logout() {
      const sub = await currentDevice().catch(() => null)
      await api.post(
        '/logout',
        sub ? { fingerprint: await fingerprint(sub) } : {},
      )
      if (sub) await sub.unsubscribe().catch(() => false)
      this.$reset()
    },
  },
})
