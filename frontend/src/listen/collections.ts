import type { Track } from './library'
import extraMusic from './chillCatalog.json'

const music = (id: string, title: string, file: string, info: string, emoji: string, isrc: string): Track => ({
  id, title, info, emoji, kind: 'music', collection: 'chill', tags: 'nhạc không lời chill thư giãn ' + (/piano/i.test(info) ? 'piano' : /harp/i.test(info) ? 'strings' : 'ambient'),
  url: 'https://incompetech.com/music/royalty-free/mp3-royaltyfree/' + encodeURIComponent(file),
  source: 'https://incompetech.com/music/royalty-free/index.html?isrc=' + isrc,
  credit: 'Kevin MacLeod · incompetech.com', license: 'CC BY 4.0', loop: true,
})
export const chillTracks: Track[] = [
  music('chill-dream', 'Dream Culture', 'Dream Culture.mp3', 'Piano, nhịp nhẹ · 3:34 · Phát lặp', '🌙', 'USUAN1300046'),
  music('chill-meditation', 'Meditation Impromptu 01', 'Meditation Impromptu 01.mp3', 'Piano chậm · 3:33 · Phát lặp', '🎹', 'USUAN1100163'),
  music('chill-manatees', 'Music for Manatees', 'Music for Manatees.mp3', 'Ambient êm dịu · 17:36 · Phát lặp', '🌊', 'USUAN1400009'),
  music('chill-harp', 'Evening Fall (Harp)', 'Evening Fall - Harp.mp3', 'Đàn harp · 2:25 · Phát lặp', '🍃', 'USUAN1100236'),
  ...extraMusic.map((t): Track => ({
    ...music('chill-' + t.isrc, t.title, t.filename, t.instruments + ' · ' + t.length.replace(/^00:/, '') + ' · Phát lặp',
      t.group === 'piano' ? '🎹' : t.group === 'strings' ? '🎸' : t.group === 'jazz' ? '☕' : '🌌', t.isrc),
    tags: 'nhạc không lời chill thư giãn ' + t.group,
  })),
]
const effect = (id: string, title: string, emoji: string, category: 'animals' | 'vehicles', credit: string, source: string): Track => ({
  id: 'kids-' + id, title, emoji, category, credit, source, license: 'CC0',
  info: 'Bản thu thực tế · Chạm để nghe', kind: 'sound', collection: 'kids', tags: title,
  url: '/listen/kids/' + id + '.mp3',
})
export const kidsTracks: Track[] = [
  ...[chillTracks[1], chillTracks[2], ...chillTracks.filter(t => ['Friday Morning', 'Meditation Impromptu 02', 'Meditation Impromptu 03', 'Mana Two - Part 1', 'Mana Two - Part 2', 'Canon in D for Two Harps'].includes(t.title))].map((t, i): Track => ({ ...t, id: 'kids-sleep-' + i, emoji: '💤', collection: 'kids', category: 'sleep', info: 'Không lời · ' + t.info })),
  effect('cat', 'Mèo kêu', '🐱', 'animals', 'qubodup / tuberatanka', 'https://freesound.org/people/qubodup/sounds/813113/'),
  effect('dog', 'Chó sủa', '🐶', 'animals', 'kwahmah_02', 'https://freesound.org/people/kwahmah_02/sounds/277058/'),
  effect('cow', 'Bò kêu', '🐮', 'animals', 'manofham', 'https://freesound.org/people/manofham/sounds/698969/'),
  { ...effect('birds', 'Chim hót', '🐦', 'animals', 'kvgarlic / Porrumentzio · Blanket', 'https://freesound.org/people/kvgarlic/sounds/156826/'), url: new URL('./sounds/birds.mp3', import.meta.url).href },
  effect('duck', 'Vịt kêu', '🦆', 'animals', 'gibarroule', 'https://freesound.org/people/gibarroule/sounds/365133/'),
  effect('horse', 'Ngựa hí', '🐴', 'animals', 'felix.blume', 'https://freesound.org/people/felix.blume/sounds/385947/'),
  effect('sheep', 'Cừu kêu', '🐑', 'animals', 'Yuval', 'https://freesound.org/people/Yuval/sounds/210511/'),
  effect('rooster', 'Gà trống gáy', '🐓', 'animals', 'BenjaminNelan', 'https://freesound.org/people/BenjaminNelan/sounds/435508/'),
  effect('pig', 'Heo kêu', '🐷', 'animals', 'qubodup / josepharaoh99', 'https://freesound.org/people/qubodup/sounds/442907/'),
  effect('elephant', 'Voi kêu', '🐘', 'animals', 'ikbenraar', 'https://freesound.org/people/ikbenraar/sounds/819668/'),
  effect('car', 'Ô tô khởi động', '🚗', 'vehicles', 'Grasopt', 'https://freesound.org/people/Grasopt/sounds/479351/'),
  effect('bicycle', 'Chuông xe đạp', '🚲', 'vehicles', 'nikiforov5000', 'https://freesound.org/people/nikiforov5000/sounds/330956/'),
  effect('train', 'Tàu hỏa đi qua', '🚂', 'vehicles', 'indieground', 'https://freesound.org/people/indieground/sounds/395932/'),
]
