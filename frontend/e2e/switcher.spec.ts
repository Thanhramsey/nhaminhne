import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Chọn không gian • nhóm, quyền, trạng thái chọn và bàn phím', async ({
  page,
}, info) => {
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    await page.goto('http://127.0.0.1:4173/')
    await page.getByLabel('Email', { exact: true }).fill('a@example.test')
    await page.getByLabel('Mật khẩu', { exact: true }).fill(password('a'))
    await button('Đăng nhập').click()
    await expect(button('Menu tài khoản')).toBeVisible()
    const summary = page.locator('.switcher summary'),
      popup = page.locator('.scope-options')
    await summary.press('Enter')
    await expect(popup).toBeVisible()
    await expect(popup.getByRole('group')).toHaveCount(3)
    await expect(
      popup.getByRole('button', { name: 'Cá nhân · Bạn A', exact: true }),
    ).toHaveAttribute('aria-pressed', 'true')
    await expect(popup).toContainText('Chỉ mình bạn')
    await expect(popup).toContainText('Quản lý hộ')
    await expect(popup).toContainText('Chỉ xem')
    await page.screenshot({
      path: info.outputPath('switcher.png'),
      fullPage: false,
    })
    await popup
      .getByRole('button', { name: 'Hộ gia đình · Nhà Mây', exact: true })
      .click()
    await expect(summary).toContainText('Nhà Mây')
    await expect(popup).toBeHidden()
    await summary.click()
    await expect(
      popup.getByRole('button', { name: 'Hộ gia đình · Nhà Mây', exact: true }),
    ).toHaveAttribute('aria-pressed', 'true')
    await page.keyboard.press('Escape')
    await expect(popup).toBeHidden()
    await button('Menu tài khoản').click()
    await page.getByRole('switch', { name: 'Giao diện tối' }).click()
    await page.keyboard.press('Escape')
    await summary.click()
    await expect(popup).toBeVisible()
    await page.screenshot({
      path: info.outputPath('switcher-night.png'),
      fullPage: false,
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
    await button('Menu tài khoản').click()
    await expect(popup).toBeHidden()
  })
})
