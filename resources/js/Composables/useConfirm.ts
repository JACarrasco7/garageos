import { reactive } from 'vue'

export interface ConfirmOptions {
  title: string
  message: string
  confirmLabel: string
  destructive?: boolean
  link?: { href: string; label: string }
}

export interface PromptOptions {
  title: string
  text: string
}

export interface ConfirmState {
  open: boolean
  mode: 'confirm' | 'prompt'
  title: string
  message: string
  confirmLabel: string
  destructive: boolean
  linkHref: string
  linkLabel: string
  promptText: string
}

export const confirmState = reactive<ConfirmState>({
  open: false,
  mode: 'confirm',
  title: '',
  message: '',
  confirmLabel: 'Aceptar',
  destructive: false,
  linkHref: '',
  linkLabel: '',
  promptText: '',
})

let resolvePending: ((confirmed: boolean) => void) | null = null

const settle = (confirmed: boolean) => {
  const resolve = resolvePending
  resolvePending = null
  confirmState.open = false
  resolve?.(confirmed)
}

export const acceptConfirm = () => settle(true)

export const cancelConfirm = () => settle(false)

export const onConfirmOpenChange = (open: boolean) => {
  if (!open) settle(false)
}

const open = (options: Omit<ConfirmState, 'open'>, resolve: (confirmed: boolean) => void) => {
  settle(false)
  Object.assign(confirmState, options, { open: true })
  resolvePending = resolve
}

export function useConfirm() {
  const confirm = (options: ConfirmOptions): Promise<boolean> =>
    new Promise<boolean>((resolve) =>
      open(
        {
          mode: 'confirm',
          title: options.title,
          message: options.message,
          confirmLabel: options.confirmLabel,
          destructive: options.destructive ?? false,
          linkHref: options.link?.href ?? '',
          linkLabel: options.link?.label ?? '',
          promptText: '',
        },
        resolve,
      ),
    )

  const prompt = (options: PromptOptions): Promise<void> =>
    new Promise<void>((resolve) =>
      open(
        {
          mode: 'prompt',
          title: options.title,
          message: 'Copia el texto y pégalo donde lo necesites.',
          confirmLabel: '',
          destructive: false,
          linkHref: '',
          linkLabel: '',
          promptText: options.text,
        },
        () => resolve(),
      ),
    )

  return { confirm, prompt }
}
