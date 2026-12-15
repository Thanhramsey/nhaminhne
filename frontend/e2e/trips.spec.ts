import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'

test('Chuyến đi • mẫu, ngày Vuetify, cùng chuẩn bị và phân quyền', async ({
  page,
}, info) => {
  test.setTimeout(90000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    page.on('dialog', (d) => d.accept())
    async function enter(key: string) {
      await expect(button('Đăng nhập')).toBeEnabled()
      await page
        .getByLabel('Email', { exact: true })
        .fill(key + '@example.test')
      await page.getByLabel('Mật khẩu', { exact: true }).fill(password(key))
      await button('Đăng nhập').click()
      await page.locator('.switcher summary').click()
      await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
      await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
      await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
      await button('🧳 Checklist chuyến đi').click()
    }
    async function logout() {
      await button('Menu tài khoản').click()
      await page.getByText('Đăng xuất').click()
    }
    await page.goto('http://127.0.0.1:4173/')
    await enter('a')
    await button('Tạo chuyến đi').click()
    await page.getByLabel('Tên chuyến đi', { exact: true }).fill('Về quê demo')
    await page.getByLabel('Điểm đến', { exact: true }).fill('Điểm demo')
    await page.getByLabel('Ngày khởi hành', { exact: true }).click()
    const date = page.getByRole('dialog', {
      name: 'Chọn ngày · Ngày khởi hành',
      exact: true,
    })
    await expect(date).toBeVisible()
    await date.getByRole('button', { name: 'Hôm nay', exact: true }).click()
    await page
      .locator('.v-select')
      .filter({ hasText: 'Danh sách gợi ý' })
      .click()
    await page.getByRole('option', { name: 'Về quê', exact: true }).click()
    await button('Dùng mẫu').click()
    await expect(page.getByLabel('Việc 1', { exact: true })).toHaveValue(
      'Thống nhất giờ về với người nhà',
    )
    await button('Thêm việc').click()
    await page.getByLabel('Việc 7', { exact: true }).fill('Việc demo')
    await button('Lưu chuyến đi').click()
    const card = page.locator('.trip-card')
    await expect(card).toContainText('0 / 7 việc')
    await card.getByRole('checkbox', { name: 'Việc demo', exact: true }).check()
    await expect(card).toContainText('1 / 7 việc')
    await page.screenshot({
      path: info.outputPath('trips.png'),
      fullPage: true,
    })
    await logout()
    await enter('b')
    await expect(card).toContainText('Về quê demo')
    await expect(card.getByText('Sửa chuyến đi')).toHaveCount(0)
    await card
      .getByRole('checkbox', { name: 'Việc demo', exact: true })
      .uncheck()
    await expect(card).toContainText('0 / 7 việc')
    await logout()
    await enter('a')
    await card.getByText('Sửa chuyến đi').click()
    await page.getByLabel('Tên chuyến đi', { exact: true }).fill('Du lịch demo')
    await button('Lưu chuyến đi').click()
    await expect(card).toContainText('Du lịch demo')
    await card.getByText('Xóa chuyến đi').click()
    await expect(card).toHaveCount(0)
  })
})
