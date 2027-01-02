import { useConfirm } from '@/Composables/useConfirm'

const KM_JUMP_NOTICE = 'Has puesto '
const KM_LOWER_NOTICE = 'Es menos que los '

export const isKmJumpNotice = (message: unknown): message is string =>
  typeof message === 'string' && (
    (message.startsWith(KM_JUMP_NOTICE) && message.includes('¿Es correcto?')) ||
    (message.startsWith(KM_LOWER_NOTICE) && message.includes('¿Guardar de todas formas?'))
  )

export function useKmConfirmation() {
  const { confirm } = useConfirm()

  const confirmKmJump = async (message: unknown): Promise<boolean> => {
    if (!isKmJumpNotice(message)) return false

    return confirm({
      title: 'Revisa los kilómetros',
      message,
      confirmLabel: message.startsWith(KM_LOWER_NOTICE) ? 'Sí, guardar' : 'Sí, es correcto',
    })
  }

  return { confirmKmJump }
}
