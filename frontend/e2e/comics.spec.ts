import { expect, test } from '@playwright/test'
import { withSandbox } from './sandbox'

const volumes = [
  { slug: 'black-jack-1', title: 'Tập 1', pages: 100, version: 'v1' },
  { slug: 'black-jack-2', title: 'Tập 2', pages: 100, version: 'v2' },
  { slug: 'black-jack-10', title: 'Tập 10', pages: 100, version: 'v3' },
]
const series = [
  { slug: 'black-jack', title: 'Black Jack', volumes },
  {
    slug: 'doraemon',
    title: 'Doraemon',
    volumes: [{ slug: 'doraemon-1', title: 'Tập 1', pages: 80, version: 'd1' }],
  },
]

test('tìm, lọc và sắp tập; cài đặt đọc dùng được trên màn hình nhỏ', async ({ page }, info) => {
  test.setTimeout(120_000)

  await withSandbox(page, async (password) => {
    await page.goto('http://127.0.0.1:4173/')
    await page.getByLabel('Tên đăng nhập').fill('demo_a')
    await page.getByRole('textbox', { name: 'Mật khẩu' }).fill(password('a'))
    await page.getByRole('button', { name: 'Đăng nhập' }).click()
    await expect(page.getByRole('button', { name: 'Menu tài khoản' })).toBeVisible()

    await page.route(/\/api\/v1\/comics(?:\/.*)?$/, async (route) => {
      const request = route.request()
      const path = new URL(request.url()).pathname
      if (path === '/api/v1/comics' && request.method() === 'GET') {
        return route.fulfill({
          json: {
            series,
            progress: [
              { series: 'black-jack', volume: 'black-jack-2', page: 45 },
              { series: 'black-jack', volume: 'black-jack-10', page: 100 },
            ],
          },
        })
      }
      if (path === '/api/v1/comics/black-jack/black-jack-2') {
        return route.fulfill({
          json: {
            series_title: 'Black Jack',
            title: 'Tập 2',
            direction: 'ltr',
            version: 'v2',
            pages: [[600, 900], [600, 900]],
            page: 1,
          },
        })
      }
      if (path.endsWith('/progress') && request.method() === 'PUT') {
        return route.fulfill({ status: 204 })
      }
      if (path.includes('/pages/')) {
        return route.fulfill({
          contentType: 'image/svg+xml',
          body: '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="900"><rect width="100%" height="100%" fill="#ddd"/></svg>',
        })
      }
      return route.fallback()
    })

    await page.getByRole('button', { name: 'Tiện ích', exact: true }).click()
    await page.getByRole('button', { name: /Đọc truyện/ }).click()
    await page.getByRole('tab', { name: 'Truyện tranh' }).click()

    const seriesCards = page.locator('.comic-series-card')
    await expect(seriesCards).toHaveCount(2)
    await expect(page.locator('.comic-volume')).toHaveCount(0)
    const seriesSearch = page.getByRole('textbox', { name: 'Tìm tên truyện' })
    await seriesSearch.fill('Doraemon')
    await expect(seriesCards).toHaveCount(1)
    await expect(seriesCards.first()).toContainText('Doraemon')
    await seriesSearch.fill('')
    await seriesCards.filter({ hasText: 'Black Jack' }).click()
    await expect(page.getByRole('heading', { name: 'Black Jack' })).toBeVisible()

    const cards = page.locator('.comic-volume')
    await expect(cards).toHaveCount(3)
    const search = page.getByRole('textbox', { name: 'Tìm tập' })
    await search.fill('Tập 2')
    await expect(cards).toHaveCount(1)
    await expect(cards.first()).toContainText('Tập 2')
    await search.fill('')

    const filters = page.locator('.comic-filters .v-select')
    await filters.nth(0).click()
    await page.getByRole('option', { name: 'Đang đọc', exact: true }).click()
    await expect(cards).toHaveCount(1)
    await expect(cards.first()).toContainText('Tập 2')
    await filters.nth(0).click()
    await page.getByRole('option', { name: 'Mọi trạng thái', exact: true }).click()
    await filters.nth(1).click()
    await page.getByRole('option', { name: 'Tập giảm dần', exact: true }).click()
    await expect(cards.locator('strong')).toHaveText(['Tập 10', 'Tập 2', 'Tập 1'])

    await cards.filter({ hasText: 'Tập 2' }).click()
    await page.getByRole('button', { name: 'Cài đặt đọc' }).click()
    const settings = page.locator('.comic-settings')
    await expect(settings).toBeVisible()
    const bounds = await settings.boundingBox()
    if (!bounds) throw Error('Không lấy được kích thước bảng cài đặt')
    expect(bounds.y).toBeGreaterThan(0)
    if (info.project.name === 'mobile') {
      const height = await page.evaluate(() => innerHeight)
      expect(bounds.y).toBeGreaterThan(height / 4)
      expect(bounds.y + bounds.height).toBeLessThanOrEqual(height - 50)
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy()
    await page.getByRole('button', { name: 'Xong', exact: true }).click()
    await expect(settings).toHaveCount(0)

    await page.locator('.stage').click({ position: { x: 180, y: 240 } })
    await expect(page.getByRole('button', { name: 'Cài đặt đọc' })).toBeVisible()
    await page.getByRole('button', { name: 'Cài đặt đọc' }).click()
    await expect(settings).toBeVisible()
    await page.getByRole('button', { name: 'Về tủ truyện' }).click()
    await expect(cards).toHaveCount(3)
    await page.getByRole('button', { name: 'Danh sách bộ truyện' }).click()
    await expect(seriesCards).toHaveCount(2)
  })
})
