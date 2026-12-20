// Open-Meteo free non-commercial API; attribution is shown by WeatherCard.
export type Place = { id: number; label: string; latitude: number; longitude: number }
export type Forecast = {
  time: string
  temperature: number
  feels: number
  humidity: number
  wind: number
  code: number
  isDay: boolean
  hours: { end: string; chance: number | null }[]
  days: { date: string; min: number; max: number; rain: number | null; code: number }[]
}
const cache = new Map<string, { value: Forecast; at: number }>()
const finite = (value: unknown): value is number => typeof value === 'number' && Number.isFinite(value)
export function validPlace(value: unknown): value is Place {
  if (!value || typeof value !== 'object') return false
  const p = value as Place
  return Number.isInteger(p.id) && typeof p.label === 'string' && p.label.length <= 180 && finite(p.latitude) && Math.abs(p.latitude) <= 90 && finite(p.longitude) && Math.abs(p.longitude) <= 180
}
async function json(url: URL, signal: AbortSignal) {
  const response = await fetch(url, { signal, credentials: 'omit', referrerPolicy: 'no-referrer', cache: 'no-store', headers: { Accept: 'application/json' } })
  if (!response.ok) throw new Error(response.status === 429 ? 'rate-limit' : 'weather-unavailable')
  return await response.json()
}
export async function searchPlaces(name: string, signal: AbortSignal): Promise<Place[]> {
  const url = new URL('https://geocoding-api.open-meteo.com/v1/search')
  url.search = new URLSearchParams({ name: name.trim().slice(0, 100), count: '8', language: 'vi', countryCode: 'VN', format: 'json' }).toString()
  const data = await json(url, signal)
  return (Array.isArray(data.results) ? data.results : []).map((p: { id: number; name: string; admin1?: string; latitude: number; longitude: number }) => ({ id: p.id, label: [...new Set([p.name, p.admin1].filter(Boolean))].join(' · '), latitude: p.latitude, longitude: p.longitude })).filter(validPlace)
}
export async function forecast(place: Place, signal: AbortSignal): Promise<Forecast> {
  const key = `${place.latitude},${place.longitude}`
  const cached = cache.get(key)
  if (cached && Date.now() - cached.at < 15 * 60_000) return cached.value
  const url = new URL('https://api.open-meteo.com/v1/forecast')
  url.search = new URLSearchParams({ latitude: String(place.latitude), longitude: String(place.longitude), timezone: 'Asia/Ho_Chi_Minh', forecast_days: '3', hourly: 'precipitation_probability', temperature_unit: 'celsius', wind_speed_unit: 'kmh', current: 'temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m,is_day', daily: 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max' }).toString()
  const data = await json(url, signal)
  const c = data.current
  const d = data.daily
  if (!c || !d || ![c.temperature_2m, c.relative_humidity_2m, c.apparent_temperature, c.weather_code, c.wind_speed_10m, c.is_day].every(finite) || !/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(c.time) || !Array.isArray(d.time) || d.time.length !== 3) throw new Error('weather-unavailable')
  const days = d.time.map((date: string, i: number) => {
    const min = d.temperature_2m_min?.[i], max = d.temperature_2m_max?.[i], code = d.weather_code?.[i], rain = d.precipitation_probability_max?.[i]
    if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || ![min, max, code].every(finite)) throw new Error('weather-unavailable')
    return { date, min, max, code, rain: finite(rain) ? rain : null }
  })
  const hours = Array.isArray(data.hourly?.time) ? data.hourly.time.map((end: string, i: number) => {
    const chance = data.hourly.precipitation_probability?.[i]
    return { end, chance: finite(chance) && chance >= 0 && chance <= 100 ? chance : null }
  }) : []
  const value: Forecast = { hours, time: c.time, temperature: c.temperature_2m, feels: c.apparent_temperature, humidity: c.relative_humidity_2m, wind: c.wind_speed_10m, code: c.weather_code, isDay: c.is_day === 1, days }
  if (cache.size >= 10) cache.delete(cache.keys().next().value!)
  cache.set(key, { value, at: Date.now() })
  return value
}
