import { test, expect } from '@playwright/test'
import { withSandbox } from './sandbox'
test('Menu theo nhóm • đúng không gian, mở thẳng phân hệ và thu gọn', async ({
  page,
}, info) => {
  test.setTimeout(90000)
  await withSandbox(page, async (password) => {
    const button = (name: string) =>
      page.getByRole('button', { name, exact: true })
    await page.goto('http://127.0.0.1:4173/')
    await page.getByLabel('Email', { exact: true }).fill('a@example.test')
    await page.getByLabel('Mật khẩu', { exact: true }).fill(password('a'))
    await button('Đăng nhập').click()
    await expect(button('Menu tài khoản')).toBeVisible()
    const nav = page.getByRole('navigation', { name: 'Điều hướng chính' })
    if (info.project.name === 'mobile') {
      await expect(nav.getByRole('button')).toHaveCount(5)
      await expect(
        nav.getByRole('button', { name: 'Cá nhân', exact: true }),
      ).toBeVisible()
      await button('Tiện ích').click()
      await expect(page.locator('.utility-hub')).toBeVisible()
    } else {
      await expect(
        nav.getByRole('group', { name: 'Tài chính', exact: true }),
      ).toBeVisible()
      await expect(
        nav.getByRole('button', { name: 'Bé nhà mình', exact: true }),
      ).toBeVisible()
      await nav
        .getByRole('button', { name: 'Thu gọn nhóm Tài chính', exact: true })
        .click()
      await expect(
        nav.getByRole('button', { name: 'Sổ nợ riêng', exact: true }),
      ).toBeHidden()
      await nav
        .getByRole('button', { name: 'Mở nhóm Tài chính', exact: true })
        .click()
      await nav
        .getByRole('button', { name: 'Khoản định kỳ', exact: true })
        .click()
      await expect(page.locator('.tool-picker .v-select')).toContainText(
        'Khoản định kỳ',
      )
      await expect(
        nav.getByRole('button', { name: 'Khoản định kỳ', exact: true }),
      ).toHaveAttribute('aria-current', 'page')
      await page.locator('.switcher summary').click()
      await page.getByRole('button', { name: /Hộ gia đình · Nhà Mây/ }).click()
      await expect(page.locator('.switcher summary')).toContainText('Nhà Mây')
      await expect(
        nav.getByRole('button', { name: 'Sổ nợ riêng', exact: true }),
      ).toHaveCount(0)
      await expect(
        nav.getByRole('button', { name: 'Bé nhà mình', exact: true }),
      ).toHaveCount(0)
      await nav.getByRole('button', { name: 'Xe cộ', exact: true }).click()
      await expect(page.locator('.tool-picker .v-select')).toContainText(
        'Xe cộ',
      )
      await expect(
        nav.getByRole('button', { name: 'Xe cộ', exact: true }),
      ).toHaveAttribute('aria-current', 'page')
      await page.locator('.tool-picker .v-select').click()
      await page
        .getByRole('option', { name: 'Đồ đạc & bảo hành', exact: true })
        .click()
      await expect(
        nav.getByRole('button', { name: 'Đồ đạc & bảo hành', exact: true }),
      ).toHaveAttribute('aria-current', 'page')
      await page.screenshot({
        path: info.outputPath('sidebar-household.png'),
        fullPage: true,
      })
      await page.getByLabel('Thu gọn menu', { exact: true }).click()
      await expect(
        nav.getByRole('button', { name: 'Xe cộ', exact: true }),
      ).toBeVisible()
      await page.screenshot({
        path: info.outputPath('sidebar-compact.png'),
        fullPage: true,
      })
      await page.getByLabel('Mở rộng menu', { exact: true }).click()
      await page.locator('.switcher summary').click()
      await page.getByRole('button', { name: /Đại gia đình ·/ }).click()
      await expect(page.locator('.switcher summary')).toContainText(
        'Đại gia đình',
      )
      await expect(
        nav.getByRole('group', { name: 'Tài chính', exact: true }),
      ).toHaveCount(0)
      await nav.getByRole('button', { name: 'Gia phả', exact: true }).click()
      await expect(page.locator('.tool-picker .v-select')).toContainText(
        'Gia phả',
      )
      await page.screenshot({
        path: info.outputPath('sidebar-family.png'),
        fullPage: true,
      })
    }
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true)
  })
})
