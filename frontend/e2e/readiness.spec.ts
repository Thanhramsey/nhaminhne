import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Kiểm tra ứng dụng • kết nối, cache và bố cục rộng', async ({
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
    await button('🛡️ Kiểm tra ứng dụng').click()
    await expect(
      page.getByText('API phản hồi bình thường.', { exact: true }),
    ).toBeVisible()
    await expect(
      page.getByText('Không thấy yêu cầu API trong bộ nhớ đệm.', {
        exact: true,
      }),
    ).toBeVisible()
    await button('Kiểm tra lại').click()
    await expect(
      page.getByText('API phản hồi bình thường.', { exact: true }),
    ).toBeVisible()
    await page.screenshot({
      path: info.outputPath('readiness.png'),
      fullPage: true,
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
  })
})
