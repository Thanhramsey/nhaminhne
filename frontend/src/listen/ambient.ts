const recordings = [
  ['birds', 'Chim hót'], ['wind', 'Gió thổi'], ['leaves', 'Lá xào xạc'], ['storm', 'Mưa giông'],
  ['stream', 'Suối rừng'], ['boat', 'Trên thuyền'], ['underwater', 'Dưới nước'], ['brown-noise', 'Nhiễu nâu'],
]
export const sounds = ['Mưa rơi', 'Sóng biển', 'Suối chảy', 'Lửa trại', 'Nhiễu trắng', ...recordings.map(r => r[1])]
const files = import.meta.glob<string>('./sounds/*.mp3', { eager: true, import: 'default', query: '?url' })
const samples = new Map<number, Float32Array>()
export async function prepareSounds() {
  if (samples.size === recordings.length) return []
  const decoder = new OfflineAudioContext(1, 1, 22050)
  const missing: number[] = []
  for (const [i, [key]] of recordings.entries()) {
    const index = i + 5
    if (samples.has(index)) continue
    try {
      const response = await fetch(files['./sounds/' + key + '.mp3'])
      if (!response.ok) throw new Error()
      const decoded = await decoder.decodeAudioData(await response.arrayBuffer())
      samples.set(index, decoded.getChannelData(0))
    } catch { missing.push(index) }
  }
  return missing
}
// Generate one looping mono WAV locally so the same media controls work for all tabs.
export function soundscape(levels: number[]) {
  const rate = 22050
  const n = rate * 18
  const buffer = new ArrayBuffer(44 + 2 * n)
  const head = new DataView(buffer)
  function text(at: number, value: string) {
    for (let i = 0; i < value.length; i++) head.setUint8(at + i, value.charCodeAt(i))
  }
  text(0, 'RIFF')
  head.setUint32(4, buffer.byteLength - 8, true)
  text(8, 'WAVEfmt ')
  head.setUint32(16, 16, true)
  head.setUint16(20, 1, true)
  head.setUint16(22, 1, true)
  head.setUint32(24, rate, true)
  head.setUint32(28, rate * 2, true)
  head.setUint16(32, 2, true)
  head.setUint16(34, 16, true)
  text(36, 'data')
  head.setUint32(40, n * 2, true)
  let low = 0, mid = 0, crack = 0, drop = 0, freq = 0, phase = 0
  const [rain, sea, brook, fire, white] = levels.map(v => v / 100)
  const tracks = [...samples].filter(([index]) => levels[index] > 0)
    .map(([index, data]) => ({ data, gain: levels[index] / 100 }))
  for (let i = 0; i < n; i++) {
    const noise = 2 * Math.random() - 1
    low += .027 * (noise - low)
    mid += .26 * (noise - mid)
    if (Math.random() < .00055) crack = Math.random()
    if (Math.random() < .003) {
      drop = Math.random() * .12
      freq = .15 + Math.random() * .46
    }
    phase += freq
    crack *= .988
    drop *= .994
    const swell = .5 + .34 * Math.sin(i * 4 * Math.PI / n) + .16 * Math.sin(i * 6 * Math.PI / n)
    let sample = rain * (mid + .12 * noise + .34 * drop * Math.sin(phase))
      + sea * (low * 2.8 + mid * .55) * swell
      + brook * (mid * .6 + drop * Math.sin(phase) * 2)
      + fire * (low + noise * crack) + white * noise * .48
    for (const track of tracks) sample += track.data[i % track.data.length] * track.gain * 2
    head.setInt16(44 + 2 * i, Math.min(i / 256, (n - i) / 256, 1) * Math.tanh(sample * .63) * 30000, true)
  }
  return URL.createObjectURL(new Blob([buffer], { type: 'audio/wav' }))
}
