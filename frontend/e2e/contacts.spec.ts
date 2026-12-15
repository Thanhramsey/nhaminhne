import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Sổ tay • liên hệ riêng, chia sẻ và thu hồi', async ({ page }, info) => {
  test.setTimeout(90000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    page.on('dialog', (d) => d.accept())
    async function enter(key: string) {
      await expect(button('Đăng nhập')).toBeEnabled()
      await page
        .getByLabel('Email', { exact: true })
        .fill(key + '@example.test')
      await page.getByLabel('Mật khẩu', { exact: true }).fill(password(key))
      await button('Đăng nhập').click()
      await page.locator('.switcher summary').click()
      await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
      await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
      await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
      await button('📒 Sổ tay gia đình').click()
    }
    async function logout() {
      await button('Menu tài khoản').click()
      await page.getByText('Đăng xuất').click()
    }
    await page.goto('http://127.0.0.1:4173/')
    await enter('a')
    await button('Thêm liên hệ').click()
    await page.getByLabel('Tên liên hệ', { exact: true }).fill('Thợ demo')
    await page.getByLabel('Số điện thoại', { exact: true }).fill('0000000000')
    await button('Lưu liên hệ').click()
    const card = page.locator('.contact-card')
    await expect(card).toContainText('Riêng tôi')
    await expect(card.getByRole('link', { name: 'Gọi điện' })).toHaveAttribute(
      'href',
      'tel:0000000000',
    )
    await logout()
    await enter('b')
    await expect(card).toHaveCount(0)
    await logout()
    await enter('a')
    await card.getByText('Sửa liên hệ').click()
    await page.locator('.v-select').filter({ hasText: 'Ai được xem' }).click()
    await page
      .getByRole('option', { name: 'Mọi thành viên trong hộ', exact: true })
      .click()
    await button('Lưu liên hệ').click()
    await expect(card).toContainText('Cả hộ')
    await page.screenshot({
      path: info.outputPath('contacts.png'),
      fullPage: true,
    })
    await logout()
    await enter('b')
    await expect(card).toContainText('Thợ demo')
    await expect(card.getByText('Sửa liên hệ')).toHaveCount(0)
    await logout()
    await enter('a')
    await card.getByText('Xóa liên hệ').click()
    await expect(card).toHaveCount(0)
  })
})
