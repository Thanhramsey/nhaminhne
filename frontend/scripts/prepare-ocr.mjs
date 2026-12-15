import { mkdirSync, copyFileSync } from 'node:fs'
const dest = 'public/ocr'
mkdirSync(dest, { recursive: true })
copyFileSync(
  'node_modules/tesseract.js/dist/worker.min.js',
  dest + '/worker.min.js',
)
for (const variant of ['lstm', 'simd-lstm', 'relaxedsimd-lstm']) {
  for (const ext of ['wasm', 'wasm.js']) {
    const name = 'tesseract-core-' + variant + '.' + ext
    copyFileSync('node_modules/tesseract.js-core/' + name, dest + '/' + name)
  }
}
for (const lang of ['vie', 'eng'])
  copyFileSync(
    'node_modules/@tesseract.js-data/' +
      lang +
      '/4.0.0_best_int/' +
      lang +
      '.traineddata.gz',
    dest + '/' + lang + '.traineddata.gz',
  )
copyFileSync(
  'node_modules/tesseract.js/LICENSE.md',
  dest + '/LICENSE-tesseract.txt',
)
copyFileSync(
  'node_modules/tesseract.js-core/LICENSE',
  dest + '/LICENSE-core.txt',
)
