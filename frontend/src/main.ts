import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { createRouter, createWebHistory, RouterView } from 'vue-router'
import { createVuetify } from 'vuetify'
import { aliases, mdi } from 'vuetify/iconsets/mdi-svg'
import {
  VApp,
  VIcon,
  VBtn,
  VTextField,
  VSelect,
  VAlert,
} from 'vuetify/components'
import * as directives from 'vuetify/directives'
import { vi } from 'vuetify/locale'
import 'vuetify/styles'
import '@fontsource/be-vietnam-pro/400.css'
import '@fontsource/be-vietnam-pro/600.css'
import '@fontsource/be-vietnam-pro/700.css'
import './theme.css'
import AppEntry from './AppEntry.vue'
const router = createRouter({
  history: createWebHistory(),
  routes: [{ path: '/', component: AppEntry }],
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    const destination = new URLSearchParams(to.hash.slice(1))
    const previous = new URLSearchParams(from.hash.slice(1))
    if (destination.get('screen') !== previous.get('screen') || destination.get('module') !== previous.get('module'))
      return { top: 0, left: 0 }
    return false
  },
})
const vuetify = createVuetify({
  defaults: {
    VSelect: { variant: 'outlined', hideDetails: 'auto', color: 'primary' },
  },
  components: { VApp, VIcon, VBtn, VTextField, VSelect, VAlert },
  directives,
  locale: { locale: 'vi', messages: { vi } },
  icons: { defaultSet: 'mdi', aliases, sets: { mdi } },
  theme: {
    defaultTheme:
      localStorage.getItem('nhaminh.theme') === 'night' ? 'night' : 'home',
    themes: {
      night: {
        dark: true,
        colors: {
          background: '#101c24',
          surface: '#192a35',
          primary: '#7adcc5',
          'on-background': '#e2eee9',
          'on-surface': '#e2eee9',
          'on-primary': '#082d24',
          error: '#ff9999',
        },
      },
      home: {
        dark: false,
        colors: {
          background: '#f3f6f8',
          surface: '#ffffff',
          'on-surface': '#183648',
          primary: '#167C68',
          'on-background': '#183648',
        },
      },
    },
  },
})
createApp(RouterView).use(createPinia()).use(router).use(vuetify).mount('#app')
