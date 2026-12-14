import { it, expect, vi } from 'vitest'
import { createPinia } from 'pinia'
import { api, useAccount } from './store'

it('xóa dữ liệu phiên và mã mời khi đăng xuất', async () => {
  const account = useAccount(createPinia())
  account.code = crypto.randomUUID()
  account.details = { members: [], invitations: [] }
  vi.spyOn(api, 'post').mockResolvedValueOnce({ status: 204 })
  await account.logout()
  expect(account.code).toBe('')
  expect(account.details).toBeNull()
  expect(account.profile).toBeNull()
})
