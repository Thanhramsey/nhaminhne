import { test, expect } from '@playwright/test'
test('Đăng nhập, kiểm tra chéo hộ, chuyển và thoát', async ({ page }, info) => {
  const mobile = info.project.name === 'mobile'
  const secret = mobile
    ? process.env.E2E_PASSWORD_A
    : process.env.E2E_PASSWORD_B
  if (!secret) throw Error('Cần E2E_PASSWORD_A và E2E_PASSWORD_B từ seed local')
  await page.goto('/')
  await expect(page.getByRole('button', { name: 'Đăng nhập' })).toBeEnabled()
  await page
    .getByLabel('Email')
    .fill(mobile ? 'a@example.test' : 'b@example.test')
  await page.getByLabel('Mật khẩu').fill(secret)
  await page.getByRole('button', { name: 'Đăng nhập' }).click()
  await expect(page.getByText('Đăng xuất')).toBeVisible({ timeout: 12000 })
  const denied = await page.request.get(
    '/api/v1/spaces/household/' + (mobile ? 2 : 3),
  )
  expect(denied.status()).toBe(404)
  await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
  await expect(page.getByRole('heading', { name: 'Thành viên' })).toBeVisible()
  await expect(page.getByText('Tạo mã mời')).toHaveCount(mobile ? 1 : 0)
  await page.reload()
  await expect(page.getByRole('heading', { name: 'Nhà Mây' })).toBeVisible()
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBeTruthy()
  await page.getByRole('button', { name: /Cá nhân ·/ }).click()
  await expect(
    page.getByText('Chỉ bạn có thể xem không gian này.'),
  ).toBeVisible()
  await page.getByText('Đăng xuất').click()
  await expect(page.getByRole('button', { name: 'Đăng nhập' })).toBeVisible()
  expect((await page.request.get('/api/v1/me')).status()).toBe(401)
})
