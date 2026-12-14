export async function currentDevice() {
  const registration = await navigator.serviceWorker?.getRegistration()
  return await registration?.pushManager?.getSubscription()
}
export async function fingerprint(sub: PushSubscription) {
  const bytes = await crypto.subtle.digest(
    'SHA-256',
    new TextEncoder().encode(sub.endpoint),
  )
  return Array.from(new Uint8Array(bytes), (n) =>
    n.toString(16).padStart(2, '0'),
  ).join('')
}
