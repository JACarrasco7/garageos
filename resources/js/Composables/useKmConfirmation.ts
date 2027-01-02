import { useConfirm } from '@/Composables/useConfirm'
import { confirmKmNotice, isKmJumpNotice } from '@/lib/kmConfirmation'

export { isKmJumpNotice }

export function useKmConfirmation() {
  const { confirm } = useConfirm()

  const confirmKmJump = (message: unknown, onCancel?: () => void): Promise<boolean> =>
    confirmKmNotice(message, confirm, onCancel)

  return { confirmKmJump }
}
