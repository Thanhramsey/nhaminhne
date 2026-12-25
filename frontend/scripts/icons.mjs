import { Resvg } from '@resvg/resvg-js'
import { readFileSync, mkdirSync, writeFileSync } from 'node:fs'
mkdirSync('public', { recursive: true })
const master = readFileSync(new URL('../public/brand-v2.svg', import.meta.url), 'utf8')
const raster = (svg, size) => new Resvg(svg, { fitTo: { mode: 'width', value: size } }).render().asPng()
for (const size of [32, 48, 180, 192, 512]) {
  const svg = size === 180 ? master.replace('<defs>', '<rect width="1024" height="1024" fill="#167c68"/><defs>') : master
  writeFileSync(`public/brand-v2-${size}.png`, raster(svg, size))
}
// Full-bleed background; the mark fits within the maskable icon safe area.
const content = master.replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '')
const maskable = `<svg xmlns="http://www.w3.org/2000/svg" width="1024" height="1024" viewBox="0 0 1024 1024"><rect width="1024" height="1024" fill="#167c68"/><g transform="translate(102.4 102.4) scale(.8)">${content}</g></svg>`
writeFileSync('public/brand-v2-maskable-512.png', raster(maskable, 512))
// Android status-bar badges use the alpha silhouette, never a colored square.
const badge = '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96"><path fill="white" d="M8 43L43 14Q48 10 53 14L88 43 81 52 75 47V76Q75 82 69 82H27Q21 82 21 76V47L15 52ZM48 70L62 57C72 47 56 37 48 48C40 37 24 47 34 57Z" fill-rule="evenodd"/></svg>'
writeFileSync('public/brand-v2-badge.png', raster(badge, 96))
const png = raster(master, 48)
const ico = Buffer.alloc(22)
ico.writeUInt16LE(1, 2); ico.writeUInt16LE(1, 4); ico[6] = 48; ico[7] = 48
ico.writeUInt16LE(1, 10); ico.writeUInt16LE(32, 12); ico.writeUInt32LE(png.length, 14); ico.writeUInt32LE(22, 18)
writeFileSync('public/favicon-v2.ico', Buffer.concat([ico, png]))
