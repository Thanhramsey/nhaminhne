import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Đại gia đình · từ bình chọn đến đối chiếu tiền hai bên', async ({
  page,
}, info) => {
  test.setTimeout(120000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    async function enter(key: string) {
      await expect(button('Đăng nhập')).toBeEnabled()
      await page.getByLabel('Tên đăng nhập').fill('demo_' + key)
      await page.getByLabel('Mật khẩu').fill(password(key))
      await button('Đăng nhập').click()
      await page.locator('.switcher summary').click()
      await page.getByRole('button', { name: /Đại gia đình ·/ }).click()
      await button('Lên kèo').click()
    }
    await page.goto('http://127.0.0.1:4173/')
    page.on('dialog', (d) => d.accept())
    await enter('a')
    await button('Tạo kèo').click()
    await page.getByLabel('Tên kèo').fill('Dã ngoại cuối tuần')
    await button('Tạo').click()
    await page.getByLabel('Địa điểm').fill('Công viên')
    await button('Gửi đề xuất').click()
    await button('Bình chọn').click()
    await expect(page.getByText('1 phiếu')).toBeVisible()
    await button('Chốt').click()
    await expect(page.getByText('Đã chốt')).toBeVisible()
    await button('Tham gia').click()
    await expect(button('Tham gia')).toHaveAttribute('aria-pressed', 'true')
    await page.getByLabel('Việc cần làm').fill('Mang nước')
    await button('Thêm việc').click()
    await page.locator('.todo').click()
    await expect(page.locator('.todo')).toHaveAttribute('aria-pressed', 'true')
    await page.screenshot({ path: info.outputPath('plan.png'), fullPage: true })
    await button('Tạo nhóm chi cho kèo').click()
    await page.getByLabel('Tên nhóm chi').fill('Chi phí dã ngoại')
    await page
      .locator('.v-select')
      .filter({ hasText: 'Người hoặc hộ tham gia' })
      .click()
    await page.getByRole('option', { name: 'Bạn B' }).click()
    await page.keyboard.press('Escape')
    await expect(page.getByRole('option', { name: 'Bạn B' })).toBeHidden()
    await page.getByLabel('Tên nhóm chi').click()
    await page.screenshot({
      path: info.outputPath('group-create.png'),
      fullPage: true,
    })
    await button('Tạo').click()
    await button('Thêm khoản chi').click()
    await page.getByLabel('Khoản chi').fill('Nước uống')
    await page.getByLabel('Số tiền').fill('100001')
    await page.locator('.v-select').filter({ hasText: 'Người trả' }).click()
    await page.getByRole('option', { name: 'Bạn B' }).click()
    await button('Lưu khoản chi').click()
    await expect(page.getByText(/Bạn A → Bạn B · 50.001/)).toBeVisible()
    await button('Tôi đã trả').click()
    await expect(page.getByText(/Chờ bên nhận ·/)).toBeVisible()
    await page.screenshot({
      path: info.outputPath('group.png'),
      fullPage: true,
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
    await button('Menu tài khoản').click()
    await page.getByText('Đăng xuất').click()
    await enter('b')
    await button('Chia tiền').click()
    await button('Đã nhận đủ').click()
    await expect(page.getByText('Đã cân bằng')).toHaveCount(2)
    await expect(page.getByText(/Đã nhận ·/)).toBeVisible()
  })
})
