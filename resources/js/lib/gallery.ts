export interface ViewerPhoto {
  url: string
  alt: string
}

export const SWIPE_THRESHOLD = 48

export const stepPhoto = (current: number, delta: number, total: number): number => {
  if (total <= 1) return 0
  return (((current + delta) % total) + total) % total
}

export const swipeDirection = (dx: number, dy: number, threshold = SWIPE_THRESHOLD): number => {
  if (Math.abs(dx) < threshold || Math.abs(dx) <= Math.abs(dy)) return 0
  return dx < 0 ? 1 : -1
}
