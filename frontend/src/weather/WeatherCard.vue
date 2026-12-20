<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted, watchEffect } from 'vue'
import { VBtn, VIcon, VSelect, VTextField } from 'vuetify/components'
import { mdiWeatherSunny, mdiWeatherNight, mdiWeatherPartlyCloudy, mdiWeatherCloudy, mdiWeatherFog, mdiWeatherRainy, mdiWeatherPouring, mdiWeatherLightningRainy, mdiWeatherSnowy, mdiMapMarkerOutline, mdiRefresh } from '@mdi/js'
import { viDate } from '../calendar/dates'
import { forecast, searchPlaces, type Place, type Forecast } from './api'
const defaultPlace: Place = { id: 1569684, label: 'Pleiku · Gia Lai', latitude: 13.98333, longitude: 108 }
const place = ref<Place>(defaultPlace)
const places = ref<Place[]>([defaultPlace])
const selectedId = ref<number | undefined>(defaultPlace.id)
const query = ref('')
const weather = ref<Forecast>()
const busy = ref(false)
const searching = ref(false)
const choosing = ref(false)
const locating = ref(false)
const usingLocation = ref(false)
const locationMessage = ref('')
const message = ref('')
const searchMessage = ref('')
let weatherRequest: AbortController | undefined
let searchRequest: AbortController | undefined
let unmounted = false
const clock = ref(Date.now())
const nextHours = computed(() => (weather.value?.hours ?? []).filter(h => Date.parse(h.end + ':00+07:00') > clock.value).slice(0,6))
const warning = computed(() => nextHours.value.find(h => h.chance != null && h.chance >= 60))
function interval(end: string) {
  const hour = Number(end.slice(11,13))
  return ((hour + 23) % 24) + '–' + (hour || 24) + 'h'
}
const emit = defineEmits<{ summary: [value:string] }>()
watchEffect(() => {
  const w = weather.value
  const rain = warning.value
  emit('summary', w ? [
    place.value.label, Math.round(w.temperature) + '°C', condition(w.code, w.isDay).label,
    rain ? 'Khả năng mưa ' + rain.chance + '% lúc ' + interval(rain.end) +
      (rain.end.slice(0,10) !== w.time.slice(0,10) && !rain.end.endsWith('T00:00') ? ' ngày mai' : '') : '',
  ].filter(Boolean).join(' · ') : '')
})
let refreshTimer: number
function refreshVisible() {
  clock.value = Date.now()
  if (!document.hidden && !locating.value && !busy.value && weather.value &&
      clock.value - Date.parse(weather.value.time + ':00+07:00') >= 30 * 60000) load()
}
function condition(code: number, day = true) {
  if (code === 0) return { label: day ? 'Trời quang' : 'Đêm quang', icon: day ? mdiWeatherSunny : mdiWeatherNight }
  if (code === 1 || code === 2) return { label: 'Ít mây', icon: mdiWeatherPartlyCloudy }
  if (code === 3) return { label: 'Nhiều mây', icon: mdiWeatherCloudy }
  if (code === 45 || code === 48) return { label: 'Sương mù', icon: mdiWeatherFog }
  if ([51, 53, 55, 56, 57].includes(code)) return { label: 'Mưa phùn', icon: mdiWeatherRainy }
  if ([61, 63, 65, 66, 67, 80, 81, 82].includes(code)) return { label: 'Có mưa', icon: mdiWeatherPouring }
  if ([71, 73, 75, 77, 85, 86].includes(code)) return { label: 'Có tuyết', icon: mdiWeatherSnowy }
  if ([95, 96, 99].includes(code)) return { label: 'Mưa dông', icon: mdiWeatherLightningRainy }
  return { label: 'Chưa rõ trạng thái', icon: mdiWeatherCloudy }
}
async function load() {
  if (!place.value || busy.value) return
  const current = new AbortController()
  weatherRequest?.abort()
  weatherRequest = current
  busy.value = true
  message.value = ''
  const timer = window.setTimeout(() => current.abort(), 12_000)
  try { weather.value = await forecast(place.value, current.signal); clock.value = Date.now() }
  catch (e) {
    if (unmounted) return
    weather.value = undefined
    message.value = e instanceof Error && e.message === 'rate-limit' ? 'Nguồn thời tiết đang giới hạn lượt xem. Thử lại sau nhé.' : 'Chưa tải được thời tiết. Kiểm tra mạng rồi thử lại.'
  } finally { clearTimeout(timer); busy.value = false }
}
async function search() {
  if (searching.value || query.value.trim().length < 2) return
  const current = new AbortController()
  searchRequest?.abort()
  searchRequest = current
  searching.value = true
  searchMessage.value = ''
  const timer = window.setTimeout(() => current.abort(), 12_000)
  try {
    places.value = await searchPlaces(query.value, current.signal)
    selectedId.value = undefined
    if (!places.value.length) searchMessage.value = 'Không tìm thấy địa điểm. Thử tên thành phố không dấu hoặc tên khác.'
  } catch { if (!unmounted) searchMessage.value = 'Chưa tìm được địa điểm. Thử lại sau nhé.' }
  finally { clearTimeout(timer); searching.value = false }
}
async function choose(id: number | null) {
  const next = places.value.find((p) => p.id === id)
  if (!next || busy.value) return
  place.value = next
  usingLocation.value = false
  locationMessage.value = ''
  weather.value = undefined
  choosing.value = false
  await load()
}
async function locate() {
  if (busy.value || locating.value) return
  locating.value = true
  locationMessage.value = ''
  try {
    if (!window.isSecureContext || !navigator.geolocation) throw new Error('unsupported')
    const position = await new Promise<GeolocationPosition>((resolve, reject) => navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: false, maximumAge: 15 * 60_000, timeout: 8000 }))
    if (unmounted) return
    const latitude = Math.round(position.coords.latitude * 100) / 100
    const longitude = Math.round(position.coords.longitude * 100) / 100
    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) throw new Error('unavailable')
    place.value = { id: 0, label: 'Gần vị trí hiện tại', latitude, longitude }
    usingLocation.value = true
    choosing.value = false
    weather.value = undefined
  } catch {
    if (unmounted) return
    // Keep only an explicitly selected city or the public Pleiku default as fallback.
    if (usingLocation.value) { place.value = defaultPlace; usingLocation.value = false; weather.value = undefined }
    locationMessage.value = `Không lấy được vị trí. Đang xem ${place.value.label}; bạn có thể đổi tỉnh/thành.`
  } finally { locating.value = false }
  if (!unmounted) await load()
}
onMounted(async () => {
  refreshTimer = window.setInterval(refreshVisible, 60000)
  document.addEventListener('visibilitychange', refreshVisible)
  await locate()
})
onUnmounted(() => { window.clearInterval(refreshTimer); document.removeEventListener('visibilitychange', refreshVisible); unmounted = true; weatherRequest?.abort(); searchRequest?.abort() })
</script>

