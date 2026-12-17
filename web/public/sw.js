const SHELL = 'iep-shell-v1'
const DATA = 'iep-data-v1'

const NEVER_CACHE = [/^\/api\/auth\/(?!me$)/, /\/pdf$/, /\/report$/]

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(SHELL).then((cache) => cache.addAll(['/', '/manifest.webmanifest'])))
  self.skipWaiting()
})

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    for (const name of await caches.keys()) {
      if (name !== SHELL && name !== DATA) await caches.delete(name)
    }
    await self.clients.claim()
  })())
})

self.addEventListener('message', (event) => {
  // Sent on sign-out, so the next person on this device sees no learner data.
  if (event.data === 'clear-data') event.waitUntil(caches.delete(DATA))
})

self.addEventListener('fetch', (event) => {
  const request = event.request
  if (request.method !== 'GET') return
  const url = new URL(request.url)
  if (url.origin !== self.location.origin) return

  if (request.mode === 'navigate') {
    event.respondWith(networkFirst(request, SHELL, '/'))
  } else if (url.pathname.startsWith('/api/')) {
    if (NEVER_CACHE.some((rule) => rule.test(url.pathname))) return
    event.respondWith(networkFirst(request, DATA))
  } else {
    event.respondWith(cacheFirst(request))
  }
})

async function networkFirst(request, cacheName, fallbackPath) {
  const cache = await caches.open(cacheName)
  try {
    const response = await fetch(request)
    if (response.ok) await cache.put(fallbackPath || request, response.clone())
    return response
  } catch (error) {
    const cached = await cache.match(fallbackPath || request)
    if (cached) return cached
    throw error
  }
}

async function cacheFirst(request) {
  const cache = await caches.open(SHELL)
  const cached = await cache.match(request)
  if (cached) return cached
  const response = await fetch(request)
  if (response.ok) await cache.put(request, response.clone())
  return response
}
