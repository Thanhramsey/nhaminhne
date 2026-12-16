import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Lịch và tử vi • kiến thức chi tiết, năm sinh riêng tư và theme tối', async ({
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
    await expect(page.getByText('Đang tải lịch…')).toHaveCount(0)
    await button('Lịch').click()
    await button('Xem ngày').click()
    await expect(page.locator('.term-explainer')).not.toBeEmpty()
    await expect(page.locator('.day-cultural-data')).toContainText(
      'Nạp âm ngày',
    )
    await expect(page.locator('.calendar-facts')).toContainText('Tháng này có')
    await page.getByLabel('Ngày cần xem', { exact: true }).click()
    await page
      .getByRole('dialog', { name: 'Chọn ngày · Ngày cần xem', exact: true })
      .getByRole('button', { name: 'Hôm nay', exact: true })
      .click()
    await expect(page.locator('.hour-grid span')).toHaveCount(12)
    await page.screenshot({
      path: info.outputPath('day-content.png'),
      fullPage: true,
      animations: 'disabled',
    })
    await button('Xem tử vi').click()
    await expect(page.locator('.animal-grid button')).toHaveCount(12)
    await page.getByRole('button', { name: /Tý Chuột/ }).click()
    await expect(page.locator('.zodiac-relations')).toContainText(
      'Tý · Thìn · Thân',
    )
    await page.locator('.v-select').filter({ hasText: 'Tra cứu theo' }).click()
    await page
      .getByRole('option', { name: 'Năm sinh âm lịch', exact: true })
      .click()
    const birth = page.getByLabel('Năm sinh âm lịch', { exact: true })
    await birth.fill('1984')
    await page.getByLabel('Năm muốn xem', { exact: true }).fill('2026')
    await expect(page.locator('.birth-profile')).toContainText('Hải Trung Kim')
    await expect(page.locator('.birth-profile')).toContainText('43')
    await expect(page.locator('.target-profile')).toContainText('Thiên Hà Thủy')
    await expect(page.locator('.target-profile')).toContainText('Lục xung')
    await expect(page.locator('.zodiac-cycle li').first()).toContainText('2032')
    await expect(page.locator('.reflection-grid article')).toHaveCount(4)
    await expect(page.getByText(/Chưa có dữ liệu có nguồn/)).toBeVisible()
    const source = page.locator('.annual-source-card a')
    await expect(source).toHaveAttribute(
      'href',
      /vietnamnet\.vn\/tu-vi-tuoi-ty-nam-binh-ngo-2026/,
    )
    await expect(source).toHaveAttribute('rel', 'noopener noreferrer')
    await expect(source).toHaveAttribute('referrerpolicy', 'no-referrer')
    await page.screenshot({
      path: info.outputPath('zodiac-content.png'),
      fullPage: true,
      animations: 'disabled',
    })
    await button('Menu tài khoản').click()
    await page.getByRole('switch', { name: 'Giao diện tối' }).click()
    await page.keyboard.press('Escape')
    await expect(page.locator('.v-application')).toHaveClass(/v-theme--night/)
    await page.screenshot({
      path: info.outputPath('zodiac-night.png'),
      fullPage: true,
      animations: 'disabled',
    })
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
    expect(
      await page.evaluate(() =>
        JSON.stringify([localStorage, sessionStorage, location.href]),
      ),
    ).not.toContain('1984')
    await page.getByLabel('Năm muốn xem', { exact: true }).fill('2099')
    await expect(page.locator('.annual-source-card')).toHaveCount(0)
    await expect(
      page.getByText('Lần kế tiếp nằm ngoài phạm vi năm 2099.'),
    ).toBeVisible()
    await page.getByLabel('Năm sinh âm lịch', { exact: true }).fill('2100')
    await expect(page.locator('.zodiac-result > [role=alert]')).toContainText(
      '1900',
    )
    await button('Xem ngày').click()
    await button('Xem tử vi').click()
    await page.locator('.v-select').filter({ hasText: 'Tra cứu theo' }).click()
    await page
      .getByRole('option', { name: 'Năm sinh âm lịch', exact: true })
      .click()
    await expect(birth).toHaveValue('')
  })
})
