<script setup lang="ts">
import { computed, onBeforeUnmount, ref, shallowRef } from 'vue'
import { VDialog } from 'vuetify/components'
import { mdiCellphoneArrowDown, mdiClose } from '@mdi/js'

type InstallEvent = Event & {
  prompt: () => Promise<void>
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>
}
defineProps<{ suspended: boolean }>()
const key = 'nhaminh.install.snooze'
const media = window.matchMedia('(display-mode: standalone)')
const standalone = ref(
  media.matches ||
    !!(navigator as Navigator & { standalone?: boolean }).standalone,
)
const installed = ref(false),
  busy = ref(false),
  help = ref(false),
  failed = ref(false)
const deferred = shallowRef<InstallEvent>()
const supportedContext = import.meta.env.PROD && window.isSecureContext
const ios =
  /iPad|iPhone|iPod/.test(navigator.userAgent) ||
  (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
let until = 0
try {
  until = Number(localStorage.getItem(key)) || 0
} catch {
  /* Storage may be disabled. */
}
const snoozed = ref(until > Date.now() && until <= Date.now() + 7 * 86400000)
const eligible = computed(
  () =>
    supportedContext &&
    !standalone.value &&
    !installed.value &&
    !snoozed.value &&
    (!!deferred.value || ios || failed.value),
)
function capture(e: Event) {
  const candidate = e as InstallEvent
  if (
    !supportedContext ||
    standalone.value ||
    installed.value ||
    typeof candidate.prompt !== 'function'
  )
    return
  e.preventDefault()
  deferred.value = candidate
  failed.value = false
}
function done() {
  installed.value = true
  deferred.value = undefined
  help.value = false
}
function displayMode() {
  standalone.value =
    media.matches ||
    !!(navigator as Navigator & { standalone?: boolean }).standalone
  if (standalone.value) help.value = false
}
function later() {
  snoozed.value = true
  help.value = false
  try {
    localStorage.setItem(key, String(Date.now() + 7 * 86400000))
  } catch {
    /* Still hide for this visit. */
  }
}
async function install() {
  if (busy.value) return
  const event = deferred.value
  if (!event) {
    help.value = true
    return
  }
  // Call synchronously from the click: the browser requires user activation.
  busy.value = true
  deferred.value = undefined
  try {
    await event.prompt()
    const choice = await event.userChoice
    if (choice.outcome === 'dismissed') later()
    // Acceptance is not proof of completion. appinstalled confirms installation.
  } catch {
    failed.value = true
    help.value = true
  } finally {
    busy.value = false
  }
}
window.addEventListener('beforeinstallprompt', capture)
window.addEventListener('appinstalled', done)
media.addEventListener('change', displayMode)
onBeforeUnmount(() => {
  window.removeEventListener('beforeinstallprompt', capture)
  window.removeEventListener('appinstalled', done)
  media.removeEventListener('change', displayMode)
  deferred.value = undefined
})
</script>
<template>
  <aside
    v-if="eligible && !suspended"
    class="install-invite"
    aria-label="Cài ứng dụng Nhà Mình Nè"
  >
    <div class="install-copy">
      <v-icon :icon="mdiCellphoneArrowDown" color="primary" size="32" />
      <div>
        <strong>Nhà mình, mở là có</strong>
        <p>Cài Nhà Mình Nè lên màn hình chính để mở nhanh hơn.</p>
      </div>
    </div>
    <div class="install-actions">
      <v-btn color="primary" :loading="busy" @click="install">{{
        deferred ? 'Cài ứng dụng' : 'Hướng dẫn cài'
      }}</v-btn
      ><v-btn variant="text" :disabled="busy" @click="later">Để sau</v-btn>
    </div>
  </aside>
  <v-dialog v-model="help" max-width="560" scrollable>
    <section class="install-help">
      <div class="d-flex align-center justify-space-between ga-3">
        <h2>Cài Nhà Mình Nè</h2>
        <v-btn
          :icon="mdiClose"
          variant="text"
          aria-label="Đóng hướng dẫn cài"
          @click="help = false"
        />
      </div>
      <template v-if="ios"
        ><p>Trên iPhone/iPad, bạn thêm ứng dụng từ Safari:</p>
        <ol>
          <li>Mở trang này bằng Safari.</li>
          <li>
            Bấm <strong>Chia sẻ</strong>, chọn
            <strong>Thêm vào Màn hình chính</strong> (có thể nằm trong Xem
            thêm).
          </li>
          <li>
            Bật <strong>Mở dưới dạng ứng dụng web</strong> nếu có, rồi bấm
            <strong>Thêm</strong>.
          </li>
        </ol></template
      >
      <template v-else
        ><p>
          Trình duyệt chưa mở được hộp cài. Bạn có thể mở menu trình duyệt và
          tìm <strong>Cài ứng dụng</strong> hoặc
          <strong>Thêm vào màn hình chính</strong>. Nếu không có, thử Chrome
          hoặc Edge và kiểm tra lại sau.
        </p></template
      >
      <v-btn color="primary" class="mt-4" @click="help = false">Đã hiểu</v-btn>
    </section>
  </v-dialog>
</template>
<style scoped>
.install-invite {
  position: fixed;
  z-index: 1000;
  right: 24px;
  bottom: 24px;
  width: 400px;
  max-width: calc(100vw - 24px);
  background: rgb(var(--v-theme-surface));
  color: rgb(var(--v-theme-on-surface));
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 8px;
  padding: 16px;
  box-shadow: 0 8px 32px #0002;
}
.install-copy {
  display: flex;
  gap: 12px;
  align-items: flex-start;
}
.install-copy p {
  margin: 4px 0 12px;
  font-size: 14px;
}
.install-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}
.install-help {
  margin: 0;
  max-height: calc(100dvh - 48px);
  overflow: auto;
}
.install-help h2 {
  margin: 0;
}
.install-help ol {
  padding-left: 24px;
}
.install-help li {
  margin: 12px 0;
  line-height: 1.65;
}
@media (max-width: 959px) {
  .install-invite {
    right: 12px;
    bottom: calc(88px + env(safe-area-inset-bottom));
  }
}
</style>
