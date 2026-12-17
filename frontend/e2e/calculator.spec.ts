import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Bộ tính • hai cột rộng, ba phép tính và mobile không tràn', async ({
  page,
}, info) => {
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    await page.goto('http://127.0.0.1:4173/')
    await page.getByLabel('Tên đăng nhập', { exact: true }).fill('demo_a')
    await page.getByLabel('Mật khẩu', { exact: true }).fill(password('a'))
    await button('Đăng nhập').click()
    await expect(button('Menu tài khoản')).toBeVisible()
    await button('Tiện ích').click()
    await button('🧮 Bộ tính toán').click()
    const results = page.locator('.calculator-results')
    await expect(results).toContainText('600.000')
    if (info.project.name === 'desktop') {
      await page.setViewportSize({ width: 1920, height: 920 })
      const box = await page.locator('.calculator-grid').boundingBox()
      expect(box!.width).toBeGreaterThan(1500)
      const input = await page.locator('.calculator-inputs').boundingBox(),
        output = await results.boundingBox()
      expect(output!.x).toBeGreaterThan(input!.x + input!.width)
      await page.screenshot({
        path: info.outputPath('calculator-wide.png'),
        fullPage: true,
      })
      await page.setViewportSize({ width: 1366, height: 800 })
    }
    await page.locator('.v-select').filter({ hasText: 'Phép tính' }).click()
    await page.getByRole('option', { name: 'Vay trả góp', exact: true }).click()
    await expect(results).toContainText('883.333')
    await expect(page.locator('.calculator-metrics article')).toHaveCount(2)
    await page.screenshot({
      path: info.outputPath('calculator-loan.png'),
      fullPage: true,
    })
    await page.locator('.v-select').filter({ hasText: 'Phép tính' }).click()
    await page
      .getByRole('option', { name: 'Chi phí chuyến đi', exact: true })
      .click()
    await expect(results).toContainText('3.333.333')
    await page.getByLabel('Số người', { exact: true }).fill('0')
    await expect(results.getByRole('alert')).toBeVisible()
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
  })
})
