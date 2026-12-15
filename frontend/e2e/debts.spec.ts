import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Sổ nợ riêng • trả từng phần, hủy khoản nhầm và chặn tài khoản khác', async ({
  page,
}, info) => {
  test.setTimeout(90000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    page.on('dialog', (d) => d.accept())
    async function login(key: string) {
      await expect(button('Đăng nhập')).toBeEnabled()
      await page
        .getByLabel('Email', { exact: true })
        .fill(key + '@example.test')
      await page.getByLabel('Mật khẩu', { exact: true }).fill(password(key))
      await button('Đăng nhập').click()
      await expect(button('Menu tài khoản')).toBeVisible()
    }
    async function enter() {
      await button('Tiện ích').click()
      await button('📓 Sổ nợ riêng').click()
    }
    await page.goto('http://127.0.0.1:4173/')
    await login('a')
    await enter()
    await button('Mở thu chi cá nhân').click()
    await button('Bật thu chi').click()
    await enter()
    await button('Thêm khoản nợ').click()
    await page.getByLabel('Tên người ghi nợ', { exact: true }).fill('Bạn demo')
    await page.getByLabel('Tiền gốc (đồng)', { exact: true }).fill('1000000')
    await page.locator('.v-select').filter({ hasText: 'Chiều vay' }).click()
    await page.getByRole('option', { name: 'Tôi đi vay', exact: true }).click()
    await page.getByLabel('Ngày bắt đầu', { exact: true }).click()
    await page
      .getByRole('dialog', { name: 'Chọn ngày · Ngày bắt đầu', exact: true })
      .getByRole('button', { name: 'Hôm nay', exact: true })
      .click()
    await button('Lưu khoản nợ').click()
    const card = page.locator('.debt-card')
    await expect(card).toContainText('Bạn đi vay')
    await card.getByText('Ghi khoản trả', { exact: true }).click()
    await page.getByLabel('Số tiền trả (đồng)', { exact: true }).fill('400000')
    await button('Lưu khoản trả').click()
    await expect(card.locator('.debt-remaining')).toContainText('600.000')
    await card.getByText('Lịch sử trả', { exact: true }).click()
    await button('Hủy khoản trả').click()
    await expect(page.locator('.debt-payment')).toContainText('Đã hủy')
    await button('Đóng lịch sử').click()
    await expect(
      page.getByRole('dialog', { name: 'Lịch sử sổ nợ', exact: true }),
    ).toBeHidden()
    await expect(card.locator('.debt-remaining')).toContainText('1.000.000')
    await card.getByText('Ghi khoản trả', { exact: true }).click()
    await page.getByLabel('Số tiền trả (đồng)', { exact: true }).fill('1000000')
    await button('Lưu khoản trả').click()
    await expect(card).toContainText('Đã trả đủ')
    await expect(card.getByText('Ghi khoản trả', { exact: true })).toHaveCount(
      0,
    )
    await page.screenshot({
      path: info.outputPath('debts.png'),
      fullPage: true,
    })
    await button('Menu tài khoản').click()
    await page.getByText('Đăng xuất').click()
    await login('b')
    await enter()
    await expect(card).toHaveCount(0)
    await expect(page.getByText('Bạn demo', { exact: true })).toHaveCount(0)
    await page.locator('.switcher summary').click()
    await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
    await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
    await button('Tiện ích').click()
    await expect(button('📓 Sổ nợ riêng')).toHaveCount(0)
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
  })
})
