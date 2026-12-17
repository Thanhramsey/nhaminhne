import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Căn bếp • lọc món, xếp tuần và đi chợ', async ({ page }, info) => {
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
    await page.getByLabel('Có nguyên liệu').fill('nam')
    await expect(page.locator('.recipe-card')).toHaveCount(1)
    await button('🎲 Chọn món giúp tôi').click()
    await expect(page.locator('.picked-recipe')).toContainText(
      'Đậu phụ sốt nấm',
    )
    await button('Đưa vào thực đơn').click()
    await button('Lưu bữa ăn').click()
    await expect(page.locator('.week-grid')).toContainText('Đậu phụ sốt nấm')
    await page.screenshot({ path: info.outputPath('menu.png'), fullPage: true })
    await button('Đi chợ').click()
    await button('Tạo từ thực đơn tuần').click()
    const mushroom = page.locator('.shopping-row').filter({ hasText: 'Nấm' })
    await expect(mushroom).toContainText('150 g')
    await mushroom.locator('button').first().click()
    await expect(mushroom.locator('button').first()).toHaveAttribute(
      'aria-pressed',
      'true',
    )
    await page.getByLabel('Mặt hàng').fill('Muối')
    await button('Thêm vào đi chợ').click()
    await expect(page.locator('.shopping-row')).toHaveCount(3)
    await page.screenshot({
      path: info.outputPath('shopping.png'),
      fullPage: true,
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
    await button('Kho món').click()
    await button('Thêm món').click()
    await page.getByLabel('Tên món', { exact: true }).fill('Món thử của nhà')
    await page.getByLabel('Nguyên liệu 1').fill('Rau')
    await button('Lưu món').click()
    await expect(
      page.getByRole('dialog', { name: 'Công thức món ăn' }),
    ).not.toBeVisible()
    await page.getByLabel('Có nguyên liệu').fill('')
    const card = page
      .locator('.recipe-card')
      .filter({ hasText: 'Món thử của nhà' })
    await expect(card).toBeVisible()
    await card.getByText('Xóa món').click()
    await expect(card).toHaveCount(0)
  })
})
