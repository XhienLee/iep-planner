import { createApp } from 'vue'
import '@fontsource-variable/atkinson-hyperlegible-next'
import './styles/main.css'
import App from './App.vue'
import { router, pageLoaders } from './router.js'
import { setUnauthorizedHandler } from './lib/api.js'
import { session } from './lib/session.js'
import { startOfflineSync } from './lib/offline.js'
import { registerServiceWorker, watchInstallPrompt } from './lib/install.js'

setUnauthorizedHandler(() => {
  session.teacher = null
  if (router.currentRoute.value.name !== 'signin') {
    router.push({ name: 'signin', query: { next: router.currentRoute.value.fullPath, ended: '1' } })
  }
})

startOfflineSync()
watchInstallPrompt()
// Only the built app gets a service worker; in development it would keep old files.
if (import.meta.env.PROD) registerServiceWorker([...pageLoaders, () => fetch('/api/catalog')])

createApp(App).use(router).mount('#app')
