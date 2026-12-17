import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'

test('Quỹ • chủ động bật, góp/rút, lịch sử và riêng tư hai tài khoản', async ({
  page,
}, info) => {
  test.setTimeout(100000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    page.on('dialog', (d) => d.accept())
    async function login(key: string) {
      await expect(button('Đăng nhập')).toBeEnabled()
      await page
        .getByLabel('Tên đăng nhập', { exact: true })
        .fill('demo_' + key)
      await page.getByLabel('Mật khẩu', { exact: true }).fill(password(key))
      await button('Đăng nhập').click()
      await expect(button('Menu tài khoản')).toBeVisible()
      await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    }
    async function openSavings() {
      await button('Tiện ích').click()
      await button('🐷 Quỹ tiết kiệm').click()
    }
    async function household() {
      await page.locator('.switcher summary').click()
      await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
      await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
      await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    }
    async function create(name: string, target: string) {
      await button('Tạo quỹ').click()
      await page.getByLabel('Tên quỹ', { exact: true }).fill(name)
      await page
        .getByLabel('Số tiền mục tiêu (đồng)', { exact: true })
        .fill(target)
      await page.getByLabel('Đặt ngày mục tiêu', { exact: true }).check()
      await page.getByLabel('Ngày mục tiêu', { exact: true }).click()
      await page
        .getByRole('dialog', { name: 'Chọn ngày · Ngày mục tiêu', exact: true })
        .getByRole('button', { name: 'Hôm nay', exact: true })
        .click()
      await button('Lưu mục tiêu').click()
    }
    await page.goto('http://127.0.0.1:4173/')
    await login('a')
    await openSavings()
    await expect(page.getByText('Quỹ theo sổ thu chi đang bật')).toBeVisible()
    await button('Mở sổ thu chi').click()
    await button('Bật thu chi').click()
    await openSavings()
    await create('Quỹ demo riêng', '1000000')
    const card = page.locator('.savings-card')
    await card.getByText('Ghi góp / rút').click()
    await page.getByLabel('Số tiền ghi (đồng)', { exact: true }).fill('500000')
    await button('Lưu khoản ghi').click()
    await expect(card).toContainText('50%')
    await card.getByText('Ghi góp / rút').click()
    await page
      .locator('.v-select')
      .filter({ hasText: 'Loại khoản ghi' })
      .click()
    await page
      .getByRole('option', { name: 'Rút khỏi quỹ', exact: true })
      .click()
    await page.getByLabel('Số tiền ghi (đồng)', { exact: true }).fill('150000')
    await button('Lưu khoản ghi').click()
    await expect(card).toContainText('35%')
    await card.getByText('Lịch sử', { exact: true }).click()
    await expect(page.locator('.savings-entry')).toHaveCount(2)
    await button('Đóng lịch sử').click()
    await expect(card.getByText('Xóa quỹ trống')).toHaveCount(0)
    await page.screenshot({
      path: info.outputPath('savings.png'),
      fullPage: true,
    })
    await household()
    await openSavings()
    await expect(card).toHaveCount(0)
    await button('Mở sổ thu chi').click()
    await button('Bật thu chi').click()
    await openSavings()
    await create('Quỹ demo hộ', '200000')
    await button('Menu tài khoản').click()
    await page.getByText('Đăng xuất').click()
    await login('b')
    await openSavings()
    await expect(card).toHaveCount(0)
    await household()
    await openSavings()
    await expect(card).toContainText('Quỹ demo hộ')
    await expect(card.getByText('Sửa mục tiêu')).toHaveCount(0)
    await card.getByText('Ghi góp / rút').click()
    await page
      .locator('.v-select')
      .filter({ hasText: 'Loại khoản ghi' })
      .click()
    await expect(
      page.getByRole('option', { name: 'Rút khỏi quỹ', exact: true }),
    ).toHaveCount(0)
    await page.getByRole('option', { name: 'Góp vào quỹ', exact: true }).click()
    await page.getByLabel('Số tiền ghi (đồng)', { exact: true }).fill('10000')
    await button('Lưu khoản ghi').click()
    await expect(card).toContainText('5%')
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= window.innerWidth,
      ),
    ).toBe(true)
  })
})
