import { computed, ref, watch, onScopeDispose } from 'vue'
import { useTheme } from 'vuetify'
import { useAccount } from './store'

export const palettes = [
  { key: 'jade', name: 'Xanh ngọc', primary: '#167c68', light: '#7adcc5', soft: '#e6f3ef', deep: '#164e43', rail: '#123949', railEnd: '#102431' },
  { key: 'blue', name: 'Xanh dương', primary: '#2563ab', light: '#96c6ff', soft: '#e9f1fc', deep: '#163c68', rail: '#153653', railEnd: '#102234' },
  { key: 'purple', name: 'Tím', primary: '#7351a8', light: '#d0b4ff', soft: '#f0eafa', deep: '#42305f', rail: '#342b4a', railEnd: '#221b33' },
  { key: 'rose', name: 'Hồng', primary: '#b43f72', light: '#ffb1d1', soft: '#fbeaf1', deep: '#6b2945', rail: '#492c3d', railEnd: '#301d29' },
  { key: 'orange', name: 'Cam', primary: '#ad511b', light: '#ffbd8c', soft: '#fcf0e5', deep: '#653514', rail: '#483325', railEnd: '#30251d' },
  { key: 'brown', name: 'Nâu', primary: '#80583d', light: '#e7c3a3', soft: '#f3ece5', deep: '#4e3728', rail: '#3e322b', railEnd: '#29221d' },
] as const
export type ColorKey = typeof palettes[number]['key']
export const previewColor = ref<ColorKey | null>(null)
export function paletteFor(key?: string | null) { return palettes.find(p => p.key === key) ?? palettes[0] }

export function useAppearance() {
  const account = useAccount()
  const theme = useTheme()
  watch(() => account.profile?.user.id, () => { previewColor.value = null }, { immediate: true })
  const palette = computed(() => paletteFor(account.profile ? previewColor.value ?? account.profile.user.color_theme : 'jade'))
  watch(palette, value => {
    const home = theme.themes.value.home, night = theme.themes.value.night
    home.colors.primary = value.primary
    home.colors['on-primary'] = '#ffffff'
    night.colors.primary = value.light
    night.colors['on-primary'] = '#18212b'
  }, { immediate: true })
  onScopeDispose(() => { previewColor.value = null })
  const tokens = computed(() => ({
    '--accent': theme.current.value.dark ? palette.value.light : palette.value.primary,
    '--soft': theme.current.value.dark ? palette.value.deep : palette.value.soft,
    '--account-soft': theme.current.value.dark ? palette.value.deep : palette.value.soft,
    '--brand-solid': palette.value.primary, '--brand-deep': palette.value.deep,
    '--brand-light': palette.value.light,
    '--rail-start': palette.value.rail, '--rail-end': palette.value.railEnd,
  }))
  // Teleported Vuetify overlays also inherit the account palette from the document.
  watch(tokens, values => {
    for (const [key, value] of Object.entries(values)) document.documentElement.style.setProperty(key, value)
  }, { immediate: true })
  return tokens
}
