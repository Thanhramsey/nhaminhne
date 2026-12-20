import { computed, onScopeDispose, ref, shallowRef, watch } from 'vue'
import { publicStream, type Track } from './library'
import { soundscape, sounds } from './ambient'

export function usePlayer(userId: number) {
  const key = 'nhaminh.listen.' + userId
  const temporary = ref(false)
  const favorites = ref<Track[]>([])
  const recent = ref<Track[]>([])
  const positions: Record<string, number> = {}
  const volume = ref(70)
  const mix = ref<number[]>(sounds.map((_, i) => i === 0 ? 75 : 0))
  const current = shallowRef<Track>()
  const playing = ref(false)
  const waiting = ref(false)
  const error = ref('')
  const duration = ref(0)
  const elapsed = ref(0)
  const minutes = ref(0)
  const remaining = ref(0)
  let timeout = 0, interval = 0, retry = 0, stall = 0, attempts = 0
  let audio: HTMLAudioElement | undefined
  const lineup = shallowRef<Track[]>([])
  let localUrl = ''
  const supported = typeof navigator.mediaSession?.setActionHandler === 'function'
  const savedTrack = (t: Track) => t?.kind === 'radio' && typeof t.title === 'string' &&
    typeof t.id === 'string' && typeof t.info === 'string' && publicStream(t.url)
  try {
    const prefs = JSON.parse(localStorage.getItem(key) || '{}')
    favorites.value = (prefs.favorites || []).filter(savedTrack)
    recent.value = (prefs.recent || []).filter(savedTrack)
    for (const [id, time] of Object.entries(prefs.positions ?? {}))
      if (/^[a-f0-9]{64}$/.test(id) && typeof time === 'number' && time > 0) positions[id] = time
    if (Number.isFinite(prefs.volume)) volume.value = Math.max(0, Math.min(100, prefs.volume))
  } catch { temporary.value = true }
  function persist() {
    try {
      localStorage.setItem(key, JSON.stringify({ favorites: favorites.value, recent: recent.value,
        positions, volume: volume.value }))
    } catch { temporary.value = true }
  }
  function star(t: Track) {
    favorites.value = favorites.value.some(f => f.id === t.id)
      ? favorites.value.filter(f => f.id !== t.id) : [t, ...favorites.value]
    persist()
  }
  watch(volume, v => { if (audio) audio.volume = v / 100; persist() })
  function remember() {
    const t = current.value
    if (!audio || t?.kind !== 'podcast' || !audio.currentTime) return
    if (audio.ended || audio.currentTime + 3 >= audio.duration) delete positions[t.id]
    else positions[t.id] = Math.floor(audio.currentTime)
    persist()
  }
  function release() {
    remember()
    clearTimeout(retry)
    clearTimeout(stall)
    const old = audio
    audio = undefined
    if (old) {
      old.pause()
      old.removeAttribute('src')
      old.load()
    }
    if (localUrl) URL.revokeObjectURL(localUrl)
    localUrl = ''
    playing.value = waiting.value = false
    duration.value = elapsed.value = 0
    error.value = ''
  }
  function timer(m: number) {
    clearTimeout(timeout)
    clearInterval(interval)
    minutes.value = m
    remaining.value = m
    if (!m) return
    const end = Date.now() + m * 60000
    function tick() {
      remaining.value = Math.max(0, Math.ceil((end - Date.now()) / 60000))
      if (!remaining.value) { pause(); timer(0) }
    }
    interval = window.setInterval(tick, 15000)
    timeout = window.setTimeout(tick, m * 60000)
  }
  function pause() {
    clearTimeout(stall)
    clearTimeout(retry)
    playing.value = waiting.value = false
    audio?.pause()
    remember()
    if (current.value?.kind === 'radio') {
      // Drop a live connection immediately, including pending reconnect attempts.
      release()
    }
  }
  function stop() {
    release()
    current.value = undefined
    lineup.value = []
    timer(0)
    if (supported) {
      navigator.mediaSession.metadata = null
      for (const action of ['play', 'pause', 'previoustrack', 'nexttrack'] as const)
        try { navigator.mediaSession.setActionHandler(action, null) } catch { /* unsupported */ }
    }
  }
  function start(t: Track, list: Track[], reconnect = false) {
    release()
    if (!reconnect) attempts = 0
    current.value = t
    lineup.value = list.slice()
    const a = new Audio()
    audio = a
    a.volume = volume.value / 100
    a.loop = t.kind === 'ambient'
    const live = t.kind === 'radio'
    let failed = false
    function fail() {
      if (audio !== a || failed || (!playing.value && !waiting.value)) return
      failed = true
      clearTimeout(stall)
      a.pause()
      playing.value = false
      if (live && attempts < 2) {
        waiting.value = true
        retry = window.setTimeout(() => {
          if (a === audio && waiting.value) start(t, lineup.value, true)
        }, ++attempts * 2000)
      } else {
        waiting.value = false
        error.value = live ? 'Kênh chưa phát được. Thử lại hoặc đổi kênh.' : 'Chưa phát được. Nhấn phát để thử lại.'
      }
    }
    function buffer() {
      if (audio !== a || failed) return
      waiting.value = true
      clearTimeout(stall)
      stall = window.setTimeout(fail, 16000)
    }
    a.onwaiting = buffer
    a.onerror = fail
    if (live) a.onended = fail
    a.onplaying = () => {
      if (audio !== a || failed) return
      clearTimeout(stall)
      playing.value = true
      waiting.value = false
      if (live) {
        recent.value = [t, ...recent.value.filter(r => r.id !== t.id)].slice(0, 12)
        persist()
      }
    }
    a.onpause = () => {
      if (audio !== a || failed) return
      playing.value = waiting.value = false
      clearTimeout(stall)
      remember()
    }
    if (t.kind === 'podcast') {
      a.onloadedmetadata = () => {
        if (audio !== a) return
        if (Number.isFinite(a.duration)) duration.value = a.duration
        if (positions[t.id] && positions[t.id] < a.duration - 3) a.currentTime = positions[t.id]
      }
      a.ontimeupdate = () => {
        if (audio !== a) return
        elapsed.value = Math.floor(a.currentTime)
        if (Math.abs(elapsed.value - (positions[t.id] || 0)) >= 10) remember()
      }
      a.onended = () => { if (audio === a) { playing.value = false; remember() } }
    }
    if (supported) {
      if (typeof MediaMetadata !== 'undefined')
        navigator.mediaSession.metadata = new MediaMetadata({ title: t.title, artist: t.info })
      const actions = { play: resume, pause, nexttrack: () => skip(1), previoustrack: () => skip(-1) }
      for (const [name, handler] of Object.entries(actions)) {
        try { navigator.mediaSession.setActionHandler(name as MediaSessionAction, handler) } catch { /* optional */ }
      }
    }
    buffer()
    a.src = a.loop ? (localUrl = soundscape(mix.value)) : t.url
    void a.play().catch(fail)
  }
  function resume() {
    if (!current.value) return
    if (current.value.kind === 'radio' || error.value || !audio) return start(current.value, lineup.value)
    const a = audio
    void a.play().catch(() => { if (a === audio) error.value = 'Nhấn phát để thử lại.' })
  }
  function toggle() {
    if (playing.value || waiting.value) pause()
    else resume()
  }
  const multiple = computed(() => lineup.value.length > 1)
  function skip(delta: number) {
    const list = lineup.value
    if (list.length < 2) return
    const index = list.findIndex(t => t.id === current.value?.id)
    start(list[(index + delta + list.length) % list.length], list)
  }
  function playMix() {
    const title = sounds.filter((_, i) => mix.value[i]).join(' + ')
    if (!title) return
    start({ title, info: 'Âm thanh thư giãn', id: 'mix', kind: 'ambient', tags: '', url: '' }, [])
  }
  function seek(v: number) {
    if (audio && duration.value) audio.currentTime = v
  }
  window.addEventListener('pagehide', remember)
  onScopeDispose(() => { window.removeEventListener('pagehide', remember); stop() })
  return { favorites, recent, star, temporary, volume, current, playing, waiting, error, duration, elapsed,
    minutes, remaining, timer, toggle, start, skip, multiple, stop, seek, mix, playMix }
}
