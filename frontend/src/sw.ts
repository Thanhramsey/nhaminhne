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
  let childNoticeId: number | undefined
  let title = 'Nhà Mình Nè!'
  let detail = ''
  try {
    const payload = e.data?.json()
    if (typeof payload?.tag === 'string' && /^[a-f0-9]{64}$/.test(payload.tag)) tag = payload.tag
    test = payload?.kind === 'test'
    child = payload?.kind === 'child'
    if (child && Number.isSafeInteger(payload.childNoticeId) && payload.childNoticeId > 0)
      childNoticeId = payload.childNoticeId
    lunar = payload?.kind === 'lunar'
    if (typeof payload?.title === 'string' && payload.title.trim()) title = payload.title.trim().slice(0, 160)
    if (typeof payload?.body === 'string') detail = payload.body.trim().slice(0, 400)
  } catch { /* A push must still show a generic notification. */ }
  e.waitUntil(
    self.registration.showNotification(title, {
      body: detail || (test ? 'Thông báo thử đã đến thiết bị này.' : child ? 'Có nhật ký bé mới được chia sẻ. Mở ứng dụng để xem.' : lunar ? 'Nhắc chuẩn bị mùng 1/rằm. Mở ứng dụng để xem ngày.' : 'Bạn có lời nhắc mới. Mở ứng dụng để xem lịch.'),
      tag,
      icon: '/brand-v2-192.png',
      badge: '/brand-v2-badge.png',
      data: { inbox: true, childNoticeId },
    }),
  )
})
self.addEventListener('notificationclick', (e) => {
  e.notification.close()
  e.waitUntil((async () => {
    const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    const existing = clients.find((client) => new URL(client.url).origin === self.location.origin)
    const id = e.notification.data?.childNoticeId
    if (Number.isSafeInteger(id) && id > 0) {
      const client = existing ? await existing.focus() : await self.clients.openWindow('/?inbox=1')
      if (!client) return
      // A newly opened PWA may still be loading Vue. Keep the ID out of the URL.
      for (let attempt = 0; attempt < 20; attempt++) {
        const channel = new MessageChannel()
        const received = await new Promise<boolean>((resolve) => {
          const timeout = setTimeout(() => resolve(false), 400)
          channel.port1.onmessage = () => { clearTimeout(timeout); resolve(true) }
          client.postMessage({ type: 'OPEN_CHILD_NOTICE', id }, [channel.port2])
        })
        channel.port1.close()
        if (received) return
      }
      client.postMessage({ type: 'OPEN_INBOX' })
      return
    }
    if (existing) {
      await existing.focus()
      existing.postMessage({ type: 'OPEN_INBOX' })
      return
    }
    await self.clients.openWindow('/?inbox=1')
  })())
})
