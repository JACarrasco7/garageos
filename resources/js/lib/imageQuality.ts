export interface PhotoQuality {
  ok: boolean
  width: number
  height: number
  resolutionOk: boolean
  sharpOk: boolean
  blurScore: number
}

const MIN_SHORT_SIDE = 700
const MIN_LONG_SIDE = 1000
const SAMPLE_SIDE = 240
const MIN_SHARP_SCORE = 90

const decode = async (file: File): Promise<ImageBitmap | HTMLImageElement | null> => {
  if (typeof createImageBitmap === 'function') {
    try {
      return await createImageBitmap(file)
    } catch {
      return null
    }
  }

  return new Promise((resolve) => {
    const image = new Image()
    const url = URL.createObjectURL(file)
    image.onload = () => {
      URL.revokeObjectURL(url)
      resolve(image)
    }
    image.onerror = () => {
      URL.revokeObjectURL(url)
      resolve(null)
    }
    image.src = url
  })
}

export const checkPhotoQuality = async (file: File): Promise<PhotoQuality> => {
  const fallback: PhotoQuality = { ok: true, width: 0, height: 0, resolutionOk: true, sharpOk: true, blurScore: 0 }

  if (!file.type.startsWith('image/')) return fallback

  const image = await decode(file)

  if (!image) return fallback

  const width = 'width' in image ? image.width : 0
  const height = 'height' in image ? image.height : 0
  const shortSide = Math.min(width, height)
  const longSide = Math.max(width, height)
  const resolutionOk = shortSide >= MIN_SHORT_SIDE && longSide >= MIN_LONG_SIDE

  const scale = Math.min(1, SAMPLE_SIDE / longSide)
  const w = Math.max(8, Math.round(width * scale))
  const h = Math.max(8, Math.round(height * scale))
  const canvas = document.createElement('canvas')
  canvas.width = w
  canvas.height = h
  const context = canvas.getContext('2d', { willReadFrequently: true })

  if (!context) return { ...fallback, width, height, resolutionOk }

  context.drawImage(image as CanvasImageSource, 0, 0, w, h)
  const pixels = context.getImageData(0, 0, w, h).data
  const gray = new Float32Array(w * h)

  for (let i = 0; i < w * h; i++) {
    gray[i] = pixels[i * 4] * 0.299 + pixels[i * 4 + 1] * 0.587 + pixels[i * 4 + 2] * 0.114
  }

  const laplacian: number[] = []

  for (let y = 1; y < h - 1; y++) {
    for (let x = 1; x < w - 1; x++) {
      const index = y * w + x
      const value = 4 * gray[index] - gray[index - 1] - gray[index + 1] - gray[index - w] - gray[index + w]
      laplacian.push(value)
    }
  }

  const mean = laplacian.reduce((sum, value) => sum + value, 0) / Math.max(1, laplacian.length)
  const variance = laplacian.reduce((sum, value) => sum + (value - mean) ** 2, 0) / Math.max(1, laplacian.length)
  const sharpOk = variance >= MIN_SHARP_SCORE
  const blurScore = Math.round(variance)

  if (image instanceof ImageBitmap && typeof image.close === 'function') image.close()

  return { ok: resolutionOk && sharpOk, width, height, resolutionOk, sharpOk, blurScore }
}
