import { test, expect } from '@playwright/test'
test('Trang chủ kết nối MySQL', async ({ page }) => {
  await page.goto('/')
  await expect(page.getByText('Đã kết nối')).toBeVisible()
  await expect(page.locator('h1')).toHaveCSS('font-family', /Be Vietnam Pro/)
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBeTruthy()
})
