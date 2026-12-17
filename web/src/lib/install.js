import { reactive } from 'vue'

export const install = reactive({
  canInstall: false,
  installed: false,
})

let promptEvent = null

export function watchInstallPrompt() {
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault()
    promptEvent = event
    install.canInstall = true
  })
  window.addEventListener('appinstalled', () => {
    promptEvent = null
    install.canInstall = false
    install.installed = true
  })
}

export async function promptInstall() {
  if (!promptEvent) return false
  promptEvent.prompt()
  const { outcome } = await promptEvent.userChoice
  promptEvent = null
  install.canInstall = false
  return outcome === 'accepted'
}

export function registerServiceWorker(preload = []) {
  if (!('serviceWorker' in navigator)) return
  window.addEventListener('load', async () => {
    try {
      await navigator.serviceWorker.register('/sw.js')
      await navigator.serviceWorker.ready
      await Promise.allSettled(preload.map((load) => load()))
    } catch {
    }
  })
}
