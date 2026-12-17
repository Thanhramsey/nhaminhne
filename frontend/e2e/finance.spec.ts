import { expect, test } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Sổ tạm • ghi nhanh, chuyển ví, ngân sách và xuất đúng kỳ', async ({
  page,
}, info) => {
  test.setTimeout(100000)
  await withSandbox(page, async (password) => {
    const secret = password('a')
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    await page.goto('http://127.0.0.1:4173/')
    await expect(button('Đăng nhập')).toBeEnabled()
    await page.getByLabel('Tên đăng nhập').fill('demo_a')
    await page.getByLabel('Mật khẩu').fill(secret)
    await button('Đăng nhập').click()
    await button('Sổ thu chi').click()
    await button('Bật thu chi').click()
    for (const name of ['Ví A', 'Ví B']) {
      await button('Thêm ví').click()
      await page.getByLabel('Tên ví').fill(name)
      await page.getByLabel('Số dư ban đầu').fill('100000')
      await button('Lưu').click()
      await expect(page.locator('.wallets').getByText(name)).toBeVisible()
    }
    await button('Ghi nhanh').click()
    await page.getByLabel('Số tiền').fill('35000')
    await page.getByLabel('Ghi chú').fill('M4 demo')
    await button('Lưu giao dịch').click()
    await expect(page.locator('.wallets')).toContainText('65.000')
    await button('Ghi nhanh').click()
    await button('Chuyển ví').click()
    await page.getByLabel('Số tiền').fill('5000')
    await page.locator('.v-select').filter({ hasText: 'Ví nhận' }).click()
    await page.getByRole('option', { name: 'Ví B' }).click()
    await button('Lưu giao dịch').click()
    await expect(page.locator('.wallets')).toContainText('60.000')
    await expect(page.locator('.wallets')).toContainText('105.000')
    await expect(page.locator('.book-stats .expense')).toContainText('35.000')
    await button('Đặt ngân sách').click()
    await page.getByLabel('Số tiền').fill('50000')
    await button('Lưu').click()
    await expect(page.getByText(/Còn 15.000/)).toBeVisible()
    await expect(
      page
        .locator('.ledger svg')
        .filter({ has: page.locator('path[fill="#167c68"]') })
        .first(),
    ).toBeVisible()
    await page.screenshot({
      path: info.outputPath('finance.png'),
      fullPage: true,
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
    const download = page.waitForEvent('download')
    await button('Xuất CSV').click()
    expect((await download).suggestedFilename()).toContain('.csv')
    const card = page.locator('.book-entry').filter({ hasText: 'M4 demo' })
    await card.getByText('Sửa').click()
    await page.getByLabel('Số tiền').fill('15000')
    page.on('dialog', (dialog) => dialog.accept())
    await button('Lưu giao dịch').click()
    await expect(card).toContainText('15.000')
    await card.getByText('Xóa').click()
    await expect(card).toHaveCount(0)
    await button('Tắt thu chi').click()
    await expect(button('Bật thu chi')).toBeVisible()
    await expect(page.locator('.wallets')).toHaveCount(0)
  })
})
