import { Resvg } from '@resvg/resvg-js'
export function receiptImage() {
  const lines = [
    'HOA DON DEMO',
    'CUA HANG DEMO',
    'Trung ga 2 qua 30.000',
    'Thit heo 0,5 kg 65.000',
    'TONG 95.000',
  ]
  const svg =
    '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="680"><rect width="100%" height="100%" fill="white"/>' +
    lines
      .map(
        (line, i) =>
          '<text x="70" y="' +
          (90 + i * 110) +
          '" font-family="Arial" font-size="48" fill="black">' +
          line +
          '</text>',
      )
      .join('') +
    '</svg>'
  return new Resvg(svg, {
    font: { fontFiles: ['C:/Windows/Fonts/arial.ttf'], loadSystemFonts: false },
  })
    .render()
    .asPng()
}
