/** Panel rectangle as fractions of the page. */
export type Panel = { x: number; y: number; w: number; h: number }

export const wholePage: Panel = { x: 0, y: 0, w: 1, h: 1 }

type Box = [number, number, number, number]

// Recursive cut along white gutters: rows top to bottom, then columns in reading order.
// Panel borders keep white areas inside a panel from looking like gutters.
export function findPanels(dark: Uint8Array, width: number, height: number, rtl: boolean): Panel[] {
  const at = (x: number, y: number) => dark[y * width + x]
  const rowInk = (y: number, x0: number, x1: number) => {
    let n = 0
    for (let x = x0; x < x1; x++) n += at(x, y)
    return n
  }
  const columnInk = (x: number, y0: number, y1: number) => {
    let n = 0
    for (let y = y0; y < y1; y++) n += at(x, y)
    return n
  }
  function trim([x0, y0, x1, y1]: Box): Box {
    while (y0 < y1 && rowInk(y0, x0, x1) < 2) y0++
    while (y1 > y0 && rowInk(y1 - 1, x0, x1) < 2) y1--
    while (x0 < x1 && columnInk(x0, y0, y1) < 2) x0++
    while (x1 > x0 && columnInk(x1 - 1, y0, y1) < 2) x1--
    return [x0, y0, x1, y1]
  }
  // Pieces of a range separated by runs of (almost) blank lines.
  function split(from: number, to: number, length: number, ink: (line: number) => number) {
    const pieces: [number, number][] = []
    const limit = Math.floor(length * 0.015)
    let start = from
    let blank = 0
    for (let line = from; line < to; line++) {
      if (ink(line) <= limit) blank++
      else {
        if (blank >= 3) {
          pieces.push([start, line - blank])
          start = line
        }
        blank = 0
      }
    }
    pieces.push([start, to])
    return pieces
  }
  const found: Box[] = []
  function cut(box: Box, depth: number) {
    const [x0, y0, x1, y1] = trim(box)
    // Headers, page numbers and credit lines are too small to be panels.
    if (x1 - x0 < width * 0.12 || y1 - y0 < height * 0.07) return
    if (depth < 6) {
      const rows = split(y0, y1, x1 - x0, (y) => rowInk(y, x0, x1))
      if (rows.length > 1) return rows.forEach(([a, b]) => cut([x0, a, x1, b], depth + 1))
      const columns = split(x0, x1, y1 - y0, (x) => columnInk(x, y0, y1))
      if (columns.length > 1) {
        if (rtl) columns.reverse()
        return columns.forEach(([a, b]) => cut([a, y0, b, y1], depth + 1))
      }
    }
    found.push([x0, y0, x1, y1])
  }
  cut([0, 0, width, height], 0)

  // Show the whole page for covers, splash art and layouts that could not be separated.
  const [cx0, cy0, cx1, cy1] = trim([0, 0, width, height])
  const covered = found.reduce((sum, [x0, y0, x1, y1]) => sum + (x1 - x0) * (y1 - y0), 0)
  if (found.length < 3 || covered < (cx1 - cx0) * (cy1 - cy0) * 0.7) return [wholePage]
  return found.map(([x0, y0, x1, y1]) => ({ x: x0 / width, y: y0 / height, w: (x1 - x0) / width, h: (y1 - y0) / height }))
}

export function detectPanels(image: HTMLImageElement, rtl: boolean): Panel[] {
  // Landscape pages are notices or spreads, read as a whole.
  if (!image.naturalWidth || image.naturalWidth > image.naturalHeight) return [wholePage]
  const width = 500
  const height = Math.round((image.naturalHeight * width) / image.naturalWidth)
  const canvas = document.createElement('canvas')
  canvas.width = width
  canvas.height = height
  const context = canvas.getContext('2d', { willReadFrequently: true })
  if (!context) return [wholePage]
  context.drawImage(image, 0, 0, width, height)
  const pixels = context.getImageData(0, 0, width, height).data
  const dark = new Uint8Array(width * height)
  for (let i = 0; i < dark.length; i++) dark[i] = pixels[i * 4 + 1] < 160 ? 1 : 0
  return findPanels(dark, width, height, rtl)
}
