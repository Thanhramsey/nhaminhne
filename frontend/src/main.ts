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
import Home from './Home.vue'
const router = createRouter({
  history: createWebHistory(),
  routes: [{ path: '/', component: Home }],
})
const vuetify = createVuetify({
  components: { VApp, VIcon, VBtn, VTextField, VSelect, VAlert },
  directives,
  locale: { locale: 'vi', messages: { vi } },
  icons: { defaultSet: 'mdi', aliases, sets: { mdi } },
  theme: {
    defaultTheme: 'home',
    themes: {
      home: {
        dark: false,
        colors: {
          background: '#FFF8ED',
          primary: '#167C68',
          'on-background': '#164E43',
        },
      },
    },
  },
})
createApp(RouterView).use(createPinia()).use(router).use(vuetify).mount('#app')
