import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'

test('Tiện ích rộng và đếm ngược • Vuetify, phạm vi hộ và CRUD', async ({
  page,
}, info) => {
  test.setTimeout(90000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    page.on('dialog', (d) => d.accept())
    await page.goto('http://127.0.0.1:4173/')
    await page.getByLabel('Tên đăng nhập', { exact: true }).fill('demo_a')
    await page.getByLabel('Mật khẩu', { exact: true }).fill(password('a'))
    await button('Đăng nhập').click()
    await page.locator('.switcher summary').click()
    await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
    await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
    await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    await button('Tiện ích').click()
    const hub = page.locator('.utility-hub')
    await expect(hub).toBeVisible()
    await expect(page.locator('.utility-card')).toHaveCount(12)
    await expect(
      hub.getByRole('button', { name: '🧸 Bé nhà mình', exact: true }),
    ).toBeVisible()
    let box = await hub.boundingBox()
    expect(box!.width).toBeGreaterThan(
      info.project.name === 'desktop' ? 900 : 300,
    )
    await expect(
      page.getByLabel('Ngày dương lịch', { exact: true }),
    ).toBeVisible()
    await page.screenshot({
      path: info.outputPath('utilities.png'),
      fullPage: true,
    })
    if (info.project.name === 'desktop') {
      await page.setViewportSize({ width: 1920, height: 1080 })
      box = await hub.boundingBox()
      expect(box!.width).toBeGreaterThan(1500)
      await page.screenshot({
        path: info.outputPath('utilities-wide.png'),
        fullPage: true,
      })
      await page.setViewportSize({ width: 1366, height: 800 })
    }
    await button('Menu tài khoản').click()
    await page.getByRole('switch', { name: 'Giao diện tối' }).click()
    await page.keyboard.press('Escape')
    await expect(page.locator('.v-application')).toHaveClass(/v-theme--night/)
    await page.screenshot({
      path: info.outputPath('utilities-dark.png'),
      fullPage: true,
    })
    await button('⏳ Đếm ngược ngày').click()
    await button('Thêm cột mốc').click()
    await page.getByLabel('Tên cột mốc', { exact: true }).fill('Ngày demo')
    await page.getByLabel('Ngày quan trọng', { exact: true }).click()
    const picker = page.getByRole('dialog', {
      name: 'Chọn ngày · Ngày quan trọng',
      exact: true,
    })
    await picker.getByRole('button', { name: 'Hôm nay', exact: true }).click()
    await page.locator('.v-select').filter({ hasText: 'Nhóm cột mốc' }).click()
    await page.getByRole('option', { name: '🎯 Mục tiêu', exact: true }).click()
    await button('Lưu cột mốc').click()
    const card = page.locator('.countdown-card')
    await expect(card).toContainText('Chính là hôm nay!')
    await expect(card).toContainText('Mục tiêu')
    await page.screenshot({
      path: info.outputPath('countdowns.png'),
      fullPage: true,
    })
    await card.getByText('Sửa cột mốc').click()
    await page.getByLabel('Tên cột mốc', { exact: true }).fill('Ngày mới demo')
    await button('Lưu cột mốc').click()
    await expect(card).toContainText('Ngày mới demo')
    await card.getByText('Xóa cột mốc').click()
    await expect(card).toHaveCount(0)
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= window.innerWidth,
      ),
    ).toBe(true)
    await button('Tiện ích').click()
    await page.locator('.switcher summary').click()
    await page
      .getByRole('button', { name: /Đại gia đình · Đại gia đình Mùa Xuân/ })
      .click()
    await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    await expect(page.locator('.switcher summary')).toContainText(
      'Đại gia đình Mùa Xuân',
    )
    await button('Tiện ích').click()
    await expect(button('⏳ Đếm ngược ngày')).toHaveCount(0)
    await expect(button('Lên kèo & chia tiền')).toBeVisible()
  })
})
