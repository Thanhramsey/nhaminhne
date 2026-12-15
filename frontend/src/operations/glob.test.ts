import { test, expect } from 'vitest'
import { createRequire } from 'node:module'
import { mkdtempSync, mkdirSync, writeFileSync, rmSync } from 'node:fs'
import { join } from 'node:path'
import { tmpdir } from 'node:os'
test('Workbox glob giữ loại trừ khi đường dẫn có dấu ngoặc', () => {
  const require = createRequire(import.meta.url)
  const workboxRequire = createRequire(require.resolve('workbox-build'))
  const { globSync } = workboxRequire('glob') as {
    globSync: (pattern: string, options: Record<string, unknown>) => string[]
  }
  const base = mkdtempSync(join(tmpdir(), 'nhaminh-glob-'))
  const root = join(base, '{family}')
  mkdirSync(root)
  writeFileSync(join(root, 'visible.js'), 'demo')
  writeFileSync(join(root, 'private.env'), 'FAKE SECRET')
  try {
    const files = globSync('**/*', {
      cwd: root,
      root,
      ignore: ['**/*.env', '/private.env'],
    })
    expect(files).toContain('visible.js')
    expect(files).not.toContain('private.env')
  } finally {
    rmSync(base, { recursive: true })
  }
})
