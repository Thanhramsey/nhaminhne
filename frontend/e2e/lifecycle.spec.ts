import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Hồ sơ tài chính • xuất, đóng, mở lại và xóa lịch sử bằng mật khẩu', async ({
  page,
}) => {
  test.setTimeout(100000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    page.on('dialog', (d) => d.accept())
    await page.goto('http://127.0.0.1:4173/')
    await page.getByLabel('Tên đăng nhập', { exact: true }).fill('demo_a')
    await page.getByLabel('Mật khẩu', { exact: true }).fill(password('a'))
    await button('Đăng nhập').click()
    await expect(button('Menu tài khoản')).toBeVisible()
    async function enter(name: string) {
      await button('Tiện ích').click()
      await button(name).click()
    }
    async function download() {
      const pending = page.waitForEvent('download')
      await button('Xuất JSON').click()
      const file = await pending
      expect(file.suggestedFilename()).toMatch(/\.json$/)
    }
    async function purge(name: string) {
      await button('Xóa toàn bộ lịch sử').click()
      await page.getByLabel('Nhập lại tên hồ sơ', { exact: true }).fill(name)
      await page
        .getByLabel('Mật khẩu xác nhận xóa', { exact: true })
        .fill(password('a'))
      await button('Xóa vĩnh viễn lịch sử').click()
    }
    await enter('🐷 Quỹ tiết kiệm')
    await button('Mở sổ thu chi').click()
    await button('Bật thu chi').click()
    await enter('🐷 Quỹ tiết kiệm')
    await button('Tạo quỹ').click()
    await page.getByLabel('Tên quỹ', { exact: true }).fill('Quỹ vòng đời demo')
    await page
      .getByLabel('Số tiền mục tiêu (đồng)', { exact: true })
      .fill('1000000')
    await button('Lưu mục tiêu').click()
    await button('Ghi góp / rút').click()
    await page.getByLabel('Số tiền ghi (đồng)', { exact: true }).fill('100000')
    await button('Lưu khoản ghi').click()
    await expect(page.locator('.savings-card')).toContainText('10%')
    await download()
    await button('Đóng hồ sơ').click()
    await expect(button('Mở lại hồ sơ')).toBeVisible()
    await expect(button('Ghi góp / rút')).toHaveCount(0)
    await button('Mở lại hồ sơ').click()
    await expect(button('Ghi góp / rút')).toBeVisible()
    await button('Đóng hồ sơ').click()
    await expect(button('Xóa toàn bộ lịch sử')).toBeVisible()
    await purge('Quỹ vòng đời demo')
    await expect(page.locator('.savings-card')).toHaveCount(0)
    await enter('📓 Sổ nợ riêng')
    await button('Thêm khoản nợ').click()
    await page
      .getByLabel('Tên người ghi nợ', { exact: true })
      .fill('Nợ vòng đời demo')
    await page.getByLabel('Tiền gốc (đồng)', { exact: true }).fill('1000')
    await button('Lưu khoản nợ').click()
    await button('Ghi khoản trả').click()
    await page.getByLabel('Số tiền trả (đồng)', { exact: true }).fill('1000')
    await button('Lưu khoản trả').click()
    await expect(page.locator('.debt-card')).toContainText('Đã trả đủ')
    await download()
    await button('Đóng hồ sơ').click()
    await expect(button('Xóa toàn bộ lịch sử')).toBeVisible()
    await purge('Nợ vòng đời demo')
    await expect(page.locator('.debt-card')).toHaveCount(0)
  })
})
