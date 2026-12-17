import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Bé • số đo, lịch tự nhập, riêng tư và xóa xác nhận', async ({
  page,
}, info) => {
  test.setTimeout(150000)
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
      await button('Tiện ích').click()
      await button('🧸 Bé nhà mình').click()
    }
    async function logout() {
      await button('Menu tài khoản').click()
      await page.getByText('Đăng xuất').click()
    }
    async function select(label: string, name: string) {
      await page.locator('.v-select').filter({ hasText: label }).click()
      await page.getByRole('option', { name, exact: true }).click()
    }
    await page.goto('http://127.0.0.1:4173/')
    await login('a')
    await button('Thêm hồ sơ bé').click()
    await page.getByLabel('Tên gọi của bé', { exact: true }).fill('Bé demo')
    await page.getByLabel('Ngày sinh của bé', { exact: true }).click()
    await page
      .getByRole('dialog', {
        name: 'Chọn ngày · Ngày sinh của bé',
        exact: true,
      })
      .getByRole('button', { name: 'Hôm nay', exact: true })
      .click()
    await button('Lưu sổ của bé').click()
    await page.locator('.children-list button').click()
    await button('Thêm nhật ký bé').click()
    await select('Nhóm nhật ký bé', '📏 Chiều cao / cân nặng')
    await page
      .getByLabel('Tiêu đề nhật ký bé', { exact: true })
      .fill('Số đo demo')
    await page.getByLabel('Chiều cao (cm)', { exact: true }).fill('75.5')
    await page.getByLabel('Cân nặng (kg)', { exact: true }).fill('9.125')
    await button('Lưu sổ của bé').click()
    await expect(page.locator('.child-record')).toContainText('75.5')
    await expect(page.locator('.child-record')).toContainText('9.125')
    await button('Thêm nhật ký bé').click()
    await select('Nhóm nhật ký bé', '💉 Lịch tiêm tự nhập')
    await select('Trạng thái nhật ký bé', 'Dự kiến')
    await page
      .getByLabel('Tiêu đề nhật ký bé', { exact: true })
      .fill('Lịch tự nhập demo')
    await button('Lưu sổ của bé').click()
    await expect(page.locator('.child-record')).toHaveCount(2)
    await page.screenshot({
      path: info.outputPath('children.png'),
      fullPage: true,
    })
    await logout()
    await login('b')
    await expect(page.locator('.children-list button')).toHaveCount(0)
    await logout()
    await login('a')
    await page.locator('.children-list button').click()
    await button('Sửa hồ sơ bé').click()
    await select('Ai được xem hồ sơ bé?', '🏠 Nhà Mây')
    await button('Lưu sổ của bé').click()
    await expect(page.locator('.child-sharing-label')).toContainText('Nhà Mây')
    await logout()
    await login('b')
    await expect(page.locator('.children-list button')).toHaveCount(0)
    await page.locator('.switcher summary').click()
    await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
    await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
    await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    await button('Tiện ích').click()
    await button('🧸 Bé nhà mình').click()
    await page.locator('.children-list button').click()
    await expect(page.locator('.child-record')).toHaveCount(2)
    await expect(page.locator('.child-sharing-label')).toContainText(
      'Bạn có quyền xem',
    )
    await expect(button('Sửa hồ sơ bé')).toHaveCount(0)
    await expect(button('Thêm nhật ký bé')).toHaveCount(0)
    await expect(button('Xóa nhật ký bé')).toHaveCount(0)
    await page.screenshot({
      path: info.outputPath('children-shared.png'),
      fullPage: true,
    })
    await logout()
    await login('a')
    await page.locator('.children-list button').click()
    await button('Sửa hồ sơ bé').click()
    await select('Quyền của Bạn B', 'Cùng cập nhật')
    await button('Lưu sổ của bé').click()
    await logout()
    await login('b')
    await page.locator('.children-list button').click()
    await expect(page.locator('.child-sharing-label')).toContainText(
      'cùng cập nhật',
    )
    await expect(button('Sửa hồ sơ bé')).toHaveCount(0)
    await button('Thêm nhật ký bé').click()
    await page
      .getByLabel('Tiêu đề nhật ký bé', { exact: true })
      .fill('Nhật ký người cùng cập nhật')
    await button('Lưu sổ của bé').click()
    await expect(page.locator('.child-record')).toHaveCount(3)
    await logout()
    await login('a')
    await page.locator('.children-list button').click()
    await expect(page.locator('.child-record')).toHaveCount(3)
    await button('Sửa hồ sơ bé').click()
    await select('Ai được xem hồ sơ bé?', '🔒 Chỉ mình tôi')
    await button('Lưu sổ của bé').click()
    await logout()
    await login('b')
    await expect(page.locator('.children-list button')).toHaveCount(0)
    await logout()
    await login('a')
    await page.locator('.children-list button').click()
    await button('Xóa hồ sơ bé').click()
    await page
      .getByLabel('Nhập lại tên bé để xóa', { exact: true })
      .fill('Bé demo')
    await button('Xóa vĩnh viễn hồ sơ').click()
    await expect(page.locator('.children-list button')).toHaveCount(0)
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
  })
})
