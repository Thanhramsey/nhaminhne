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
  const profile = page.getByRole('button', { name: 'Menu tài khoản' })
  await expect(profile).toBeVisible({ timeout: 12000 })
  await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
  if (!mobile) {
    await page.setViewportSize({ width: 1920, height: 920 })
    expect(
      await page.locator('.home-grid').evaluate((el) => el.clientWidth),
    ).toBeGreaterThan(1500)
    await page.screenshot({ path: info.outputPath('wide.png') })
    await page.setViewportSize({ width: 1366, height: 800 })
    const nav = page.getByRole('navigation')
    const before = await nav.evaluate((el) => el.clientWidth)
    await page.getByLabel('Thu gọn menu').click()
    expect(await nav.evaluate((el) => el.clientWidth)).toBeLessThan(before)
    await page.getByLabel('Mở rộng menu').click()
  }
  await profile.click()
  await page.screenshot({ path: info.outputPath('home.png'), fullPage: true })
  await page.getByRole('switch').click()
  await expect(page.locator('.v-application')).toHaveClass(/v-theme--night/)
  await page.keyboard.press('Escape')
  await expect(page.locator('.user-dropdown')).toHaveCount(0)
  if (!mobile) await page.getByLabel('Thu gọn menu').click()
  await page.reload()
  await expect(page.locator('.v-application')).toHaveClass(/v-theme--night/)
  await expect(profile).toBeVisible()
  await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
  await page.screenshot({ path: info.outputPath('night.png') })
  if (!mobile) await page.getByLabel('Mở rộng menu').click()
  await profile.click()
  await page.getByText('Thông tin tài khoản', { exact: true }).click()
  await expect(page.getByLabel('Email đăng nhập')).toHaveValue(
    mobile ? 'a@example.test' : 'b@example.test',
  )
  await page.getByRole('button', { name: 'Lưu thay đổi' }).click()
  await expect(page.getByText('Đã cập nhật thông tin tài khoản.')).toBeVisible()
  await profile.click()
  await page.getByRole('button', { name: 'Đổi mật khẩu' }).click()
  await expect(page.getByLabel('Mật khẩu hiện tại')).toBeVisible()
  await profile.click()
  await page.getByRole('switch').click()
  await page.keyboard.press('Escape')
  const denied = await page.request.get(
    '/api/v1/spaces/household/' + (mobile ? 2 : 3),
  )
  expect(denied.status()).toBe(404)
  await page.locator('.switcher summary').click()
  await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
  await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
  await page.getByRole('button', { name: 'Cá nhân', exact: true }).click()
  await expect(
    page.getByRole('heading', { name: 'Thành viên', exact: true }),
  ).toBeVisible()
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
  async function select(label: string, option: string) {
    await page.locator('.v-select').filter({ hasText: label }).click()
    await page.getByRole('option', { name: option, exact: true }).click()
  }
  await button('Tiện ích').click()
  await page.getByLabel('Ngày dương lịch', { exact: true }).press('Enter')
  await expect(page.locator('.v-date-picker')).toBeVisible()
  await page.keyboard.press('Escape')
  await expect(page.locator('.v-date-picker')).not.toBeVisible()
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
  await button('Xem ngày').click()
  await expect(page.getByText(/Quý Mùi \(nhuận\)/)).toBeVisible()
  await page.getByLabel('Ngày cần xem', { exact: true }).click()
  for (let i = 0; i < 7; i++) await page.getByTestId('next-month').click()
  await page.locator('[data-v-date="2026-02-17"] button').click()
  await expect(page.getByText('Ngày hoàng đạo · Tư Mệnh')).toBeVisible()
  await expect(page.locator('.hour-grid span')).toHaveCount(12)
  await select('Mục đích', 'Khai trương')
  await expect(page.locator('.results button').first()).toBeVisible()
  await expect(page.locator('.reading')).toHaveCSS(
    'font-family',
    /Be Vietnam Pro/,
  )
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBeTruthy()
  await page.screenshot({ path: info.outputPath('day.png'), fullPage: true })
  await button('Thêm nhanh').click()
  const start = page.getByLabel('Ngày bắt đầu', { exact: true })
  await expect(start).toHaveValue('17/02/2026')
  await start.click()
  await expect(page.locator('.v-date-picker')).toBeVisible()
  await expect(page.locator('.date-dialog > .v-overlay__content')).toHaveCSS(
    'transform',
    'none',
  )
  await expect(page.locator('.v-date-picker')).toBeInViewport({ ratio: 0.99 })
  await page.screenshot({ path: info.outputPath('picker.png') })
  await page.locator('[data-v-date="2026-02-18"] button').click()
  await expect(start).toHaveValue('18/02/2026')
  await page.locator('.v-select').filter({ hasText: 'Lặp lại' }).click()
  await page.getByRole('option', { name: 'Hằng năm âm lịch' }).waitFor()
  await page.screenshot({
    path: info.outputPath('select.png'),
    animations: 'disabled',
  })
  await page.getByRole('option', { name: 'Hằng năm âm lịch' }).click()
  await select('Tháng âm lịch', 'Cả tháng thường và tháng nhuận')
  await select('Nếu không có ngày này', 'Bỏ qua lần này')
  await button('Hủy').click()
  await button('Xem tử vi').click()
  await expect(page.locator('.animal-grid button')).toHaveCount(12)
  const sent: string[] = []
  page.on('request', (req) => {
    if (req.resourceType() === 'xhr' || req.resourceType() === 'fetch')
      sent.push(req.method())
  })
  await select('Tra cứu theo', 'Năm sinh âm lịch')
  const birth = page.getByLabel('Năm sinh âm lịch', { exact: true })
  await birth.fill('1984')
  await page.getByLabel('Năm muốn xem').fill('2026')
  await expect(page.getByText('Tuổi Giáp Tý · Chuột')).toBeVisible()
  await expect(page.getByText(/Chưa có dữ liệu có nguồn/)).toBeVisible()
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBeTruthy()
  await page.screenshot({ path: info.outputPath('zodiac.png'), fullPage: true })
  expect(
    await page.evaluate(() =>
      JSON.stringify([localStorage, sessionStorage, location.href]),
    ),
  ).not.toContain('1984')
  await button('Xem ngày').click()
  await button('Xem tử vi').click()
  await select('Tra cứu theo', 'Năm sinh âm lịch')
  await expect(birth).toHaveValue('')
  expect(sent).toEqual([])
  await button('Lịch âm dương').click()
  await button('Hôm nay').click()
  await button('+ Thêm sự kiện').click()
  const dialog = page.getByRole('dialog', { name: 'Sự kiện' })
  await expect(dialog).toBeVisible()
  await expect(dialog.locator('.editor')).toHaveCSS(
    'width',
    mobile ? '336px' : '800px',
  )
  await page.screenshot({ path: info.outputPath('dialog.png') })
  const name = 'M2 demo ' + crypto.randomUUID().slice(0, 8)
  await page.getByLabel('Tên sự kiện').fill(name)
  await button('Lưu sự kiện').click()
  await expect(page.locator('.detail').getByText(name)).toBeVisible()
  await button('Thông báo').click()
  const notice = page.locator('.notices article').filter({ hasText: name })
  await notice.getByText('Đánh dấu đã đọc').click()
  await expect(notice).toBeVisible()
  await expect(notice.getByText('Đánh dấu đã đọc')).toHaveCount(0)
  await expect(page.getByText(/Máy chủ đang tắt thông báo đẩy/)).toBeVisible()
  await page.screenshot({ path: info.outputPath('inbox.png'), fullPage: true })
  await expect(page.locator('body')).toHaveJSProperty(
    'scrollWidth',
    page.viewportSize()!.width,
  )
  await button('Trang chủ').click()
  const card = page.locator('article').filter({ hasText: name })
  await card.getByText('Hoàn thành').click()
  await expect(page.locator('.agenda').filter({ hasText: name })).toBeVisible()
  await expect(card).toHaveCount(0)
  await page.locator('.agenda').filter({ hasText: name }).click()
  await expect(card.getByText('Đã hoàn thành')).toBeVisible()
  await card.getByText('Sửa').click()
  await expect(dialog.locator('.editor')).toHaveCSS(
    'width',
    mobile ? '336px' : '800px',
  )
  page.once('dialog', (dialog) => dialog.accept())
  await button('Xóa').click()
  await expect(dialog).not.toBeVisible()
  await expect(page.getByText(name)).toHaveCount(0)
  await profile.click()
  await page.getByText('Đăng xuất').click()
  await expect(page.getByRole('button', { name: 'Đăng nhập' })).toBeVisible()
  expect((await page.request.get('/api/v1/me')).status()).toBe(401)
})