<template>
  <section class="weather-card">
    <header class="weather-heading">
      <h2><v-icon :icon="mdiWeatherPartlyCloudy" /> Thời tiết</h2>
      <v-btn icon variant="text" size="small" :disabled="busy || locating" aria-label="Cập nhật thời tiết" title="Cập nhật thời tiết" @click="usingLocation ? locate() : load()"><v-icon :icon="mdiRefresh" size="18" /></v-btn>
      <v-btn variant="text" size="small" :disabled="busy || locating" @click="choosing = !choosing">{{ choosing ? 'Đóng' : 'Đổi nơi' }}</v-btn>
    </header>
    <div v-if="choosing" class="weather-picker">
      <p>Chọn tỉnh/thành để xem dự báo.</p>
      <v-btn variant="tonal" color="primary" :disabled="busy || locating" @click="locate">Dùng vị trí hiện tại</v-btn>
      <form @submit.prevent="search">
        <v-text-field v-model="query" label="Tên tỉnh/thành Việt Nam" placeholder="Ví dụ: Pleiku, Đà Nẵng" maxlength="100" variant="outlined" density="compact" hide-details :disabled="searching || busy" />
        <v-btn type="submit" variant="tonal" color="primary" :loading="searching" :disabled="query.trim().length < 2 || busy">Tìm</v-btn>
      </form>
      <v-select v-if="places.length" v-model="selectedId" label="Chọn địa điểm" :items="places" item-title="label" item-value="id" variant="outlined" density="compact" hide-details :disabled="searching || busy" @update:model-value="choose" />
      <p v-if="searchMessage" role="status">{{ searchMessage }}</p>
      <small>Chỉ gửi địa điểm hoặc tọa độ gần đúng tới Open-Meteo để lấy dự báo; không lưu vị trí tự động.</small>
      <small>Địa danh: <a href="https://www.geonames.org/" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">GeoNames</a></small>
    </div>
    <p v-if="place" class="weather-place"><v-icon :icon="mdiMapMarkerOutline" size="16" /> {{ place.label }}</p>
    <p v-if="locating" role="status">Đang lấy vị trí hiện tại…</p>
    <p v-if="locationMessage" role="status">{{ locationMessage }}</p>
    <p v-if="busy" role="status">Đang tải thời tiết…</p>
    <div v-else-if="weather" class="weather-content">
      <div class="weather-current">
        <v-icon :icon="condition(weather.code, weather.isDay).icon" size="46" />
        <strong>{{ Math.round(weather.temperature) }}°<small>C</small></strong>
        <div><b>{{ condition(weather.code, weather.isDay).label }}</b><span>Cảm giác {{ Math.round(weather.feels) }}°C</span></div>
      </div>
      <div class="weather-metrics"><span>Độ ẩm <b>{{ Math.round(weather.humidity) }}%</b></span><span>Gió <b>{{ Math.round(weather.wind) }} km/h</b></span></div>
      <div v-if="!locating && nextHours.length" class="rain-window">
        <strong v-if="warning" role="status">☔ Có thể mưa {{ interval(warning.end) }}{{ warning.end.slice(0,10) !== weather.time.slice(0,10) && !warning.end.endsWith('T00:00') ? ' ngày mai' : '' }} · {{ warning.chance }}%</strong>
        <b v-else>Khả năng mưa theo giờ</b>
        <div class="rain-hours">
          <span v-for="hour in nextHours" :key="hour.end">
            {{ interval(hour.end) }}<b :class="{ wet: (hour.chance ?? 0) >= 60 }">{{ hour.chance == null ? '—' : hour.chance + '%' }}</b>
          </span>
        </div>
      </div>
      <div class="weather-days">
        <div v-for="(day, i) in weather.days" :key="day.date">
          <span>{{ i === 0 ? 'Hôm nay' : viDate(day.date).slice(0, 5) }}</span>
          <v-icon :icon="condition(day.code).icon" size="24" :aria-label="condition(day.code).label" role="img" />
          <b>{{ Math.round(day.min) }}–{{ Math.round(day.max) }}°C</b>
          <small>Mưa {{ day.rain === null ? '—' : day.rain + '%' }}</small>
        </div>
      </div>
      <small class="weather-updated">Dữ liệu {{ weather.time.slice(11, 16) }} · {{ viDate(weather.time.slice(0, 10)) }} · Giờ Việt Nam</small>
    </div>
    <p v-if="message" role="status">{{ message }} <v-btn variant="text" size="small" :disabled="busy" @click="load"><v-icon :icon="mdiRefresh" size="16" /> Thử lại</v-btn></p>
    <footer class="weather-source"><a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">Nguồn: Open-Meteo</a><a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">CC BY 4.0</a><small>Dự báo tham khảo</small></footer>
  </section>
