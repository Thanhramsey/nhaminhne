import { defineStore } from 'pinia'
import { currentDevice, fingerprint } from '../reminders/device'
import axios from 'axios'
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
  user: {
    id: number
    email: string
    name: string
    birth_on?: string | null
    gender?: string | null
    nickname?: string | null
    national_id_masked?: string | null
    avatar_url?: string | null
    must_change_password?: boolean
    calendar_basis: 'solar-term' | 'lunar-month'
  }
  spaces: Space[]
  active: Space
}
type Details = {
  members: { user_id: number; name: string; role: Role }[]
  invitations: { id: number; email: string; role: Role }[]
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
        if (status === 401 || status === 419) {
          this.profile = this.details = null
        }
        if (initial && status === 401) return
        this.error =
          status === 401
            ? 'Hãy kiểm tra email và mật khẩu hoặc đăng nhập lại.'
            : status === 419
              ? 'Phiên đã hết hạn. Vui lòng thử lại.'
              : status === 422
                ? 'Kiểm tra thông tin, mật khẩu hiện tại và phần xác nhận.'
                : status === 409
                  ? 'Tài khoản đã tồn tại. Hãy đăng nhập và kiểm tra tư cách thành viên.'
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
