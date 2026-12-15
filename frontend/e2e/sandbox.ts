import { expect, type Page } from '@playwright/test'
import { spawn, execFileSync } from 'node:child_process'
import { randomBytes } from 'node:crypto'
import {
  mkdtempSync,
  mkdirSync,
  writeFileSync,
  unlinkSync,
  rmdirSync,
  rmSync,
} from 'node:fs'
import { tmpdir } from 'node:os'
import { resolve, join, dirname } from 'node:path'
import { once } from 'node:events'
import { createServer } from 'node:net'

export async function withSandbox(
  page: Page,
  run: (password: (key: string) => string) => Promise<void>,
) {
  const cwd = resolve('../backend')
  const folder = mkdtempSync(join(tmpdir(), 'nhaminh-e2e-'))
  const file = join(folder, 'test.sqlite')
  writeFileSync(file, '', { flag: 'wx' })
  const storageRoot = resolve(folder, 'storage')
  if (dirname(storageRoot) !== resolve(folder))
    throw Error('Unsafe sandbox storage path')
  mkdirSync(join(storageRoot, 'framework', 'views'), { recursive: true })
  mkdirSync(join(storageRoot, 'framework', 'cache', 'data'), {
    recursive: true,
  })
  const router = join(folder, 'router.php')
  writeFileSync(
    router,
    "<?php\n$_SERVER['LARAVEL_STORAGE_PATH']=getenv('LARAVEL_STORAGE_PATH');\nrequire getenv('E2E_PUBLIC_INDEX');\n",
    { flag: 'wx' },
  )
  const env = {
    ...process.env,
    APP_ENV: 'local',
    LARAVEL_STORAGE_PATH: storageRoot,
    E2E_PUBLIC_INDEX: join(cwd, 'public', 'index.php'),
    APP_DEBUG: 'false',
    APP_CONFIG_CACHE: join(folder, 'config.php'),
    DB_CONNECTION: 'sqlite',
    DB_URL: '',
    DB_DATABASE: file,
    CACHE_STORE: 'array',
    SESSION_DRIVER: 'database',
    APP_KEY: 'base64:' + randomBytes(32).toString('base64'),
    LOG_CHANNEL: 'null',
  }
  const portProbe = createServer()
  portProbe.listen(0, '127.0.0.1')
  await once(portProbe, 'listening')
  const address = portProbe.address()
  if (!address || typeof address === 'string') throw Error('Không có cổng')
  const host = '127.0.0.1:' + address.port
  portProbe.close()
  await once(portProbe, 'close')
  const options = { cwd, env, windowsHide: true }
  const seed = execFileSync(
    'php',
    ['artisan', 'migrate', '--seed', '--no-interaction'],
    options,
  ).toString()
  function password(key: string) {
    const pair = seed
      .split('\n')
      .find((line) => line.includes(key + '@example.test'))
    if (!pair) throw Error('Thiếu tài khoản giả')
    return pair.trim().split(/\s+/)[1]
  }
  const server = spawn('php', ['-S', host, router], {
    ...options,
    stdio: 'ignore',
  })
  try {
    await expect
      .poll(async () =>
        fetch('http://' + host + '/api/v1/health')
          .then((r) => r.status)
          .catch(() => 0),
      )
      .toBe(200)
    await page.route(/\/(api|sanctum)\//, async (route) => {
      const u = new URL(route.request().url())
      u.host = host
      await route.fulfill({ response: await route.fetch({ url: u.href }) })
    })
    await run(password)
  } finally {
    await page.unrouteAll({ behavior: 'wait' }).catch(() => {})
    const exit = once(server, 'exit')
    if (server.kill()) await exit
    unlinkSync(file)
    unlinkSync(router)
    if (dirname(resolve(storageRoot)) !== resolve(folder))
      throw Error('Unsafe sandbox cleanup')
    rmSync(storageRoot, { recursive: true, force: true })
    rmdirSync(folder)
  }
}
