import { Resvg } from '@resvg/resvg-js'
import { mdiHomeHeart } from '@mdi/js'
import { mkdirSync, writeFileSync } from 'node:fs'
mkdirSync('public', { recursive: true })
for (const size of [180, 192, 512]) {
  const svg =
    '<svg xmlns="http://www.w3.org/2000/svg" width="' +
    size +
    '" height="' +
    size +
    '" viewBox="-5 -5 34 34"><rect x="-5" y="-5" width="34" height="34" fill="#167c68"/><path fill="white" d="' +
    mdiHomeHeart +
    '"/></svg>'
  writeFileSync('public/icon-' + size + '.png', new Resvg(svg).render().asPng())
}
// Android uses the alpha mask for the small notification/status-bar badge.
const badge = '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="-2 -2 28 28"><path fill="white" d="' + mdiHomeHeart + '"/></svg>'
writeFileSync('public/notification-badge.png', new Resvg(badge).render().asPng())
