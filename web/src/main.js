import { createApp } from 'vue'
import '@fontsource-variable/atkinson-hyperlegible-next'
import './styles/main.css'
import App from './App.vue'
import { router } from './router.js'
import { setUnauthorizedHandler } from './lib/api.js'
import { session } from './lib/session.js'

setUnauthorizedHandler(() => {
  session.teacher = null
  if (router.currentRoute.value.name !== 'signin') {
    router.push({ name: 'signin', query: { next: router.currentRoute.value.fullPath, ended: '1' } })
  }
})

createApp(App).use(router).mount('#app')
