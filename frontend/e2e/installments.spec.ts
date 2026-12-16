import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'

test('Trả góp • lịch tháng, tích/bỏ tích và quyền riêng tư', async ({
  page,
}, info) => {
  test.setTimeout(180000)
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
    async function open() {
      await button('Tiện ích').click()
      await button('💳 Quản lý trả góp').click()
    }
    async function household() {
      await page.locator('.switcher summary').click()
      await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
      await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
      await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    }
    async function create(name: string) {
      await button('Thêm khoản mua góp').click()
      const form = page.getByRole('dialog', {
        name: 'Biểu mẫu trả góp',
        exact: true,
      })
      await form
        .getByLabel('Tên món / khoản mua góp', { exact: true })
        .fill(name)
      await form
        .getByLabel('Giá trị gốc (đồng)', { exact: true })
        .fill('1000000')
      await form.getByLabel('Số kỳ (tháng)', { exact: true }).fill('3')
      await form.getByLabel('Ngày đến hạn kỳ đầu', { exact: true }).click()
      await page
        .getByRole('dialog', {
          name: 'Chọn ngày · Ngày đến hạn kỳ đầu',
          exact: true,
        })
        .getByRole('button', { name: 'Hôm nay', exact: true })
        .click()
      await expect(form.locator('.installment-plan-preview')).toContainText(
        '333.334',
      )
      await button('Lưu khoản mua góp').click()
      await expect(form).toBeHidden()
    }
    await page.goto('http://127.0.0.1:4173/')
    await login('a')
    await open()
    await expect(
      page.getByText('Sổ thu chi đang tắt', { exact: true }),
    ).toBeVisible()
    await button('Mở sổ thu chi').click()
    await button('Bật thu chi').click()
    await open()
    await create('Món demo riêng')
    const card = page.locator('.installment-card')
    await expect(card).toContainText('0 / 3 kỳ')
    const currentYear = new Intl.DateTimeFormat('en', {
      year: 'numeric',
      timeZone: 'Asia/Ho_Chi_Minh',
    }).format(new Date())
    async function chooseYear(value: string) {
      await page
        .locator('.v-select')
        .filter({ hasText: 'Năm theo dõi' })
        .click()
      await page.getByRole('option', { name: value, exact: true }).click()
    }
    await chooseYear(String(Number(currentYear) + 1))
    await expect(page.locator('.installments-summary')).toContainText(
      currentYear,
    )
    await button('Xem tháng').click()
    await expect(card).toContainText('Không có kỳ trả góp trong tháng')
    await chooseYear(currentYear)
    await button('Xem tháng').click()
    await expect(card.getByRole('checkbox')).toBeVisible()
    await card.getByRole('checkbox').check()
    const form = page.getByRole('dialog', {
      name: 'Biểu mẫu trả góp',
      exact: true,
    })
    await expect(form).toBeVisible()
    await form.getByLabel('Ngày thực đóng', { exact: true }).click()
    await page
      .getByRole('dialog', { name: 'Chọn ngày · Ngày thực đóng', exact: true })
      .getByRole('button', { name: 'Hôm nay', exact: true })
      .click()
    await button('Xác nhận đã đóng kỳ').click()
    await expect(card).toContainText('1 / 3 kỳ')
    await expect(card).toContainText('666.667')
    await card.getByRole('checkbox').uncheck()
    await button('Xác nhận bỏ tích').click()
    await expect(card).toContainText('0 / 3 kỳ')
    await expect(card.getByText('Xóa khoản góp', { exact: true })).toHaveCount(
      0,
    )
    await card.getByText('Sửa khoản góp', { exact: true }).click()
    await expect(
      form.getByLabel('Giá trị gốc (đồng)', { exact: true }),
    ).toHaveAttribute('readonly')
    await button('Hủy').click()
    await card.getByText('Lịch các kỳ', { exact: true }).click()
    const detail = page.getByRole('dialog', {
      name: 'Lịch trả góp',
      exact: true,
    })
    await expect(detail.locator('.installment-period-row')).toHaveCount(3)
    await expect(detail.locator('.installment-history')).toContainText([
      'Đã bỏ tích',
    ])
    await button('Chọn nhiều kỳ trong lịch').click()
    await button('Chọn tất cả kỳ chưa đóng').click()
    await expect(detail).toContainText('Đã chọn 3 kỳ')
    await detail
      .getByRole('button', { name: 'Xác nhận các kỳ đã chọn', exact: true })
      .click()
    const batch = page.getByRole('dialog', {
      name: 'Ghi đóng nhiều kỳ',
      exact: true,
    })
    await expect(batch.locator('.installment-batch-review > div')).toHaveCount(
      3,
    )
    await expect(batch).toContainText('1.000.000')
    await batch.getByLabel('Ngày đóng các kỳ đã chọn', { exact: true }).click()
    await page
      .getByRole('dialog', {
        name: 'Chọn ngày · Ngày đóng các kỳ đã chọn',
        exact: true,
      })
      .getByRole('button', { name: 'Hôm nay', exact: true })
      .click()
    await batch.getByRole('button', { name: 'Hủy', exact: true }).click()
    await expect(detail).toContainText('0 / 3 kỳ')
    await detail
      .getByRole('button', { name: 'Xác nhận các kỳ đã chọn', exact: true })
      .click()
    await button('Ghi đóng tất cả').click()
    await expect(batch).toBeHidden()
    await expect(detail).toContainText('3 / 3 kỳ')
    await button('Đóng lịch các kỳ').click()
    await expect(detail).toBeHidden()
    await expect(card).toContainText('Đã trả đủ')
    await create('Món demo thứ hai')
    await create('Món demo thứ ba')
    await button('Chọn nhiều kỳ').click()
    await button('Chọn tất cả kỳ tháng này').click()
    await expect(page.locator('.installment-batch-bar')).toContainText(
      'Đã chọn 2 kỳ',
    )
    await expect(
      card.filter({ hasText: 'Món demo riêng' }).getByRole('checkbox'),
    ).toBeDisabled()
    await button('Xác nhận các kỳ đã chọn').click()
    await expect(batch.locator('.installment-batch-review > div')).toHaveCount(
      2,
    )
    await expect(batch).toContainText('666.666')
    await button('Ghi đóng tất cả').click()
    await expect(batch).toBeHidden()
    await expect(card.filter({ hasText: 'Món demo thứ hai' })).toContainText(
      '1 / 3 kỳ',
    )
    await expect(card.filter({ hasText: 'Món demo thứ ba' })).toContainText(
      '1 / 3 kỳ',
    )
    await page.screenshot({
      path: info.outputPath('installments.png'),
      fullPage: true,
      animations: 'disabled',
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= window.innerWidth,
      ),
    ).toBe(true)
    await household()
    await open()
    await button('Mở sổ thu chi').click()
    await button('Bật thu chi').click()
    await open()
    await create('Món demo của hộ')
    await button('Menu tài khoản').click()
    await page.getByText('Đăng xuất', { exact: true }).click()
    await login('b')
    await open()
    await expect(card).toHaveCount(0)
    await household()
    await open()
    await expect(card).toContainText('Món demo của hộ')
    await expect(card.getByRole('checkbox')).toBeDisabled()
    await expect(card.getByText('Sửa khoản góp', { exact: true })).toHaveCount(
      0,
    )
    await card.getByText('Lịch các kỳ', { exact: true }).click()
    await expect(detail.getByRole('checkbox').first()).toBeDisabled()
    await button('Đóng lịch các kỳ').click()
  })
})
