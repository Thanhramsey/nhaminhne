import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
import { receiptImage } from './receipt-image'
test('Ảnh hóa đơn giả • OCR cục bộ, duyệt rồi lưu giá và nhập tủ', async ({
  page,
}, info) => {
  test.setTimeout(150000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    let pricePosts = 0
    const external: string[] = []
    page.on('request', (r) => {
      if (r.method() === 'POST' && r.url().endsWith('/kitchen/prices'))
        pricePosts++
      if (
        new URL(r.url()).protocol.startsWith('http') &&
        !new URL(r.url()).hostname.match(/^(127\.0\.0\.1|localhost)$/)
      )
        external.push(r.url())
    })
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
    await button('Tủ lạnh').click()
    await button('📷 Chụp hóa đơn để nhập tủ').click()
    await page.locator('.receipt-import input[type=file]').setInputFiles({
      name: 'hoa-don-demo.png',
      mimeType: 'image/png',
      buffer: receiptImage(),
    })
    await expect(
      page.getByText('Đã đọc ảnh. Kiểm tra lại từng dòng trước khi lưu.'),
    ).toBeVisible({ timeout: 90000 })
    await expect(page.locator('.receipt-row')).toHaveCount(2)
    await expect(page.getByLabel('Số lượng 1', { exact: true })).toHaveValue(
      '2',
    )
    await expect(page.getByLabel('Số lượng 2', { exact: true })).toHaveValue(
      '500',
    )
    await expect(
      page.getByLabel('Tổng dòng 1 (₫)', { exact: true }),
    ).toHaveValue('30000')
    // Review remains mandatory, and OCR strings can be corrected.
    await page.getByLabel('Tên hàng 1', { exact: true }).fill('Trứng gà')
    await page.getByLabel('Tên hàng 2', { exact: true }).fill('Thịt heo')
    await page.getByLabel('Cửa hàng', { exact: true }).fill('Cửa hàng demo')
    expect(pricePosts).toBe(0)
    await expect(button('Xác nhận và lưu 2 dòng')).toBeDisabled()
    await page
      .getByLabel(
        'Tôi đã đối chiếu tên, lượng, đơn vị, giá và các mục đưa vào tủ.',
      )
      .check()
    await page.screenshot({
      path: info.outputPath('receipt-review.png'),
      fullPage: true,
    })
    await button('Xác nhận và lưu 2 dòng').click()
    await expect(page.locator('.pantry-lot')).toHaveCount(2)
    await expect(
      page.locator('.pantry-lot').filter({ hasText: 'Trứng gà' }),
    ).toContainText('2 quả')
    await expect(
      page.locator('.pantry-lot').filter({ hasText: 'Thịt heo' }),
    ).toContainText('500 g')
    await button('Giá lần trước').click()
    await expect(page.locator('.price-card')).toHaveCount(2)
    await expect(
      page.locator('.price-card').filter({ hasText: 'Thịt heo' }),
    ).toContainText('13.000')
    expect(external).toEqual([])
    expect(
      await page.evaluate(() => JSON.stringify([localStorage, sessionStorage])),
    ).not.toContain('Thịt heo')
    await page.screenshot({
      path: info.outputPath('prices.png'),
      fullPage: true,
    })
  })
})
