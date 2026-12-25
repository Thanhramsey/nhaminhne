import { api } from '../account/store'
import { viDate } from '../calendar/dates'

export type Track = {
  id: string; title: string; url: string; info: string; tags: string
  kind: 'radio' | 'podcast' | 'ambient' | 'music' | 'sound' | 'story'
  collection?: 'kids' | 'chill'; category?: 'stories' | 'sleep' | 'animals' | 'vehicles'
  emoji?: string; text?: string; credit?: string; source?: string; license?: string; loop?: boolean
}
export const shows = [
  { title: 'VnExpress · Hôm nay', value: 'today', url: 'https://vnexpress.net/rss/podcast/vnexpress-hom-nay.rss' },
  { title: 'VnExpress · Giải mã', value: 'explain', url: 'https://vnexpress.net/rss/podcast/giai-ma.rss' },
  { title: 'VnExpress · Hộp đen', value: 'box', url: 'https://vnexpress.net/rss/podcast/hop-den.rss' },
  { title: 'Sống Sạch - Sành - Xanh', value: 'green', url: 'https://anchor.fm/s/11b5a0ca0/podcast/rss' },
  { title: 'Vietnam Innovators', value: 'innovators', url: 'https://anchor.fm/s/1029d909c/podcast/rss' },
  { title: 'Kho VOA · Tiếng Việt', value: 'vi' },
  { title: 'Kho VOA · Talk Shows', value: 'talk' },
  { title: 'Kho VOA · As It Is', value: 'en' },
  { title: 'LibriVox · Truyện cổ tích tiếng Anh', value: 'stories' },
]
export const regions = [
  { title: 'Việt Nam', value: 'VN' }, { title: 'Quốc tế', value: 'all' },
  { title: 'Mỹ', value: 'US' }, { title: 'Anh', value: 'GB' }, { title: 'Nhật Bản', value: 'JP' },
  { title: 'Hàn Quốc', value: 'KR' }, { title: 'Pháp', value: 'FR' }, { title: 'Úc', value: 'AU' },
]
export const normalize = (s: string) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replaceAll('đ', 'd')
export function publicStream(raw: string) {
  try {
    const u = new URL(raw)
    return u.protocol === 'https:' && !u.username && !u.password &&
      /^[\w.-]+\.[a-z]{2,}$/i.test(u.hostname) && !/\.(local|internal|localhost)$/i.test(u.hostname)
  } catch { return false }
}

type Station = {
  name: string; stationuuid: string; url_resolved: string; codec: string
  bitrate: number; countrycode: string; tags: string; hls: number
}
export async function stations(region: string, signal: AbortSignal): Promise<Track[]> {
  const query = new URLSearchParams({ hidebroken: 'true', order: 'clickcount', reverse: 'true', limit: '200' })
  if (region !== 'all') query.set('countrycode', region)
  const response = await fetch('https://de1.api.radio-browser.info/json/stations/search?' + query, {
    signal, credentials: 'omit', referrerPolicy: 'no-referrer', cache: 'no-store',
  })
  if (!response.ok) throw new Error()
  const data: Station[] = await response.json()
  const audio = new Audio()
  const seen = new Set<string>()
  const items: Track[] = []
  for (const s of data) {
    const url = s.url_resolved
    if (!s.name?.trim() || !s.stationuuid || !publicStream(url) || seen.has(url)) continue
    const hls = s.hls || /\.m3u8(\?|$)/i.test(url)
    if (hls ? !audio.canPlayType('application/vnd.apple.mpegurl') :
      !/^(MP3|AAC\+?|OGG|OPUS|FLAC)$/i.test(s.codec)) continue
    if (!hls && /^AAC/.test(s.codec) && !audio.canPlayType('audio/aac') && !audio.canPlayType('audio/mp4')) continue
    seen.add(url)
    items.push({ id: s.stationuuid, title: s.name.trim().slice(0, 100), url, kind: 'radio',
      info: [s.countrycode, hls ? 'HLS' : s.codec, s.bitrate ? s.bitrate + ' kbps' : ''].filter(Boolean).join(' · '),
      tags: (s.tags || '').slice(0, 300) })
  }
  return items
}
export async function episodes(show: string, signal: AbortSignal): Promise<Track[]> {
  const { data } = await api.get<(Pick<Track, 'id' | 'url' | 'title'> & { published?: string })[]>('/podcasts/' + show, { signal })
  const name = shows.find(s => s.value === show)!.title
  return data.map(item => ({ ...item, kind: 'podcast', info: item.published ? viDate(item.published) + ' · ' + name : name, tags: '' }))
}
