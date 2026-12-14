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
  e.waitUntil(
    self.registration.showNotification('Nhà Mình Nè!', {
      body: 'Bạn có lời nhắc mới. Mở ứng dụng để xem lịch.',
      tag: e.data?.json().tag,
      icon: '/icon-192.png',
    }),
  )
})
self.addEventListener('notificationclick', (e) => {
  e.notification.close()
  e.waitUntil(self.clients.openWindow('/?inbox=1'))
})