</template>

<style scoped>
.weather-card { margin-top: 20px; padding: 20px; }
.weather-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.weather-heading h2 { display: flex; align-items: center; gap: 8px; font-size: 17px; margin: 0; }
.weather-heading h2 { margin-right: auto; }
.weather-heading .v-btn { min-width: 44px; min-height: 44px; }
.weather-heading .v-icon { color: var(--accent); }
.weather-picker { display: grid; gap: 12px; margin: 12px 0; }
.weather-picker form { display: flex; align-items: flex-start; gap: 8px; }
.weather-picker .v-text-field { min-width: 0; }
.weather-picker small, .weather-source, .weather-updated { font-size: 11px; color: var(--muted); }
.weather-card p { margin: 10px 0; font-size: 13px; color: var(--muted); }
.weather-place { display: flex; align-items: center; gap: 4px; }
.weather-current { display: flex; align-items: center; gap: 12px; margin: 12px 0; }
.weather-current > .v-icon { color: #d49a31; }
.weather-current > strong { font-size: 42px; line-height: 1.2; white-space: nowrap; letter-spacing: -1px; }
.weather-current > strong small { font-size: 20px; }
.weather-current > div { display: grid; gap: 4px; font-size: 13px; }
.weather-current span { color: var(--muted); font-size: 12px; }
.weather-metrics { display: flex; flex-wrap: wrap; gap: 10px 24px; color: var(--muted); font-size: 12px; }
.weather-metrics b { color: var(--ink); }
.rain-window { margin-top: 12px; font-size: 13px; }
.rain-window strong, .wet { color: var(--accent); }
.rain-hours { display: grid; grid-template-columns: repeat(auto-fit, minmax(68px,1fr)); gap: 5px; margin-top: 8px; }
.rain-hours span { text-align: center; font-size: 11px; background: var(--soft); padding: 6px 0; border-radius: 7px; }
.rain-hours b { display: block; font-size: 13px; }
.weather-days { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin: 16px 0 10px; }
.weather-days > div { display: grid; justify-items: center; gap: 6px; padding: 10px 4px; border-radius: 10px; background: var(--shade); font-size: 12px; }
.weather-days .v-icon { color: var(--accent); }
.weather-days small { font-size: 11px; color: var(--muted); }
.weather-source { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; border-top: 1px solid var(--line); padding-top: 12px; margin-top: 12px; }
.weather-source a { color: var(--accent); }
@media (max-width: 959px) { .weather-card { order: 1; padding: 14px; margin: 0; } .weather-heading h2 { font-size: 15px; } }
</style>
