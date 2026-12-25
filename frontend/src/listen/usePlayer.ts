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
  const natureEnabled = ref(false), natureVolume = ref(35), natureError = ref('')
  let nature: AudioContext | undefined, natureGain: GainNode | undefined
  const chill = () => current.value?.kind === 'music' && current.value.collection === 'chill'
  function releaseNature() {
    const old = nature
    nature = undefined
    natureGain = undefined
    if (old) void old.close().catch(() => {})
  }
  function playNature() {
    if (!natureEnabled.value || !chill() || !mix.value.some(Boolean)) return
    if (nature) return
    natureError.value = ''
    let context: AudioContext
    try { context = new AudioContext() }
    catch { natureError.value = 'Máy chưa hỗ trợ phối tiếng thiên nhiên cùng nhạc.'; return }
    nature = context
    const gain = context.createGain()
    natureGain = gain
    gain.gain.value = natureVolume.value / 100
    gain.connect(context.destination)
    // Resume during the tap; decode only our locally generated WAV, never remote music.
    const ready = context.resume()
    const url = soundscape(mix.value)
    void Promise.all([ready, fetch(url).then(r => r.arrayBuffer()).then(bytes => context.decodeAudioData(bytes))])
      .then(([, buffer]) => {
        if (nature !== context) return
        const source = context.createBufferSource()
        source.buffer = buffer
        source.loop = true
        source.connect(gain)
        source.start()
      }).catch(() => {
        if (nature !== context) return
        natureError.value = 'Chưa phát được tiếng thiên nhiên. Nhấn Áp dụng để thử lại.'
        releaseNature()
      }).finally(() => URL.revokeObjectURL(url))
  }
  function setNature(enabled: boolean) {
    natureEnabled.value = enabled
    natureError.value = ''
    releaseNature()
    if (enabled && (playing.value || waiting.value)) playNature()
  }
  watch(natureVolume, value => { if (natureGain) natureGain.gain.value = value / 100 })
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
  let narration: SpeechSynthesisUtterance | undefined
  let speechParts: string[] = [], speechIndex = 0, speechGeneration = 0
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
  watch(volume, v => { if (audio) audio.volume = v / 100; if (narration) narration.volume = v / 100; persist() })
  function cancelNarration() {
    speechGeneration++
    clearTimeout(stall)
    if (narration) { narration = undefined; window.speechSynthesis.cancel() }
  }
  function narrate(t: Track) {
    if (!('speechSynthesis' in window)) {
      error.value = 'Thiết bị chưa hỗ trợ đọc truyện. Bạn vẫn có thể mở nội dung để đọc cho bé.'
      return
    }
    const voice = speechSynthesis.getVoices().find(v => /^vi(?:[-_]|$)/i.test(v.lang))
    if (!voice) {
      error.value = 'Chưa tìm thấy giọng Tiếng Việt. Thử nhấn Phát lại; nếu vẫn chưa có, kiểm tra giọng Tiếng Việt trong cài đặt giọng nói của máy.'
      return
    }
    error.value = ''
    const generation = ++speechGeneration
    waiting.value = true
    const next = () => {
      if (generation !== speechGeneration || current.value?.id !== t.id) return
      if (speechIndex >= speechParts.length) { narration = undefined; playing.value = waiting.value = false; speechIndex = 0; return }
      const part = new SpeechSynthesisUtterance(speechParts[speechIndex])
      narration = part
      part.voice = voice; part.lang = 'vi-VN'; part.rate = .88; part.volume = volume.value / 100
      part.onstart = () => { if (generation === speechGeneration) { clearTimeout(stall); playing.value = true; waiting.value = false } }
      part.onend = () => { if (generation === speechGeneration) { speechIndex++; next() } }
      part.onerror = () => {
        if (generation !== speechGeneration) return
        clearTimeout(stall)
        narration = undefined
        playing.value = waiting.value = false
        error.value = 'Giọng đọc chưa phát được. Nhấn Phát để thử lại hoặc mở nội dung truyện.'
      }
      clearTimeout(stall)
      stall = window.setTimeout(() => {
        if (generation !== speechGeneration) return
        cancelNarration()
        playing.value = waiting.value = false
        error.value = 'Giọng đọc chưa phản hồi. Kiểm tra giọng Tiếng Việt của máy hoặc thử lại.'
      }, 12000)
      speechSynthesis.speak(part)
    }
    next()
  }
  function remember() {
    const t = current.value
    if (!audio || t?.kind !== 'podcast' || !audio.currentTime) return
    if (audio.ended || audio.currentTime + 3 >= audio.duration) delete positions[t.id]
    else positions[t.id] = Math.floor(audio.currentTime)
    persist()
  }
  function release() {
    releaseNature()
    cancelNarration()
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
    releaseNature()
    if (current.value?.kind === 'story') {
      cancelNarration()
      playing.value = waiting.value = false
      return
    }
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
    natureEnabled.value = false
    natureError.value = ''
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
    if (!chill()) { natureEnabled.value = false; natureError.value = '' }
    lineup.value = list.slice()
    if (t.kind === 'story') {
      speechParts = (t.text || '').match(/[^.!?…\n]+[.!?…]?/g)?.map(s => s.trim()).filter(Boolean) ?? []
      speechIndex = 0
      updateMedia(t)
      narrate(t)
      return
    }
    const a = new Audio()
    audio = a
    a.volume = volume.value / 100
    a.loop = t.kind === 'ambient' || !!t.loop
    a.preload = 'none'
    const live = t.kind === 'radio'
    let failed = false
    function fail() {
      if (audio !== a || failed || (!playing.value && !waiting.value)) return
      failed = true
      clearTimeout(stall)
      a.pause()
      releaseNature()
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
      releaseNature()
      playing.value = waiting.value = false
      clearTimeout(stall)
      remember()
    }
    if (!live && t.kind !== 'ambient') {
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
      a.onended = () => { if (audio === a) { releaseNature(); playing.value = false; remember() } }
    }
    updateMedia(t)
    buffer()
    a.src = t.kind === 'ambient' ? (localUrl = soundscape(mix.value)) : t.url
    void a.play().catch(fail)
    playNature()
  }
  function updateMedia(t: Track) {
    if (supported) {
      if (typeof MediaMetadata !== 'undefined')
        navigator.mediaSession.metadata = new MediaMetadata({ title: t.title, artist: t.info })
      const actions = { play: resume, pause, nexttrack: () => skip(1), previoustrack: () => skip(-1) }
      for (const [name, handler] of Object.entries(actions)) {
        try { navigator.mediaSession.setActionHandler(name as MediaSessionAction, handler) } catch { /* optional */ }
      }
    }
  }
  function resume() {
    if (!current.value) return
    if (current.value.kind === 'story') return narrate(current.value)
    if (current.value.kind === 'radio' || error.value || !audio) return start(current.value, lineup.value)
    const a = audio
    void a.play().catch(() => { if (a === audio) { releaseNature(); error.value = 'Nhấn phát để thử lại.' } })
    playNature()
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
    if (chill()) { setNature(true); return }
    start({ title, info: 'Âm thanh thư giãn', id: 'mix', kind: 'ambient', tags: '', url: '' }, [])
  }
  function seek(v: number) {
    if (audio && duration.value) audio.currentTime = v
  }
  window.addEventListener('pagehide', remember)
  onScopeDispose(() => { window.removeEventListener('pagehide', remember); stop() })
  return { favorites, recent, star, temporary, volume, current, playing, waiting, error, duration, elapsed,
    minutes, remaining, timer, toggle, start, skip, multiple, stop, seek, mix, playMix,
    natureEnabled, natureVolume, natureError, setNature }
}
