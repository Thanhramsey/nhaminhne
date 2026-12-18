/// <reference lib="webworker" />
import { cleanupOutdatedCaches, precacheAndRoute } from 'workbox-precaching'
declare const self: ServiceWorkerGlobalScope
cleanupOutdatedCaches()
precacheAndRoute(self.__WB_MANIFEST, {
  ignoreURLParametersMatching: [/^inbox$/],
})
self.addEventListener('message', (e) => {
  if (e.data?.type === 'SKIP_WAITING') e.waitUntil(self.skipWaiting())
})
self.addEventListener('push', (e) => {
  let tag = 'nhaminh-reminder'
  let test = false
  let child = false
  let lunar = false
  try {
    const payload = e.data?.json()
    if (typeof payload?.tag === 'string' && /^[a-f0-9]{64}$/.test(payload.tag)) tag = payload.tag
    test = payload?.kind === 'test'
    child = payload?.kind === 'child'
    lunar = payload?.kind === 'lunar'
  } catch { /* A push must still show a generic notification. */ }
  e.waitUntil(
    self.registration.showNotification('Nhà Mình Nè!', {
      body: test ? 'Thông báo thử đã đến thiết bị này.' : child ? 'Có nhật ký bé mới được chia sẻ. Mở ứng dụng để xem.' : lunar ? 'Nhắc chuẩn bị mùng 1/rằm. Mở ứng dụng để xem ngày.' : 'Bạn có lời nhắc mới. Mở ứng dụng để xem lịch.',
      tag,
      icon: '/icon-192.png',
      badge: '/notification-badge.png',
      data: { inbox: true },
    }),
  )
})
self.addEventListener('notificationclick', (e) => {
  e.notification.close()
  e.waitUntil((async () => {
    const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    const existing = clients.find((client) => new URL(client.url).origin === self.location.origin)
    if (existing) {
      await existing.focus()
      existing.postMessage({ type: 'OPEN_INBOX' })
      return
    }
    await self.clients.openWindow('/?inbox=1')
  })())
})
