const KM_JUMP_NOTICE = 'Has puesto '
const KM_LOWER_NOTICE = 'Es menos que los '

interface ConfirmKmOptions {
  title: string
  message: string
  confirmLabel: string
}

export const isKmJumpNotice = (message: unknown): message is string =>
  typeof message === 'string' && (
    (message.startsWith(KM_JUMP_NOTICE) && message.includes('¿Es correcto?')) ||
    (message.startsWith(KM_LOWER_NOTICE) && message.includes('¿Guardar de todas formas?'))
  )

export const confirmKmNotice = async (
  message: unknown,
  confirm: (options: ConfirmKmOptions) => Promise<boolean>,
  onCancel?: () => void,
): Promise<boolean> => {
  if (!isKmJumpNotice(message)) return false

  const confirmed = await confirm({
    title: 'Revisa los kilómetros',
    message,
    confirmLabel: message.startsWith(KM_LOWER_NOTICE) ? 'Sí, guardar' : 'Sí, es correcto',
  })

  if (!confirmed) onCancel?.()

  return confirmed
}
