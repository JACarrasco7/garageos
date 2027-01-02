// Siempre se pide la página a la red: guardarla dejaba a la gente en una versión vieja.
// Sin conexión se enseña un aviso, y solo se guardan los ficheros de /build, que cambian de nombre en cada versión.
const CACHE = 'garageos-v4'
const OFFLINE = '/offline.html'

// Avisos en el móvil (Web Push): se enseña lo que llega cifrado del servidor.
self.addEventListener('push', (event) => {
  let data = {}
  try {
    data = event.data ? event.data.json() : {}
  } catch {
    data = { title: 'GarageOS', body: event.data ? event.data.text() : '' }
  }

  const title = data.title || 'GarageOS'
  const options = {
    body: data.body || '',
    icon: data.icon || '/icons/icon-192.png',
    badge: data.icon || '/icons/icon-192.png',
    data: { url: data.url || '/alerts' },
  }

  event.waitUntil(self.registration.showNotification(title, options))
})

// Al tocar el aviso se abre (o se reutiliza) la pantalla que toca.
self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  const target = new URL(event.notification.data?.url || '/alerts', self.location.origin).href

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      const existing = clients.find((client) => client.url.startsWith(self.location.origin))
      if (existing) {
        existing.navigate(target).catch(() => {})
        return existing.focus()
      }
      return self.clients.openWindow(target)
    }),
  )
})

// Al renovar la suscripción (el navegador lo hace solo a veces), se apunta la nueva en el servidor.
// La app guarda aquí la clave pública y el token anti-falsificación que usa el navegador.
self.addEventListener('pushsubscriptionchange', (event) => {
  event.waitUntil(
    (async () => {
      try {
        const cache = await caches.open(CACHE)
        const saved = await (await cache.match('/__push/config'))?.json()
        if (!saved?.publicKey || !saved?.csrfToken) return

        const subscription = event.newSubscription || (await self.registration.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: urlBase64ToUint8Array(saved.publicKey),
        }))

        const payload = subscription.toJSON ? subscription.toJSON() : subscription
        await fetch('/push/subscribe', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': saved.csrfToken, Accept: 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify(payload),
        })
      } catch {
        // Sin conexión o sin sesión: se reintentará la próxima vez que se abra la app.
      }
    })(),
  )
})

function urlBase64ToUint8Array(base64) {
  const padding = '='.repeat((4 - (base64.length % 4)) % 4)
  const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'))
  return Uint8Array.from([...raw].map((char) => char.charCodeAt(0)))
}

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((cache) => cache.add(OFFLINE)))
  self.skipWaiting()
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((names) => Promise.all(names.filter((name) => name !== CACHE).map((name) => caches.delete(name))))
      .then(() => self.clients.claim()),
  )
})

self.addEventListener('fetch', (event) => {
  const { request } = event
  const url = new URL(request.url)

  if (request.method !== 'GET' || url.origin !== self.location.origin) return

  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)))
    return
  }

  if (url.pathname.startsWith('/build/assets/')) {
    event.respondWith(
      caches.match(request).then(
        (saved) =>
          saved ||
          fetch(request).then((response) => {
            if (response.ok) {
              const copy = response.clone()
              event.waitUntil(caches.open(CACHE).then((cache) => cache.put(request, copy)))
            }
            return response
          }),
      ),
    )
  }
})
