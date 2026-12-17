import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Tủ lạnh • hạn dùng, món phù hợp, đi chợ phần thiếu và ghi đã dùng', async ({
  page,
}, info) => {
  test.setTimeout(90000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    page.on('dialog', (d) => d.accept())
    await page.goto('http://127.0.0.1:4173/')
    await expect(button('Đăng nhập')).toBeEnabled()
    await page.getByLabel('Tên đăng nhập').fill('demo_a')
    await page.getByLabel('Mật khẩu').fill(password('a'))
    await button('Đăng nhập').click()
    await page.locator('.switcher summary').click()
    await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
    await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
    await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    await button('🍲 Căn bếp nhà mình').click()
    await button('Bổ sung món gợi ý').click()
    await expect(page.locator('.recipe-card')).toHaveCount(6)
    await button('Tủ lạnh').click()
    await button('Thêm nguyên liệu vào tủ').click()
    await page.getByLabel('Tên nguyên liệu', { exact: true }).fill('Trứng')
    await page.getByLabel('Lượng còn', { exact: true }).fill('2')
    await page.locator('.v-select').filter({ hasText: 'Đơn vị tồn' }).click()
    await page.getByRole('option', { name: 'quả', exact: true }).click()
    await page.getByLabel('Có hạn sử dụng ghi trên bao bì').check()
    await button('Lưu nguyên liệu').click()
    const lot = page.locator('.pantry-lot').filter({ hasText: 'Trứng' })
    await expect(lot).toContainText('2 quả')
    await expect(lot).toContainText('Có lời nhắc')
    await button('Tìm món với nguyên liệu này').click()
    await expect(page.getByLabel('Có nguyên liệu')).toHaveValue('Trứng')
    await page
      .locator('.recipe-card')
      .filter({ hasText: 'Trứng sốt cà chua' })
      .locator('button')
      .first()
      .click()
    await button('Đưa vào thực đơn').click()
    await button('Lưu bữa ăn').click()
    await expect(page.locator('.week-grid')).toContainText('Trứng sốt cà chua')
    await button('Đi chợ').click()
    await page.getByLabel(/Trừ lượng còn trong tủ/).check()
    await button('Tạo từ thực đơn tuần').click()
    await expect(
      page.locator('.shopping-row').filter({ hasText: 'Trứng' }),
    ).toContainText('1 quả')
    await button('Tủ lạnh').click()
    await expect(lot).toContainText('2 quả')
    await page.getByLabel('Lượng đã dùng · Trứng', { exact: true }).fill('1')
    await button('Ghi đã dùng').click()
    await expect(lot).toContainText('1 quả')
    await page.screenshot({
      path: info.outputPath('pantry.png'),
      fullPage: true,
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
    await page.getByLabel('Lượng đã dùng · Trứng', { exact: true }).fill('1')
    await button('Ghi đã dùng').click()
    await expect(lot).toContainText('Đã dùng hết')
    await expect(lot).not.toContainText('Có lời nhắc')
    await button('Xóa lô').click()
    await expect(lot).toHaveCount(0)
  })
})
