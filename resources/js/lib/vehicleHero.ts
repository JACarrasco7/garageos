export interface OilInterval {
  lastKm: number
  nextKm: number
}

export const oilProgress = (currentKm: number, oil: OilInterval | null): number | null => {
  if (!oil) return null
  const span = oil.nextKm - oil.lastKm
  if (span <= 0) return null
  return Math.min(1, Math.max(0, (currentKm - oil.lastKm) / span))
}

export const oilRemainingKm = (currentKm: number, oil: OilInterval | null): number | null =>
  oil ? oil.nextKm - currentKm : null

const DAY_MS = 86_400_000
const utcDate = (date: string) => Date.parse(`${date}T00:00:00Z`)

export const itvDaysLeft = (itvDate: string | null, fromDate: string): number | null => {
  if (!itvDate) return null
  return Math.ceil((utcDate(itvDate) - utcDate(fromDate)) / DAY_MS)
}

export const itvDaysText = (days: number | null): string | null => {
  if (days === null) return null
  if (days === 0) return 'Vence hoy'
  if (days > 0) return days === 1 ? 'Falta 1 día' : `Faltan ${days} días`
  const past = Math.abs(days)
  return past === 1 ? 'Vencida ayer' : `Vencida hace ${past} días`
}

export const historyLinkLabel = (total: number): string =>
  total === 1 ? 'Ver el trabajo' : `Ver los ${total} trabajos`

export const GAUGE_CENTER_X = 140
export const GAUGE_CENTER_Y = 108
export const GAUGE_RADIUS = 96
export const GAUGE_START = 135
export const GAUGE_SWEEP = 270

export interface Point {
  x: number
  y: number
}

export const gaugePoint = (angle: number, radius: number): Point => {
  const radians = (angle * Math.PI) / 180
  return {
    x: GAUGE_CENTER_X + radius * Math.cos(radians),
    y: GAUGE_CENTER_Y + radius * Math.sin(radians),
  }
}

const pair = (point: Point) => `${point.x.toFixed(2)} ${point.y.toFixed(2)}`

export const gaugeTrackPath = (): string =>
  `M ${pair(gaugePoint(GAUGE_START, GAUGE_RADIUS))} A ${GAUGE_RADIUS} ${GAUGE_RADIUS} 0 1 1 ${pair(gaugePoint(GAUGE_START + GAUGE_SWEEP, GAUGE_RADIUS))}`

export const gaugeProgressPath = (progress: number | null): string | null => {
  if (progress === null || progress <= 0) return null
  const sweep = GAUGE_SWEEP * Math.min(1, progress)
  const largeArc = sweep > 180 ? 1 : 0
  return `M ${pair(gaugePoint(GAUGE_START, GAUGE_RADIUS))} A ${GAUGE_RADIUS} ${GAUGE_RADIUS} 0 ${largeArc} 1 ${pair(gaugePoint(GAUGE_START + sweep, GAUGE_RADIUS))}`
}

export const gaugeNeedle = (progress: number | null): { from: Point; to: Point } | null => {
  if (progress === null) return null
  const angle = GAUGE_START + GAUGE_SWEEP * Math.min(1, Math.max(0, progress))
  return {
    from: gaugePoint(angle, GAUGE_RADIUS - 16),
    to: gaugePoint(angle, GAUGE_RADIUS + 14),
  }
}
