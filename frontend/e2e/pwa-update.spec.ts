import { test, expect } from '@playwright/test'
import { createServer } from 'node:http'
import { readFileSync } from 'node:fs'
import { resolve, extname, sep } from 'node:path'
import { once } from 'node:events'
test('PWA đổi phiên bản • giữ form khi hoãn và chỉ tải lại sau xác nhận', async ({
  page,
}) => {
  test.setTimeout(60000)
  const root = resolve('dist')
  let version = 1
  const server = createServer((req, res) => {
    const url = new URL(req.url ?? '/', 'http://127.0.0.1')
    if (
      url.pathname.startsWith('/api/') ||
      url.pathname.startsWith('/sanctum/')
    ) {
      res.writeHead(url.pathname === '/api/v1/health' ? 200 : 401, {
        'Content-Type': 'application/json',
        'Cache-Control': 'no-store',
      })
      res.end(
        JSON.stringify(
          url.pathname === '/api/v1/health'
            ? { status: 'ok' }
            : { message: 'Guest' },
        ),
      )
      return
    }
    const path = resolve(
      root,
      '.' +
        decodeURIComponent(url.pathname === '/' ? '/index.html' : url.pathname),
    )
    if (!path.startsWith(root + sep)) {
      res.writeHead(403)
      res.end()
      return
    }
    try {
      const types: Record<string, string> = {
        '.js': 'application/javascript',
        '.css': 'text/css',
        '.html': 'text/html',
        '.json': 'application/json',
        '.webmanifest': 'application/manifest+json',
        '.woff': 'font/woff',
        '.woff2': 'font/woff2',
        '.png': 'image/png',
        '.svg': 'image/svg+xml',
      }
      const content = readFileSync(path)
      res.writeHead(200, {
        'Content-Type': types[extname(path)] ?? 'application/octet-stream',
        'Cache-Control': 'no-store',
      })
      res.end(
        url.pathname === '/sw.js'
          ? Buffer.concat([
              content,
              Buffer.from('\n// test release ' + version),
            ])
          : content,
      )
    } catch {
      res.writeHead(404)
      res.end()
    }
  })
  server.listen(0, '127.0.0.1')
  await once(server, 'listening')
  const address = server.address()
  if (!address || typeof address === 'string') throw Error('No test port')
  try {
    await page.goto('http://127.0.0.1:' + address.port)
    await page.evaluate(async () => {
      await navigator.serviceWorker.ready
    })
    await page.reload()
    await page.getByLabel('Tên đăng nhập', { exact: true }).fill('draft_user')
    version = 2
    await page.evaluate(async () => {
      await (await navigator.serviceWorker.getRegistration())!.update()
    })
    const update = page.getByRole('button', { name: 'Cập nhật', exact: true })
    await expect(update).toBeVisible()
    await page.getByRole('button', { name: 'Để sau', exact: true }).click()
    await expect(page.getByLabel('Tên đăng nhập', { exact: true })).toHaveValue(
      'draft_user',
    )
    version = 3
    await page.evaluate(async () => {
      await (await navigator.serviceWorker.getRegistration())!.update()
    })
    await expect(update).toBeVisible()
    page.once('dialog', (d) => d.dismiss())
    await update.click()
    await expect(page.getByLabel('Tên đăng nhập', { exact: true })).toHaveValue(
      'draft_user',
    )
    page.once('dialog', (d) => d.accept())
    await Promise.all([page.waitForEvent('load'), update.click()])
    await expect(page.getByLabel('Tên đăng nhập', { exact: true })).toHaveValue(
      '',
    )
  } finally {
    server.close()
    await once(server, 'close')
  }
})
