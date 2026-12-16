import { test, expect } from '@playwright/test'
import { Resvg } from '@resvg/resvg-js'
import { withSandbox } from './sandbox'

test('Hồ sơ • avatar riêng, CCCD che số và chia sẻ có chọn lọc trên gia phả', async ({
  page,
}, info) => {
  test.setTimeout(120000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    async function login(key: string) {
      await page
        .getByLabel('Email', { exact: true })
        .fill(key + '@example.test')
      await page.getByLabel('Mật khẩu', { exact: true }).fill(password(key))
      await button('Đăng nhập').click()
      await expect(button('Menu tài khoản')).toBeVisible()
      await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    }
    async function family() {
      await page.locator('.switcher summary').click()
      await page.getByRole('button', { name: /Đại gia đình ·/ }).click()
      await expect(page.locator('.switcher summary')).toContainText(
        'Đại gia đình',
      )
      await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
      await button('🌳 Gia phả').click()
    }
    async function select(label: string, title: string) {
      await page.locator('.v-select').filter({ hasText: label }).click()
      const list = page.getByRole('listbox', { name: label, exact: true })
      await list.getByRole('option', { name: title, exact: true }).click()
      await expect(list).toBeHidden()
    }
    await page.goto('http://127.0.0.1:4173/')
    await login('a')
    await button('Menu tài khoản').click()
    await page.getByText('Thông tin tài khoản', { exact: true }).click()
    await page
      .getByLabel('Biệt danh / tên gọi ở nhà', { exact: true })
      .fill('Nickname demo')
    await select('Giới tính', 'Nam')
    await page
      .getByRole('checkbox', { name: 'Khai báo ngày sinh', exact: true })
      .check()
    await page.getByLabel('Ngày sinh tài khoản', { exact: true }).click()
    await page
      .getByRole('dialog', {
        name: 'Chọn ngày · Ngày sinh tài khoản',
        exact: true,
      })
      .getByRole('button', { name: 'Hôm nay', exact: true })
      .click()
    await page
      .getByLabel('Số CCCD mới (tùy chọn)', { exact: true })
      .fill('000000000001')
    await page
      .getByLabel('Mật khẩu hiện tại', { exact: true })
      .fill(password('a'))
    await button('Lưu thay đổi').click()
    await expect(
      page.getByText('Đã cập nhật thông tin tài khoản.', { exact: true }),
    ).toBeVisible()
    await expect(
      page.getByText('Đã lưu: ••••••••0001', { exact: true }),
    ).toBeVisible()
    await expect(
      page.getByLabel('Số CCCD mới (tùy chọn)', { exact: true }),
    ).toHaveValue('')
    const png = new Resvg(
      '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80"><rect width="80" height="80" fill="#167c68"/><circle cx="40" cy="40" r="24" fill="#e5b65b"/></svg>',
    )
      .render()
      .asPng()
    await page.getByLabel('Chọn ảnh đại diện', { exact: true }).setInputFiles({
      name: 'avatar-demo.png',
      mimeType: 'image/png',
      buffer: png,
    })
    await expect(page.locator('.profile-avatar img')).toBeVisible()
    for (const name of ['Ngày sinh', 'Giới tính', 'Biệt danh', 'Avatar'])
      await page.getByRole('checkbox', { name, exact: true }).check()
    await button('Lưu chia sẻ gia phả').click()
    await expect(
      page.getByText('Đã cập nhật thông tin tài khoản.', { exact: true }),
    ).toBeVisible()
    await page.screenshot({
      path: info.outputPath('profile.png'),
      fullPage: true,
      animations: 'disabled',
    })
    await family()
    for (const name of ['Person demo', 'Child demo']) {
      await button('Thêm mới').click()
      await page.getByLabel('Họ tên', { exact: true }).fill(name)
      await button('Lưu hồ sơ').click()
      await expect(
        page.getByRole('heading', { name, exact: true }),
      ).toBeVisible()
    }
    await page
      .locator('.tool-record-list')
      .getByRole('button', { name: /Person demo/ })
      .click()
    await expect(
      page.getByRole('heading', { name: 'Person demo', exact: true }),
    ).toBeVisible()
    await expect(page.getByText('Đang xử lý…', { exact: true })).toHaveCount(0)
    await select('Tài khoản của người này', 'Bạn A')
    await button('Lưu liên kết tài khoản').click()
    await expect(page.locator('.family-canvas')).toContainText('Nickname demo')
    await expect(page.locator('.tree-avatar img')).toHaveCount(1)
    await select('Người thứ nhất', 'Person demo')
    await select('Người thứ hai', 'Child demo')
    await button('Tạo quan hệ').click()
    await expect(page.getByText('Thế hệ 2', { exact: true })).toBeVisible()
    await expect(page.locator('.family-lines path')).toHaveCount(1)
    await page
      .getByLabel('Tìm người trong cây', { exact: true })
      .fill('Nickname demo')
    await expect(page.locator('.person-match')).toHaveCount(1)
    await page.screenshot({
      path: info.outputPath('tree-profiles.png'),
      fullPage: true,
      animations: 'disabled',
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
    await button('Menu tài khoản').click()
    await page.getByRole('switch', { name: 'Giao diện tối' }).click()
    await page.keyboard.press('Escape')
    await page.screenshot({
      path: info.outputPath('tree-night.png'),
      fullPage: true,
      animations: 'disabled',
    })
    await button('Menu tài khoản').click()
    await page.getByText('Đăng xuất', { exact: true }).click()
    await login('b')
    await family()
    await expect(page.locator('.family-canvas')).toContainText('Nickname demo')
    await expect(page.locator('.tree-avatar img')).toHaveCount(1)
    await expect(page.getByText(/000000000001/)).toHaveCount(0)
  })
})
