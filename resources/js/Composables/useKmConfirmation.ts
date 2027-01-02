import { useConfirm } from '@/Composables/useConfirm'

const KM_JUMP_NOTICE = 'Has puesto '

export const isKmJumpNotice = (message: unknown): message is string =>
  typeof message === 'string' && message.startsWith(KM_JUMP_NOTICE) && message.includes('¿Es correcto?')

export function useKmConfirmation() {
  const { confirm } = useConfirm()

  const confirmKmJump = async (message: unknown): Promise<boolean> => {
    if (!isKmJumpNotice(message)) return false

    return confirm({
      title: 'Revisa los kilómetros',
      message,
      confirmLabel: 'Sí, es correcto',
    })
  }

  return { confirmKmJump }
}
