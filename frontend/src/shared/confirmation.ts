import { onScopeDispose, shallowRef } from 'vue'

type Action = 'Lưu thay đổi' | 'Ghi nhận' | 'Xóa' | 'Gỡ' | 'Dừng' | 'Thay thế' | 'Chia sẻ' | 'Xác nhận' | 'Tắt sổ' | 'Xác nhận hủy' | 'Tính lại'

export const pendingConfirmation = shallowRef<{
  action: Action
  message: string
  resolve: (accepted: boolean) => void
}>()

export function answerConfirmation(accepted: boolean) {
  const request = pendingConfirmation.value
  pendingConfirmation.value = undefined
  request?.resolve(accepted)
}

export function useConfirmation() {
  let disposed = false
  let ownResolve: ((accepted: boolean) => void) | undefined
  onScopeDispose(() => {
    disposed = true
    if (ownResolve && pendingConfirmation.value?.resolve === ownResolve)
      answerConfirmation(false)
  })

  return (action: Action, message: string) => {
    if (disposed || pendingConfirmation.value) return Promise.resolve(false)
    return new Promise<boolean>((resolve) => {
      ownResolve = resolve
      pendingConfirmation.value = { action, message, resolve }
    })
  }
}
