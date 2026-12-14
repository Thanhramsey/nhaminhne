import { test, expect } from '@playwright/test'
test('Quyền chéo hộ, lịch âm, thêm sự kiện, hoàn thành và đăng xuất', async ({
  page,
}, info) => {
  test.setTimeout(90000)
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
  await page.locator('.switcher summary').click()
  await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
  await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
  await page.getByRole('button', { name: 'Cá nhân', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Thành viên' })).toBeVisible()
  await expect(page.getByText('Tạo mã mời')).toHaveCount(mobile ? 1 : 0)
  await page.reload()
  await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBeTruthy()
  await page.locator('.switcher summary').click()
  await page.getByRole('button', { name: /Cá nhân ·/ }).click()
  await expect(page.locator('.switcher summary')).toContainText('Riêng tư')
  const button = (name: string) =>
    page.getByRole('button', { name, exact: true })
  await button('Tiện ích').click()
  await page.getByLabel('Ngày âm', { exact: true }).fill('1')
  await page.getByLabel('Tháng', { exact: true }).fill('6')
  await page.getByLabel('Năm', { exact: true }).fill('2025')
  await page.getByLabel('Tháng nhuận').check()
  await expect(page.getByText('Dương lịch · 25/07/2025')).toBeVisible()
  await button('Mở ngày âm').click()
  await expect(page.locator('.detail h2')).toHaveText('25/07/2025')
  if (mobile) await button('‹ Lịch tháng').click()
  await expect(page.locator('.days button')).toHaveCount(31)
  await expect(page.locator('.days small').first()).toHaveCSS(
    'font-family',
    /Be Vietnam Pro/,
  )
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBeTruthy()
  await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
  await page.screenshot({ path: info.outputPath('month.png'), fullPage: true })
  await button('Hôm nay').click()
  await button('+ Thêm sự kiện').click()
  const name = 'M2 demo ' + crypto.randomUUID().slice(0, 8)
  await page.getByLabel('Tên sự kiện').fill(name)
  await button('Lưu sự kiện').click()
  await expect(page.locator('.detail').getByText(name)).toBeVisible()
  await button('Trang chủ').click()
  const card = page.locator('article').filter({ hasText: name })
  await card.getByText('Hoàn thành').click()
  await expect(page.locator('.agenda').filter({ hasText: name })).toBeVisible()
  await expect(card).toHaveCount(0)
  await page.locator('.agenda').filter({ hasText: name }).click()
  await expect(card.getByText('Đã hoàn thành')).toBeVisible()
  await card.getByText('Sửa').click()
  page.once('dialog', (dialog) => dialog.accept())
  await button('Xóa').click()
  await expect(page.locator('dialog')).not.toBeVisible()
  await expect(page.getByText(name)).toHaveCount(0)
  await page.getByText('Đăng xuất').click()
  await expect(page.getByRole('button', { name: 'Đăng nhập' })).toBeVisible()
  expect((await page.request.get('/api/v1/me')).status()).toBe(401)
})
