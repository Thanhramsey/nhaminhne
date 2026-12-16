import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Sổ gia đình • bảo hành, xe, khoản định kỳ và gia phả', async ({
  page,
}, info) => {
  test.setTimeout(90000)
  page.setDefaultTimeout(10000)
  page.on('pageerror', (error) => console.log(error.message))
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    async function select(label: string, name: string) {
      await page.locator('.v-select').filter({ hasText: label }).click()
      await page.getByRole('option', { name, exact: true }).click()
    }
    await page.goto('http://127.0.0.1:4173/')
    await page.getByLabel('Email').fill('a@example.test')
    await page.getByLabel('Mật khẩu').fill(password('a'))
    await button('Đăng nhập').click()
    await page.locator('.switcher summary').click()
    await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
    await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
    await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    await button('🏡 Sổ gia đình').click()

    const listBox = await page
      .locator('.tool-grid > section')
      .first()
      .boundingBox()
    expect(listBox!.width).toBeGreaterThan(
      info.project.name === 'desktop' ? 900 : 300,
    )
    await button('Thêm mới').click()
    const formDialog = page.getByRole('dialog', {
      name: 'Biểu mẫu hồ sơ',
      exact: true,
    })
    await expect(formDialog).toBeVisible()
    const dialogBox = await formDialog.boundingBox()
    expect(dialogBox!.width).toBeGreaterThan(
      info.project.name === 'desktop' ? 900 : 300,
    )
    await page.screenshot({
      path: info.outputPath('record-dialog.png'),
      fullPage: true,
    })
    await page.getByLabel('Tên', { exact: true }).fill('Máy giặt demo')

    await page.getByLabel('Số serial').fill('DEMO-001')
    await button('Lưu hồ sơ').click()

    await expect(
      page.getByRole('heading', { name: 'Máy giặt demo' }),
    ).toBeVisible()
    await button('Thêm mới').click()
    await button('Hủy').click()
    await expect(formDialog).toBeHidden()
    await expect(
      page.locator('.tool-person[aria-pressed="true"]'),
    ).toContainText('Máy giặt demo')
    await select('Phân hệ', 'Xe cộ')
    await button('Thêm mới').click()
    await page.getByLabel('Tên', { exact: true }).fill('Xe demo')
    await select('Loại xe', 'Ô tô')
    await page.getByLabel('Biển số xe', { exact: true }).fill('00a-000.01')
    await page.getByLabel('Số km hiện tại', { exact: true }).fill('100')
    await button('Lưu hồ sơ').click()
    await expect(page.locator('.vehicle-metadata')).toContainText(
      'Ô tô · Biển số: 00A-00001',
    )
    await button('Ghi nhật ký xe').click()
    await page.getByLabel('Chi phí').fill('100000')
    await page.getByLabel('Số lít', { exact: true }).fill('10')
    await page.getByLabel('Đổ đầy bình', { exact: true }).check()
    await button('Lưu nhật ký').click()
    await expect(page.getByText('Đang xử lý…')).toHaveCount(0)
    await expect(page.locator('.tool-grid article')).toHaveCount(1)
    await button('Ghi nhật ký xe').click()
    await page.getByLabel('Số km', { exact: true }).fill('200')
    await button('Lưu nhật ký').click()
    await expect(
      page.getByText('10 L/100 km (hai mốc đầy gần nhất)'),
    ).toBeVisible()
    await page.screenshot({
      path: info.outputPath('vehicle.png'),
      fullPage: true,
    })
    await button('Thêm mới').click()
    await page.getByLabel('Tên', { exact: true }).fill('Xe điện demo')
    await select('Loại xe', 'Xe máy điện')
    await button('Lưu hồ sơ').click()
    await expect(page.locator('.vehicle-metadata')).toContainText('Xe máy điện')
    await expect(page.locator('.vehicle-metadata')).toContainText(
      'Chưa có biển số',
    )
    await button('Ghi nhật ký xe').click()
    await expect(page.getByLabel('Số lít', { exact: true })).toHaveCount(0)
    await page.locator('.v-select').filter({ hasText: 'Loại nhật ký' }).click()
    await expect(
      page.getByRole('option', { name: 'Đổ xăng', exact: true }),
    ).toHaveCount(0)
    await page.getByRole('option', { name: 'Bảo dưỡng', exact: true }).click()
    await page.getByLabel('Chi phí', { exact: false }).fill('10000')
    await page.getByLabel('Số km', { exact: true }).fill('0')
    await button('Lưu nhật ký').click()
    await expect(page.locator('.tool-grid article')).toHaveCount(1)
    await select('Phân hệ', 'Khoản định kỳ')
    await button('Thêm mới').click()
    await page.getByLabel('Tên', { exact: true }).fill('Internet demo')
    await page.getByLabel('Số tiền dự kiến').fill('200000')
    await page.getByLabel('Chu kỳ').fill('1')
    await button('Lưu hồ sơ').click()
    await button('Ghi nhận thanh toán').click()
    await page.getByLabel('Chi phí').fill('200000')
    await button('Lưu nhật ký').click()
    await expect(page.getByText(/Đã thanh toán · 200.000/)).toBeVisible()
    await page.locator('.switcher summary').click()
    await page.getByRole('button', { name: /Đại gia đình ·/ }).click()
    await expect(page.locator('.switcher summary')).toContainText(
      'Đại gia đình',
    )
    await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    await button('🌳 Gia phả').click()
    for (const name of ['Ông demo', 'Con demo']) {
      await button('Thêm mới').click()
      await page.getByLabel('Họ tên').fill(name)
      await button('Lưu hồ sơ').click()
      await expect(
        page.getByRole('heading', { name, exact: true }),
      ).toBeVisible()
    }
    await select('Người thứ nhất', 'Ông demo')
    await select('Người thứ hai', 'Con demo')
    await button('Tạo quan hệ').click()
    await expect(page.locator('.family-edge')).toContainText('cha/mẹ')
    await expect(page.getByText('Thế hệ 2', { exact: true })).toBeVisible()
    await button('Phóng to cây').click()
    await expect(button('110%')).toBeVisible()
    await page.screenshot({ path: info.outputPath('tree.png'), fullPage: true })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
  })
})
