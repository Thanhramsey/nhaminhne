import { test, expect, chromium } from '@playwright/test'
const manifestId = 'http://127.0.0.1:4173/'
test('PWA mở ngoại tuyến chỉ có giao diện', async ({ page, context }, info) => {
  await page.goto(manifestId)
  const cdp = await context.newCDPSession(page)
  await page.evaluate(async () => {
    await navigator.serviceWorker.ready
  })
  expect((await cdp.send('Page.getAppManifest')).errors).toEqual([])

  await page.reload()
  await page.evaluate(async () => {
    await fetch('/api/v1/health')
    await fetch('/sanctum/csrf-cookie')
  })
  const urls = await page.evaluate(async () =>
    Promise.all(
      (await caches.keys()).map(async (k) =>
        (await (await caches.open(k)).keys()).map((r) => r.url),
      ),
    ),
  )
  expect(urls.flat().length).toBeGreaterThan(2)
  expect(urls.flat().some((url) => /\/(api|sanctum)\//.test(url))).toBe(false)
  await context.setOffline(true)
  expect((await page.reload())?.fromServiceWorker()).toBe(true)
  await expect(page.getByText(/Đang ngoại tuyến/)).toBeVisible()
  await expect(
    page.getByRole('button', { name: 'Menu tài khoản' }),
  ).toHaveCount(0)
  await page.screenshot({ path: info.outputPath('offline.png') })
})
test('Kiểm tra khả năng cài PWA và cài, gỡ trên desktop', async ({}, info) => {
  const mobile = info.project.name === 'mobile'
  const temp = await chromium.launchPersistentContext('', { channel: 'chrome' })
  try {
    const p = temp.pages()[0]
    if (mobile) await p.setViewportSize({ width: 360, height: 800 })
    await p.goto(manifestId)
    const cdp = await temp.newCDPSession(p)
    expect(
      (await cdp.send('Page.getInstallabilityErrors')).installabilityErrors,
    ).toEqual([])
    if (mobile) return
    await cdp.send('PWA.install', {
      manifestId,
      installUrlOrBundleUrl: manifestId,
    })
    try {
      await cdp.send('PWA.getOsAppState', { manifestId })
    } finally {
      await cdp.send('PWA.uninstall', { manifestId })
    }
  } finally {
    await temp.close()
  }
})
