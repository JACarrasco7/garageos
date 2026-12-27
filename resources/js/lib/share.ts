import { useConfirm } from '@/Composables/useConfirm'

export const telegramShareUrl = (url: string, text: string) =>
  `https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(text)}`

export const copyText = async (text: string, promptLabel: string): Promise<boolean> => {
  try {
    await navigator.clipboard.writeText(text)
    return true
  } catch {
    const { prompt } = useConfirm()
    await prompt({ title: promptLabel.replace(/:$/, ''), text })
    return false
  }
}
